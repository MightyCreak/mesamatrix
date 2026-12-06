<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2020 Romain "Creak" Failliot.
 * Copyright (C) 2015 Robin McCorkell <rmccorkell@karoshi.org.uk>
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

use Mesamatrix\Controller\NotSetUpController;
use Mesamatrix\Controller\RssController;
use Mesamatrix\Kernel;
use Mesamatrix\Xml\FeaturesXmlLoader;

/** @var Kernel $kernel */
$kernel = require __DIR__ . '/../src/bootstrap.php';

$featuresXml = new FeaturesXmlLoader($kernel->paths->private($kernel->config->getValue('info', 'xml_file', 'features.xml')));

if ($featuresXml->exists()) {
    // The feed is cached until `mesamatrixctl parse` handles a new commit.
    $cache = $kernel->paths->private('rss.xml');
    $lastCommit = $kernel->paths->private('last_commit_parsed');
    if (is_file($cache) && is_file($lastCommit) && filemtime($cache) >= filemtime($lastCommit)) {
        $rss = file_get_contents($cache);
    } else {
        // Throws if features.xml can't be loaded, so that an empty feed never
        // gets cached.
        $rss = new RssController($kernel->config, $kernel->twig, $featuresXml)->render();
        file_put_contents($cache, $rss);
        $kernel->logger->info('RSS file generated.');
    }

    header('Content-Type: text/xml; charset=UTF-8');
    echo $rss;
} else {
    // features.xml hasn't been generated yet: Mesamatrix isn't set up.
    $kernel->logger->warning('Mesamatrix is not set up yet: "' . $featuresXml->getFilepath() . '" doesn\'t exist.');
    http_response_code(503);
    header('Retry-After: ' . NotSetUpController::RETRY_AFTER);
    header('Content-Type: text/plain; charset=UTF-8');
    echo "Mesamatrix is not set up yet, please come back in a few minutes.\n";
}
