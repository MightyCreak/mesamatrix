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

namespace Mesamatrix\Tests\Xml;

use Mesamatrix\Xml\FeaturesXmlException;
use Mesamatrix\Xml\FeaturesXmlLoader;
use PHPUnit\Framework\TestCase;

final class FeaturesXmlLoaderTest extends TestCase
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

    public function testMissingFileDoesNotExist(): void
    {
        unlink($this->tmpFile);
        $loader = new FeaturesXmlLoader($this->tmpFile);

        $this->assertFalse($loader->exists());
    }

    public function testLoadingMissingFileThrows(): void
    {
        unlink($this->tmpFile);
        $loader = new FeaturesXmlLoader($this->tmpFile);

        $this->expectException(FeaturesXmlException::class);
        $this->expectExceptionMessage("doesn't exist");

        $loader->load();
    }

    public function testLoadingInvalidXmlThrowsWithLibxmlReason(): void
    {
        file_put_contents($this->tmpFile, '<mesa><apis></mesa>');
        $loader = new FeaturesXmlLoader($this->tmpFile);

        $this->expectException(FeaturesXmlException::class);
        $this->expectExceptionMessageMatches('/Can\'t read .*\(line 1\)/');

        $loader->load();
    }

    public function testLoadingInvalidXmlRestoresLibxmlErrorMode(): void
    {
        file_put_contents($this->tmpFile, 'not xml');
        $loader = new FeaturesXmlLoader($this->tmpFile);
        $previous = libxml_use_internal_errors(false);

        try {
            $loader->load();
            $this->fail('Expected a FeaturesXmlException.');
        } catch (FeaturesXmlException) {
            $this->assertFalse(libxml_use_internal_errors($previous));
            $this->assertSame([], libxml_get_errors());
        }
    }

    public function testLoadsValidXml(): void
    {
        file_put_contents($this->tmpFile, '<mesa updated="42"><apis/></mesa>');
        $loader = new FeaturesXmlLoader($this->tmpFile);

        $xml = $loader->load();

        $this->assertSame('42', (string) $xml['updated']);
    }
}
