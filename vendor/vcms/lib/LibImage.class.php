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

    private const JPEG_QUALITY = 80;

    // Left free for the encoded image and the rest of the request when an image is decoded
    private const MEMORY_RESERVE = 4 * 1024 * 1024;

    // Checks--------------------------------------------------------------------

    public static function checkDirectoryEscape(?string $path): bool
    {
        return preg_match('/\.\./', (string) $path) === 1;
    }

    /*
    * Whether images with this number of pixels in total fit into the memory limit in bytes, of which
    * $used is taken. GD needs four bytes per pixel. A limit below 0 means no limit.
    */
    public static function fitsMemory(int $pixels, int $limit, int $used): bool
    {
        return $limit < 0 || $pixels * 4 + self::MEMORY_RESERVE <= $limit - $used;
    }

    // Rotation------------------------------------------------------------------

    /*
    * Rotates the image clockwise by 90, 180 or 270 degrees
    */
    public static function rotateImage(string $path, int $degree): void
    {
        if (self::checkDirectoryEscape($path) || !in_array($degree, [90, 180, 270])) {
            return;
        }

        $image = @imagecreatefromjpeg($path);

        if ($image === false) {
            return;
        }

        // imagerotate() turns counterclockwise
        $rotated = imagerotate($image, 360 - $degree, 0);

        if ($rotated === false) {
            return;
        }

        imagejpeg($rotated, $path, self::JPEG_QUALITY);
    }

    // Image Upload------------------------------------------------------------------

    public static function saveImageByFilesArray(?string $field, ?string $targetDirectory, ?string $targetFilename, int $maxWidth, int $maxHeight, bool $replace = false): void
    {
        if ($field == '') {
            return;
        }

        $file = LibValue::array($_FILES[$field] ?? null);

        if (!isset($file['tmp_name']) || $file['tmp_name'] == '') {
            return;
        }

        $tmpFilename = LibValue::string($file['tmp_name']);

        if (!is_uploaded_file($tmpFilename)) {
            LibMessages::addError('Das Bild konnte nicht gespeichert werden.');
            return;
        }

        self::saveImage($tmpFilename, $targetDirectory, $targetFilename, $maxWidth, $maxHeight, $replace);
    }

    /*
    * Stores the image scaled to the maximum size. Only the newly encoded image is written to the
    * target, never the uploaded file itself, as that may contain anything behind a valid JPEG header.
    * With $replace an existing image is replaced, but only once the new one is written completely.
    */
    public static function saveImage(?string $tmpFilename, ?string $targetDirectory, ?string $targetFilename, int $maxWidth, int $maxHeight, bool $replace = false): void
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

        if (!$replace && is_file($targetDirectory . '/' . $targetFilename)) {
            LibMessages::addError('Unter diesem Dateinamen existiert bereits ein Bild.');
            return;
        }

        // Fit the image into the maximum size, keeping its aspect ratio
        $ratio = $width / $height;

        // The width limits the size
        if ($width / $maxWidth > $height / $maxHeight) {
            $newWidth = $maxWidth;
            $newHeight = max(1, (int) round($newWidth / $ratio));
        }
        // The height limits the size
        else {
            $newHeight = $maxHeight;
            $newWidth = max(1, (int) round($newHeight * $ratio));
        }

        // Exceeding the memory limit would end the request without a message. Only the GD library bundled
        // with PHP counts towards the limit, the one of the system does not.
        if (GD_BUNDLED && !self::fitsMemory(
            $width * $height + $newWidth * $newHeight,
            ini_parse_quantity((string) ini_get('memory_limit')),
            memory_get_usage(),
        )) {
            LibMessages::addError('Das Bild hat zu viele Bildpunkte. Bitte verkleinere es vor dem Hochladen.');
            return;
        }

        // getimagesize() reads only the header, so the image itself may still be broken
        $image = @imagecreatefromjpeg($tmpFilename);

        if ($image === false) {
            LibMessages::addError('Das Bild konnte nicht gelesen werden.');
            return;
        }

        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        if (!is_dir($targetDirectory) && !mkdir($targetDirectory, 0o755, true)) {
            LibMessages::addError('Der Ordner für das Bild konnte nicht angelegt werden.');
            return;
        }

        $path = $targetDirectory . '/' . $targetFilename;

        // imagejpeg() reports success for a file even if the disk is full, so the bytes are counted here
        ob_start();
        imagejpeg($newImage, null, self::JPEG_QUALITY);
        $content = (string) ob_get_clean();

        // Written under another name first, so that a failure leaves an existing image untouched
        $partPath = $path . '.' . bin2hex(random_bytes(8)) . '.tmp';

        if ($content == '' || @file_put_contents($partPath, $content) !== strlen($content) || !@rename($partPath, $path)) {
            @unlink($partPath);
            LibMessages::addError('Das Bild konnte nicht gespeichert werden.');
            return;
        }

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

        self::saveImageByFilesArray($field, 'custom/semestercover', $filename, self::SEMESTER_COVER_WIDTH, self::SEMESTER_COVER_HEIGHT, true);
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

        self::saveImageByFilesArray($field, 'custom/intranet/mitgliederfotos', $filename, self::PERSON_PHOTO_WIDTH, self::PERSON_PHOTO_HEIGHT, true);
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

        self::saveImageByFilesArray($field, 'modules/mod_internet_home/custom/img', $filename, self::HOME_IMAGE_WIDTH, self::HOME_IMAGE_HEIGHT, true);
    }

    public static function deleteHomeImage(int|string|null $id): void
    {
        if (!LibString::isDigits($id)) {
            return;
        }

        $filename = $id . '.jpg';
        self::deleteImage('modules/mod_internet_home/custom/img', $filename);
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

        self::saveImage($tmpFilename, 'custom/veranstaltungsfotos/' . $id, $filename, self::GALLERY_IMAGE_WIDTH, self::GALLERY_IMAGE_HEIGHT);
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

    // Event photos are stored below the web root, where only a .htaccess file blocks direct requests,
    // so only JPEG extensions are accepted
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
