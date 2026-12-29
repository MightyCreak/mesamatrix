<?php

//declare(strict_types=1);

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

use Mesamatrix\Leaderboard\Leaderboard;
use Mesamatrix\Parser\Constants;
use Mesamatrix\Xml\ExtensionNode;
use SimpleXMLElement;

class ApiSubController
{
    private string $api;
    private bool $showLbVersion;
    private ?SimpleXMLElement $xml = null;
    private ?Leaderboard $leaderboard = null;

    /** @var array<string, mixed> */
    private array $matrix = array();

    public function __construct(string $api, bool $showLbVersion)
    {
        $this->api = $api;
        $this->showLbVersion = $showLbVersion;
    }

    /**
     * @param SimpleXMLElement $xml The features XML (see FeaturesXmlLoader).
     * @return bool False if the API is not present in the XML.
     */
    public function prepare(SimpleXMLElement $xml): bool
    {
        $this->xml = $xml;

        $xmlApi = null;
        foreach ($this->xml->apis->api as $it) {
            if ((string) $it['name'] === $this->api) {
                $xmlApi = $it;
                break;
            }
        }

        if ($xmlApi === null) {
            return false;
        }

        $this->createLeaderboard($xmlApi);
        $this->createMatrixModel($xmlApi);
        return true;
    }

    private function createLeaderboard(SimpleXMLElement $xmlApi): void
    {
        $this->leaderboard = new Leaderboard($this->showLbVersion);
        $this->leaderboard->load($xmlApi);
    }

    public function createMatrixModel(SimpleXMLElement $xmlApi): void
    {
        $this->createColumns($xmlApi);

        $this->matrix['sections'] = array();
        $this->addApiSection($xmlApi);

        $this->matrix['last_updated'] = (int) $this->xml['updated'];
    }

    public function getLastUpdatedTime(): int
    {
        return $this->matrix['last_updated'];
    }

    private function createColumns(SimpleXMLElement $xmlApi): void
    {
        $this->matrix['column_groups'] = array();
        $this->matrix['columns'] = array();

        $columnIdx = 0;

        // Add "extension" column.
        $this->matrix['column_groups'][] = array(
            'name' => '',
            'vendor_class' => 'default',
            'columns' => array($columnIdx++)
        );
        $this->matrix['columns'][] = array(
            'name' => 'Extension',
            'type' => 'extension',
            'vendor_class' => 'default'
        );

        // Add "mesa" column.
        $this->matrix['column_groups'][] = array(
            'name' => '',
            'vendor_class' => 'default',
            'columns' => array($columnIdx++)
        );
        $this->matrix['columns'][] = array(
            'name' => 'mesa',
            'type' => 'driver',
            'vendor_class' => 'default'

        );

        // Get all the vendors and all their drivers.
        /** @var array<string, string[]> */
        $vendors = array();
        foreach ($xmlApi->vendors->vendor as $vendor) {
            $vendorName = (string) $vendor['name'];
            if (!array_key_exists($vendorName, $vendors)) {
                $vendors[$vendorName] = array();
            }

            $driverNames = &$vendors[$vendorName];
            foreach ($vendor->drivers->driver as $driver) {
                $driverName = (string) $driver['name'];
                if (!in_array($driverName, $driverNames)) {
                    $driverNames[] = $driverName;
                }
            }
        }
        unset($driverNames);

        foreach ($vendors as $vendorName => $driverNames) {
            // Add separator before each vendor.
            $this->matrix['column_groups'][] = array(
                'name' => '',
                'columns' => array($columnIdx++)
            );
            $this->matrix['columns'][] = array(
                'name' => '',
                'type' => 'separator',
            );

            // Add vendor drivers columns.
            $colgroup = array(
                'name' => $vendorName,
                'vendor_class' => 'default',
                'columns' => array()
            );
            $vendorClass = trim(strtolower($vendorName), '[]');
            foreach ($driverNames as $driverName) {
                $colgroup['columns'][] = $columnIdx++;
                $this->matrix['columns'][] = array(
                    'name' => $driverName,
                    'type' => 'driver',
                    'vendor_class' => $vendorClass
                );
            }

            $this->matrix['column_groups'][] = $colgroup;
        }
    }

