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
use vcms\LibIcon;
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

/*
* Actions
*/
if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    if (isset($_POST['id']) && $_POST['id'] != '') {
        $stmt = LibDb::prepare('DELETE FROM mod_internethome_nachricht WHERE id=:id');
        $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
        $stmt->execute();

        LibMessages::addNotification('Ankündigung gelöscht.');
        LibImage::deleteHomeImage(LibValue::id($_POST['id']));
    } else {
        LibMessages::addError('Keine Ankündigung angegeben.');
    }
}

/*
* Output
*/

echo '<h1>Ankündigungen auf der Startseite</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<div class="flex flex-wrap justify-start gap-2">';
echo '<a href="index.php?pid=intranet_admin_announcement&amp;action=blank" class="ui-btn ui-btn-outline-secondary">Eine neue Ankündigung anlegen</a>';
echo '</div>';
echo '</div>';
echo '</div>';

// Offer only the semesters that contain announcements
$stmt = LibDb::prepare("SELECT DATE_FORMAT(startdatum,'%Y-%m-01') AS datum FROM mod_internethome_nachricht WHERE startdatum IS NOT NULL GROUP BY startdatum ORDER BY startdatum DESC");
$stmt->execute();

$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = $row['datum'];
}

echo LibTime::getSemesterMenu(LibTime::getSemestersFromDates($data), LibRequest::getSemester());

echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
echo '<thead>';
echo '<tr><th>Bild</th><th>Start</th><th>Text</th><th></th></tr>';
echo '</thead>';

$period = LibTime::getPeriod(LibRequest::getSemester());

$stmt = LibDb::prepare('SELECT id, startdatum, text FROM mod_internethome_nachricht WHERE startdatum IS NULL OR startdatum = :startdatum_equal OR (DATEDIFF(startdatum, :startdatum) >= 0 AND DATEDIFF(startdatum, :enddatum) <= 0) ORDER BY startdatum DESC');
$stmt->bindValue(':startdatum_equal', $period[0]);
$stmt->bindValue(':startdatum', $period[0]);
$stmt->bindValue(':enddatum', $period[1]);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<tr>';
    echo '<td class="img-column">';

    $image = LibModuleHandler::getModuleDirectory() . '/custom/img/' . $row['id'] . '.jpg';

    if (is_file($image)) {
        echo '<a href="index.php?pid=intranet_admin_announcement&amp;id=' . $row['id'] . '">';
        echo '<img loading="lazy" decoding="async" src="' . $image . '" class="max-w-full h-auto block mx-auto" alt="" />';
        echo '</a>';
    }

    echo '</td>';
    echo '<td>' . $row['startdatum'] . '</td>';
    echo '<td>' . LibString::protectXSS((string) $row['text']) . '</td>';
    echo '<td class="tool-column">';
    echo '<a href="index.php?pid=intranet_admin_announcement&amp;id=' . $row['id'] . '"" aria-label="Bearbeiten">';
    echo LibIcon::get('settings');
    echo '</a>';
    echo '</td>';
    echo '</tr>';
}

echo '</table>';
