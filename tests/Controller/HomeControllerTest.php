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

    public function testRendersPageWithoutDataWhenXmlIsMissing(): void
    {
        unlink($this->tmpFile);
        $controller = $this->createController();

        $html = $controller->render();

        $this->assertStringContainsString('<h1>Last commits</h1>', $html);
        $this->assertStringContainsString('</html>', $html);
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

    private function renderHostileFixture(): \Dom\HTMLDocument
    {
        copy(dirname(__DIR__) . '/resources/features/hostile.xml', $this->tmpFile);

        return \Dom\HTMLDocument::createFromString($this->createController()->render(), LIBXML_NOERROR);
    }

    public function testRenderingTwiceGivesTheSamePage(): void
    {
        copy(dirname(__DIR__) . '/resources/features/hostile.xml', $this->tmpFile);
        $controller = $this->createController();

        $this->assertSame($controller->render(), $controller->render());
    }

    public function testEscapesCommitSubject(): void
    {
        $doc = $this->renderHostileFixture();

        $link = $doc->querySelector('table.commits tbody a');
        $this->assertNotNull($link);
        $this->assertSame('<script>alert(1)</script> & more', $link->textContent);
        $this->assertNull($doc->querySelector('main script'));
    }

    public function testEscapesExtensionNameAndKeepsItsLink(): void
    {
        $doc = $this->renderHostileFixture();

        $cell = $doc->querySelector('tr.extension td[id]');
        $this->assertNotNull($cell);
        // The markup in the name is shown as text, not interpreted.
        $this->assertNull($cell->querySelector('b'));
        $this->assertStringContainsString('<b>bold</b>', $cell->textContent);

        // Both occurrences of the link text become links, with the href intact.
        $links = $cell->querySelectorAll('a:not(.permalink)');
        $this->assertCount(2, $links);
        foreach ($links as $link) {
            $this->assertSame('GL_ARB_foo', $link->textContent);
            $this->assertSame('https://example.org/?a=1&b="2"', $link->getAttribute('href'));
        }
    }

    public function testEscapesHintsInTitleAttributes(): void
    {
        $doc = $this->renderHostileFixture();

        $tasks = $doc->querySelectorAll('tr.extension td.task');
        $this->assertCount(2, $tasks);
        // mesa, then radeonsi.
        $this->assertSame('mesa "hint" <i>', $tasks[0]->getAttribute('title'));
        $this->assertSame('" onmouseover="alert(1)', $tasks[1]->getAttribute('title'));
        $this->assertFalse($tasks[1]->hasAttribute('onmouseover'));
        $this->assertNull($doc->querySelector('[onmouseover]'));
    }
}