    private function addApiSection(SimpleXMLElement $xmlApi): void
    {
        $xmlVersions = array();
        foreach ($xmlApi->versions->version as $xmlVersion) {
            $xmlVersions[] = $xmlVersion;
        }

        if (empty($xmlVersions)) {
            return;
        }

        // Sort the versions descending.
        usort($xmlVersions, function ($a, $b) {
            $diff = (float) $b['version'] - (float) $a['version'];
            return $diff <=> 0.0;
        });

        $api = array(
            'name' => (string) $xmlApi['name'],
            'target' => urlencode(str_replace(' ', '', (string) $xmlApi['name'])),
            'subsections' => array()
        );

        foreach ($xmlVersions as $xmlVersion) {
            $this->addSubsection($api, $xmlVersion, $xmlApi->vendors);
        }

        $this->matrix['sections'][] = $api;
    }

    /** Adds a subsection.
     *
     * @param array<string, mixed> $section The section to add the subsection to.
     * @param SimpleXMLElement $xmlVersion The XML element with the API version.
     * @param SimpleXMLElement $vendors The XML element with the vendors.
     */
    private function addSubsection(array &$section, SimpleXMLElement $xmlVersion, SimpleXMLElement $vendors): void
    {
        $name = (string) $xmlVersion['name'];
        if (!empty((string) $xmlVersion['version'])) {
            $name .= ' ' . $xmlVersion['version'];
        }

        $xmlShaderVersion = $xmlVersion->{'shader-version'};
        if (!empty((string) $xmlShaderVersion['name'])) {
            $name .= ' - ' . $xmlShaderVersion['name'] . ' ' . $xmlShaderVersion['version'];
        }

        $target = $xmlVersion['name'];
        $target .= !empty($xmlVersion['version']) ? $xmlVersion['version'] : '_Extensions';
        $target = urlencode(str_replace(' ', '', $target));

        $subsection = array(
            'name' => $name,
            'target' => $target,
            'scores' => array(),
            'extensions' => array()
        );

        $lbApiVersion = $this->leaderboard->findApiVersion($xmlVersion['name'] . $xmlVersion['version']);
        if ($lbApiVersion !== null) {
            $driverScores = array();
            $driverScores['mesa'] = $lbApiVersion->getDriverScore('mesa')->getScore();
            foreach ($vendors->vendor as $vendor) {
                foreach ($vendor->drivers->driver as $driver) {
                    $driverName = (string) $driver['name'];
                    $driverScores[$driverName] = $lbApiVersion->getDriverScore($driverName)->getScore();
                }
            }

            $subsection['scores'] = $driverScores;

            foreach ($xmlVersion->extensions->extension as $xmlExt) {
                $this->addExtension($subsection, $xmlExt, false, $vendors);
                foreach (ExtensionNode::getSubExtensions($xmlExt) as $xmlSubExt) {
                    $this->addExtension($subsection, $xmlSubExt, true, $vendors);
                }
            }
        }

        $section['subsections'][] = $subsection;
    }

    /**
     * Add an extension (or a subextension).
     *
     * @param array<string, mixed> $subsection The subsection to add the extension to.
     * @param SimpleXMLElement $xmlExt The XML element with the extension (or subextension).
     * @param bool $isSubExt Whether $xmlExt is a subextension or not.
     * @param SimpleXMLElement $vendors The XML element with the vendors.
     */
    private function addExtension(
        array &$subsection,
        SimpleXMLElement $xmlExt,
        bool $isSubExt,
        SimpleXMLElement $vendors
    ): void {
        $extension = array(
            'name_parts' => $this->getExtensionNameParts($xmlExt),
        );

        $extUrlId = str_replace(' ', '_', (string) $xmlExt['name']);
        $extUrlId = preg_replace('/[^A-Za-z0-9_]/', '', $extUrlId);
        $extUrlId = $subsection['target'] . '_Extension_' . $extUrlId;
        $extension['target'] = $extUrlId;
        $extension['is_subext'] = $isSubExt;

        $extTask = array('timestamp' => null);
        if ($xmlExt->mesa['status'] == Constants::STATUS_DONE) {
            $extTask['class'] = 'isDone';
        } elseif ($xmlExt->mesa['status'] == Constants::STATUS_NOT_STARTED) {
            $extTask['class'] = 'isNotStarted';
        } else {
            $extTask['class'] = 'isInProgress';
        }
        if (!empty($xmlExt->mesa->modified)) {
            $extTask['timestamp'] = (int) $xmlExt->mesa->modified->date;
        }
        $extTask['hint'] = isset($xmlExt->mesa['hint']) ? (string) $xmlExt->mesa['hint'] : null;
        $extension['tasks']['mesa'] = $extTask;

        $xmlSupportedDrivers = ExtensionNode::getSupportedDrivers($xmlExt);
        foreach ($vendors->vendor as $vendor) {
            foreach ($vendor->drivers->driver as $driver) {
                $driverName = (string) $driver['name'];

                $extTask = array('timestamp' => null, 'hint' => null);
                $xmlSupportedDriver = $xmlSupportedDrivers[$driverName] ?? null;
                if ($xmlSupportedDriver !== null) {
                    $extTask['class'] = 'isDone';
                    if (!empty($xmlSupportedDriver->modified)) {
                        $extTask['timestamp'] = (int) $xmlSupportedDriver->modified->date;
                    }
                    if (isset($xmlSupportedDriver['hint'])) {
                        $extTask['hint'] = (string) $xmlSupportedDriver['hint'];
                    }
                } else {
                    $extTask['class'] = 'isNotStarted';
                }
                $extension['tasks'][$driverName] = $extTask;
            }
        }

        $subsection['extensions'][] = $extension;
    }

