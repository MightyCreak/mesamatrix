<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014 Robin McCorkell <rmccorkell@karoshi.org.uk>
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

use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;
use RuntimeException;

class Config
{
    /** @var array<string, mixed> */
    protected array $cache = array();

    /**
     * @throws RuntimeException If the config directory doesn't exist.
     */
    public function __construct(
        string $configDir,
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {
        if (!file_exists($configDir)) {
            throw new RuntimeException(
                "Could not load the config files: the config directory \"{$configDir}\" doesn't exist."
            );
        }

        $defaultConfigFile = $configDir . '/config.default.php';
        if (!$this->readData($defaultConfigFile)) {
            $this->logger->warning(
                "Could not load the default config file: the file \"{$defaultConfigFile}\" doesn't exist."
            );
        }

        // Read optional overriding config file.
        $this->readData($configDir . '/config.php');
    }

    public function getValue(string $section, string $key, mixed $default = null): mixed
    {
        if (isset($this->cache[$section])) {
            if (isset($this->cache[$section][$key])) {
                return $this->cache[$section][$key];
            }
        }

        if (is_null($default)) {
            $this->logger->error("Unable to find config value for {$section}.{$key}");
        }

        return $default;
    }

    private function readData(string $configFile): bool
    {
        if (file_exists($configFile)) {
            $this->logger->info('Loading configuration file ' . $configFile);

            $config = require($configFile);

            if (isset($config) && is_array($config)) {
                foreach ($config as $section => $sectionConfig) {
                    if (array_key_exists($section, $this->cache)) {
                        $this->cache[$section] =
                          array_merge($this->cache[$section], $sectionConfig);
                    } else {
                        $this->cache[$section] = $sectionConfig;
                    }
                }
                return true;
            }
        }
        return false;
    }
}
