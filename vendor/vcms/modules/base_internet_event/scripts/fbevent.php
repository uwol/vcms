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
use vcms\LibEvent;
use vcms\LibGenericStorage;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}



$id = '';

if (isset($_GET['eventid'])) {
    $id = $_GET['eventid'];
}

if ($id == '') {
    exit;
}

$stmt = LibDb::prepare('SELECT * FROM base_veranstaltung WHERE id=:id');
$stmt->bindValue(':id', $id);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

// Do not deliver internal events to anonymous visitors, analogous to the event page
if (is_array($row) && $row['intern'] && !LibAuth::isLoggedin()) {
    http_response_code(403);
    exit;
}

if (is_array($row) && LibEvent::isFacebookEvent($row)) {
    $facebookAppid = LibGenericStorage::loadValue('base_core', 'facebook_appid');
    $facebookSecretKey = LibGenericStorage::loadValue('base_core', 'facebook_secret_key');
    $accessToken = $facebookAppid. '|' .$facebookSecretKey;
    $fbUrl = 'https://www.facebook.com';
    $fbGraphUrl = 'https://graph.facebook.com';
    $query = '?access_token=' .$accessToken;

    $fbEventId = $row['fb_eventid'];
    $url = $fbUrl. '/events/' .$fbEventId;

    $endpoint = $fbGraphUrl. '/' .$fbEventId . $query . '&fields=attending_count,interested_count,cover';
    $json = file_get_contents($endpoint);

    if (!empty($json)) {
        $event = json_decode($json, true);

        if (!is_array($event)) {
            return;
        }

        $cover = LibValue::array($event['cover'] ?? null)['source'] ?? '';
        $eventAttendingCount = isset($event['attending_count']) ? $event['attending_count'] : 0;
        $eventInterestedCount = isset($event['interested_count']) ? $event['interested_count'] : 0;

        echo '<div class="ui-card">';
        // no card-body here!
        echo '<div class="ui-card ui-card-img">';

        echo '<div class="img-frame">';
        echo '<a href="' .LibString::protectXss($url). '">';
        echo '<img src="' .LibString::protectXss($cover). '" alt="" />';
        echo '</a>';
        echo '</div>';

        echo '<div class="ui-card-body">';
        echo '<div class="flex items-start gap-4">';

        echo '<div class="shrink-0" style="text-align:center">';
        echo '<span style="font-size:32px;line-height:32px">' .LibTime::formatDayString(LibValue::text($row['datum'])). '</span><br />';

        $month = LibTime::getMonth(LibTime::formatMonthString(LibValue::text($row['datum'])));
        $abbreviation = substr($month, 0, 3);

        echo '<span style="font-size:12px;line-height:12px;color:#e34e60">' .strtoupper($abbreviation). '</span>';
        echo '</div>';

        echo '<div class="grow">';

        echo '<h3 style="font-weight:bold;font-size:14px">';
        echo '<a href="' .LibString::protectXss($url). '" style="color:black">' .LibString::protectXss($row['titel']). '</a>';
        echo '</h3>';

        echo '<p style="color:#90949c;font-size:12px">';
        echo LibString::protectXss($eventInterestedCount). ' Personen sind interessiert';
        echo ' · ';
        echo LibString::protectXss($eventAttendingCount). ' Personen nehmen teil';
        echo '</p>';

        echo '</div>';
        echo '</div>';

        echo '<hr />';

        echo '<p class="social-buttons">';
        echo '<a href="' .LibString::protectXss($url). '">';
        echo '<i class="fa fa-facebook-official fa-lg hvr-pop" aria-hidden="true"></i>';
        echo '</a>';
        echo '</p>';

        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
}
