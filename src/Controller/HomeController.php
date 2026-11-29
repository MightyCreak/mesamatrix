<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014-2021 Romain "Creak" Failliot.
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

        $this->addCssScript('css/jquery.tipsy.css');

        $this->addJsScript('js/jquery.tipsy.min.js');
    }

    protected function getTemplate(): string
    {
        return 'home.html.twig';
    }

    protected function getContext(): array
    {
        $context = [
            'mesa_web' => $this->config->getValue('git', 'mesa_web'),
            'mesa_branch' => $this->config->getValue('git', 'branch'),
            'commits' => [],
            'apis' => [],
        ];

        if (!$this->featuresXml->exists()) {
            // Not generated yet (e.g. `parse` never ran): render the page without data.
            $this->logger->critical("The file doesn't exist: \"{$this->featuresXml->getFilepath()}\"");
            return $context;
        }

        $xml = $this->featuresXml->load();

        $context['commits'] = $this->createCommitsModel($xml);

        foreach (self::APIS as [$apiName, $showLbVersion]) {
            $apiController = new ApiSubController($apiName, $showLbVersion);
            $apiController->prepare($xml);
            $api = $apiController->getViewModel();
            if ($api !== null) {
                $context['apis'][] = $api;
            }
        }

        return $context;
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
