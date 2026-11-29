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
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

echo '<h1>Zipfelranking</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

$stmt = LibDb::prepare('SELECT base_person.id, anrede, titel, rang, vorname, praefix, name, suffix, anzahlzipfel FROM base_person, mod_zipfelranking_anzahl WHERE base_person.id = mod_zipfelranking_anzahl.id AND anzahlzipfel > 0 ORDER BY anzahlzipfel DESC');
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<div class="col-span-6 sm:col-span-2">';
    echo LibPerson::getSignature(LibValue::id($row['id']));
    echo '</div>';

    echo '<div class="col-span-6 sm:col-span-2">';
    echo '<b>' . LibString::protectXSS(LibPerson::formatNameString(LibValue::text($row['anrede']), LibValue::text($row['titel']), LibValue::text($row['rang']), LibValue::text($row['vorname']), LibValue::text($row['praefix']), LibValue::text($row['name']), LibValue::text($row['suffix']), 5)) . '</b>';
    echo '<p>' . $row['anzahlzipfel'] . ' Zipfel</p>';
    echo '</div>';

    echo '<div class="hidden sm:block col-span-12 sm:col-span-8">';

    for ($j = 0; $j < $row['anzahlzipfel'] && $j < 50; $j++) {
        echo '<img loading="lazy" decoding="async" src="' . LibModuleHandler::getModuleDirectory() . '/custom/img/zipfel.png" class="zipfel" style="height:80px" />';
    }

    echo '</div>';
    echo '</div>';

    echo '</div>';
    echo '</div>';
}
