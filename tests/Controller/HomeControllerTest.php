<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2026 Romain "Creak" Failliot.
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

namespace Mesamatrix\Tests\Controller;

use Mesamatrix\Config;
use Mesamatrix\Controller\HomeController;
use Mesamatrix\Paths;
use Mesamatrix\View\TwigFactory;
use Mesamatrix\Xml\FeaturesXmlException;
use Mesamatrix\Xml\FeaturesXmlLoader;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class HomeControllerTest extends TestCase
{
    private string $tmpFile;

    protected function setUp(): void
    {
        $this->tmpFile = tempnam(sys_get_temp_dir(), 'mesamatrix-features-');
    }

    protected function tearDown(): void
    {
        if (file_exists($this->tmpFile)) {
            unlink($this->tmpFile);
        }
    }

    private function createController(): HomeController
    {
        $root = dirname(__DIR__, 2);

        $paths = new Paths($root);

        return new HomeController(
            new Config($root . '/tests/resources/config'),
            new NullLogger(),
            $paths,
            TwigFactory::create($paths, false),
            new FeaturesXmlLoader($this->tmpFile),
        );
    }

    public function testThrowsWhenXmlIsMissing(): void
    {
        unlink($this->tmpFile);
        $controller = $this->createController();

        // public/index.php shows the NotSetUpController page in this case.
        $this->expectException(FeaturesXmlException::class);

        $controller->render();
    }

    public function testThrowsWhenXmlIsInvalid(): void
    {
        file_put_contents($this->tmpFile, '<mesa>');
        $controller = $this->createController();

        // render() returns the page instead of printing it, so nothing is sent
        // before the exception and the error handler can still send an HTTP 500.
        $this->expectException(FeaturesXmlException::class);

        $controller->render();
    }

    private function renderHostileFixture(): string
    {
        copy(dirname(__DIR__) . '/resources/features/hostile.xml', $this->tmpFile);

        return $this->createController()->render();
    }

    /**
     * Extract one of the inline JSON constants from the home page.
     *
     * @return array<mixed>
     */
    private function extractJson(string $html, string $name): array
    {
        $this->assertSame(1, preg_match('/const ' . $name . ' = (.+);\r?\n/', $html, $m));
        $decoded = json_decode($m[1], true, 512, JSON_THROW_ON_ERROR);
        $this->assertIsArray($decoded);

        return $decoded;
    }

    /**
     * @param array<mixed> $apiData
     * @return array<string, mixed>
     */
    private function findHostileExtension(array $apiData): array
    {
        foreach ($apiData['opengl']['groups'] as $group) {
            foreach ($group['extensions'] as $ext) {
                if (str_contains($ext['name'], 'GL_ARB_foo')) {
                    return $ext;
                }
            }
        }
        $this->fail('Hostile extension not found in API_DATA.');
    }

    public function testRenderingTwiceGivesTheSamePage(): void
    {
        copy(dirname(__DIR__) . '/resources/features/hostile.xml', $this->tmpFile);
        $controller = $this->createController();

        $this->assertSame($controller->render(), $controller->render());
    }

    public function testEscapesCommitSubject(): void
    {
        $html = $this->renderHostileFixture();

        $commits = $this->extractJson($html, 'COMMITS');
        $this->assertCount(1, $commits);
        $this->assertSame('<script>alert(1)</script> & more', $commits[0]['subject']);
        // JSON_HEX_TAG must prevent the subject from closing the script block.
        $this->assertStringNotContainsString('<script>alert(1)', $html);
    }

    public function testEscapesExtensionNameAndKeepsItsLink(): void
    {
        $html = $this->renderHostileFixture();
        $ext = $this->findHostileExtension($this->extractJson($html, 'API_DATA'));

        // The markup in the name stays text, never HTML in the page.
        $this->assertStringContainsString('<b>bold</b>', $ext['name']);
        $this->assertStringNotContainsString('<b>bold</b>', $html);

        // Both occurrences of the link text become links, with the href intact.
        $links = array_values(array_filter($ext['nameParts'], fn (array $p): bool => $p['href'] !== null));
        $this->assertCount(2, $links);
        foreach ($links as $link) {
            $this->assertSame('GL_ARB_foo', $link['text']);
            $this->assertSame('https://example.org/?a=1&b="2"', $link['href']);
        }
        $this->assertSame($ext['name'], implode('', array_column($ext['nameParts'], 'text')));
    }

    public function testRejectsJavascriptLinksInExtensions(): void
    {
        $xml = (string) file_get_contents(dirname(__DIR__) . '/resources/features/hostile.xml');
        $xml = str_replace(
            'https://example.org/?a=1&amp;b=&quot;2&quot;',
            'javascript:alert(1)',
            $xml
        );
        file_put_contents($this->tmpFile, $xml);

        $html = $this->createController()->render();
        $ext = $this->findHostileExtension($this->extractJson($html, 'API_DATA'));
        foreach ($ext['nameParts'] as $part) {
            $this->assertNull($part['href']);
        }
    }

    public function testEscapesHintsInTitleAttributes(): void
    {
        $html = $this->renderHostileFixture();
        $ext = $this->findHostileExtension($this->extractJson($html, 'API_DATA'));

        $this->assertSame('mesa "hint" <i>', $ext['hints']['mesa']);
        $this->assertSame('" onmouseover="alert(1)', $ext['hints']['radeonsi']);
        // Hint markup is JSON-escaped and no attribute injection appears in the page.
        $doc = \Dom\HTMLDocument::createFromString($html, LIBXML_NOERROR);
        $this->assertNull($doc->querySelector('[onmouseover]'));
        $this->assertStringNotContainsString('" onmouseover="alert(1)', $html);
    }
}
