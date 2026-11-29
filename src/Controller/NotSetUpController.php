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

namespace Mesamatrix\Controller;

use Mesamatrix\Config;
use Mesamatrix\Paths;
use Psr\Log\LoggerInterface;
use Twig\Environment;

/**
 * Page shown instead of the home page while Mesamatrix isn't set up yet,
 * i.e. while features.xml hasn't been generated.
 */
class NotSetUpController extends BaseController
{
    /**
     * How long clients should wait before retrying, in seconds (for the
     * `Retry-After` header): setting up takes a few minutes.
     */
    public const int RETRY_AFTER = 600;

    public function __construct(Config $config, LoggerInterface $logger, Paths $paths, Environment $twig)
    {
        parent::__construct($config, $logger, $paths, $twig);

        $this->setPage('Home');
    }

    protected function getTemplate(): string
    {
        return 'not-set-up.html.twig';
    }
}
