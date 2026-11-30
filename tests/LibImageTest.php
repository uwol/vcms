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
use vcms\LibImage;

/*
* Paths of images are built from request data, e.g. the id of an event, and must not leave their
* directory
*/
final class LibImageTest extends TestCase
{
    /** @return array<string, array{?string, bool}> */
    public static function directoryEscapeProvider(): array
    {
        return [
            'file' => ['photo.jpg', false],
            'directory' => ['custom/veranstaltungsfotos/12', false],
            'empty' => ['', false],
            'null' => [null, false],
            'parent' => ['..', true],
            'parent at the start' => ['../index.php', true],
            'parent in the middle' => ['custom/veranstaltungsfotos/../../index.php', true],
            'parent at the end' => ['custom/veranstaltungsfotos/..', true],
            'parent with backslashes' => ['custom\\..\\index.php', true],
            // Two dots inside a name are rejected as well, which costs nothing
            'two dots in a name' => ['photo..jpg', true],
        ];
    }

    #[DataProvider('directoryEscapeProvider')]
    public function testCheckDirectoryEscape(?string $path, bool $expected): void
    {
        self::assertSame($expected, LibImage::checkDirectoryEscape($path));
    }

    /** @return array<string, array{?string, ?string}> */
    public static function eventPhotoFilenameProvider(): array
    {
        return [
            'plain' => ['Feier.jpg', 'Feier.jpg'],
            'jpeg' => ['Feier.JPEG', 'Feier.JPEG'],
            'two dots' => ['Feier..jpg', 'Feier.jpg'],
            'dots in the name' => ['Feier...2026..jpg', 'Feier_2026.jpg'],
            'spaces and umlauts' => ['Stiftungsfest Großer Saal.jpg', 'StiftungsfestGroerSaal.jpg'],
            'path' => ['../../index.jpg', 'index.jpg'],
            'leading dot' => ['.hidden.jpg', 'hidden.jpg'],
            'only an extension' => ['.jpg', null],
            'no name left' => ['Öä.jpg', null],
            'other extension' => ['Feier.png', null],
            'php' => ['shell.php', null],
            // Apache may execute a file with .php anywhere in its name
            'php before jpg' => ['shell.php.jpg', 'shell_php.jpg'],
            'empty' => ['', null],
            'null' => [null, null],
        ];
    }

    #[DataProvider('eventPhotoFilenameProvider')]
    public function testEventPhotoFilename(?string $name, ?string $expected): void
    {
        self::assertSame($expected, LibImage::getEventPhotoFilename($name));

        if ($expected !== null) {
            self::assertFalse(LibImage::checkDirectoryEscape($expected));
        }
    }
}
