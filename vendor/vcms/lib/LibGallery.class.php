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

use PDO;

class LibGallery
{
    /*
    * external, internal, pooled, main
    */
    private const VALID_ACCESS_STRINGS = ['E', 'I', 'P', 'M'];

    public static function hasPictures(int|string|null $eventid, int|string|null $level): bool
    {
        $numberOfPictures = self::getNumberOfPictures($eventid, $level);

        if ($numberOfPictures > 0) {
            return true;
        }

        return false;
    }

    public static function getMainPictureId(int|string|null $eventId): int|string
    {
        return self::getFirstVisiblePictureId($eventId, 0);
    }

    public static function getFirstVisiblePictureId(int|string|null $eventId, int|string|null $level): int|string
    {
        $pictures = self::getPictures($eventId, $level);

        $firstPictureId = -1;
        $firstMainPictureId = -1;

        foreach ($pictures as $key => $picture) {
            if ($firstPictureId == -1) {
                $firstPictureId = $key;
            }

            $accessString = self::parseAccessString(LibValue::text($picture));

            if ($accessString == 'M') {
                $firstMainPictureId = $key;
                break;
            }
        }

        if ($firstMainPictureId != -1) {
            return $firstMainPictureId;
        }

        return $firstPictureId;
    }

    /**
     * @return array<int, string> The file names by picture number
     */
    public static function getPictures(int|string|null $eventId, int|string|null $level): array
    {
        if ($eventId != '' && !is_numeric($eventId)) {
            exit();
        }

        $path = 'custom/veranstaltungsfotos/' .$eventId;

        //escape prevention
        if (preg_match("/\.\./", $path)) {
            exit();
        }

        $pictures = [];

        $entries = is_dir($path) ? scandir($path) : false;

        if ($entries !== false) {
            $files = array_diff($entries, ['.', '..', 'thumbs']);

            foreach ($files as $file) {
                $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                $basename = pathinfo($file, PATHINFO_BASENAME);

                if (substr($basename, 0, 1) != '.') {
                    if ($extension == 'jpg' || $extension == 'jpeg') {
                        $pictures[] = $file;
                    }
                }
            }
        }

        sort($pictures);
        reset($pictures);

        $visiblePictures = [];
        $i = 0;

        foreach ($pictures as $picture) {
            $levelOfPicture = self::getPublicityLevel($picture);

            if ($levelOfPicture <= $level) {
                $visiblePictures[$i] = $picture;
            }

            $i++;
        }

        return $visiblePictures;
    }

    public static function getNumberOfPictures(int|string|null $eventId, int|string|null $level): int
    {
        return count(self::getPictures($eventId, $level));
    }

    public static function parseAccessString(?string $file): ?string
    {
        $filename = pathinfo((string) $file, PATHINFO_FILENAME);
        $accessSuffix = substr($filename, -2);

        foreach (self::VALID_ACCESS_STRINGS as $validAccessString) {
            $validAccessSuffix = '-' .$validAccessString;

            if ($accessSuffix == $validAccessSuffix) {
                return $validAccessString;
            }
        }

        return null;
    }

    public static function getPublicityLevel(?string $file): int
    {
        $accessString = self::parseAccessString($file);

        if ($accessString == 'E') {
            return 0;
        } elseif ($accessString == 'I') {
            return 1;
        } elseif ($accessString == 'P') {
            return 2;
        } elseif ($accessString == 'M') {
            return 0;
        } else {
            return 2;
        }
    }

    public static function hasPublicityLevel(?string $file): bool
    {
        $accessString = self::parseAccessString($file);
        $result = in_array($accessString, self::VALID_ACCESS_STRINGS);
        return $result;
    }

    public static function getPublicityFilename(?string $file, ?string $accessString): string
    {
        $file = (string) $file;
        $filename = pathinfo($file, PATHINFO_FILENAME);
        $extension = pathinfo($file, PATHINFO_EXTENSION);
        $hasPublicityLevel = self::hasPublicityLevel($file);

        if ($hasPublicityLevel) {
            $filename = substr($filename, 0, -2);
        }

        $result = $filename. '-' .$accessString;

        if ($extension != '') {
            $result .= '.' .$extension;
        }

        return $result;
    }

    /** @param array<string>|null $officesArrayOfUser */
    public static function hasFotowartPrivilege(?array $officesArrayOfUser): bool
    {
        $privilegedOffices = ['fotowart', 'internetwart', 'datenpflegewart', 'senior', 'consenior',
            'fuchsmajor', 'fuchsmajor2', 'scriptor', 'quaestor', 'jubelsenior'];
        $privilegedOfficesOfUser = array_intersect($privilegedOffices, $officesArrayOfUser ?? []);
        $numberOfPrivilegedOfficesOfUser = count($privilegedOfficesOfUser);

        return $numberOfPrivilegedOfficesOfUser > 0;
    }

    public static function setPublicityLevel(int|string|null $eventId, int|string|null $pictureId, ?string $accessString): void
    {
        if ($accessString == 'M') {
            self::resetPublicityLevelMain($eventId);
        }

        $pictures = self::getPictures($eventId, 2);

        if ($pictureId === null || !isset($pictures[$pictureId])) {
            return;
        }

        $filename = $pictures[$pictureId];
        $currentAccessString = self::parseAccessString(LibValue::text($filename));

        if ($currentAccessString != $accessString) {
            $notificationText = '';

            switch ($accessString) {
                case 'E':
                    $notificationText = 'Gebe Bild ' .((int) $pictureId + 1). ' für das Internet frei.';
                    break;
                case 'I':
                    $notificationText = 'Gebe Bild ' .((int) $pictureId + 1). ' für das Intranet frei.';
                    break;
                case 'P':
                    $notificationText = 'Lege Bild in ' .((int) $pictureId + 1). ' den Pool zurück.';
                    break;
                case 'M':
                    $notificationText = 'Gebe Bild ' .((int) $pictureId + 1). ' als Hauptbild für das Internet frei.';
                    break;
            }

            LibMessages::addNotification($notificationText);

            $publicityFilename = self::getPublicityFilename(LibValue::text($filename), $accessString);
            rename('custom/veranstaltungsfotos/' .$eventId. '/' .$filename, 'custom/veranstaltungsfotos/' .$eventId. '/' .$publicityFilename);
        }
    }

    public static function setPublicityLevels(int|string|null $eventId, ?string $accessString): void
    {
        $pictures = self::getPictures($eventId, 2);

        foreach ($pictures as $key => $value) {
            self::setPublicityLevel($eventId, $key, $accessString);
        }
    }

    public static function setPublicityLevelsUntilSemester(?string $semesterString, ?string $accessString): void
    {
        $period = LibTime::getPeriod($semesterString);

        $stmt = LibDb::prepare('SELECT id FROM base_veranstaltung WHERE DATEDIFF(datum, :semester_ende) <= 0 ORDER BY datum DESC');
        $stmt->bindValue(':semester_ende', $period[1]);
        $stmt->execute();

        LibMessages::addNotification('Gebe Bilder aller Veranstaltungen bis ' .$semesterString. ' für das Intranet frei.');

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            self::setPublicityLevels(LibValue::id($row['id']), $accessString);
        }
    }

    public static function resetPublicityLevelMain(int|string|null $eventId): void
    {
        $pictures = self::getPictures($eventId, 0);

        foreach ($pictures as $key => $file) {
            $accessString = self::parseAccessString(LibValue::text($file));

            if ($accessString == 'M') {
                self::setPublicityLevel($eventId, $key, 'E');
            }
        }
    }
}
