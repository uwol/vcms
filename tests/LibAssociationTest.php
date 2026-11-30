<?php

/*
This file is part of VCMS.

VCMS is free software: you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation, either version 3 of the License, or
(at your option) any later version.

VCMS is distributed in the hope that it will be useful,
but WITHOUT ANY WARRANTY; without even the implied warranty of
MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
GNU General Public License for more details.

You should have received a copy of the GNU General Public License
along with VCMS. If not, see <http://www.gnu.org/licenses/>.
*/

namespace vcms\tests;

use PHPUnit\Framework\TestCase;
use vcms\LibAssociation;

final class LibAssociationTest extends TestCase
{
    public function testColorClassMatchesColor(): void
    {
        // Every colour of getColor() has a class with the same value, so that the ribbon looks the same
        foreach (['blau', 'grün', 'weiß', 'weiss', 'gold', 'purpur', 'schwarz'] as $color) {
            self::assertSame('bg-[' . strtolower(LibAssociation::getColor($color)) . ']', LibAssociation::getColorClass($color));
        }
    }

    public function testColorClassIgnoresCase(): void
    {
        self::assertSame(LibAssociation::getColorClass('grün'), LibAssociation::getColorClass('Grün'));
        self::assertSame(LibAssociation::getColorClass('weiß'), LibAssociation::getColorClass('WEISS'));
    }

    public function testUnknownColorIsBlack(): void
    {
        self::assertSame('#000000', LibAssociation::getColor('türkis'));
        self::assertSame('bg-[#000000]', LibAssociation::getColorClass('türkis'));
        self::assertSame('bg-[#000000]', LibAssociation::getColorClass(null));
    }

    public function testColorClassesAreInTheStylesheet(): void
    {
        $css = (string) file_get_contents(__DIR__ . '/../vendor/vcms/styles/vcms.css');

        foreach (['blau', 'grün', 'gold', 'schwarz'] as $color) {
            $class = LibAssociation::getColorClass($color);
            self::assertStringContainsString('.' . str_replace(['[', '#', ']'], ['\\[', '\\#', '\\]'], $class), $css);
        }
    }
}
