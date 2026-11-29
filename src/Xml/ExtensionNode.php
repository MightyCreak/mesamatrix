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

namespace Mesamatrix\Xml;

use SimpleXMLElement;

/**
 * Read helpers for an `<extension>` (or `<subextension>`) element of the
 * features XML.
 *
 * Each helper runs a single XPath query for the whole element, so that
 * callers can look up a driver by name without querying the XML again.
 */
final class ExtensionNode
{
    /**
     * Get the drivers supporting the extension, indexed by driver name.
     *
     * Equivalent to the first result of
     * `./supported-drivers/driver[@name='…']` for each name.
     *
     * @return array<string, SimpleXMLElement>
     */
    public static function getSupportedDrivers(SimpleXMLElement $xmlExt): array
    {
        $drivers = [];
        foreach ($xmlExt->xpath('./supported-drivers/driver') ?: [] as $xmlDriver) {
            $drivers[(string) $xmlDriver['name']] ??= $xmlDriver;
        }

        return $drivers;
    }

    /**
     * Get the sub-extensions of the extension, in document order.
     *
     * @return SimpleXMLElement[]
     */
    public static function getSubExtensions(SimpleXMLElement $xmlExt): array
    {
        return $xmlExt->xpath('./subextensions/subextension') ?: [];
    }
}
