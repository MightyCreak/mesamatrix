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

use FilesystemIterator;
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
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;
use Twig\Environment;

/**
 * Generates the website as static files (HTML pages, RSS feed and assets) in
 * its own directory, so that any web server can serve it without running PHP.
 */
final readonly class StaticSiteBuilder
{
    /**
     * @param string $assetsDir The static assets (CSS, JavaScript and images),
     *                          copied as is.
     * @param string $outputDir Where to generate the website (the web root).
     *                          It's managed by the builder: the files it didn't
     *                          generate are removed.
     */
    public function __construct(
        private Config $config,
        private LoggerInterface $logger,
        private Paths $paths,
        private Environment $twig,
        private FeaturesXmlLoader $featuresXml,
        private string $assetsDir,
        private string $outputDir,
    ) {
    }

    /**
     * Render all the files, write the ones that changed, then remove the ones
     * that are no longer part of the website (e.g. an old asset).
     *
     * Everything is rendered before anything is written, so that a failure
     * (e.g. an invalid features.xml) leaves the previous website untouched.
     *
     * @throws RuntimeException If a file can't be read, written or removed.
     */
    public function build(): void
    {
        $files = $this->render();

        foreach ($files as $path => $contents) {
            $this->write($path, $contents);
        }

        $this->removeOtherFiles($files);
    }

    /**
     * @return array<string, string> The contents of each file, by path
     *                               relative to the output directory.
     */
    private function render(): array
    {
        $files = $this->readAssets();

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
        }

        $files['about.html'] = new AboutController($this->config, $this->logger, $this->paths, $this->twig)->render();
        $files['donate.html'] = new DonateController($this->config, $this->logger, $this->paths, $this->twig)->render();
        $files['bot.html'] = new BotController($this->config, $this->logger, $this->paths, $this->twig)->render();

        return $files;
    }

    /**
     * @return array<string, string> The contents of each asset, by path
     *                               relative to the assets directory.
     */
    private function readAssets(): array
    {
        $assets = [];
        foreach ($this->listFiles($this->assetsDir) as $path => $filepath) {
            $contents = file_get_contents($filepath);
            if ($contents === false) {
                throw new RuntimeException("Can't read \"{$filepath}\".");
            }
            $assets[$path] = $contents;
        }

        return $assets;
    }

    /**
     * Write a file, unless it already has these contents (so that its
     * modification date, used for HTTP caching, only changes with it).
     *
     * The file is replaced atomically: visitors never get a partial file.
     */
    private function write(string $path, string $contents): void
    {
        $filepath = $this->outputDir . DIRECTORY_SEPARATOR . $path;

        if (is_file($filepath) && file_get_contents($filepath) === $contents) {
            $this->logger->debug("Unchanged: \"{$filepath}\".");
            return;
        }

        $dir = dirname($filepath);
        if (!is_dir($dir) && !mkdir($dir, 0755, true)) {
            throw new RuntimeException("Can't create the directory \"{$dir}\".");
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

    /**
     * Remove the files of the output directory that aren't part of the
     * website, and the directories left empty.
     *
     * @param array<string, string> $files The files of the website, by path.
     */
    private function removeOtherFiles(array $files): void
    {
        foreach ($this->listFiles($this->outputDir) as $path => $filepath) {
            if (array_key_exists($path, $files)) {
                continue;
            }
            if (!unlink($filepath)) {
                throw new RuntimeException("Can't remove \"{$filepath}\".");
            }
            $this->logger->info("Removed \"{$filepath}\".");
        }

        $dirs = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->outputDir, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($dirs as $dir) {
            /** @var SplFileInfo $dir */
            if ($dir->isDir() && !$dir->isLink() && new FilesystemIterator($dir->getPathname())->valid() === false) {
                rmdir($dir->getPathname());
            }
        }
    }

    /**
     * @return array<string, string> The absolute path of each file in the
     *                               directory (recursively), by path relative
     *                               to it, with "/" as separator.
     */
    private function listFiles(string $dir): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            $path = substr($file->getPathname(), strlen($dir) + 1);
            $files[str_replace(DIRECTORY_SEPARATOR, '/', $path)] = $file->getPathname();
        }
        ksort($files);

        return $files;
    }
}
