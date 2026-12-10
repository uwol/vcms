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

class LibFilesystem
{
    private static string|false|null $baseDir = null;

    // The installation root, three levels above vendor/vcms/lib
    private static function getBaseDir(): string|false
    {
        return self::$baseDir ??= realpath(__DIR__ . '/../../..');
    }

    public static function getAbsolutePath(?string $relativePath): string
    {
        return self::getBaseDir() . '/' . $relativePath;
    }

    /*
    * Deletes a directory with its contents. A symlink is removed as a link and never followed, so
    * that a link to custom/ or to another storage cannot empty its target, also not when it lies
    * inside the directory.
    */
    public static function deleteDirectory(?string $relativePath): void
    {
        $absolutePath = self::getAbsolutePath($relativePath);

        if (is_link($absolutePath)) {
            self::removeLink($absolutePath);
            return;
        }

        if (!is_dir($absolutePath)) {
            return;
        }

        $files = scandir($absolutePath);

        foreach (array_diff($files === false ? [] : $files, ['.', '..']) as $file) {
            $absoluteFilePath = $absolutePath . '/' . $file;

            if (is_link($absoluteFilePath)) {
                self::removeLink($absoluteFilePath);
            } elseif (is_dir($absoluteFilePath)) {
                self::deleteDirectory($relativePath . '/' . $file);
            } elseif (is_file($absoluteFilePath)) {
                unlink($absoluteFilePath);
            }
        }

        rmdir($absolutePath);
    }

    /*
    * Removes a symlink without touching its target; Windows removes a link to a directory with
    * rmdir()
    */
    private static function removeLink(string $absolutePath): void
    {
        if (!@unlink($absolutePath)) {
            rmdir($absolutePath);
        }
    }

    public static function copyDirectory(?string $relativeSourcePath, ?string $relativeDestPath): void
    {
        $absoluteSourcePath = self::getAbsolutePath($relativeSourcePath);
        $absoluteDestPath = self::getAbsolutePath($relativeDestPath);

        if (!is_dir($absoluteDestPath)) {
            mkdir($absoluteDestPath);
        }

        $files = array_diff(scandir($absoluteSourcePath), ['.', '..']);

        foreach ($files as $file) {
            $relativeFileSourcePath = $relativeSourcePath . '/' . $file;
            $absoluteFileSourcePath = $absoluteSourcePath . '/' . $file;

            $relativeFileDestPath = $relativeDestPath . '/' . $file;
            $absoluteFileDestPath = $absoluteDestPath . '/' . $file;

            if (is_dir($absoluteFileSourcePath)) {
                self::copyDirectory($relativeFileSourcePath, $relativeFileDestPath);
            } else {
                copy($absoluteFileSourcePath, $absoluteFileDestPath);
            }
        }
    }

    public static function mergeDirectory(?string $relativeSourcePath, ?string $relativeDestPath): void
    {
        $absoluteSourcePath = self::getAbsolutePath($relativeSourcePath);
        $absoluteDestPath = self::getAbsolutePath($relativeDestPath);

        if (!is_dir($absoluteDestPath)) {
            mkdir($absoluteDestPath);
        }

        $files = array_diff(scandir($absoluteSourcePath), ['.', '..']);

        foreach ($files as $file) {
            $relativeFileSourcePath = $relativeSourcePath . '/' . $file;
            $absoluteFileSourcePath = $absoluteSourcePath . '/' . $file;

            $relativeFileDestPath = $relativeDestPath . '/' . $file;
            $absoluteFileDestPath = $absoluteDestPath . '/' . $file;

            if (is_dir($absoluteFileSourcePath)) {
                self::mergeDirectory($relativeFileSourcePath, $relativeFileDestPath);
            } elseif (!file_exists($absoluteFileDestPath)) {
                copy($absoluteFileSourcePath, $absoluteFileDestPath);
            }
        }
    }
}
