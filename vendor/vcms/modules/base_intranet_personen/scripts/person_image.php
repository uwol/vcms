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
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS')) {
    http_response_code(500);
} elseif (!LibAuth::isLoggedin()) {
    http_response_code(403);
} elseif (!isset($_GET['id']) || !LibString::isDigits($_GET['id'])) {
    http_response_code(404);
} else {
    $path = LibPerson::getImageFilePath($_GET['id']);

    if (!is_file($path)) {
        http_response_code(404);
    } else {
        $lastModified = filemtime($path);

        header('Content-type: image/jpeg');
        header('Content-transfer-encoding: binary');
        header('Content-length: ' . filesize($path));

        header('Pragma: private');
        if ($lastModified !== false) {
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s T', $lastModified));
        }

        if (isset($_SERVER['HTTP_IF_MODIFIED_SINCE']) && $lastModified !== false && $lastModified < strtotime(LibValue::string($_SERVER['HTTP_IF_MODIFIED_SINCE']))) {
            http_response_code(304);
        } else {
            readfile($path);
        }
    }
}
