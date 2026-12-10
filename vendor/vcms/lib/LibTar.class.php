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

namespace vcms;

use RuntimeException;

/*
* Extracts the tar packages of the repository in plain PHP, without the phar extension, so that
* every hoster keeps its update path. Only regular files and directories are extracted. A link, a
* device, an absolute path, a path with .., a path through an existing symlink or a damaged
* header rejects the package; the packages are signed, so this is defense in depth.
*
* Reads ustar, the long names of GNU tar and the path of pax headers, as GNU tar and bsdtar write
* them. Permissions, owners and times of the entries are ignored.
*/
class LibTar
{
    private const BLOCK_SIZE = 512;

    private const DIRECTORY_MODE = 0o755;

    /*
    * Extracts all entries of the archive into the directory, which must exist. Throws a
    * RuntimeException that names the reason; entries extracted before the failure remain.
    */
    public static function extract(string $archive, string $directory): void
    {
        $directory = rtrim($directory, '/');

        if ($directory == '' || !is_dir($directory) || is_link($directory)) {
            throw new RuntimeException('The target directory ' . $directory . ' does not exist.');
        }

        $handle = @fopen($archive, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The archive ' . $archive . ' cannot be opened.');
        }

        try {
            self::extractEntries($handle, $directory);
        } finally {
            fclose($handle);
        }
    }

    /**
     * @param resource $handle
     */
    private static function extractEntries($handle, string $directory): void
    {
        // The path of the next entry, from a GNU long name or a pax header before it
        $nextPath = null;

        while (true) {
            $header = fread($handle, self::BLOCK_SIZE);

            // The end of the archive is marked by empty blocks; an archive without them ends here too
            if ($header === false || $header === '' || trim($header, "\0") === '') {
                if ($nextPath !== null) {
                    throw new RuntimeException('The archive ends after the header of a long name.');
                }

                return;
            }

            if (strlen($header) < self::BLOCK_SIZE) {
                throw new RuntimeException('The archive ends within a header.');
            }

            self::checkChecksum($header);

            $type = $header[156];
            $size = self::parseNumber(substr($header, 124, 12));
            $path = $nextPath ?? self::parseName($header);
            $nextPath = null;

            if ($type == 'L') {
                // GNU tar: the data is the name of the next entry
                $nextPath = self::parseString(self::readData($handle, $size));
            } elseif ($type == 'x') {
                // pax: records of the next entry, of which only the path matters
                $nextPath = self::parsePaxPath(self::readData($handle, $size));
            } elseif ($type == 'g') {
                // pax: global records, e.g. a comment
                self::readData($handle, $size);
            } elseif ($type == '5' || (($type == '0' || $type == "\0") && str_ends_with($path, '/') && $size == 0)) {
                $relativePath = self::getRelativePath($path);

                if ($relativePath != '') {
                    self::makeDirectory($directory, $relativePath);
                }
            } elseif ($type == '0' || $type == "\0" || $type == '7') {
                $relativePath = self::getRelativePath($path);

                if ($relativePath == '') {
                    throw new RuntimeException('A file entry has no name.');
                }

                self::writeFile($handle, $directory, $relativePath, $size);
            } else {
                throw new RuntimeException('The entry ' . $path . ' is no file or directory but of type ' . bin2hex($type) . '.');
            }
        }
    }

    /**
     * Reads exactly the given number of bytes, or throws
     *
     * @param resource $handle
     */
    private static function read($handle, int $length): string
    {
        $result = '';

        while (strlen($result) < $length) {
            $chunk = fread($handle, max(1, min($length - strlen($result), 65536)));

            if ($chunk === false || $chunk === '') {
                throw new RuntimeException('The archive ends within the data of an entry.');
            }

            $result .= $chunk;
        }

        return $result;
    }

    /**
     * Reads the data of an entry that is kept in memory, a long name or pax records, with the
     * padding to the next block
     *
     * @param resource $handle
     */
    private static function readData($handle, int $size): string
    {
        // Long names and pax records are short; a large size is a damaged header
        if ($size > 1048576) {
            throw new RuntimeException('A long name or pax header of ' . $size . ' bytes is too large.');
        }

        $data = self::read($handle, $size);
        self::read($handle, self::getPadding($size));

        return $data;
    }

    private static function getPadding(int $size): int
    {
        return (self::BLOCK_SIZE - $size % self::BLOCK_SIZE) % self::BLOCK_SIZE;
    }

    /*
    * The checksum is the sum of all header bytes, with the checksum field counted as spaces
    */
    private static function checkChecksum(string $header): void
    {
        $expected = self::parseNumber(substr($header, 148, 8));
        $bytes = unpack('C*', substr_replace($header, str_repeat(' ', 8), 148, 8));
        $actual = is_array($bytes) ? array_sum($bytes) : -1;

        if ($actual !== $expected) {
            throw new RuntimeException('A header of the archive has a wrong checksum.');
        }
    }

