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
    /** @var array<int, array{url: string, timestamp: int, subject: string}> */
    private $commits = array();

    /** @var ApiSubController[] */
    private $apiControllers = array();

    public function __construct(
        Config $config,
        LoggerInterface $logger,
        Paths $paths,
        Environment $twig,
        private readonly FeaturesXmlLoader $featuresXml,
    ) {
        parent::__construct($config, $logger, $paths, $twig);

        $this->setPage('Home');
        $this->apiControllers[] = new ApiSubController(Constants::VK_NAME, true);
        $this->apiControllers[] = new ApiSubController(Constants::GL_NAME, true);
        $this->apiControllers[] = new ApiSubController(Constants::GLES_NAME, true);
        $this->apiControllers[] = new ApiSubController(Constants::GL_OR_ES_EXTRA_NAME, false);
        $this->apiControllers[] = new ApiSubController(Constants::RUSTICL_OPENCL_NAME, true);

        $this->addCssScript('css/jquery.tipsy.css');

        $this->addJsScript('js/jquery.tipsy.min.js');
    }

    protected function computeRendering(): void
    {
        if (!$this->featuresXml->exists()) {
            // Not generated yet (e.g. `parse` never ran): render the page without data.
            $this->logger->critical("The file doesn't exist: \"{$this->featuresXml->getFilepath()}\"");
            return;
        }

        $xml = $this->featuresXml->load();

        $this->createCommitsModel($xml);

        foreach ($this->apiControllers as $apiController) {
            $apiController->prepare($xml);
        }
    }

    private function createCommitsModel(SimpleXMLElement $xml): void
    {
        $this->commits = array();

        $numCommits = $this->config->getValue('info', 'commitlog_length', 10);
        $numCommits = min($numCommits, $xml->commits->commit->count());
        for ($i = 0; $i < $numCommits; ++$i) {
            $xmlCommit = $xml->commits->commit[$i];
            $this->commits[] = array(
                'url' => $this->config->getValue('git', 'mesa_commit_url') . $xmlCommit['hash'],
                'timestamp' => (int) $xmlCommit['timestamp'],
                'subject' => (string) $xmlCommit['subject']
            );
        }
    }

    protected function getTemplate(): string
    {
        return 'home.html.twig';
    }

    protected function getContext(): array
    {
        $apis = [];
        foreach ($this->apiControllers as $apiController) {
            $api = $apiController->getViewModel();
            if ($api !== null) {
                $apis[] = $api;
            }
        }

        return [
            'mesa_web' => $this->config->getValue('git', 'mesa_web'),
            'mesa_branch' => $this->config->getValue('git', 'branch'),
            'commits' => $this->commits,
            'apis' => $apis,
        ];
    }
}
