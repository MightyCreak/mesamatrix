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

namespace Mesamatrix\Git;

use RuntimeException;

/**
 * Creates git processes that run in the Mesa git directory.
 */
final readonly class ProcessFactory
{
    public function __construct(private string $gitDir)
    {
    }

    public function getGitDir(): string
    {
        return $this->gitDir;
    }

    /**
     * Create a git process running in the Mesa git directory.
     *
     * @param string[] $arguments The git arguments.
     * @throws RuntimeException If the git directory can't be created.
     */
    public function create(array $arguments): Process
    {
        if (!is_dir($this->gitDir) && !mkdir($this->gitDir, 0777, true)) {
            throw new RuntimeException('Couldn\'t create directory `' . $this->gitDir . '`.');
        }

        return new Process($this->gitDir, $arguments);
    }
}
