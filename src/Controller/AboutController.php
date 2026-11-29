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

namespace Mesamatrix\Controller;

use Mesamatrix\Config;
use Mesamatrix\Paths;
use Psr\Log\LoggerInterface;
use Twig\Environment;

class AboutController extends BaseController
{
    public function __construct(Config $config, LoggerInterface $logger, Paths $paths, Environment $twig)
    {
        parent::__construct($config, $logger, $paths, $twig);

        $this->setPage('About');
    }

    protected function getTemplate(): string
    {
        return 'about.html.twig';
    }

    protected function getContext(): array
    {
        // Each author is either "$name" or "$name => $website".
        $authors = [];
        foreach ($this->config->getValue("info", "authors") as $k => $v) {
            $authors[] = is_string($k)
                ? ['name' => $k, 'url' => $v]
                : ['name' => $v, 'url' => null];
        }

        return [
            'mesa_web' => $this->config->getValue('git', 'mesa_web'),
            'mesa_branch' => $this->config->getValue('git', 'branch'),
            'authors' => $authors,
        ];
    }
}
