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

class LibImage
{
    private const GALLERY_IMAGE_WIDTH = 1280;
    private const GALLERY_IMAGE_HEIGHT = 960;

    private const PERSON_PHOTO_WIDTH = 480;
    private const PERSON_PHOTO_HEIGHT = 640;

    private const HOME_IMAGE_WIDTH = 1280;
    private const HOME_IMAGE_HEIGHT = 960;

    private const SEMESTER_COVER_WIDTH = 1440;
    private const SEMESTER_COVER_HEIGHT = 1080;

    // Checks--------------------------------------------------------------------

    public static function imageRatioIsOk(int $oldWidth, int $oldHeight, int $newWidth, int $newHeight): bool
    {
        $ratioOld = $oldWidth / $oldHeight;
        $ratioNew = $newWidth / $newHeight;

        if ($ratioNew - $ratioOld < 0.05) {
            return true;
        }

        return false;
    }

    public static function checkDirectoryEscape(?string $path): bool
    {
        return preg_match('/\.\./', (string) $path) === 1;
    }

    // Resize--------------------------------------------------------------------

    public static function resizeImage(string $path, int $newWidth, int $newHeight): ?int
    {
        if (self::checkDirectoryEscape($path)) {
            return null;
        }

        $info = getimagesize($path);

        if (!is_array($info)) {
            return null;
        }

        $width = $info[0];
        $height = $info[1];

        if (!self::imageRatioIsOk($width, $height, $newWidth, $newHeight)) {
            return -1;
        }

        if ($newWidth < 1 || $newHeight < 1) {
            return null;
        }

        $image = imagecreatefromjpeg($path);

        if ($image === false) {
            return null;
        }

        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        imagejpeg($newImage, $path, 80);

        return null;
    }

    // Rotation------------------------------------------------------------------

    public static function rotateImage(string $path, int $degree): void
    {
        if (self::checkDirectoryEscape($path)) {
            return;
        }

        $info = getimagesize($path);

        if (!is_array($info)) {
            return;
        }

        $image = imagecreatefromjpeg($path);
        $width = $info[0];
        $height = $info[1];

        if ($image === false || $width < 1 || $height < 1) {
            return;
        }

        if ($degree == 90 || $degree == 270) {
            $newWidth = $height;
            $newHeight = $width;
        } else {
            $newWidth = $width;
            $newHeight = $height;
        }

        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        switch ($degree) {
            case 90:
                for ($x = 0; $x < ($width); $x++) {
                    for ($y = 0; $y < ($height); $y++) {
                        $color = imagecolorat($image, $x, $y);

                        if ($color !== false) {
                            imagesetpixel($newImage, $newWidth - $y - 1, $x, $color);
                        }
                    }
                }
                break;
            case 270:
                for ($x = 0; $x < ($width); $x++) {
                    for ($y = 0; $y < ($height); $y++) {
                        $color = imagecolorat($image, $x, $y);

                        if ($color !== false) {
                            imagesetpixel($newImage, $y, $newHeight - $x - 1, $color);
                        }
                    }
                }
                break;
            case 180:
                for ($x = 0; $x < ($width); $x++) {
                    for ($y = 0; $y < ($height); $y++) {
                        $color = imagecolorat($image, $x, $y);

                        if ($color !== false) {
                            imagesetpixel($newImage, $newWidth - $x - 1, $newHeight - $y - 1, $color);
                        }
                    }
                }
                break;
            default:
                $newImage = $image;
        }

        imagejpeg($newImage, $path, 80);
    }

    // Image Upload------------------------------------------------------------------

    public static function saveImageByFilesArray(?string $field, ?string $targetDirectory, ?string $targetFilename, int $maxWidth, int $maxHeight, ?bool $copy = false): void
    {
        if ($field == '') {
            return;
        }

        $file = LibValue::array($_FILES[$field] ?? null);

        if (!isset($file['tmp_name']) || $file['tmp_name'] == '') {
            return;
        }

        $tmpFilename = $file['tmp_name'];
        self::saveImage(LibValue::text($tmpFilename), $targetDirectory, $targetFilename, $maxWidth, $maxHeight, $copy);
    }

