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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use vcms\LibRepositoryClient;

/*
* The module manager offers an update when the repository has a newer version than the installation
*/
final class LibRepositoryClientTest extends TestCase
{
    /** @return array<string, array{mixed, mixed, bool}> */
    public static function versionProvider(): array
    {
        return [
            'newer' => ['15.43', '15.42', true],
            'equal' => ['15.42', '15.42', false],
            'older' => ['15.41', '15.42', false],
            'compared as float' => ['15.5', '15.42', true],
            'leading zero of the minor version' => ['3.10', '3.09', true],
            'number from the manifest' => [4.21, '4.20', true],
            'not listed in the repository' => ['', '4.20', false],
            'not installed' => ['1.00', null, true],
            'invalid version in the repository' => [['4.21'], '4.20', false],
        ];
    }

    #[DataProvider('versionProvider')]
    public function testIsNewerVersion(mixed $available, mixed $installed, bool $expected): void
    {
        self::assertSame($expected, LibRepositoryClient::isNewerVersion($available, $installed));
    }
}
