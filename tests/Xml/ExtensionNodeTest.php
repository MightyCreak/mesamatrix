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

namespace Mesamatrix\Tests\Xml;

use Mesamatrix\Xml\ExtensionNode;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

final class ExtensionNodeTest extends TestCase
{
    private const string XML = <<<'XML'
        <extension name="GL_ARB_foo">
          <supported-drivers>
            <driver name="radeonsi" hint="first"/>
            <driver name="iris"/>
            <driver name="radeonsi" hint="duplicate"/>
          </supported-drivers>
          <supported-drivers>
            <driver name="llvmpipe"/>
          </supported-drivers>
          <subextensions>
            <subextension name="sub1"/>
            <subextension name="sub2"/>
          </subextensions>
        </extension>
        XML;

    public function testSupportedDriversMatchXpath(): void
    {
        $xmlExt = new SimpleXMLElement(self::XML);

        $drivers = ExtensionNode::getSupportedDrivers($xmlExt);

        $this->assertSame(['radeonsi', 'iris', 'llvmpipe'], array_keys($drivers));
        foreach (['radeonsi', 'iris', 'llvmpipe', 'unknown'] as $name) {
            // Same element as the XPath query it replaces.
            $xpath = $xmlExt->xpath("./supported-drivers/driver[@name='{$name}']");
            $expected = !empty($xpath) ? $xpath[0]->asXML() : null;
            $this->assertSame($expected, isset($drivers[$name]) ? $drivers[$name]->asXML() : null, $name);
        }
        $this->assertSame('first', (string) $drivers['radeonsi']['hint']);
    }

    public function testSubExtensionsMatchXpath(): void
    {
        $xmlExt = new SimpleXMLElement(self::XML);

        $names = array_map(fn ($e) => (string) $e['name'], ExtensionNode::getSubExtensions($xmlExt));

        $this->assertSame(['sub1', 'sub2'], $names);
    }

    public function testExtensionWithoutChildren(): void
    {
        $xmlExt = new SimpleXMLElement('<extension name="GL_ARB_bar"/>');

        $this->assertSame([], ExtensionNode::getSupportedDrivers($xmlExt));
        $this->assertSame([], ExtensionNode::getSubExtensions($xmlExt));
    }
}
