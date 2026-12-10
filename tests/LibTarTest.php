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
use RuntimeException;
use vcms\LibTar;

/*
* LibTar extracts the packages of the repository. The archives are built here block by block, so
* that the tests also cover entries that tar itself does not write, such as paths with ..
*/
final class LibTarTest extends TestCase
{
    private string $root = '';
    private string $target = '';
    private string $outside = '';

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/vcms-tar-test-' . bin2hex(random_bytes(8));
        $this->target = $this->root . '/target';
        $this->outside = $this->root . '/outside';

        mkdir($this->target, 0o755, true);
        mkdir($this->outside, 0o755, true);
    }

    protected function tearDown(): void
    {
        self::deleteRecursively($this->root);
    }

    private static function deleteRecursively(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            unlink($path);
        } elseif (is_dir($path)) {
            foreach (array_diff(scandir($path) ?: [], ['.', '..']) as $entry) {
                self::deleteRecursively($path . '/' . $entry);
            }

            rmdir($path);
        }
    }

    /*
    * A ustar header block with a valid checksum
    */
    private static function header(string $name, string $type, int $size, string $prefix = '', string $link = '', ?int $checksum = null): string
    {
        $header = str_pad($name, 100, "\0")
            . str_pad('0000644', 8, "\0")
            . str_pad('0000000', 8, "\0")
            . str_pad('0000000', 8, "\0")
            . str_pad(sprintf('%011o', $size), 12, "\0")
            . str_pad(sprintf('%011o', 0), 12, "\0")
            . str_repeat(' ', 8)
            . $type
            . str_pad($link, 100, "\0")
            . "ustar\0" . '00'
            . str_repeat("\0", 32 + 32 + 8 + 8)
            . str_pad($prefix, 155, "\0");
        $header = str_pad($header, 512, "\0");

        $bytes = unpack('C*', $header);
        $sum = $checksum ?? (is_array($bytes) ? array_sum($bytes) : 0);

        return substr_replace($header, sprintf('%06o', $sum) . "\0 ", 148, 8);
    }

    private static function data(string $data): string
    {
        $padding = (512 - strlen($data) % 512) % 512;

        return $data . str_repeat("\0", $padding);
    }

    private static function file(string $name, string $content, string $prefix = ''): string
    {
        return self::header($name, '0', strlen($content), $prefix) . self::data($content);
    }

    private static function paxRecord(string $key, string $value): string
    {
        // The length counts its own digits, so it is searched until it is stable
        $record = ' ' . $key . '=' . $value . "\n";
        $length = strlen($record);

        while (strlen($length . $record) != $length) {
            $length = strlen($length . $record);
        }

        return $length . $record;
    }

    private static function end(): string
    {
        return str_repeat("\0", 1024);
    }

    private function writeArchive(string $content): string
    {
        $archive = $this->root . '/package.tar';
        file_put_contents($archive, $content);

        return $archive;
    }

    public function testExtractsFilesAndDirectories(): void
    {
        $archive = $this->writeArchive(
            self::header('engine/', '5', 0)
            . self::header('engine/vendor/', '5', 0)
            . self::file('engine/index.php', '<?php echo 1;')
            . self::file('engine/vendor/empty.txt', '')
            . self::file('engine/vendor/block.bin', str_repeat('x', 512))
            . self::file('engine/vendor/nested/deep.txt', 'deep')
            . self::end(),
        );

        LibTar::extract($archive, $this->target);

        self::assertSame('<?php echo 1;', file_get_contents($this->target . '/engine/index.php'));
        self::assertSame('', file_get_contents($this->target . '/engine/vendor/empty.txt'));
        self::assertSame(str_repeat('x', 512), file_get_contents($this->target . '/engine/vendor/block.bin'));
        self::assertSame('deep', file_get_contents($this->target . '/engine/vendor/nested/deep.txt'));
    }

    public function testReadsTheUstarPrefix(): void
    {
        $prefix = 'engine/' . str_repeat('a', 90);
        $archive = $this->writeArchive(self::file('file.txt', 'prefixed', $prefix) . self::end());

        LibTar::extract($archive, $this->target);

        self::assertSame('prefixed', file_get_contents($this->target . '/' . $prefix . '/file.txt'));
    }

    public function testReadsGnuLongNames(): void
    {
        $name = 'engine/' . str_repeat('b', 150) . '/file.txt';
        $archive = $this->writeArchive(
            self::header('././@LongLink', 'L', strlen($name) + 1) . self::data($name . "\0")
            . self::file(substr($name, 0, 99), 'long')
            . self::end(),
        );

        LibTar::extract($archive, $this->target);

        self::assertSame('long', file_get_contents($this->target . '/' . $name));
    }

    public function testReadsThePathOfPaxHeaders(): void
    {
        $name = 'engine/' . str_repeat('c', 150) . '/file.txt';
        $records = self::paxRecord('mtime', '1765000000.5') . self::paxRecord('path', $name);
        $global = self::paxRecord('comment', 'built by bsdtar');

        $archive = $this->writeArchive(
            self::header('pax_global_header', 'g', strlen($global)) . self::data($global)
            . self::header('PaxHeader/file.txt', 'x', strlen($records)) . self::data($records)
            . self::file('truncated-name.txt', 'pax')
            . self::file('engine/plain.txt', 'plain')
            . self::end(),
        );

        LibTar::extract($archive, $this->target);

        self::assertSame('pax', file_get_contents($this->target . '/' . $name));
        self::assertFileDoesNotExist($this->target . '/truncated-name.txt');
        self::assertSame('plain', file_get_contents($this->target . '/engine/plain.txt'));
    }

    public function testExtractsAnArchiveWithoutEndBlocks(): void
    {
        $archive = $this->writeArchive(self::file('a.txt', 'a'));

        LibTar::extract($archive, $this->target);

        self::assertSame('a', file_get_contents($this->target . '/a.txt'));
    }

    public function testExtractsAnEmptyArchive(): void
    {
        $archive = $this->writeArchive(self::end());

        LibTar::extract($archive, $this->target);

        self::assertSame([], array_values(array_diff(scandir($this->target) ?: [], ['.', '..'])));
    }

    /** @return array<string, array{string}> */
    public static function rejectedArchiveProvider(): array
    {
        return [
            'parent directory' => [self::file('../evil.txt', 'evil') . self::end()],
            'parent directory inside the path' => [self::file('engine/../../evil.txt', 'evil') . self::end()],
            'parent directory in the prefix' => [self::file('evil.txt', 'evil', '..') . self::end()],
            'absolute path' => [self::file('/tmp/evil.txt', 'evil') . self::end()],
            'null byte in a pax path' => [self::header('PaxHeader/a', 'x', strlen(self::paxRecord('path', "a\0b"))) . self::data(self::paxRecord('path', "a\0b")) . self::file('a.txt', 'a') . self::end()],
            'symlink' => [self::header('engine/link', '2', 0, '', '/etc/passwd') . self::end()],
            'hard link' => [self::header('engine/link', '1', 0, '', 'engine/index.php') . self::end()],
            'character device' => [self::header('engine/device', '3', 0) . self::end()],
            'wrong checksum' => [self::header('a.txt', '0', 1, '', '', 1) . self::data('a') . self::end()],
            'truncated data' => [self::header('a.txt', '0', 1000) . 'short'],
            'truncated header' => [substr(self::file('a.txt', 'a'), 0, 300)],
            'long name without entry' => [self::header('././@LongLink', 'L', 6) . self::data("x.txt\0") . self::end()],
            'damaged pax header' => [self::header('PaxHeader/a', 'x', 8) . self::data('99 path=') . self::file('a.txt', 'a') . self::end()],
            'parent directory in a pax path' => [self::header('PaxHeader/a', 'x', strlen(self::paxRecord('path', '../evil.txt'))) . self::data(self::paxRecord('path', '../evil.txt')) . self::file('a.txt', 'a') . self::end()],
        ];
    }

    #[DataProvider('rejectedArchiveProvider')]
    public function testRejectsDangerousOrDamagedArchives(string $content): void
    {
        $archive = $this->writeArchive($content);

        try {
            LibTar::extract($archive, $this->target);
            self::fail('The archive was extracted.');
        } catch (RuntimeException $e) {
            self::assertNotSame('', $e->getMessage());
        }

        self::assertFileDoesNotExist($this->root . '/evil.txt');
        self::assertFileDoesNotExist('/tmp/evil.txt');
        self::assertFileDoesNotExist($this->target . '/engine/link');
    }

    public function testRejectsAPathThroughAnExistingSymlink(): void
    {
        symlink($this->outside, $this->target . '/engine');
        $archive = $this->writeArchive(self::file('engine/evil.txt', 'evil') . self::end());

        $this->expectException(RuntimeException::class);

        try {
            LibTar::extract($archive, $this->target);
        } finally {
            self::assertFileDoesNotExist($this->outside . '/evil.txt');
        }
    }

    public function testRejectsAFileThatReplacesASymlink(): void
    {
        symlink($this->outside . '/evil.txt', $this->target . '/evil.txt');
        $archive = $this->writeArchive(self::file('evil.txt', 'evil') . self::end());

        $this->expectException(RuntimeException::class);

        try {
            LibTar::extract($archive, $this->target);
        } finally {
            self::assertFileDoesNotExist($this->outside . '/evil.txt');
        }
    }

    public function testRejectsAMissingArchiveOrTarget(): void
    {
        try {
            LibTar::extract($this->root . '/missing.tar', $this->target);
            self::fail('A missing archive was accepted.');
        } catch (RuntimeException $e) {
            self::assertStringContainsString('cannot be opened', $e->getMessage());
        }

        $this->expectException(RuntimeException::class);
        LibTar::extract($this->writeArchive(self::end()), $this->root . '/missing');
    }

    /** @return array<string, array{string, string}> */
    public static function relativePathProvider(): array
    {
        return [
            'plain' => ['engine/index.php', 'engine/index.php'],
            'directory' => ['engine/vendor/', 'engine/vendor'],
            'current directory' => ['./engine/./index.php', 'engine/index.php'],
            'double slash' => ['engine//index.php', 'engine/index.php'],
            'root of the archive' => ['./', ''],
            'dots in a name' => ['engine/..hidden/a..b', 'engine/..hidden/a..b'],
        ];
    }

    #[DataProvider('relativePathProvider')]
    public function testGetRelativePath(string $path, string $expected): void
    {
        self::assertSame($expected, LibTar::getRelativePath($path));
    }
}
