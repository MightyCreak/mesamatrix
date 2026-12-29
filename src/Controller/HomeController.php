<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014-2021 Romain "Creak" Failliot.
 * Copyright (C) 2026 Andrew Gigena.
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as
 * published by the Free Software Foundation, either version 3 of the
 * License, or (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with this program.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Mesamatrix\Controller;

use Mesamatrix\Config;
use Mesamatrix\Paths;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Mesamatrix\Parser\Constants;
use Mesamatrix\Xml\FeaturesXmlLoader;
use SimpleXMLElement;

class HomeController extends BaseController
{
    /**
     * The APIs shown on the page, in order, and whether their leaderboard
     * shows the API version supported by each driver.
     *
     * @var list<array{string, bool}>
     */
    private const array APIS = [
        [Constants::VK_NAME, true],
        [Constants::GL_NAME, true],
        [Constants::GLES_NAME, true],
        [Constants::GL_OR_ES_EXTRA_NAME, false],
        [Constants::RUSTICL_OPENCL_NAME, true],
    ];

    public function __construct(
        Config $config,
        LoggerInterface $logger,
        Paths $paths,
        Environment $twig,
        private readonly FeaturesXmlLoader $featuresXml,
    ) {
        parent::__construct($config, $logger, $paths, $twig);

        $this->setPage('Home');
    }

    protected function getTemplate(): string
    {
        return 'home.html.twig';
    }

    protected function getContext(): array
    {
        // Throws if features.xml doesn't exist: the entry point shows the
        // NotSetUpController page instead in that case.
        $xml = $this->featuresXml->load();

        $context = [
            'mesa_web' => $this->config->getValue('git', 'mesa_web'),
            'mesa_branch' => $this->config->getValue('git', 'branch'),
            'commits_json' => '[]',
            'api_data_json' => '{}',
        ];

        $commits = $this->createCommitsModel($xml);
        // Server-rendered template data, kept until the home page switches to JSON.
        $context['commits'] = $commits;
        $context['commits_json'] = json_encode(array_map(static function (array $c): array {
            return [
                'timestamp' => $c['timestamp'],
                'subject' => $c['subject'],
                'url' => $c['url'],
            ];
        }, $commits), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);

        $viewModels = [];
        foreach (self::APIS as [$apiName, $showLbVersion]) {
            $apiController = new ApiSubController($apiName, $showLbVersion);
            try {
                if (!$apiController->prepare($xml)) {
                    continue;
                }
            } catch (\Throwable $e) {
                $this->logger->error('Failed to prepare API {api}: {message}', [
                    'api' => $apiName,
                    'message' => $e->getMessage(),
                    'exception' => $e,
                ]);
                continue;
            }
            $api = $apiController->getViewModel();
            if ($api !== null) {
                $viewModels[$apiName] = $api;
            }
        }

        // Server-rendered template data, kept until the home page switches to JSON.
        $context['apis'] = array_values($viewModels);
        $context['api_data_json'] = json_encode(
            $this->buildStitchApiData($viewModels),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR
        );

        return $context;
    }

    /**
     * Transform the view models into the structure expected by the Stitch UI.
     *
     * @param array<string, array<string, mixed>> $viewModels
     * @return array<string, array<string, mixed>>
     */
    private function buildStitchApiData(array $viewModels): array
    {
        $result = [];

        $mainApis = [
            Constants::VK_NAME => 'vulkan',
            Constants::GL_NAME => 'opengl',
            Constants::GLES_NAME => 'gles',
            Constants::GL_OR_ES_EXTRA_NAME => 'other',
            Constants::RUSTICL_OPENCL_NAME => 'rusticl',
        ];

        foreach ($mainApis as $apiName => $id) {
            if (!isset($viewModels[$apiName])) {
                continue;
            }
            $result[$id] = $this->transformApi($id, $viewModels[$apiName]);
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $vm
     * @return array<string, mixed>
     */
    private function transformApi(string $id, array $vm): array
    {
        $driverVendor = $this->buildDriverVendorMap($vm);

        $drivers = [];
        foreach ($vm['leaderboard']['rows'] as $row) {
            $vendorName = (string) ($driverVendor[$row['driver']] ?? 'Unknown');
            $drivers[] = [
                'id' => (string) $row['driver'],
                'vendor' => $vendorName,
                'vendorClass' => strtolower(trim($vendorName, '[] ')),
                'pct' => (string) $row['pct_score'],
                'count' => (int) $row['num_exts_done'],
                'version' => (string) $row['api_version'],
                'rank' => (int) $row['rank'],
                'sameRank' => (bool) $row['same_rank'],
                'rowClass' => (string) $row['row_class'],
            ];
        }

        $section = $vm['sections'][0] ?? null;
        $groups = [];
        $apiName = $section['name'] ?? $id;
        if ($section !== null) {
            foreach ($section['subsections'] as $sub) {
                $groups[] = $this->transformSubsection($sub, $vm);
            }
        }

        if ($id === 'other') {
            $apiName = 'Other OpenGL Extensions';
        }

        $data = [
            'name' => $apiName,
            'totalExtensions' => (int) $vm['leaderboard']['num_total_exts'],
            'drivers' => $drivers,
            'groups' => $groups,
            'desc' => 'Ranking is based on current extensions implemented per driver. There are a total of ' . $vm['leaderboard']['num_total_exts'] . ' extensions to implement.',
        ];

        if ($id === 'rusticl') {
            $data['name'] = 'OpenCL (RustiCL)';
            $data['tabLabel'] = 'OpenCL';

            // Fold "Optional Core Features" into their matching 1.0/1.1/1.2 groups.
            $coreByVersion = [];
            $kept = [];
            foreach ($groups as $g) {
                if ($g['id'] === 'RusticlOptionalCoreFeatures_Extensions') {
                    $currentVer = 'other';
                    foreach ($g['extensions'] as $ext) {
                        if (!$ext['isSubext'] && preg_match('/OpenCL\s+(1\.\d)/i', $ext['name'], $m)) {
                            $currentVer = $m[1];
                        } elseif (!$ext['isSubext']) {
                            $currentVer = 'other';
                        }
                        $coreByVersion[$currentVer][] = $ext;
                    }
                } else {
                    $kept[] = $g;
                }
            }
            foreach ($kept as &$g) {
                if (preg_match('/^OpenCL\s+(1\.\d)$/', $g['shortLabel'], $m) && isset($coreByVersion[$m[1]])) {
                    foreach ($coreByVersion[$m[1]] as $ext) {
                        $g['extensions'][] = $ext;
                    }
                    unset($coreByVersion[$m[1]]);
                }
                $g['hasOptionalBlock'] = false;
                foreach ($g['extensions'] as $ext) {
                    if ($ext['isOptionalBlock']) {
                        $g['hasOptionalBlock'] = true;
                        break;
                    }
                }
            }
            unset($g);
            // Any unmatched core items: keep as a separate group (should not happen).
            if (!empty($coreByVersion)) {
                $leftover = [];
                foreach ($coreByVersion as $exts) {
                    foreach ($exts as $e) {
                        $leftover[] = $e;
                    }
                }
                $kept[] = [
                    'id' => 'RusticlOptionalCoreFeatures_Extensions',
                    'title' => 'Optional Core',
                    'shortLabel' => 'Optional Core',
                    'hasOptionalBlock' => false,
                    'isOptionalGroup' => false,
                    'scores' => [],
                    'extensions' => $leftover,
                ];
            }

            // Place 2.x between 1.2 and 3.0; label clearly (optional in 3.0).
            $ordered = [];
            $twoX = null;
            foreach ($kept as $g) {
                if ($g['id'] === 'RusticlOptionalOpenCL2.xFeatures_Extensions') {
                    $g['title'] = 'OpenCL 2.x (optional since 3.0)';
                    $g['shortLabel'] = 'OpenCL 2.x';
                    $g['isOptionalGroup'] = true;
                    $g['note'] = 'Not required for OpenCL 3.0 conformance.';
                    $twoX = $g;
                    continue;
                }
                $ordered[] = $g;
            }
            if ($twoX !== null) {
                $final = [];
                $inserted = false;
                foreach ($ordered as $g) {
                    $final[] = $g;
                    if (!$inserted && $g['shortLabel'] === 'OpenCL 3.0') {
                        $final[] = $twoX;
                        $inserted = true;
                    }
                }
                if (!$inserted) {
                    $final = [];
                    foreach ($ordered as $g) {
                        if (!$inserted && $g['shortLabel'] === 'OpenCL 1.2') {
                            $final[] = $twoX;
                            $inserted = true;
                        }
                        $final[] = $g;
                    }
                    if (!$inserted) {
                        $final[] = $twoX;
                    }
                }
                $ordered = $final;
            }
            $data['groups'] = $ordered;
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $sub
     * @param array<string, mixed> $vm
     * @return array<string, mixed>
     */
    private function transformSubsection(array $sub, array $vm): array
    {
        $scores = [];
        foreach ($sub['scores'] ?? [] as $driver => $score) {
            $scores[(string) $driver] = (float) $score;
        }

        $exts = [];
        $parentName = null;
        foreach ($sub['extensions'] as $ext) {
            $name = '';
            $nameParts = [];
            foreach ($ext['name_parts'] as $part) {
                $name .= $part['text'];
                $nameParts[] = [
                    'text' => (string) $part['text'],
                    'href' => $part['href'] !== null ? (string) $part['href'] : null,
                ];
            }
            $isSubext = (bool) ($ext['is_subext'] ?? false);
            // Sub-extensions belong to the most recent non-sub-extension above them.
            if (!$isSubext) {
                $parentName = $name;
            }

            // Pre-clean the leading "- " bullet from sub-extension names (display only).
            $cleanName = $name;
            if ($isSubext) {
                $cleanName = preg_replace('/^\\s*[-–]\\s*/', '', $cleanName);
                if ($nameParts) {
                    $nameParts[0]['text'] = preg_replace('/^\\s*[-–]\\s*/', '', $nameParts[0]['text']);
                }
            }
            $titleText = ($isSubext && $parentName !== null)
                ? $parentName . ' › ' . $cleanName
                : $name;
            $dates = [];
            $timestamps = [];
            $classes = [];
            $hints = [];
            foreach ($vm['columns'] as $col) {
                if ($col['type'] !== 'driver') {
                    continue;
                }
                $d = (string) $col['name'];
                $task = $ext['tasks'][$d] ?? null;
                $ts = is_array($task) ? ($task['timestamp'] ?? null) : null;
                $dates[$d] = $ts ? date('Y-m-d', (int) $ts) : '';
                $timestamps[$d] = $ts ? (int) $ts : null;
                $classes[$d] = is_array($task) ? (string) ($task['class'] ?? '') : '';
                $hints[$d] = is_array($task) ? ($task['hint'] ?? null) : null;
            }
            // mesa column
            $mesaTask = $ext['tasks']['mesa'] ?? null;
            $mesaTs = is_array($mesaTask) ? ($mesaTask['timestamp'] ?? null) : null;
            $dates['mesa'] = $mesaTs ? date('Y-m-d', (int) $mesaTs) : '';
            $timestamps['mesa'] = $mesaTs ? (int) $mesaTs : null;
            $classes['mesa'] = is_array($mesaTask) ? (string) ($mesaTask['class'] ?? '') : '';
            $hints['mesa'] = is_array($mesaTask) ? ($mesaTask['hint'] ?? null) : null;

            $isOptionalBlock = !$isSubext && $this->isOptionalBlockName($name);
            $isOptionalChild = $isSubext && $parentName !== null && $this->isOptionalBlockName($parentName);
            $exts[] = [
                'name' => $name,
                'nameParts' => $nameParts,
                'isSubext' => $isSubext,
                'parent' => $isSubext ? $parentName : null,
                'titleText' => $titleText,
                'isOptionalBlock' => $isOptionalBlock,
                'isOptionalChild' => $isOptionalChild,
                'dates' => $dates,
                'timestamps' => $timestamps,
                'classes' => $classes,
                'hints' => $hints,
            ];
        }

        $rawTitle = (string) $sub['name'];
        // Short label for the version filter (no GLSL suffix).
        $shortLabel = preg_replace('/^(OpenGL(?:\s+ES)?\s+[\d.]+)\s*-\s*GLSL.*$/i', '$1', $rawTitle);
        $shortLabel = preg_replace('/^Rusticl OpenCL\s+([\d.]+).*$/i', 'OpenCL $1', $shortLabel);
        if (stripos($rawTitle, 'not part of any') !== false) {
            $shortLabel = 'Other extensions';
        } elseif (stripos($rawTitle, 'Rusticl Extensions') !== false) {
            $shortLabel = 'Extensions';
        } elseif (stripos($rawTitle, 'Optional OpenCL 2.x') !== false) {
            $shortLabel = 'Optional 2.x';
        } elseif (stripos($rawTitle, 'Optional Core') !== false) {
            $shortLabel = 'Optional Core';
        }
        // Title keeps the original (with GLSL).
        $title = $rawTitle;
        if (stripos($rawTitle, 'not part of any') !== false) {
            $title = 'Other extensions';
        } elseif (stripos($rawTitle, 'Rusticl Extensions') !== false) {
            $title = 'Extensions';
        } elseif (stripos($rawTitle, 'Optional OpenCL 2.x') !== false) {
            $title = 'Optional 2.x';
        } elseif (stripos($rawTitle, 'Optional Core') !== false) {
            $title = 'Optional Core';
        } else {
            $title = preg_replace('/^Rusticl OpenCL\s+/i', 'OpenCL ', $title);
        }
        $hasOptionalBlock = false;
        foreach ($exts as $ext) {
            if ($ext['isOptionalBlock']) {
                $hasOptionalBlock = true;
                break;
            }
        }

        return [
            'id' => (string) $sub['target'],
            'title' => $title,
            'shortLabel' => $shortLabel,
            'hasOptionalBlock' => $hasOptionalBlock,
            'isOptionalGroup' => $shortLabel === 'OpenCL 2.x',
            'scores' => $scores,
            'extensions' => $exts,
        ];
    }

    private function isOptionalBlockName(string $name): bool
    {
        return preg_match('/^Optional features for OpenCL\s+1\.\d/i', $name) === 1;
    }

    /**
     * @param array<string, mixed> $vm
     * @return array<string, string>
     */
    private function buildDriverVendorMap(array $vm): array
    {
        $map = [];
        foreach ($vm['column_groups'] as $cg) {
            if (empty($cg['name'])) {
                continue;
            }
            foreach ($cg['columns'] as $idx) {
                $col = $vm['columns'][$idx];
                if (($col['type'] ?? '') === 'driver') {
                    $map[(string) $col['name']] = trim((string) $cg['name'], '[] ');
                }
            }
        }
        if (!isset($map['mesa'])) {
            $map['mesa'] = 'Platform';
        }
        return $map;
    }

    /**
     * @return list<array{url: string, timestamp: int, subject: string}>
     */
    private function createCommitsModel(SimpleXMLElement $xml): array
    {
        $commits = [];

        $numCommits = $this->config->getValue('info', 'commitlog_length', 10);
        $numCommits = min($numCommits, $xml->commits->commit->count());
        for ($i = 0; $i < $numCommits; ++$i) {
            $xmlCommit = $xml->commits->commit[$i];
            $commits[] = array(
                'url' => $this->config->getValue('git', 'mesa_commit_url') . $xmlCommit['hash'],
                'timestamp' => (int) $xmlCommit['timestamp'],
                'subject' => (string) $xmlCommit['subject']
            );
        }

        return $commits;
    }
}
