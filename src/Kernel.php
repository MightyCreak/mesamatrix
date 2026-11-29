<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2021 Romain "Creak" Failliot.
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

use Monolog\Level;
use Monolog\Logger;
use Monolog\ErrorHandler;
use Monolog\Handler\ErrorLogHandler;
use Monolog\Handler\StreamHandler;
use Mesamatrix\View\TwigFactory;
use RuntimeException;
use Twig\Environment;

/**
 * Application services, created once at startup.
 *
 * Only the entry points (`mesamatrixctl`, `public/*.php`) should use this
 * class: they pass its services to the objects they create. Classes must not
 * reach for the kernel themselves.
 */
final readonly class Kernel
{
    private function __construct(
        public Config $config,
        public Logger $logger,
        public Paths $paths,
        public Environment $twig,
    ) {
    }

    /**
     * @param string $rootDir Absolute path to the root of the installation.
     * @param string $channel Logger channel name (e.g. 'web' or 'cli').
     */
    public static function boot(string $rootDir, string $channel = 'logger'): self
    {
        date_default_timezone_set('UTC');

        $logger = new Logger($channel);
        $logger->pushHandler(new ErrorLogHandler(
            ErrorLogHandler::OPERATING_SYSTEM,
            Level::Notice
        ));
        ErrorHandler::register($logger);

        $config = new Config($rootDir . DIRECTORY_SEPARATOR . 'config', $logger);
        $paths = new Paths($rootDir, $config->getValue('info', 'private_dir', 'private'));

        // attempt to create the private dir
        $privateDir = $paths->private();
        if (!is_dir($privateDir)) {
            mkdir($privateDir);
        }

        // register the log file
        $logLevel = $config->getValue('info', 'log_level', Level::Warning);
        $logPath = $paths->private('mesamatrix.log');
        if (!file_exists($logPath) && is_dir($privateDir)) {
            touch($logPath);
        }
        if (is_writable($logPath)) {
            $logger->popHandler();
            $logger->pushHandler(new StreamHandler($logPath, $logLevel));
        } else {
            $logger->error('Error log ' . $logPath . ' is not writable!');
        }

        if ($logLevel < Level::Info) {
            ini_set('display_errors', '1');
            error_reporting(E_ALL);
        }

        // Check extensions dependencies
        if (!extension_loaded('xml')) {
            $logger->error('Could not find XML extension');
            throw new RuntimeException('Could not find XML extension');
        }

        $logger->debug('Base initialization complete');

        $logger->debug('Log level: ' . Logger::toMonologLevel($logLevel)->getName());
        $logger->debug('PHP error_reporting: 0x' . dechex((int) ini_get('error_reporting')));
        $logger->debug('PHP display_errors: ' . ini_get('display_errors'));

        $twig = TwigFactory::create($paths, $paths->private('cache/twig'));

        return new self($config, $logger, $paths, $twig);
    }
}
