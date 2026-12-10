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
use vcms\LibFilesystem;

/*
* deleteDirectory() runs on temp/, on module directories and on vendor/ during updates. A symlink
* there, e.g. to custom/ with the photos and the configuration, must lose only the link.
* LibFilesystem resolves paths against the installation root, so the directory to delete lies in a
* uniquely named directory of the checkout, and the link targets lie outside of it.
*/
final class LibFilesystemTest extends TestCase
{
    private string $relative = '';
    private string $inside = '';
    private string $outside = '';

    protected function setUp(): void
    {
        $this->relative = '.vcms-filesystem-test-' . bin2hex(random_bytes(8));
        $this->inside = LibFilesystem::getAbsolutePath($this->relative);
        $this->outside = sys_get_temp_dir() . '/vcms-filesystem-test-' . bin2hex(random_bytes(8));

        mkdir($this->inside . '/temp/engine/vendor', 0o755, true);
        mkdir($this->outside . '/custom/veranstaltungsfotos/12', 0o755, true);
        file_put_contents($this->outside . '/custom/systemconfig.php', 'config');
        file_put_contents($this->outside . '/custom/veranstaltungsfotos/12/photo.jpg', 'photo');
    }

    protected function tearDown(): void
    {
        foreach ([$this->inside, $this->outside] as $path) {
            if (is_dir($path) && !is_link($path)) {
                exec('rm -rf ' . escapeshellarg($path));
            }
        }
    }

    private function assertOutsideIsUntouched(): void
    {
        self::assertSame('config', file_get_contents($this->outside . '/custom/systemconfig.php'));
        self::assertSame('photo', file_get_contents($this->outside . '/custom/veranstaltungsfotos/12/photo.jpg'));
    }

    public function testDeletesADirectoryWithItsContents(): void
    {
        file_put_contents($this->inside . '/temp/engine/index.php', 'index');
        file_put_contents($this->inside . '/temp/engine/vendor/file.txt', 'file');

        LibFilesystem::deleteDirectory($this->relative . '/temp/engine');

        self::assertDirectoryDoesNotExist($this->inside . '/temp/engine');
        self::assertDirectoryExists($this->inside . '/temp');
    }

    public function testRemovesOnlyALinkToADirectoryInside(): void
    {
        symlink($this->outside . '/custom', $this->inside . '/temp/engine/custom');

        LibFilesystem::deleteDirectory($this->relative . '/temp');

        self::assertDirectoryDoesNotExist($this->inside . '/temp');
        $this->assertOutsideIsUntouched();
    }

    public function testRemovesOnlyALinkToAFileInside(): void
    {
        symlink($this->outside . '/custom/systemconfig.php', $this->inside . '/temp/engine/systemconfig.php');

        LibFilesystem::deleteDirectory($this->relative . '/temp');

        self::assertDirectoryDoesNotExist($this->inside . '/temp');
        $this->assertOutsideIsUntouched();
    }

    public function testRemovesOnlyTheLinkThatIsDeleted(): void
    {
        LibFilesystem::deleteDirectory($this->relative . '/temp/engine');
        symlink($this->outside . '/custom', $this->inside . '/temp/engine');

        LibFilesystem::deleteDirectory($this->relative . '/temp/engine');

        self::assertFalse(is_link($this->inside . '/temp/engine'));
        $this->assertOutsideIsUntouched();
    }

    public function testRemovesABrokenLink(): void
    {
        symlink($this->outside . '/missing', $this->inside . '/temp/engine/broken');

        LibFilesystem::deleteDirectory($this->relative . '/temp');

        self::assertDirectoryDoesNotExist($this->inside . '/temp');
    }

    public function testIgnoresAMissingDirectory(): void
    {
        LibFilesystem::deleteDirectory($this->relative . '/missing');

        self::assertDirectoryExists($this->inside . '/temp');
    }
}
