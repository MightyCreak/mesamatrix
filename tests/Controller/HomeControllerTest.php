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

        return new HomeController(
            new Config($root . '/tests/resources/config'),
            new NullLogger(),
            new Paths($root),
            new FeaturesXmlLoader($this->tmpFile),
        );
    }

    public function testRendersPageWithoutDataWhenXmlIsMissing(): void
    {
        unlink($this->tmpFile);
        $controller = $this->createController();

        ob_start();
        $controller->writeHtml();
        $html = (string) ob_get_clean();

        $this->assertStringContainsString('<h1>Last commits</h1>', $html);
        $this->assertStringContainsString('</html>', $html);
    }

    public function testThrowsBeforeAnyOutputWhenXmlIsInvalid(): void
    {
        file_put_contents($this->tmpFile, '<mesa>');
        $controller = $this->createController();

        ob_start();
        try {
            $controller->writeHtml();
            $this->fail('Expected a FeaturesXmlException.');
        } catch (FeaturesXmlException) {
            // Nothing must be sent, so that the error handler can still send an HTTP 500.
            $this->assertSame('', ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }
}
