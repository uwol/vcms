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

    private const GDLIB_COLOR_BITS = 5;

    //Checks--------------------------------------------------------------------

    public static function GDlib_isAvailable(): bool
    {
        return function_exists('gd_info');
    }

    public static function GDlib_imageIsTooBig(int $width, int $height): bool
    {
        $memLimitMByte = (int) substr(ini_get('memory_limit'), 0, -1);
        $memRequiredByte = $width * $height * self::GDLIB_COLOR_BITS;

        if ($memRequiredByte > ($memLimitMByte * 1000000)) {
            return true;
        }

        return false;
    }

    public static function GDLib_maxMegaPixels(): int|float
    {
        $memLimitMByte = (int) substr(ini_get('memory_limit'), 0, -1);
        return $memLimitMByte / self::GDLIB_COLOR_BITS;
    }

    public static function imageRatioIsOk(int $oldWidth, int $oldHeight, int $newWidth, int $newHeight): bool
    {
        $ratioOld = $oldWidth / $oldHeight;
        $ratioNew = $newWidth / $newHeight;

        if ($ratioNew - $ratioOld < 0.05) {
            return true;
        }

        return false;
    }

    public static function determineImageLib(): int|string
    {
        $method = LibGenericStorage::loadValue('base_core', 'image_lib');

        if ($method == 1 || $method == 2) {
            return (int) $method;
        }

        return 1;
    }

    public static function checkDirectoryEscape(?string $path): bool
    {
        return preg_match('/\.\./', (string) $path) === 1;
    }

    //Resize--------------------------------------------------------------------

    public static function resizeImage(string $imagePath, int $newWidth, int $newHeight): ?int
    {
        //parameter check
        if (self::checkDirectoryEscape($imagePath)) {
            return null;
        }

        $imageInfoArray = getimagesize($imagePath);

        if (!is_array($imageInfoArray)) {
            return null;
        }

        $imageWidth = $imageInfoArray[0];
        $imageHeight = $imageInfoArray[1];

        if (self::imageRatioIsOk($imageWidth, $imageHeight, $newWidth, $newHeight)) {
            switch (self::determineImageLib()) {
                case 1:
                    self::resizeImage_GDlib($imagePath, $newWidth, $newHeight);
                    break;
                case 2:
                    self::resizeImage_ImageMagick($imagePath, $newWidth, $newHeight);
                    break;
            }
        } else {
            return -1;
        }

        return null;
    }

    public static function resizeImage_GDlib(string $imagePath, int $newWidth, int $newHeight): void
    {
        //parameter check
        if (self::checkDirectoryEscape($imagePath)) {
            return;
        }

        //LibMessages::addNotification('Modifying photo with GDLib.');

        $imageInfoArray = getimagesize($imagePath);

        if (!is_array($imageInfoArray)) {
            return;
        }

        $imageWidth = $imageInfoArray[0];
        $imageHeight = $imageInfoArray[1];

        if ($newWidth < 1 || $newHeight < 1) {
            return;
        }

        $image = imagecreatefromjpeg($imagePath);

        if ($image === false) {
            return;
        }

        // resample
        $newImage = imagecreatetruecolor($newWidth, $newHeight);
        imagecopyresampled($newImage, $image, 0, 0, 0, 0, $newWidth, $newHeight, $imageWidth, $imageHeight);

        // output
        imagejpeg($newImage, $imagePath, 80);
    }

    public static function resizeImage_ImageMagick(string $imagePath, int $newWidth, int $newHeight): void
    {
        //parameter check
        if (self::checkDirectoryEscape($imagePath)) {
            return;
        }

        //LibMessages::addNotification('Modifying photo with ImageMagick.');
        system('convert -strip -geometry ' .escapeshellarg($newWidth. 'x' .$newHeight). ' -quality 75 ' .escapeshellarg($imagePath). ' ' .escapeshellarg($imagePath));
    }


    //Rotation------------------------------------------------------------------

    public static function rotateImage(string $imagePath, int $degree): void
    {
        //parameter check
        if (self::checkDirectoryEscape($imagePath)) {
            return;
        }

        switch (self::determineImageLib()) {
            case 1: self::rotateImage_GDlib($imagePath, $degree); break;
            case 2: self::rotateImage_ImageMagick($imagePath, $degree); break;
        }
    }

    public static function rotateImage_GDlib(string $imagePath, int $degree): void
    {
        //parameter check
        if (self::checkDirectoryEscape($imagePath)) {
            return;
        }

        //LibMessages::addNotification('Rotating photo with GDLib.');

        $imageInfoArray = getimagesize($imagePath);

        if (!is_array($imageInfoArray)) {
            return;
        }

        $image = imagecreatefromjpeg($imagePath);
        $imageWidth = $imageInfoArray[0];
        $imageHeight = $imageInfoArray[1];

        if ($image === false || $imageWidth < 1 || $imageHeight < 1) {
            return;
        }

        if ($degree == 90 || $degree == 270) {
            $newWidth = $imageHeight;
            $newHeight = $imageWidth;
        } else {
            $newWidth = $imageWidth;
            $newHeight = $imageHeight;
        }

        $newImage = imagecreatetruecolor($newWidth, $newHeight);

        switch ($degree) {
            case 90:
                for ($x = 0; $x < ($imageWidth); $x++) {
                    for ($y = 0; $y < ($imageHeight); $y++) {
                        $color = imagecolorat($image, $x, $y);

                        if ($color !== false) {
                            imagesetpixel($newImage, $newWidth - $y - 1, $x, $color);
                        }
                    }
                }
                break;
            case 270:
                for ($x = 0; $x < ($imageWidth); $x++) {
                    for ($y = 0; $y < ($imageHeight); $y++) {
                        $color = imagecolorat($image, $x, $y);

                        if ($color !== false) {
                            imagesetpixel($newImage, $y, $newHeight - $x - 1, $color);
                        }
                    }
                }
                break;
            case 180:
                for ($x = 0; $x < ($imageWidth); $x++) {
                    for ($y = 0; $y < ($imageHeight); $y++) {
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

        imagejpeg($newImage, $imagePath, 80);
    }

    public static function rotateImage_ImageMagick(string $imagePath, int $degree): void
    {
        //parameter check
        if (self::checkDirectoryEscape($imagePath)) {
            return;
        }

        //LibMessages::addNotification('Rotating photo with ImageMagick.');
        system('convert -strip -rotate ' .escapeshellarg((string) $degree). ' ' .escapeshellarg($imagePath). ' ' .escapeshellarg($imagePath));
    }

    //Image Upload------------------------------------------------------------------

    public static function saveImageByFilesArray(?string $tmpFileVarName, ?string $targetDirectory, ?string $targetFilename, int $maxWidth, int $maxHeight, ?bool $copy = false): void
    {
        //parameter check
        if ($tmpFileVarName == '') {
            return;
        }

        $uploadedFile = LibValue::array($_FILES[$tmpFileVarName] ?? null);

        //no file uploaded?
        if (!isset($uploadedFile['tmp_name']) || $uploadedFile['tmp_name'] == '') {
            return;
        }

        $tmpFilename = $uploadedFile['tmp_name'];
        self::saveImage(LibValue::text($tmpFilename), $targetDirectory, $targetFilename, $maxWidth, $maxHeight, $copy);
    }

    public static function saveImage(?string $tmpFilename, ?string $targetDirectory, ?string $targetFilename, int $maxWidth, int $maxHeight, ?bool $copy = false): void
    {
        //parameter check
        if ($tmpFilename == '' ||
                $targetDirectory == '' || self::checkDirectoryEscape($targetDirectory) ||
                $targetFilename == '' || self::checkDirectoryEscape($targetFilename)) {
            return;
        }

        //no file uploaded?
        if (!is_file($tmpFilename)) {
            return;
        }

        $imageInfoArray = getimagesize($tmpFilename);

        //check for a readable image
        if (!is_array($imageInfoArray)) {
            LibMessages::addError('Das Bild konnte nicht gelesen werden.');
            return;
        }

        $imageType = $imageInfoArray[2];
        $width = $imageInfoArray[0];
        $height = $imageInfoArray[1];

        if ($width < 1 || $height < 1 || $maxWidth < 1 || $maxHeight < 1) {
            LibMessages::addError('Das Bild hat keine gültige Größe.');
            return;
        }

        //check image type
        if ($imageType != 2) { // No JPEG present?
            LibMessages::addError('Das Bild ist kein Jpeg.');
            return;
        }

        //does a file with this name already exist?
        if (is_file($targetDirectory. '/' .$targetFilename)) {
            LibMessages::addError('Unter diesem Dateinamen existiert bereits ein Bild.');
            return;
        }

        //create dir
        if (!is_dir($targetDirectory)) {
            mkdir($targetDirectory, 0777, true);
        }

        //copy or move image to destination
        if ($copy) {
            copy($tmpFilename, $targetDirectory. '/' .$targetFilename);
        } else {
            move_uploaded_file($tmpFilename, $targetDirectory. '/' .$targetFilename);
        }

        //adjust width and height
        $widthRatio = $width / $maxWidth;
        $heightRatio = $height / $maxHeight;

        $ratio = $width / $height;

        //landscape
        if ($widthRatio > $heightRatio) {
            $newWidth = $maxWidth;
            $newHeight = (int) round($newWidth / $ratio);
        }
        //portrait
        else {
            $newHeight = $maxHeight;
            $newWidth = (int) round($newHeight * $ratio);
        }

        self::resizeImage($targetDirectory. '/' .$targetFilename, $newWidth, $newHeight);

        LibMessages::addNotification('Das Bild wurde gespeichert.');
    }

    public static function deleteImage(?string $directory, ?string $filename): void
    {
        //parameter check
        if ($directory == '' || self::checkDirectoryEscape($directory) ||
                $filename == '' || self::checkDirectoryEscape($filename)) {
            return;
        }

        if (is_file($directory. '/' .$filename)) {
            if (unlink($directory. '/' .$filename)) {
                LibMessages::addNotification('Das Bild wurde gelöscht.');
            }
        }
    }

    //specific functions for image types-----------------------

    public static function saveSemesterCoverByFilesArray(?string $semesterString, ?string $tmpFileVarName): void
    {
        //parameter check
        if (!LibTime::isValidSemesterString($semesterString)) {
            return;
        }

        $semesterCoverFilename = strtolower($semesterString). '.jpg';

        //delete old image
        self::deleteSemesterCover($semesterString);

        self::saveImageByFilesArray($tmpFileVarName, 'custom/semestercover', $semesterCoverFilename, self::SEMESTER_COVER_WIDTH, self::SEMESTER_COVER_HEIGHT);
    }

    public static function deleteSemesterCover(?string $semesterString): void
    {
        //parameter check
        if (!LibTime::isValidSemesterString($semesterString)) {
            return;
        }

        $semesterCoverFilename = strtolower($semesterString). '.jpg';
        self::deleteImage('custom/semestercover', $semesterCoverFilename);
    }

    public static function savePersonPhotoByFilesArray(int|string|null $personId, ?string $tmpFileVarName): void
    {
        //parameter check
        if (!LibString::isDigits($personId)) {
            return;
        }

        $personPhotoFilename = $personId. '.jpg';

        //delete old image
        self::deletePersonPhoto($personId);

        self::saveImageByFilesArray($tmpFileVarName, 'custom/intranet/mitgliederfotos', $personPhotoFilename, self::PERSON_PHOTO_WIDTH, self::PERSON_PHOTO_HEIGHT);
    }

    public static function deletePersonPhoto(int|string|null $personId): void
    {
        //parameter check
        if (!LibString::isDigits($personId)) {
            return;
        }

        $personPhotoFilename = $personId.'.jpg';
        self::deleteImage('custom/intranet/mitgliederfotos', $personPhotoFilename);
    }

    public static function saveHomeImageByFilesArray(int|string|null $announcementId, ?string $tmpFileVarName): void
    {
        //parameter check
        if (!LibString::isDigits($announcementId)) {
            return;
        }

        $announcementPhotoFilename = $announcementId. '.jpg';

        //delete old image
        self::deleteHomeImage($announcementId);

        self::saveImageByFilesArray($tmpFileVarName, 'modules/mod_internet_home/custom/img', $announcementPhotoFilename, self::HOME_IMAGE_WIDTH, self::HOME_IMAGE_HEIGHT);
    }

    public static function deleteHomeImage(int|string|null $announcementId): void
    {
        //parameter check
        if (!LibString::isDigits($announcementId)) {
            return;
        }

        $announcementPhotoFilename = $announcementId.'.jpg';
        self::deleteImage('modules/mod_internet_home/custom/img', $announcementPhotoFilename);
    }


    public static function saveEventPhotoByFilesArray(int|string|null $eventId, ?string $tmpFileVarName): void
    {
        //parameter check
        $uploadedFile = LibValue::array($_FILES[(string) $tmpFileVarName] ?? null);

        if (!LibString::isDigits($eventId) ||
                $tmpFileVarName == '' || !isset($uploadedFile['name']) ||
                substr(LibValue::string($uploadedFile['name']), 0, 1) == '.') {
            return;
        }

        $photoFileName = preg_replace('/[^A-Za-z0-9\._]/', '', LibValue::string($uploadedFile['name']));

        if (!self::hasEventPhotoExtension($photoFileName)) {
            return;
        }

        self::saveImageByFilesArray($tmpFileVarName, 'custom/veranstaltungsfotos/' .$eventId, $photoFileName, self::GALLERY_IMAGE_WIDTH, self::GALLERY_IMAGE_HEIGHT, true);
    }

    public static function saveEventPhotoByAjax(int|string|null $eventId, ?string $targetFilename, ?string $tmpFilename): void
    {
        //parameter check
        if (!LibString::isDigits($eventId) ||
                $tmpFilename == '' ||
                substr((string) $targetFilename, 0, 1) == '.') {
            return;
        }

        $photoFileName = preg_replace('/[^A-Za-z0-9\._]/', '', (string) $targetFilename);

        if (!self::hasEventPhotoExtension($photoFileName)) {
            return;
        }

        self::saveImage($tmpFilename, 'custom/veranstaltungsfotos/' .$eventId, $photoFileName, self::GALLERY_IMAGE_WIDTH, self::GALLERY_IMAGE_HEIGHT, true);
    }


    // Event photos are served from a web directory, so only JPEG extensions are accepted
    private static function hasEventPhotoExtension(?string $photoFileName): bool
    {
        $extension = strtolower(pathinfo((string) $photoFileName, PATHINFO_EXTENSION));
        return in_array($extension, ['jpg', 'jpeg'], true);
    }

    public static function deleteEventPhoto(int|string|null $eventId, ?string $photoFileName): void
    {
        //parameter check
        if (!LibString::isDigits($eventId) || $photoFileName === null ||
                preg_match('/[^A-Za-z0-9\._-]/', $photoFileName)) {
            return;
        }

        self::deleteImage('custom/veranstaltungsfotos/' .$eventId, $photoFileName);

        $photos = array_diff(scandir('custom/veranstaltungsfotos/' .$eventId), ['.', '..']);

        if (empty($photos)) {
            rmdir('custom/veranstaltungsfotos/' .$eventId);
        }
    }
}
