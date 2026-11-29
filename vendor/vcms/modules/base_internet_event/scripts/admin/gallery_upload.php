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
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}



header('Content-Type: application/json; charset=utf-8');

$uploadedFiles = LibValue::array($_FILES['files'] ?? null);

if (isset($_REQUEST['veranstaltungId']) && LibString::isDigits($_REQUEST['veranstaltungId']) && isset($uploadedFiles['name'])) {

    $allowedExtensions = ['jpg', 'jpeg'];
    $numerOfFiles = count(LibValue::array($uploadedFiles['name']));
    $filesResult = [];

    for ($i = 0; $i < $numerOfFiles; $i++) {
        $fileResult = handleFileUpload($i, $allowedExtensions, $uploadedFiles);
        $filesResult[] = $fileResult;
    }

    $result = [];
    $result['files'] = $filesResult;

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
 * @param array<mixed> $uploadedFiles The entry 'files' of $_FILES, which holds an array per attribute
 * @return array<mixed>
 */
function handleFileUpload(int $i, array $allowedExtensions, array $uploadedFiles): array
{
    $name = LibValue::array($uploadedFiles['name'] ?? null)[$i] ?? null;
    $tmp_name = LibValue::array($uploadedFiles['tmp_name'] ?? null)[$i] ?? null;
    $size = LibValue::array($uploadedFiles['size'] ?? null)[$i] ?? null;

    $pathinfo = pathinfo(LibValue::string($name));
    $filename = $pathinfo['filename'];
    $ext = isset($pathinfo['extension']) ? $pathinfo['extension'] : '';

    $result = [];

    if (!in_array(strtolower($ext), $allowedExtensions)) {
        $allowedExtensionsString = implode(', ', $allowedExtensions);
        $result['error'] = 'Die Dateiendung ist nicht korrekt. Erlaubt sind ' .$allowedExtensionsString. '.';
    } else {
        LibImage::saveEventPhotoByAjax(LibValue::id($_REQUEST['veranstaltungId']), $filename. '.' .$ext, LibValue::text($tmp_name));

        if (LibMessages::hasErrors()) {
            $result['error'] = implode(' ', LibMessages::getErrors());
        } else {
            $result['size'] = $size;
        }
    }

    $result['name'] = $name;
    return $result;
}
