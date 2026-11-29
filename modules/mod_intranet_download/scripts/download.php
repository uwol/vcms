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

use vcms\LibAuth;
use vcms\LibFilesystem;

if (!defined('VCMS')) {
    http_response_code(500);
} elseif (!LibAuth::isLoggedin()) {
    http_response_code(403);
} elseif (!isset($_GET['hash']) || $_GET['hash'] == '') {
    http_response_code(404);
} else {
    $relativePath = 'custom/intranet/downloads';
    $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

    $root = new \vcms\filesystem\Folder('', '/', $absolutePath);
    $hashes = $root->getHashMap();
    $file = is_string($_GET['hash']) ? ($hashes[$_GET['hash']] ?? null) : null;

    if (!$file instanceof \vcms\filesystem\File) {
        http_response_code(404);
    } else {
        $filename = $file->name;
        $path = $file->getFileSystemPath();

        if (!in_array(LibAuth::getGroup(), $file->readGroups)) {
            http_response_code(403);
        } else {
            $detector = new \vcms\LibMime();
            $mime = $detector->detectMime($filename);

            if (!is_file($path)) {
                http_response_code(404);
            } else {
                header('Pragma: no-cache');
                header('Cache-Control: no-cache, no-store, must-revalidate');
                header('Expires: 0');

                header('Content-Type: ' . $mime);
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('Content-Length: ' . $file->size);

                // Release the session lock, so that other pages of the member load during a long download
                if (session_status() === PHP_SESSION_ACTIVE) {
                    session_write_close();
                }

                readfile($path);
            }
        }
    }
}