    /**
     * Split the extension name into text and link parts, so that the link
     * (if any) can be rendered around its text.
     *
     * @return list<array{text: string, href: string|null}>
     */
    private function getExtensionNameParts(SimpleXMLElement $xmlExt): array
    {
        $name = (string) $xmlExt['name'];
        $linkText = isset($xmlExt->link) ? (string) $xmlExt->link : '';
        if ($linkText === '') {
            return [['text' => $name, 'href' => null]];
        }

        // Every occurrence of the link text in the name becomes a link.
        $linkHref = $this->sanitizeHref((string) $xmlExt->link['href']);
        if ($linkHref === null) {
            return [['text' => $name, 'href' => null]];
        }
        $parts = [];
        foreach (explode($linkText, $name) as $i => $text) {
            if ($i > 0) {
                $parts[] = ['text' => $linkText, 'href' => $linkHref];
            }
            if ($text !== '') {
                $parts[] = ['text' => $text, 'href' => null];
            }
        }

        return $parts;
    }

    /**
     * Allow only http(s) or relative URLs in extension links.
     */
    private function sanitizeHref(string $href): ?string
    {
        $href = trim($href);
        if ($href === '') {
            return null;
        }
        $scheme = parse_url($href, PHP_URL_SCHEME);
        if ($scheme === false) {
            return null;
        }
        if ($scheme === null) {
            return $href;
        }
        return in_array(strtolower($scheme), ['http', 'https'], true) ? $href : null;
    }

    /**
     * Get the view model consumed by HomeController.
     *
     * @return array<string, mixed>|null Null if there is nothing to show.
     */
    public function getViewModel(): ?array
    {
        if (!array_key_exists('sections', $this->matrix)) {
            return null;
        }

        return [
            'column_groups' => $this->matrix['column_groups'],
            'columns' => $this->matrix['columns'],
            'sections' => $this->matrix['sections'],
            'leaderboard' => $this->getLeaderboardViewModel(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function getLeaderboardViewModel(): array
    {
        $columnNames = [ '#', 'Driver', 'Extensions' ];
        if ($this->showLbVersion) {
            $columnNames[] = 'Version';
        }

        $rows = [];
        $index = 1;
        $rank = 1;
        $prevNumExtsDone = -1;
        foreach ($this->leaderboard->getDriversSortedByExtsDone($this->api) as $driverName => $driverScore) {
            $numExtsDone = $driverScore->getNumExtensionsDone();
            $sameRank = $prevNumExtsDone === $numExtsDone;
            if (!$sameRank) {
                $rank = $index;
            }

            $rows[] = [
                'rank' => $rank,
                'row_class' => match ($rank) {
                    1 => 'lbCol-1st',
                    2 => 'lbCol-2nd',
                    3 => 'lbCol-3rd',
                    default => '',
                },
                'same_rank' => $sameRank,
                'driver' => (string) $driverName,
                'pct_score' => sprintf("%.1f%%", $driverScore->getScore() * 100),
                'num_exts_done' => $numExtsDone,
                'api_version' => $driverScore->getApiVersion() ?? 'N/A',
            ];

            $prevNumExtsDone = $numExtsDone;
            $index++;
        }

        return [
            'num_total_exts' => $this->leaderboard->getNumTotalExts(),
            'show_version' => $this->showLbVersion,
            'column_names' => $columnNames,
            'rows' => $rows,
        ];
    }
}