    /*
    * An octal number field, terminated by a null byte or a space
    */
    private static function parseNumber(string $field): int
    {
        // The base-256 numbers of GNU tar for sizes from 8 GB on are not needed
        if ($field !== '' && (ord($field[0]) & 0x80) != 0) {
            throw new RuntimeException('A number field of the archive is not octal.');
        }

        $digits = trim($field, " \0");

        if ($digits === '') {
            return 0;
        }

        if (preg_match('/^[0-7]+$/', $digits) !== 1) {
            throw new RuntimeException('A number field of the archive is not octal.');
        }

        return (int) octdec($digits);
    }

    /*
    * A string field ends at its first null byte
    */
    private static function parseString(string $field): string
    {
        $end = strpos($field, "\0");

        return $end === false ? $field : substr($field, 0, $end);
    }

    /*
    * The name of an entry; ustar keeps the beginning of a long path in the prefix field
    */
    private static function parseName(string $header): string
    {
        $name = self::parseString(substr($header, 0, 100));

        if (substr($header, 257, 5) === 'ustar') {
            $prefix = self::parseString(substr($header, 345, 155));

            if ($prefix !== '') {
                $name = $prefix . '/' . $name;
            }
        }

        return $name;
    }

    /*
    * The path of pax records "<length> <key>=<value>\n", or null if they name none
    */
    private static function parsePaxPath(string $records): ?string
    {
        $path = null;
        $position = 0;

        while ($position < strlen($records)) {
            $space = strpos($records, ' ', $position);

            if ($space === false) {
                throw new RuntimeException('A pax header of the archive is damaged.');
            }

            $length = substr($records, $position, $space - $position);

            if (preg_match('/^[0-9]+$/', $length) !== 1 || (int) $length <= $space - $position + 1
                    || $position + (int) $length > strlen($records) || $records[$position + (int) $length - 1] !== "\n") {
                throw new RuntimeException('A pax header of the archive is damaged.');
            }

            $record = substr($records, $space + 1, (int) $length - ($space - $position) - 2);
            $equals = strpos($record, '=');

            if ($equals === false) {
                throw new RuntimeException('A pax header of the archive is damaged.');
            }

            if (substr($record, 0, $equals) === 'path') {
                $path = substr($record, $equals + 1);
            }

            $position += (int) $length;
        }

        return $path;
    }

    /*
    * The path of an entry relative to the target directory, without empty and . segments, or ''
    * for the directory itself. Throws for an absolute path, a .. segment or a null byte.
    */
    public static function getRelativePath(string $path): string
    {
        if (str_contains($path, "\0")) {
            throw new RuntimeException('The path of an entry contains a null byte.');
        }

        if (str_starts_with($path, '/')) {
            throw new RuntimeException('The entry ' . $path . ' has an absolute path.');
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                throw new RuntimeException('The entry ' . $path . ' leaves the target directory.');
            }

            if ($segment !== '' && $segment !== '.') {
                $segments[] = $segment;
            }
        }

        return implode('/', $segments);
    }

    /*
    * Creates the directories of a relative path below the target directory. Throws if a part of
    * the path is a symlink, which could lead out of the target directory, or a file.
    */
    private static function makeDirectory(string $directory, string $relativePath): void
    {
        $path = $directory;

        foreach (explode('/', $relativePath) as $segment) {
            $path .= '/' . $segment;

            if (is_link($path)) {
                throw new RuntimeException('The path ' . $relativePath . ' leads through a symlink.');
            }

            if (!is_dir($path) && !@mkdir($path, self::DIRECTORY_MODE)) {
                throw new RuntimeException('The directory ' . $relativePath . ' cannot be created.');
            }
        }
    }

    /**
     * @param resource $handle
     */
    private static function writeFile($handle, string $directory, string $relativePath, int $size): void
    {
        $parent = dirname($relativePath);

        if ($parent !== '.') {
            self::makeDirectory($directory, $parent);
        }

        $path = $directory . '/' . $relativePath;

        if (is_link($path) || is_dir($path)) {
            throw new RuntimeException('The file ' . $relativePath . ' would replace a symlink or a directory.');
        }

        $target = @fopen($path, 'wb');

        if ($target === false) {
            throw new RuntimeException('The file ' . $relativePath . ' cannot be written.');
        }

        try {
            $copied = $size > 0 ? stream_copy_to_stream($handle, $target, $size) : 0;
        } finally {
            fclose($target);
        }

        if ($copied !== $size) {
            throw new RuntimeException('The archive ends within the data of ' . $relativePath . '.');
        }

        self::read($handle, self::getPadding($size));
    }
}
