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

use vcms\LibAssociation;
use vcms\LibAuth;
use vcms\LibDb;
use vcms\LibIcon;
use vcms\LibMessages;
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
        // The tables have no foreign keys, so delete the registrations of the event first
        $stmt = LibDb::prepare('DELETE FROM mod_chargierkalender_teilnahme WHERE chargierveranstaltung=:chargierveranstaltung');
        $stmt->bindValue(':chargierveranstaltung', $_POST['id'], PDO::PARAM_INT);
        $stmt->execute();

        $stmt = LibDb::prepare('DELETE FROM mod_chargierkalender_veranstaltung WHERE id=:id');
        $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
        $stmt->execute();

        LibMessages::addNotification('Die Chargierveranstaltung wurde gelöscht.');
    }
}

/*
* Output
*/

echo '<h1>Chargierveranstaltungen</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<div class="flex flex-wrap justify-start gap-2">';
echo '<a href="index.php?pid=intranet_chargierkalender_adminveranstaltung&amp;action=blank" class="ui-btn ui-btn-outline-secondary">Eine neue Chargierveranstaltung anlegen</a>';
echo '</div>';
echo '</div>';
echo '</div>';

$stmt = LibDb::prepare("SELECT DATE_FORMAT(datum,'%Y-%m-01') AS datum FROM mod_chargierkalender_veranstaltung WHERE datum IS NOT NULL GROUP BY datum ORDER BY datum DESC");
$stmt->execute();

$data = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = $row['datum'];
}

echo LibTime::getSemesterMenu(LibTime::getSemestersFromDates($data), LibRequest::getSemester());

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';

echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
echo '<thead>';
echo '<tr><th>Id</th><th>Verein</th><th>Beschreibung</th><th>Datum</th><th></th></tr>';
echo '</thead>';

$period = LibTime::getPeriod(LibRequest::getSemester());

$stmt = LibDb::prepare('SELECT id, datum, beschreibung, verein FROM mod_chargierkalender_veranstaltung WHERE datum IS NULL OR datum = :datum_equal OR (DATEDIFF(datum, :semester_start) >= 0 AND DATEDIFF(datum, :semester_ende) <= 0) ORDER BY datum DESC');
$stmt->bindValue(':datum_equal', $period[0]);
$stmt->bindValue(':semester_start', $period[0]);
$stmt->bindValue(':semester_ende', $period[1]);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<tr>';
    echo '<td>' . $row['id'] . '</td>';
    echo '<td>' . LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($row['verein']))) . '</td>';
    echo '<td>' . LibString::protectXSS((string) $row['beschreibung']) . '</td>';
    echo '<td>' . $row['datum'] . '</td>';
    echo '<td class="tool-column">';
    echo '<a href="index.php?pid=intranet_chargierkalender_adminveranstaltung&amp;id=' . $row['id'] . '"" aria-label="Bearbeiten">';
    echo LibIcon::get('settings');
    echo '</a>';
    echo '</td>';
    echo '</tr>';
}

echo '</table>';

echo '</div>';
echo '</div>';
