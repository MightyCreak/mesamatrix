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

namespace Mesamatrix;

/**
 * Resolves the filesystem paths used by Mesamatrix.
 */
final readonly class Paths
{
    /**
     * @param string $root Absolute path to the root of the installation.
     * @param string $privateDir Private directory, relative to the root.
     */
    public function __construct(
        private string $root,
        private string $privateDir = 'private',
    ) {
    }

    public function root(): string
    {
        return $this->root;
    }

    /**
     * Get an absolute path from a path relative to the root.
     */
    public function path(string $relativePath): string
    {
        return self::join($this->root, $relativePath);
    }

    /**
     * Get the private directory, or a path inside it.
     */
    public function private(string $relativePath = ''): string
    {
        return self::join($this->path($this->privateDir), $relativePath);
    }

    /**
     * Get the directory of the static assets (CSS, JavaScript and images), or a
     * path inside it.
     */
    public function assets(string $relativePath = ''): string
    {
        return self::join($this->path('assets'), $relativePath);
    }

    /**
     * Get the directory where the website is generated (the web root), or a
     * path inside it.
     */
    public function site(string $relativePath = ''): string
    {
        return self::join($this->path('site'), $relativePath);
    }

    /**
     * Get the Mesa git directory.
     *
     * @param string $mesaDir The git directory name, relative to the private directory.
     */
    public function gitDir(string $mesaDir): string
    {
        return $this->private($mesaDir);
    }

    private static function join(string $base, string $relativePath): string
    {
        if ($relativePath === '') {
            return $base;
        }

        return $base . DIRECTORY_SEPARATOR . $relativePath;
    }
}
