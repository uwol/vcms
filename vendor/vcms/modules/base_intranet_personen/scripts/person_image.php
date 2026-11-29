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
use vcms\LibHttp;
use vcms\LibPerson;
use vcms\LibString;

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
        // Revalidated on every use, so that a new photo shows at once; unchanged ones cost a 304
        LibHttp::sendFile($path, 'image/jpeg', 'private, no-cache');
    }
}
