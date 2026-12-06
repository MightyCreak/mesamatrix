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

namespace Mesamatrix\Tests\Controller;

use Mesamatrix\Config;
use Mesamatrix\Controller\RssController;
use Mesamatrix\Paths;
use Mesamatrix\View\TwigFactory;
use Mesamatrix\Xml\FeaturesXmlLoader;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;

final class RssControllerTest extends TestCase
{
    private string $privateDir;

    protected function setUp(): void
    {
        // The feed is cached in the private directory.
        $this->privateDir = sys_get_temp_dir() . '/mesamatrix-rss-' . uniqid();
        mkdir($this->privateDir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->privateDir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->privateDir);
    }

    private function fetchFeed(): \SimpleXMLElement
    {
        $root = dirname(__DIR__, 2);
        $rss = new RssController(
            new Config($root . '/config'),
            new NullLogger(),
            new Paths($this->privateDir, ''),
            TwigFactory::create(new Paths($root), false),
            new FeaturesXmlLoader($root . '/tests/resources/features/hostile.xml'),
        );

        ob_start();
        $rss->run();
        $xml = simplexml_load_string((string) ob_get_clean());
        $this->assertNotFalse($xml);

        return $xml;
    }

    public function testLinksPointToTheSiteUrl(): void
    {
        $channel = $this->fetchFeed()->channel;

        // From the default `site_url` ("https://mesamatrix.net/"), without
        // its trailing slash.
        $this->assertSame('https://mesamatrix.net', (string) $channel->link);
        $this->assertSame('https://mesamatrix.net?commit=0123456789abcdef', (string) $channel->item[0]->link);
        $this->assertSame('https://mesamatrix.net?commit=0123456789abcdef', (string) $channel->item[0]->guid);
    }

    public function testItemsAreTheCommits(): void
    {
        $channel = $this->fetchFeed()->channel;

        $this->assertSame('The Mesa drivers matrix', (string) $channel->title);
        $this->assertCount(1, $channel->item);

        $item = $channel->item[0];
        $this->assertSame('<script>alert(1)</script> & more', (string) $item->title);
        $this->assertSame('diff', (string) $item->description);
        $this->assertSame('Tue, 14 Nov 2023 22:13:20 +0000', (string) $item->pubDate);
        $this->assertStringEndsWith('?commit=0123456789abcdef', (string) $item->link);
        $this->assertSame((string) $item->link, (string) $item->guid);
        $this->assertSame('false', (string) $item->guid['isPermaLink']);
    }

    public function testTheFeedIsCached(): void
    {
        $this->fetchFeed();

        $this->assertFileExists($this->privateDir . '/rss.xml');
    }
}
