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

namespace Mesamatrix\Tests\Build;

use Mesamatrix\Build\StaticSiteBuilder;
use Mesamatrix\Config;
use Mesamatrix\Paths;
use Mesamatrix\View\TwigFactory;
use Mesamatrix\Xml\FeaturesXmlException;
use Mesamatrix\Xml\FeaturesXmlLoader;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class StaticSiteBuilderTest extends TestCase
{
    private const array PAGES = ['index.html', 'about.html', 'donate.html', 'bot.html'];

    private string $outputDir;

    protected function setUp(): void
    {
        $this->outputDir = sys_get_temp_dir() . '/mesamatrix-build-' . uniqid();
        mkdir($this->outputDir);
    }

    protected function tearDown(): void
    {
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->outputDir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->outputDir);
    }

    private function createBuilder(string $featuresXmlFilepath): StaticSiteBuilder
    {
        $root = dirname(__DIR__, 2);
        // Private files come from the test resources (e.g. contributors.json).
        $paths = new Paths($root, 'tests/resources/private');

        return new StaticSiteBuilder(
            new Config($root . '/config'),
            new NullLogger(),
            $paths,
            TwigFactory::create($paths, false),
            new FeaturesXmlLoader($featuresXmlFilepath),
            dirname(__DIR__) . '/resources/assets',
            $this->outputDir,
        );
    }

    private static function featuresXml(): string
    {
        return dirname(__DIR__) . '/resources/features/hostile.xml';
    }

    private function heading(string $filename): ?string
    {
        $html = file_get_contents($this->outputDir . '/' . $filename);
        $this->assertIsString($html);

        return \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR)->querySelector('main h1')?->textContent;
    }

    /**
     * @return list<string> The paths of the generated files, relative to the
     *                      output directory.
     */
    private function files(): array
    {
        $files = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->outputDir, \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            /** @var \SplFileInfo $file */
            $files[] = substr($file->getPathname(), strlen($this->outputDir) + 1);
        }
        sort($files);

        return $files;
    }

    public function testBuildsThePagesAndTheFeed(): void
    {
        $this->createBuilder(self::featuresXml())->build();

        $this->assertSame(
            ['about.html', 'bot.html', 'css/style.css', 'donate.html', 'index.html', 'rss.xml'],
            $this->files(),
        );
        $this->assertSame('About Mesamatrix', $this->heading('about.html'));
        $this->assertFileEquals(
            dirname(__DIR__) . '/resources/assets/css/style.css',
            $this->outputDir . '/css/style.css',
        );

        $rss = simplexml_load_file($this->outputDir . '/rss.xml');
        $this->assertNotFalse($rss);
        $this->assertSame('<script>alert(1)</script> & more', (string) $rss->channel->item[0]->title);
    }

    public function testBuildsTheNotSetUpPageWithoutData(): void
    {
        $this->createBuilder($this->outputDir . '/missing.xml')->build();

        // No feed until there is data.
        $this->assertSame(['about.html', 'bot.html', 'css/style.css', 'donate.html', 'index.html'], $this->files());
        $this->assertSame('Mesamatrix is not set up yet', $this->heading('index.html'));
    }

    public function testRemovesTheFeedWhenTheDataIsGone(): void
    {
        $this->createBuilder(self::featuresXml())->build();
        $this->createBuilder($this->outputDir . '/missing.xml')->build();

        $this->assertSame(['about.html', 'bot.html', 'css/style.css', 'donate.html', 'index.html'], $this->files());
        $this->assertSame('Mesamatrix is not set up yet', $this->heading('index.html'));
    }

    public function testRemovesTheFilesThatAreNotPartOfTheWebsite(): void
    {
        mkdir($this->outputDir . '/js/old', 0755, true);
        file_put_contents($this->outputDir . '/js/old/script.js', 'outdated');
        file_put_contents($this->outputDir . '/index.php', 'outdated');

        $this->createBuilder(self::featuresXml())->build();

        $this->assertSame(
            ['about.html', 'bot.html', 'css/style.css', 'donate.html', 'index.html', 'rss.xml'],
            $this->files(),
        );
        $this->assertDirectoryDoesNotExist($this->outputDir . '/js');
    }

    public function testOnlyRewritesTheFilesThatChanged(): void
    {
        $builder = $this->createBuilder(self::featuresXml());
        $builder->build();

        $oldTime = time() - 3600;
        foreach ([...self::PAGES, 'css/style.css'] as $page) {
            touch($this->outputDir . '/' . $page, $oldTime);
        }
        file_put_contents($this->outputDir . '/about.html', 'outdated');
        touch($this->outputDir . '/about.html', $oldTime);
        clearstatcache();

        $builder->build();
        clearstatcache();

        $this->assertSame('About Mesamatrix', $this->heading('about.html'));
        $this->assertGreaterThan($oldTime, filemtime($this->outputDir . '/about.html'));
        $this->assertSame($oldTime, filemtime($this->outputDir . '/index.html'));
        $this->assertSame($oldTime, filemtime($this->outputDir . '/donate.html'));
        $this->assertSame($oldTime, filemtime($this->outputDir . '/css/style.css'));
    }

    public function testKeepsThePreviousWebsiteWhenTheXmlIsInvalid(): void
    {
        $this->createBuilder(self::featuresXml())->build();
        $files = $this->files();
        $index = file_get_contents($this->outputDir . '/index.html');

        $invalidXml = $this->outputDir . '/invalid.xml';
        file_put_contents($invalidXml, '<mesa>');
        try {
            $this->createBuilder($invalidXml)->build();
            $this->fail('The build should fail with an invalid features.xml.');
        } catch (FeaturesXmlException) {
        }
        unlink($invalidXml);

        $this->assertSame($files, $this->files());
        $this->assertSame($index, file_get_contents($this->outputDir . '/index.html'));
    }
}
