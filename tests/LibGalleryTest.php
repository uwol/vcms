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
use vcms\LibGallery;

final class LibGalleryTest extends TestCase
{
    private string $workingDirectory;
    private string $root;
    private string $gallery;

    protected function setUp(): void
    {
        // LibGallery reads the pictures relative to the web root
        $this->workingDirectory = (string) getcwd();
        $this->root = sys_get_temp_dir() . '/vcms-gallery-' . bin2hex(random_bytes(8));
        $this->gallery = $this->root . '/custom/veranstaltungsfotos/1';
        mkdir($this->gallery, 0o755, true);
        chdir($this->root);
    }

    protected function tearDown(): void
    {
        chdir($this->workingDirectory);

        foreach ($this->getFiles() as $file) {
            unlink($this->gallery . '/' . $file);
        }

        rmdir($this->gallery);
        rmdir($this->root . '/custom/veranstaltungsfotos');
        rmdir($this->root . '/custom');
        rmdir($this->root);
    }

    public function testRestrictsPublicPicturesAndKeepsThePool(): void
    {
        $this->createFiles(['a-E.jpg', 'b-M.jpg', 'c-I.jpg', 'd-P.jpg', 'e.jpg']);

        LibGallery::restrictToIntranet(1);

        self::assertSame(['a-I.jpg', 'b-I.jpg', 'c-I.jpg', 'd-P.jpg', 'e.jpg'], $this->getFiles());
    }

    public function testRestrictsAllPublicPicturesWhenRenamingChangesTheirOrder(): void
    {
        $this->createFiles(['a-E.jpg', 'a-E2-E.jpg', 'a-F-P.jpg']);

        LibGallery::restrictToIntranet(1);

        self::assertSame(['a-E2-I.jpg', 'a-F-P.jpg', 'a-I.jpg'], $this->getFiles());
    }

    public function testEventWithoutGallery(): void
    {
        LibGallery::restrictToIntranet(2);

        self::assertSame([], $this->getFiles());
    }

    /** @param list<string> $files */
    private function createFiles(array $files): void
    {
        foreach ($files as $file) {
            touch($this->gallery . '/' . $file);
        }
    }

    /** @return list<string> */
    private function getFiles(): array
    {
        $files = array_values(array_diff((array) scandir($this->gallery), ['.', '..']));
        sort($files, SORT_STRING);

        return $files;
    }
}
