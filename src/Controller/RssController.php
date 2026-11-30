<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2026 Romain "Creak" Failliot.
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
use Mesamatrix\Xml\FeaturesXmlLoader;
use SimpleXMLElement;
use Twig\Environment;

/**
 * RSS feed of the latest commits of Mesa's features file.
 */
class RssController
{
    /** How far back the feed goes, from the latest commit, in seconds. */
    private const int MAX_AGE = 60 * 60 * 24 * 90;

    public function __construct(
        private readonly Config $config,
        private readonly Environment $twig,
        private readonly FeaturesXmlLoader $featuresXml,
    ) {
    }

    /**
     * Render the RSS feed.
     *
     * @throws \Mesamatrix\Xml\FeaturesXmlException If features.xml doesn't exist or isn't valid.
     */
    public function render(): string
    {
        return $this->twig->render('rss.xml.twig', $this->getContext($this->featuresXml->load()));
    }

    /**
     * @return array<string, mixed>
     */
    private function getContext(SimpleXMLElement $xml): array
    {
        // Without the trailing slash, like when the URLs were built from the
        // HTTP request (e.g. "https://mesamatrix.net?commit=...").
        $baseUrl = rtrim((string) $this->config->getValue('info', 'site_url', ''), '/');

        $latestTime = 0;
        foreach ($xml->commits->commit as $commit) {
            $latestTime = max($latestTime, (int) $commit['timestamp']);
        }
        $minTime = $latestTime - self::MAX_AGE;

        $items = [];
        foreach ($xml->commits->commit as $commit) {
            $timestamp = (int) $commit['timestamp'];
            if ($timestamp < $minTime) {
                continue;
            }

            $items[] = [
                'title' => (string) $commit['subject'],
                'link' => $baseUrl . '?commit=' . $commit['hash'],
                'description' => (string) $commit,
                'timestamp' => $timestamp,
            ];
        }

        return [
            'title' => $this->config->getValue('info', 'title'),
            'description' => $this->config->getValue('info', 'description'),
            'link' => $baseUrl,
            'items' => $items,
        ];
    }
}
