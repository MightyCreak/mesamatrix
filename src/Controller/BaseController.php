<?php

declare(strict_types=1);

/*
 * This file is part of mesamatrix.
 *
 * Copyright (C) 2014-2017 Romain "Creak" Failliot.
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

use Mesamatrix\Config;
use Mesamatrix\Paths;
use Psr\Log\LoggerInterface;
use Twig\Environment;

abstract class BaseController
{
    /** @var array<string, string> */
    public $pages = array(
        "Home" => ".",
        "About" => "about.php",
        "Donate?" => "donate.php");

    private bool $showMenu = true;
    private int $pageIdx = -1;

    /** @var string[] */
    private array $cssScripts = [];

    /** @var string[] */
    private array $jsScripts = [];

    public function __construct(
        protected readonly Config $config,
        protected readonly LoggerInterface $logger,
        protected readonly Paths $paths,
        protected readonly Environment $twig,
    ) {
        $this->addCssScript('css/gh-fork-ribbon.css');
        $this->addCssScript('css/style.css?v=' . ($this->config->getValue("info", "version")));

        $this->addJsScript('js/jquery-3.7.0.min.js');
        $this->addJsScript('js/script.js');
    }

    final protected function setShowMenu(bool $showMenu): void
    {
        $this->showMenu = $showMenu;
    }

    /**
     * Set the page to highlight in the menu.
     *
     * The page must be one of the page in $this->pages.
     * @param string $page The name of the page.
     */
    final protected function setPage(string $page): void
    {
        $index = array_search($page, array_keys($this->pages), true);
        $this->pageIdx = $index === false ? -1 : $index;
    }

    /**
     * Add a CSS script to include in the HTML page header.
     * @param string $script The script path.
     */
    final public function addCssScript(string $script): void
    {
        $this->cssScripts[] = $script;
    }

    /**
     * Add a JS script to include in the HTML page header.
     * @param string $script The script path.
     */
    final public function addJsScript(string $script): void
    {
        $this->jsScripts[] = $script;
    }

    /**
     * Render the HTML page.
     *
     * The caller decides what to do with it (send it, write it to a file...).
     */
    final public function render(): string
    {
        return $this->twig->render($this->getTemplate(), array_merge(
            $this->getBaseContext(),
            $this->getContext()
        ));
    }

    /**
     * Get the Twig template of the page (it should extend `base.html.twig`).
     */
    abstract protected function getTemplate(): string;

    /**
     * Get the variables specific to the page template.
     *
     * This is where pages load their data. It's called on every render(), so
     * it must not keep state between calls.
     *
     * @return array<string, mixed>
     */
    protected function getContext(): array
    {
        return [];
    }

    /**
     * Get the variables used by `base.html.twig`.
     *
     * @return array<string, mixed>
     */
    private function getBaseContext(): array
    {
        $menuPages = [];
        $i = 0;
        foreach ($this->pages as $name => $link) {
            $menuPages[] = [
                'name' => $name,
                'link' => $link,
                'selected' => $i === $this->pageIdx,
            ];
            ++$i;
        }

        $bannerPath = $this->paths->root() . '/public/images/banner.svg';
        $bannerSvg = is_file($bannerPath) ? (string) file_get_contents($bannerPath) : '';
        // Strip the XML declaration so the SVG can be inlined in HTML5.
        $bannerSvg = preg_replace('/<\?xml[^?]*\?>\s*/', '', $bannerSvg);

        return [
            'project_title' => $this->config->getValue("info", "title"),
            'project_description' => $this->config->getValue("info", "description"),
            'project_url' => $this->config->getValue("info", "project_url"),
            'css_scripts' => $this->cssScripts,
            'js_scripts' => $this->jsScripts,
            'show_menu' => $this->showMenu,
            'menu_pages' => $menuPages,
            'banner_svg' => $bannerSvg,
        ];
    }
}
