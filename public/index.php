<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014-2017 Romain "Creak" Failliot.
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

use Mesamatrix\Controller\HomeController;
use Mesamatrix\Controller\NotSetUpController;
use Mesamatrix\Kernel;
use Mesamatrix\Xml\FeaturesXmlLoader;

/** @var Kernel $kernel */
$kernel = require __DIR__ . '/../src/bootstrap.php';

$featuresXml = new FeaturesXmlLoader($kernel->paths->private($kernel->config->getValue('info', 'xml_file', 'features.xml')));

if ($featuresXml->exists()) {
    $controller = new HomeController($kernel->config, $kernel->logger, $kernel->paths, $kernel->twig, $featuresXml);
} else {
    // features.xml hasn't been generated yet: Mesamatrix isn't set up.
    $kernel->logger->warning('Mesamatrix is not set up yet: "' . $featuresXml->getFilepath() . '" doesn\'t exist.');
    http_response_code(503);
    header('Retry-After: ' . NotSetUpController::RETRY_AFTER);
    $controller = new NotSetUpController($kernel->config, $kernel->logger, $kernel->paths, $kernel->twig);
}

echo $controller->render();
