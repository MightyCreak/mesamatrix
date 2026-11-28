<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014-2016 Romain "Creak" Failliot.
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

namespace Mesamatrix\Console\Command;

use Mesamatrix\Config;
use Mesamatrix\Git\ProcessFactory;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\ProcessHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class Setup extends Command
{
    public function __construct(
        private readonly Config $config,
        private readonly ProcessFactory $git,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('setup')
             ->setDescription('Initialize Mesamatrix');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $dateLastYear = date("Y-m-d", time() - 31536000);
        $branch = $this->config->getValue("git", "branch");
        $git = $this->git->create(array(
            'clone',
            '--bare',
            "--shallow-since={$dateLastYear}",
            "--branch={$branch}",
            $this->config->getValue('git', 'mesa_url'),
            $this->git->getGitDir(),
        ));
        $git->setTimeout(null);
        $processHelper = $this->getHelper('process');
        if ($processHelper instanceof ProcessHelper) {
            $processHelper->mustRun($output, $git);
        }

        return Command::SUCCESS;
    }
}
