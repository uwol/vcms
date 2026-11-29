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

class LibEvent
{
    public static function getEventUrl(int|string|null $id): string
    {
        return LibGlobal::getSiteUrl(). '/index.php?pid=event&id=' .$id;
    }

    public static function getShareTitle(int|string|null $id): string
    {
        $stmt = LibDb::prepare('SELECT id, datum, titel FROM base_veranstaltung WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return LibSystemConfig::get()->verbindungName;
        }

        $result = LibSystemConfig::get()->verbindungName. ' - ' .$row['titel']. ' am ' .LibTime::formatDateString(LibValue::text($row['datum']));
        return $result;
    }

    public static function getStatusString(?string $status): string
    {
        $result = '';

        switch ($status) {
            case 'o':
                $result = 'offiziell';
                break;
            case 'ho':
                $result = 'hochoffiziell';
                break;
            case '':
                $result = 'inoffiziell';
                break;
            default:
                $result = $status;
        }

        return $result;
    }

    public static function getTitle(int|string|null $id): ?string
    {
        $stmt = LibDb::prepare('SELECT id, datum, titel FROM base_veranstaltung WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return LibValue::text(LibDb::fetchValue($stmt, 'titel'));
    }

    public static function hasBannedTitle(int|string|null $id): bool
    {
        $bannedTitlesString = (string) LibGenericStorage::loadValue('base_core', 'event_banned_titles');
        $bannedTitles = explode(',', $bannedTitlesString);
        $bannedTitlesCleaned = [];

        foreach ($bannedTitles as $bannedTitle) {
            $bannedTitlesCleaned[] = strtolower(trim($bannedTitle));
        }

        $title = self::getTitle($id);
        $titleCleaned = strtolower(trim((string) $title));
        $result = in_array($titleCleaned, $bannedTitlesCleaned);
        return $result;
    }

    /**
     * @param array<string, int|float|string|null>|false|null $row
     */
    public static function isFacebookEvent(array|false|null $row): bool
    {
        $facebookAppid = LibGenericStorage::loadValue('base_core', 'facebook_appid');
        $facebookSecretKey = LibGenericStorage::loadValue('base_core', 'facebook_secret_key');

        $result = isset($row['fb_eventid']) && is_numeric($row['fb_eventid'])
            && ini_get('allow_url_fopen') && $facebookAppid != '' && $facebookSecretKey != '';
        return $result;
    }

    public static function printFacebookShareButton(int|string|null $id): void
    {
        $url = self::getEventUrl($id);
        $title = self::getShareTitle($id);

        echo '<a href="http://www.facebook.com/share.php?u=' .rawurlencode($url). '&amp;title=' .rawurlencode($title). '" rel="nofollow">';
        echo '<i class="fa fa-facebook-official fa-lg hvr-pop" aria-hidden="true"></i>';
        echo '</a> ';
    }

    public static function printTwitterShareButton(int|string|null $id): void
    {
        $url = self::getEventUrl($id);
        $title = self::getShareTitle($id);

        echo '<a href="http://twitter.com/share?url=' .rawurlencode($url). '&amp;text=' .rawurlencode($title). '" rel="nofollow">';
        echo '<i class="fa fa-twitter-square fa-lg hvr-pop" aria-hidden="true"></i>';
        echo '</a> ';
    }

    public static function printWhatsAppShareButton(int|string|null $id): void
    {
        $url = self::getEventUrl($id);
        $title = self::getShareTitle($id);

        echo '<a href="whatsapp://send?text=' .rawurlencode($title. ' ' .$url). '" rel="nofollow">';
        echo '<i class="fa fa-whatsapp fa-lg hvr-pop" aria-hidden="true"></i>';
        echo '</a> ';
    }

    /**
     * @param array<string, int|float|string|null> $row
     * @return array<mixed>
     */
    public static function getEventSchema(array $row): array
    {
        $result = [];

        $result['@context'] = 'http://schema.org';
        $result['@type'] = 'SocialEvent';
        $result['name'] = $row['titel'];
        $result['url'] = self::getEventUrl(LibValue::id($row['id']));

        if ($row['beschreibung'] != '') {
            $result['description'] = $row['beschreibung'];
        }

        $result['startDate'] = LibTime::formatUtcString(LibValue::text($row['datum']));

        if ($row['datum_ende'] != '') {
            $result['endDate'] = LibTime::formatUtcString(LibValue::text($row['datum_ende']));
        }

        $address = [];
        $address['@type'] = 'Place';

        if ($row['ort'] != '') {
            $address['name'] = $row['ort'];
            $address['address'] = $row['ort'];
        } else {
            $address['name'] = 'a.d.H.';
            $address['address'] = 'a.d.H.';
        }

        $result['location'] = $address;

        return $result;
    }
}
