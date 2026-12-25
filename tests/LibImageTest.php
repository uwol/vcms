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
use vcms\LibMessages;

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

    /** @return array<string, array{int, int, int, string, string}> */
    public static function rotationProvider(): array
    {
        // A picture 32 wide and 16 high, red on the left, blue on the right
        return [
            'clockwise' => [90, 16, 32, 'red', 'blue'],
            'counterclockwise' => [270, 16, 32, 'blue', 'red'],
            'upside down' => [180, 32, 16, 'blue', 'red'],
            'other angle' => [45, 32, 16, 'red', 'blue'],
        ];
    }

    /**
     * The first colour is at the top or left of the result, the second at the bottom or right
     */
    #[DataProvider('rotationProvider')]
    public function testRotateImage(int $degree, int $width, int $height, string $first, string $second): void
    {
        $path = (string) tempnam(sys_get_temp_dir(), 'vcms');
        $image = imagecreatetruecolor(32, 16);
        imagefilledrectangle($image, 0, 0, 15, 15, (int) imagecolorallocate($image, 255, 0, 0));
        imagefilledrectangle($image, 16, 0, 31, 15, (int) imagecolorallocate($image, 0, 0, 255));
        imagejpeg($image, $path, 100);

        try {
            LibImage::rotateImage($path, $degree);

            $rotated = imagecreatefromjpeg($path);
            self::assertNotFalse($rotated);
            self::assertSame([$width, $height], [imagesx($rotated), imagesy($rotated)]);

            [$firstX, $firstY, $secondX, $secondY] = $width > $height ? [4, 8, 27, 8] : [8, 4, 8, 27];
            self::assertSame($first, self::getColorName($rotated, $firstX, $firstY));
            self::assertSame($second, self::getColorName($rotated, $secondX, $secondY));
        } finally {
            @unlink($path);
        }
    }

    /** @return array<string, array{int, int, int, bool}> */
    public static function memoryProvider(): array
    {
        $mebibyte = 1024 * 1024;

        return [
            'photo' => [12_000_000, 128 * $mebibyte, 4 * $mebibyte, true],
            'large photo' => [50_000_000, 128 * $mebibyte, 4 * $mebibyte, false],
            'large photo without a limit' => [50_000_000, -1, 4 * $mebibyte, true],
            // 4 MiB for the pixels, 4 MiB used and 4 MiB in reserve
            'exact fit' => [$mebibyte, 12 * $mebibyte, 4 * $mebibyte, true],
            'one pixel too many' => [$mebibyte + 1, 12 * $mebibyte, 4 * $mebibyte, false],
        ];
    }

    #[DataProvider('memoryProvider')]
    public function testFitsMemory(int $pixels, int $limit, int $used, bool $expected): void
    {
        self::assertSame($expected, LibImage::fitsMemory($pixels, $limit, $used));
    }

    /** @return array<string, array{string, ?array{int, int}}> */
    public static function saveImageProvider(): array
    {
        $code = '<?php echo 1; ?>';
        $jpeg = self::createJpeg(200, 150);
        $comment = "\xFF\xFE" . pack('n', strlen($code) + 2) . $code;

        return [
            'jpeg' => [$jpeg, [100, 75]],
            'portrait' => [self::createJpeg(150, 200), [75, 100]],
            'code after the image' => [$jpeg . $code, [100, 75]],
            'code in a comment' => [substr($jpeg, 0, 2) . $comment . substr($jpeg, 2), [100, 75]],
            // The shorter side would be rounded to 0
            'flat' => [self::createJpeg(5000, 1) . $code, [100, 1]],
            'narrow' => [self::createJpeg(1, 5000) . $code, [1, 100]],
            // getimagesize() reads only the header and accepts this file
            'only a header' => ["\xFF\xD8\xFF\xC0\x00\x11\x08\x00\x96\x00\xC8\x03\x01\x22\x00\x02\x11\x01\x03\x11\x01" . $code, null],
            'no image' => [$code, null],
        ];
    }

    /**
     * Only the newly encoded image is stored, never the bytes of the upload
     *
     * @param ?array{int, int} $size The size of the stored image, or null if the upload is rejected
     */
    #[DataProvider('saveImageProvider')]
    public function testSaveImage(string $content, ?array $size): void
    {
        $directory = sys_get_temp_dir() . '/vcms' . bin2hex(random_bytes(8));
        $path = $directory . '/photo.jpg';
        $upload = (string) tempnam(sys_get_temp_dir(), 'vcms');
        file_put_contents($upload, $content);

        try {
            $messages = LibMessages::capture(function () use ($upload, $directory): void {
                LibImage::saveImage($upload, $directory, 'photo.jpg', 100, 100);
            });

            if ($size === null) {
                self::assertFileDoesNotExist($path);
                self::assertCount(1, $messages['errors']);
                return;
            }

            self::assertSame([], $messages['errors']);
            self::assertStringNotContainsString('<?php', (string) file_get_contents($path));

            $image = imagecreatefromjpeg($path);
            self::assertNotFalse($image);
            self::assertSame($size, [imagesx($image), imagesy($image)]);
        } finally {
            @unlink($upload);
            @unlink($path);
            @rmdir($directory);
        }
    }

    /** @return array<string, array{string, bool, bool}> */
    public static function replaceImageProvider(): array
    {
        return [
            'replaced' => [self::createJpeg(200, 150), true, true],
            'broken image' => ['no image', true, false],
            'not asked to replace' => [self::createJpeg(200, 150), false, false],
        ];
    }

    /**
     * An existing image is only lost if the new one takes its place
     */
    #[DataProvider('replaceImageProvider')]
    public function testReplaceImage(string $content, bool $replace, bool $expected): void
    {
        $directory = sys_get_temp_dir() . '/vcms' . bin2hex(random_bytes(8));
        $path = $directory . '/photo.jpg';
        $upload = (string) tempnam(sys_get_temp_dir(), 'vcms');
        mkdir($directory);
        file_put_contents($path, 'old');
        file_put_contents($upload, $content);

        try {
            $messages = LibMessages::capture(function () use ($upload, $directory, $replace): void {
                LibImage::saveImage($upload, $directory, 'photo.jpg', 100, 100, $replace);
            });

            self::assertCount($expected ? 0 : 1, $messages['errors']);
            self::assertSame($expected, file_get_contents($path) !== 'old');
            // No temporary file is left behind
            self::assertSame(['photo.jpg'], array_values(array_diff((array) scandir($directory), ['.', '..'])));
        } finally {
            @unlink($upload);
            @unlink($path);
            @rmdir($directory);
        }
    }

    /**
     * @param int<1, max> $width
     * @param int<1, max> $height
     */
    private static function createJpeg(int $width, int $height): string
    {
        ob_start();
        imagejpeg(imagecreatetruecolor($width, $height));
        return (string) ob_get_clean();
    }

    private static function getColorName(\GdImage $image, int $x, int $y): string
    {
        $color = (int) imagecolorat($image, $x, $y);
        return (($color >> 16) & 0xFF) > ($color & 0xFF) ? 'red' : 'blue';
    }
}
