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

namespace Mesamatrix\Build;

use Mesamatrix\Config;
use Mesamatrix\Controller\AboutController;
use Mesamatrix\Controller\BotController;
use Mesamatrix\Controller\DonateController;
use Mesamatrix\Controller\HomeController;
use Mesamatrix\Controller\NotSetUpController;
use Mesamatrix\Controller\RssController;
use Mesamatrix\Paths;
use Mesamatrix\Xml\FeaturesXmlLoader;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Twig\Environment;

/**
 * Generates the website as static files (HTML pages and RSS feed), so that
 * the web server doesn't have to run PHP on every visit.
 */
final readonly class StaticSiteBuilder
{
    /**
     * @param string $outputDir Where to write the files (the web root).
     */
    public function __construct(
        private Config $config,
        private LoggerInterface $logger,
        private Paths $paths,
        private Environment $twig,
        private FeaturesXmlLoader $featuresXml,
        private string $outputDir,
    ) {
    }

    /**
     * Render all the files, then write the ones that changed.
     *
     * Everything is rendered before anything is written, so that a failure
     * (e.g. an invalid features.xml) leaves the previous website untouched.
     *
     * @throws RuntimeException If a file can't be written or removed.
     */
    public function build(): void
    {
        foreach ($this->render() as $filename => $contents) {
            if ($contents === null) {
                $this->remove($filename);
            } else {
                $this->write($filename, $contents);
            }
        }
    }

    /**
     * @return array<string, ?string> The contents of each file, by filename
     *                                (null for a file that mustn't exist).
     */
    private function render(): array
    {
        $files = [];

        if ($this->featuresXml->exists()) {
            $home = new HomeController($this->config, $this->logger, $this->paths, $this->twig, $this->featuresXml);
            $files['index.html'] = $home->render();
            $files['rss.xml'] = new RssController($this->config, $this->twig, $this->featuresXml)->render();
        } else {
            // features.xml hasn't been generated yet: Mesamatrix isn't set up.
            // There is no feed until then (not even an outdated one).
            $this->logger->warning(
                'Mesamatrix is not set up yet: "' . $this->featuresXml->getFilepath() . '" doesn\'t exist.'
            );
            $notSetUp = new NotSetUpController($this->config, $this->logger, $this->paths, $this->twig);
            $files['index.html'] = $notSetUp->render();
            $files['rss.xml'] = null;
        }

        $files['about.html'] = new AboutController($this->config, $this->logger, $this->paths, $this->twig)->render();
        $files['donate.html'] = new DonateController($this->config, $this->logger, $this->paths, $this->twig)->render();
        $files['bot.html'] = new BotController($this->config, $this->logger, $this->paths, $this->twig)->render();

        return $files;
    }

    /**
     * Write a file, unless it already has these contents (so that its
     * modification date, used for HTTP caching, only changes with it).
     *
     * The file is replaced atomically: visitors never get a partial file.
     */
    private function write(string $filename, string $contents): void
    {
        $filepath = $this->outputDir . DIRECTORY_SEPARATOR . $filename;

        if (is_file($filepath) && file_get_contents($filepath) === $contents) {
            $this->logger->debug("Unchanged: \"{$filepath}\".");
            return;
        }

        $tmpFilepath = $filepath . '.tmp';
        if (file_put_contents($tmpFilepath, $contents) === false) {
            throw new RuntimeException("Can't write \"{$tmpFilepath}\".");
        }
        // Readable by the web server, whoever runs the build.
        chmod($tmpFilepath, 0644);
        if (!rename($tmpFilepath, $filepath)) {
            unlink($tmpFilepath);
            throw new RuntimeException("Can't write \"{$filepath}\".");
        }

        $this->logger->info("Generated \"{$filepath}\".");
    }

    private function remove(string $filename): void
    {
        $filepath = $this->outputDir . DIRECTORY_SEPARATOR . $filename;

        if (!file_exists($filepath)) {
            return;
        }

        if (!unlink($filepath)) {
            throw new RuntimeException("Can't remove \"{$filepath}\".");
        }

        $this->logger->info("Removed \"{$filepath}\".");
    }
}
