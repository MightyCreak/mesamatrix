<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014 Robin McCorkell <rmccorkell@karoshi.org.uk>
 * Copyright (C) 2014-2016 Romain "Creak" Failliot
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

namespace Mesamatrix\Git;

/**
 * A git process running in the given git directory.
 *
 * Use ProcessFactory to create instances.
 */
class Process extends \Symfony\Component\Process\Process
{
    /**
     * @param string $gitDir The git directory, used as working directory.
     * @param string[] $arguments The list of git arguments.
     */
    public function __construct(string $gitDir, array $arguments = array())
    {
        parent::__construct(array_merge([ 'git' ], $arguments), $gitDir);
    }
}
