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

namespace Mesamatrix\Console\Command;

use Mesamatrix\Build\StaticSiteBuilder;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Build extends Command
{
    public function __construct(
        private readonly StaticSiteBuilder $builder,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('build')
             ->setDescription('Generate the website (HTML pages, RSS feed and assets) in site/')
             ->setHelp(
                 'The <info>parse</info> command already runs it. Run it after changing the '
                 . 'configuration or the templates.'
             );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->builder->build();

        return Command::SUCCESS;
    }
}
