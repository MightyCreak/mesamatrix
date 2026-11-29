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

namespace Mesamatrix\View;

use Mesamatrix\Paths;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

/**
 * Creates the Twig environment used to render the HTML pages.
 */
final class TwigFactory
{
    /**
     * @param string|false $cacheDir Where to cache the compiled templates, or
     *                               false to disable the cache.
     */
    public static function create(Paths $paths, string|false $cacheDir): Environment
    {
        return new Environment(new FilesystemLoader($paths->path('templates')), [
            // Escape every variable for HTML, unless explicitly marked safe.
            'autoescape' => 'html',
            // Fail on undefined variables instead of silently printing nothing.
            'strict_variables' => true,
            'cache' => $cacheDir,
            // Recompile a template when its source changes.
            'auto_reload' => true,
        ]);
    }
}
