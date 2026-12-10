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

/*
* Engine version, fixed host names and the URLs and titles derived from the site URL
*/
final class LibGlobal
{
    public const VERSION = '15.49';

    public const VCMS_HOSTNAME = 'ver' . 'bin' . 'dung' . 'scms' . '.' . 'de';
    public const MK_HOSTNAME = 'www' . '.' . 'mar' . 'kom' . 'ann' . 'ia' . '.' . 'org';

    public static function getPageCanonicalUrl(): string
    {
        $result = '';

        if (LibRequest::getPid() == LibSystemConfig::get()->defaultHome) {
            $result = self::getSiteUrl() . '/';
        } elseif (self::isEventPage()) {
            $result = LibEvent::getEventUrl(LibValue::id($_REQUEST['id']));
        } else {
            $result = self::getSiteUrl() . '/index.php?pid=' . LibRequest::getPid();
        }

        return $result;
    }

    public static function getPageOgUrl(): string
    {
        $result = '';

        if (self::isEventPage()) {
            // Raw URL, the header escapes it, so that the link does not end in &amp;amp;
            $result = LibEvent::getEventUrl(LibValue::id($_REQUEST['id']));
        } else {
            $result = self::getSiteUrl() . '/';
        }

        return $result;
    }

    public static function getPageOgImageUrl(): string
    {
        return self::getSiteUrl() . '/custom/styles/og_image.jpg';
    }

    public static function getPageTitle(): string
    {
        $result = '';

        if (LibRequest::getPid() == LibSystemConfig::get()->defaultHome) {
            $result = LibSystemConfig::get()->verbindungName;
        } elseif (self::isEventPage()) {
            $stmt = LibDb::prepare('SELECT titel, datum, intern FROM base_veranstaltung WHERE id=:id');
            $stmt->bindValue(':id', $_REQUEST['id'], PDO::PARAM_INT);
            $stmt->execute();
            $event = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($event) && $event['titel'] != '' && $event['intern'] == 0) {
                $result = LibSystemConfig::get()->verbindungName . ' - ' . $event['titel'] . ' am ' . LibTime::formatDateString(LibValue::text($event['datum']));
            } else {
                $result = LibSystemConfig::get()->verbindungName . ' - ' . LibRequest::getPage()?->getTitle();
            }
        } else {
            $result = LibSystemConfig::get()->verbindungName . ' - ' . LibRequest::getPage()?->getTitle();
        }

        return $result;
    }

    public static function getSiteUrl(): string
    {
        return (string) LibGenericStorage::loadValue('base_core', 'site_url');
    }

    public static function getSiteUrlAuthority(): ?string
    {
        $url = self::getSiteUrl();
        return preg_replace('/https?:\/\//', '', $url);
    }

    public static function getSiteUrlHost(): string|false|null
    {
        $url = self::getSiteUrl();
        return parse_url($url, PHP_URL_HOST);
    }

    public static function isEventPage(): bool
    {
        return LibRequest::getPage()?->getPid() == 'event'
                && isset($_REQUEST['id']) && LibString::isDigits($_REQUEST['id']);
    }
}
