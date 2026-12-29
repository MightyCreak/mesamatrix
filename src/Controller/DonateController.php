<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014-2022 Romain "Creak" Failliot.
 * Copyright (C) 2026 Andrew Gigena.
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

use DateTime;
use JsonException;
use Mesamatrix\Config;
use Mesamatrix\Paths;
use Psr\Log\LoggerInterface;
use Twig\Environment;
use Mesamatrix\Donation\Contributor;
use Mesamatrix\Donation\YearContributors;

class DonateController extends BaseController
{
    public function __construct(Config $config, LoggerInterface $logger, Paths $paths, Environment $twig)
    {
        parent::__construct($config, $logger, $paths, $twig);

        $this->setPage('Donate?');
    }

    /**
     * Load contributors' donations.
     *
     * @return array<string|int, YearContributors> The donations per year, sorted
     *     by year and by donation descending.
     */
    private function loadContributors(): array
    {
        $yearsContributors = [];

        $contribsPath = $this->paths->private('contributors.json');
        if (!file_exists($contribsPath)) {
            return $yearsContributors;
        }

        $contribsContents = file_get_contents($contribsPath);
        if ($contribsContents !== false) {
            try {
                $contribs = json_decode($contribsContents, null, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                $this->logger->warning('Invalid contributors.json: {message}', ['message' => $e->getMessage()]);
                return $yearsContributors;
            }
            if (!is_array($contribs)) {
                $this->logger->warning('Invalid contributors.json: expected a list.');
                return $yearsContributors;
            }

            foreach ($contribs as &$jsonContributor) {
                // Optional year-total record: money received in a year whose donors
                // are unknown or anonymous, so there is nothing to list per person.
                // Shape: {"year": "2021", "total": 93.00} (no name/date/donation).
                if (!isset($jsonContributor->donation) && isset($jsonContributor->year) && isset($jsonContributor->total)) {
                    $year = (string) $jsonContributor->year;
                    if (!array_key_exists($year, $yearsContributors)) {
                        $yearTotals = new YearContributors();
                        $yearTotals->year = $year;
                        $yearsContributors[$year] = $yearTotals;
                    }
                    $yearsContributors[$year]->total += (float) $jsonContributor->total;
                    continue;
                }

                $date = new DateTime($jsonContributor->date);
                $year = $date->format("Y");

                $contributor = new Contributor();
                $contributor->name = $jsonContributor->name;
                $contributor->date = $date;
                $contributor->donation = $jsonContributor->donation;

                if (!array_key_exists($year, $yearsContributors)) {
                    $yearContributors = new YearContributors();
                    $yearContributors->year = $year;
                    $yearsContributors[$year] = $yearContributors;
                } else {
                    $yearContributors = $yearsContributors[$year];
                }

                $yearContributors->contributors[] = $contributor;
                $yearContributors->total += $contributor->donation;
            }
            unset($jsonContributor);

            // Add current year, if not there yet.
            $currentYear = (new DateTime())->format("Y");
            if (!array_key_exists($currentYear, $yearsContributors)) {
                $yearContributor = new YearContributors();
                $yearContributor->year = $currentYear;
                $yearsContributors[$currentYear] = $yearContributor;
            }

            // For each year, sort by donation desc.
            foreach ($yearsContributors as &$yearContributor) {
                $contributors = &$yearContributor->contributors;
                usort($contributors, function ($a, $b) {
                    $diff = $b->donation - $a->donation;
                    return $diff <=> 0.0;
                });
            }
            unset($yearContributor, $contributors);

            // Sort by year desc.
            krsort($yearsContributors);
        }

        return $yearsContributors;
    }

    protected function getTemplate(): string
    {
        return 'donate.html.twig';
    }

    protected function getContext(): array
    {
        return [
            'page_title' => 'Donate',
            // Sorted by year descending; each year keeps its own total.
            'years' => array_values($this->loadContributors()),
        ];
    }
}
