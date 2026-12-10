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
use vcms\LibDb;
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

header('Content-Type: application/json; charset=utf-8');

$uploads = LibValue::array($_FILES['files'] ?? null);

$id = isset($_REQUEST['id']) && LibString::isDigits($_REQUEST['id']) ? LibValue::id($_REQUEST['id']) : null;

// Only an existing event gets a gallery, so that no directories pile up for made-up ids
if ($id !== null) {
    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_veranstaltung WHERE id = :id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    if (LibValue::int(LibDb::fetchValue($stmt, 'number')) == 0) {
        $id = null;
    }
}

if ($id !== null && isset($uploads['name'])) {

    $allowedExtensions = ['jpg', 'jpeg'];
    $count = count(LibValue::array($uploads['name']));
    $files = [];

    for ($i = 0; $i < $count; $i++) {
        $file = handleFileUpload($id, $i, $allowedExtensions, $uploads);
        $files[] = $file;
    }

    $result = [];
    $result['files'] = $files;

    echo json_encode($result, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
} else {
    // The uploader parses every response as JSON, so an unusable request has to
    // be answered with a document as well instead of with an empty body.
    $result = [];
    $result['files'] = [];
    $result['error'] = 'Die Anfrage enthält keine gültige Veranstaltung oder keine Dateien.';

    echo json_encode($result, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/**
 * @param list<string> $allowedExtensions
 * @param array<mixed> $uploads The entry 'files' of $_FILES, which holds an array per attribute
 * @return array<mixed>
 */
function handleFileUpload(int|string $id, int $i, array $allowedExtensions, array $uploads): array
{
    $name = LibValue::array($uploads['name'] ?? null)[$i] ?? null;
    $tmpName = LibValue::array($uploads['tmp_name'] ?? null)[$i] ?? null;
    $size = LibValue::array($uploads['size'] ?? null)[$i] ?? null;

    $pathinfo = pathinfo(LibValue::string($name));
    $filename = $pathinfo['filename'];
    $ext = $pathinfo['extension'] ?? '';

    $result = [];

    if (!in_array(strtolower($ext), $allowedExtensions)) {
        $allowedExtensionsString = implode(', ', $allowedExtensions);
        $result['error'] = 'Die Dateiendung ist nicht korrekt. Erlaubt sind ' . $allowedExtensionsString . '.';
    } else {
        // The messages of each file are kept apart, so that an error does not mark the following files
        $messages = LibMessages::capture(function () use ($id, $filename, $ext, $tmpName): void {
            LibImage::saveEventPhotoByAjax($id, $filename . '.' . $ext, LibValue::text($tmpName));
        });

        if (count($messages['errors']) > 0) {
            $result['error'] = implode(' ', $messages['errors']);
        } else {
            $result['size'] = $size;
        }
    }

    $result['name'] = $name;
    return $result;
}
