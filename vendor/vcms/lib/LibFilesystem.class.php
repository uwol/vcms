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
    private static $baseDir;

    // The installation root, three levels above vendor/vcms/lib
    private static function getBaseDir()
    {
        return self::$baseDir ??= realpath(__DIR__ . '/../../..');
    }

    public static function getAbsolutePath($relativePath): string
    {
        return self::getBaseDir(). '/' .$relativePath;
    }

    public static function deleteDirectory($relativePath): void
    {
        $absolutePath = self::getAbsolutePath($relativePath);

        if (is_dir($absolutePath)) {
            $files = array_diff(scandir($absolutePath), ['.', '..']);

            foreach ($files as $file) {
                $relativeFilePath = $relativePath. '/' .$file;
                $absoluteFilePath = $absolutePath. '/' .$file;

                if (is_dir($absoluteFilePath)) {
                    self::deleteDirectory($relativeFilePath);
                } elseif (is_file($absoluteFilePath)) {
                    unlink($absoluteFilePath);
                }
            }

            if (is_dir($absolutePath)) {
                rmdir($absolutePath);
            }
        }
    }

    public static function copyDirectory($relativeSourcePath, $relativeDestPath): void
    {
        $absoluteSourcePath = self::getAbsolutePath($relativeSourcePath);
        $absoluteDestPath = self::getAbsolutePath($relativeDestPath);

        if (!is_dir($absoluteDestPath)) {
            mkdir($absoluteDestPath);
        }

        $files = array_diff(scandir($absoluteSourcePath), ['.', '..']);

        foreach ($files as $file) {
            $relativeFileSourcePath = $relativeSourcePath. '/' .$file;
            $absoluteFileSourcePath = $absoluteSourcePath. '/' .$file;

            $relativeFileDestPath = $relativeDestPath. '/' .$file;
            $absoluteFileDestPath = $absoluteDestPath. '/' .$file;

            if (is_dir($absoluteFileSourcePath)) {
                self::copyDirectory($relativeFileSourcePath, $relativeFileDestPath);
            } else {
                copy($absoluteFileSourcePath, $absoluteFileDestPath);
            }
        }
    }

    public static function mergeDirectory($relativeSourcePath, $relativeDestPath): void
    {
        $absoluteSourcePath = self::getAbsolutePath($relativeSourcePath);
        $absoluteDestPath = self::getAbsolutePath($relativeDestPath);

        if (!is_dir($absoluteDestPath)) {
            mkdir($absoluteDestPath);
        }

        $files = array_diff(scandir($absoluteSourcePath), ['.', '..']);

        foreach ($files as $file) {
            $relativeFileSourcePath = $relativeSourcePath. '/' .$file;
            $absoluteFileSourcePath = $absoluteSourcePath. '/' .$file;

            $relativeFileDestPath = $relativeDestPath. '/' .$file;
            $absoluteFileDestPath = $absoluteDestPath. '/' .$file;

            if (is_dir($absoluteFileSourcePath)) {
                self::mergeDirectory($relativeFileSourcePath, $relativeFileDestPath);
            } elseif (!file_exists($absoluteFileDestPath)) {
                copy($absoluteFileSourcePath, $absoluteFileDestPath);
            }
        }
    }
}
