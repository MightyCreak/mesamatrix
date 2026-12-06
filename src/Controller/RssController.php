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
use Mesamatrix\Paths;
use Mesamatrix\Xml\FeaturesXmlLoader;
use Psr\Log\LoggerInterface;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\Request as HttpRequest;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Twig\Environment;

class RssController
{
    /** How far back the feed goes, from the latest commit, in seconds. */
    private const int MAX_AGE = 60 * 60 * 24 * 90;

    private readonly HttpRequest $request;

    public function __construct(
        private readonly Config $config,
        private readonly LoggerInterface $logger,
        private readonly Paths $paths,
        private readonly Environment $twig,
        private readonly FeaturesXmlLoader $featuresXml,
    ) {
        $this->request = HttpRequest::createFromGlobals();
    }

    public function run(): void
    {
        if (!$this->featuresXml->exists()) {
            // features.xml hasn't been generated yet: Mesamatrix isn't set up.
            $this->logger->warning(
                'Mesamatrix is not set up yet: "' . $this->featuresXml->getFilepath() . '" doesn\'t exist.'
            );
            $this->send(new HttpResponse(
                "Mesamatrix is not set up yet, please come back in a few minutes.\n",
                HttpResponse::HTTP_SERVICE_UNAVAILABLE,
                [
                    'Content-Type' => 'text/plain; charset=UTF-8',
                    'Retry-After' => (string) NotSetUpController::RETRY_AFTER,
                ]
            ));
            return;
        }

        $featuresXmlFilepath = $this->featuresXml->getFilepath();
        $rssFilepath = $this->paths->private('rss.xml');

        $mustGenerateRss = $this->rssGenerationNeeded($featuresXmlFilepath, $rssFilepath);

        $rssContents = null;
        if ($mustGenerateRss) {
            // Generate RSS (throws if the features XML can't be loaded, so
            // that an empty feed never gets cached).
            $rssContents = $this->generateRss($this->featuresXml->load());

            // Write to file.
            $h = fopen($rssFilepath, "w");
            if ($h !== false) {
                fwrite($h, $rssContents);
                fclose($h);
            }

            $this->logger->info('RSS file generated.');
        } else {
            // Read from file.
            $rssContents = file_get_contents($rssFilepath);
        }

        $this->send(new HttpResponse(
            $rssContents,
            HttpResponse::HTTP_OK,
            ['Content-Type' => 'text/xml']
        ));
    }

    private function send(HttpResponse $response): void
    {
        $response->prepare($this->request);
        $response->send();
    }

    private function rssGenerationNeeded(string $featuresXmlFilepath, string $rssFilepath): bool
    {
        if (file_exists($featuresXmlFilepath) && file_exists($rssFilepath)) {
            $lastCommitFilepath = $this->paths->private('last_commit_parsed');
            if (file_exists($lastCommitFilepath)) {
                // Generate RSS if file is older than last_commit_parsed modification time.
                return filemtime($rssFilepath) < filemtime($lastCommitFilepath);
            }
        }

        return true;
    }

    private function generateRss(SimpleXMLElement $xml): string
    {
        return $this->twig->render('rss.xml.twig', $this->getRssContext($xml));
    }

    /**
     * @return array<string, mixed>
     */
    private function getRssContext(SimpleXMLElement $xml): array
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