    public static function saveImage(?string $tmpFilename, ?string $targetDirectory, ?string $targetFilename, int $maxWidth, int $maxHeight, ?bool $copy = false): void
    {
        if ($tmpFilename == ''
                || $targetDirectory == '' || self::checkDirectoryEscape($targetDirectory)
                || $targetFilename == '' || self::checkDirectoryEscape($targetFilename)) {
            LibMessages::addError('Das Bild konnte nicht gespeichert werden, da sein Pfad ungültig ist.');
            return;
        }

        if (!is_file($tmpFilename)) {
            return;
        }

        // An upload that is no image is expected; the notice would break the JSON of the uploader
        $info = @getimagesize($tmpFilename);

        if (!is_array($info)) {
            LibMessages::addError('Das Bild konnte nicht gelesen werden.');
            return;
        }

        $type = $info[2];
        $width = $info[0];
        $height = $info[1];

        if ($width < 1 || $height < 1 || $maxWidth < 1 || $maxHeight < 1) {
            LibMessages::addError('Das Bild hat keine gültige Größe.');
            return;
        }

        if ($type != 2) { // 2 is IMAGETYPE_JPEG
            LibMessages::addError('Das Bild ist kein Jpeg.');
            return;
        }

        if (is_file($targetDirectory . '/' . $targetFilename)) {
            LibMessages::addError('Unter diesem Dateinamen existiert bereits ein Bild.');
            return;
        }

        if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0o755, true)) {
            LibMessages::addError('Der Ordner für das Bild konnte nicht angelegt werden.');
            return;
        }

        $stored = $copy
            ? copy($tmpFilename, $targetDirectory . '/' . $targetFilename)
            : move_uploaded_file($tmpFilename, $targetDirectory . '/' . $targetFilename);

        if (!$stored) {
            LibMessages::addError('Das Bild konnte nicht gespeichert werden.');
            return;
        }

        // Fit the image into the maximum size, keeping its aspect ratio
        $widthRatio = $width / $maxWidth;
        $heightRatio = $height / $maxHeight;

        $ratio = $width / $height;

        // The width limits the size
        if ($widthRatio > $heightRatio) {
            $newWidth = $maxWidth;
            $newHeight = (int) round($newWidth / $ratio);
        }
        // The height limits the size
        else {
            $newHeight = $maxHeight;
            $newWidth = (int) round($newHeight * $ratio);
        }

        self::resizeImage($targetDirectory . '/' . $targetFilename, $newWidth, $newHeight);

        LibMessages::addNotification('Das Bild wurde gespeichert.');
    }

    public static function deleteImage(?string $directory, ?string $filename): void
    {
        if ($directory == '' || self::checkDirectoryEscape($directory)
                || $filename == '' || self::checkDirectoryEscape($filename)) {
            return;
        }

        if (is_file($directory . '/' . $filename)) {
            if (unlink($directory . '/' . $filename)) {
                LibMessages::addNotification('Das Bild wurde gelöscht.');
            }
        }
    }

    // Specific image types-----------------------

    public static function saveSemesterCoverByFilesArray(?string $semester, ?string $field): void
    {
        if (!LibTime::isValidSemesterString($semester)) {
            return;
        }

        $filename = strtolower($semester) . '.jpg';

        self::deleteSemesterCover($semester);

        self::saveImageByFilesArray($field, 'custom/semestercover', $filename, self::SEMESTER_COVER_WIDTH, self::SEMESTER_COVER_HEIGHT);
    }

    public static function deleteSemesterCover(?string $semester): void
    {
        if (!LibTime::isValidSemesterString($semester)) {
            return;
        }

        $filename = strtolower($semester) . '.jpg';
        self::deleteImage('custom/semestercover', $filename);
    }

    public static function savePersonPhotoByFilesArray(int|string|null $id, ?string $field): void
    {
        if (!LibString::isDigits($id)) {
            return;
        }

        $filename = $id . '.jpg';

        self::deletePersonPhoto($id);

        self::saveImageByFilesArray($field, 'custom/intranet/mitgliederfotos', $filename, self::PERSON_PHOTO_WIDTH, self::PERSON_PHOTO_HEIGHT);
    }

    public static function deletePersonPhoto(int|string|null $id): void
    {
        if (!LibString::isDigits($id)) {
            return;
        }

        $filename = $id . '.jpg';
        self::deleteImage('custom/intranet/mitgliederfotos', $filename);
    }

    public static function saveHomeImageByFilesArray(int|string|null $id, ?string $field): void
    {
        if (!LibString::isDigits($id)) {
            return;
        }

        $filename = $id . '.jpg';

        self::deleteHomeImage($id);

        self::saveImageByFilesArray($field, 'modules/mod_internet_home/custom/img', $filename, self::HOME_IMAGE_WIDTH, self::HOME_IMAGE_HEIGHT);
    }

    public static function deleteHomeImage(int|string|null $id): void
    {
        if (!LibString::isDigits($id)) {
            return;
        }

        $filename = $id . '.jpg';
        self::deleteImage('modules/mod_internet_home/custom/img', $filename);
    }

    public static function saveEventPhotoByFilesArray(int|string|null $id, ?string $field): void
    {
        $file = LibValue::array($_FILES[(string) $field] ?? null);

        if (!LibString::isDigits($id)
                || $field == '' || !isset($file['name'])
                || substr(LibValue::string($file['name']), 0, 1) == '.') {
            return;
        }

        $filename = preg_replace('/[^A-Za-z0-9\._]/', '', LibValue::string($file['name']));

        if (!self::hasEventPhotoExtension($filename)) {
            return;
        }

        self::saveImageByFilesArray($field, 'custom/veranstaltungsfotos/' . $id, $filename, self::GALLERY_IMAGE_WIDTH, self::GALLERY_IMAGE_HEIGHT, true);
    }

    public static function saveEventPhotoByAjax(int|string|null $id, ?string $targetFilename, ?string $tmpFilename): void
    {
        if (!LibString::isDigits($id) || $tmpFilename == '') {
            LibMessages::addError('Das Bild konnte nicht gespeichert werden.');
            return;
        }

        $filename = self::getEventPhotoFilename($targetFilename);

        if ($filename === null) {
            LibMessages::addError('Der Dateiname ist ungültig. Erlaubt sind JPEG-Dateien mit Buchstaben oder Ziffern im Namen.');
            return;
        }

        self::saveImage($tmpFilename, 'custom/veranstaltungsfotos/' . $id, $filename, self::GALLERY_IMAGE_WIDTH, self::GALLERY_IMAGE_HEIGHT, true);
    }

    /*
    * The file name of an uploaded event photo, or null if no usable name is left. Only letters,
    * digits and underscores remain of the name, and the dots in it become one underscore each run,
    * so that the only dot is the one of the JPEG extension: names with two dots in a row would
    * otherwise be rejected as a directory escape, and Apache may execute a file named
    * shell.php.jpg as PHP.
    */
    public static function getEventPhotoFilename(?string $name): ?string
    {
        $info = pathinfo((string) $name);
        $extension = $info['extension'] ?? '';

        if (!self::hasEventPhotoExtension('.' . $extension)) {
            return null;
        }

        $base = preg_replace('/\.+/', '_', $info['filename']) ?? '';
        $base = trim(preg_replace('/[^A-Za-z0-9_]/', '', $base) ?? '', '_');

        if ($base == '') {
            return null;
        }

        return $base . '.' . $extension;
    }

    // Event photos are served from a web directory, so only JPEG extensions are accepted
    private static function hasEventPhotoExtension(?string $filename): bool
    {
        $extension = strtolower(pathinfo((string) $filename, PATHINFO_EXTENSION));
        return in_array($extension, ['jpg', 'jpeg'], true);
    }

    public static function deleteEventPhoto(int|string|null $id, ?string $filename): void
    {
        if (!LibString::isDigits($id) || $filename === null
                || preg_match('/[^A-Za-z0-9\._-]/', $filename)) {
            return;
        }

        self::deleteImage('custom/veranstaltungsfotos/' . $id, $filename);

        $photos = array_diff(scandir('custom/veranstaltungsfotos/' . $id), ['.', '..']);

        if (empty($photos)) {
            rmdir('custom/veranstaltungsfotos/' . $id);
        }
    }
}
