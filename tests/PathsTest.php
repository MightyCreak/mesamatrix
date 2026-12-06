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

namespace Mesamatrix\Tests;

use Mesamatrix\Paths;
use PHPUnit\Framework\TestCase;

final class PathsTest extends TestCase
{
    private const string SEP = DIRECTORY_SEPARATOR;

    public function testRootIsReturnedAsIs(): void
    {
        $paths = new Paths('/srv/mesamatrix', 'data');

        $this->assertSame('/srv/mesamatrix', $paths->root());
    }

    public function testPathIsRelativeToRoot(): void
    {
        $paths = new Paths('/srv/mesamatrix', 'data');

        $this->assertSame('/srv/mesamatrix' . self::SEP . 'public/features.xml', $paths->path('public/features.xml'));
    }

    public function testPrivateDirIsRelativeToRoot(): void
    {
        $paths = new Paths('/srv/mesamatrix', 'data');

        $this->assertSame('/srv/mesamatrix' . self::SEP . 'data', $paths->private());
        $this->assertSame('/srv/mesamatrix' . self::SEP . 'data' . self::SEP . 'rss.xml', $paths->private('rss.xml'));
    }

    public function testAssetsDirIsRelativeToRoot(): void
    {
        $paths = new Paths('/srv/mesamatrix', 'data');

        $this->assertSame('/srv/mesamatrix' . self::SEP . 'assets', $paths->assets());
        $this->assertSame('/srv/mesamatrix' . self::SEP . 'assets' . self::SEP . 'css', $paths->assets('css'));
    }

    public function testSiteDirIsRelativeToRoot(): void
    {
        $paths = new Paths('/srv/mesamatrix', 'data');

        $this->assertSame('/srv/mesamatrix' . self::SEP . 'site', $paths->site());
        $this->assertSame('/srv/mesamatrix' . self::SEP . 'site' . self::SEP . 'rss.xml', $paths->site('rss.xml'));
    }

    public function testGitDirIsInPrivateDir(): void
    {
        $paths = new Paths('/srv/mesamatrix', 'data');

        $this->assertSame('/srv/mesamatrix' . self::SEP . 'data' . self::SEP . 'mesa.git', $paths->gitDir('mesa.git'));
    }

    public function testPrivateDirDefaultsToPrivate(): void
    {
        $paths = new Paths('/srv/mesamatrix');

        $this->assertSame('/srv/mesamatrix' . self::SEP . 'private', $paths->private());
    }
}
