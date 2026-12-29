<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2026 Romain "Creak" Failliot.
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

namespace Mesamatrix\Tests\Controller;

use Mesamatrix\Config;
use Mesamatrix\Controller\AboutController;
use Mesamatrix\Controller\BaseController;
use Mesamatrix\Controller\BotController;
use Mesamatrix\Controller\DonateController;
use Mesamatrix\Controller\NotSetUpController;
use Mesamatrix\Paths;
use Mesamatrix\View\TwigFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

/**
 * Renders the pages that don't depend on features.xml, to catch template
 * errors (Twig runs with strict variables).
 */
final class PagesTest extends TestCase
{
    /**
     * @param class-string<BaseController> $controllerClass
     */
    private function createController(string $controllerClass): BaseController
    {
        $root = dirname(__DIR__, 2);
        // Private files come from the test resources (e.g. contributors.json).
        $paths = new Paths($root, 'tests/resources/private');

        return new $controllerClass(
            new Config($root . '/config'),
            new NullLogger(),
            $paths,
            TwigFactory::create($paths, false),
        );
    }

    /**
     * @param class-string<BaseController> $controllerClass
     */
    private function render(string $controllerClass): \Dom\HTMLDocument
    {
        return \Dom\HTMLDocument::createFromString($this->createController($controllerClass)->render(), LIBXML_NOERROR);
    }

    /**
     * @param class-string<BaseController> $controllerClass
     */
    #[DataProvider('controllersProvider')]
    public function testRenderingTwiceGivesTheSamePage(string $controllerClass): void
    {
        $controller = $this->createController($controllerClass);

        $this->assertSame($controller->render(), $controller->render());
    }

    /**
     * @return array<string, array{class-string<BaseController>, string}>
     */
    public static function pagesProvider(): array
    {
        return [
            'about' => [AboutController::class, 'About Mesamatrix'],
            'bot' => [BotController::class, 'What is this bot?'],
            'donate' => [DonateController::class, 'Why make a donation?'],
            'not set up' => [NotSetUpController::class, 'Mesamatrix is not set up yet'],
        ];
    }

    /**
     * @return array<string, array{class-string<BaseController>}>
     */
    public static function controllersProvider(): array
    {
        return array_map(fn (array $page): array => [$page[0]], self::pagesProvider());
    }

    /**
     * @param class-string<BaseController> $controllerClass
     */
    #[DataProvider('pagesProvider')]
    public function testRendersPage(string $controllerClass, string $heading): void
    {
        $doc = $this->render($controllerClass);

        $this->assertNotEmpty($doc->querySelector('title')?->textContent);
        $this->assertSame($heading, $doc->querySelector('main h1')?->textContent);
        $this->assertNotNull($doc->querySelector('footer'));
    }

    public function testAboutListsAuthors(): void
    {
        $doc = $this->render(AboutController::class);

        $items = array_map(fn ($li) => $li->textContent, iterator_to_array($doc->querySelectorAll('main li')));
        $this->assertContains("Romain 'Creak' Failliot", $items);
    }

    public function testDonateListsContributorsByYear(): void
    {
        $doc = $this->render(DonateController::class);

        $names = array_map(
            fn ($td) => $td->textContent,
            iterator_to_array($doc->querySelectorAll('td.contributor-name'))
        );
        // The current year (without donations) always comes first, so only
        // 2025 (by donation desc) and 2024 are detailed; older years only show
        // a total row, with an empty name cell.
        $this->assertSame(['Alice', 'Tom & Jerry', '', 'Bob', '', '', ''], $names);
        $this->assertSame(
            'No donation yet, be the first to donate!',
            $doc->querySelector('.contributor-list h3 + p')?->textContent
        );

        $dates = array_map(
            fn ($td) => $td->textContent,
            iterator_to_array($doc->querySelectorAll('td.contributor-date'))
        );
        // Dates keep the timezone they were recorded in.
        $this->assertSame(['2025-03-14', '2025-12-31', '2024-06-01'], $dates);

        $totals = array_map(
            fn ($td) => $td->textContent,
            iterator_to_array($doc->querySelectorAll('td.contributor-total-donation'))
        );
        $this->assertSame(["CA$\u{a0}27.50", "CA$\u{a0}12.34", "CA$\u{a0}5.00", "CA$\u{a0}100.00"], $totals);
    }

    public function testNotSetUpPageExplainsHowToSetUp(): void
    {
        $doc = $this->render(NotSetUpController::class);

        $commands = $doc->querySelector('main pre');
        $this->assertNotNull($commands);
        $this->assertStringContainsString('./mesamatrixctl setup', $commands->textContent);
        $this->assertStringContainsString('./mesamatrixctl parse', $commands->textContent);

        // The page is public: it must not reveal where Mesamatrix is installed.
        $this->assertStringNotContainsString(dirname(__DIR__, 2), $doc->saveHtml());
    }
}
