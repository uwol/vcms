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
use vcms\LibForm;
use vcms\LibGallery;
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


/*
* deletion
*/
if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    if (LibGallery::hasFotowartPrivilege(LibAuth::getOffices())) {
        if (isset($_POST['id']) && LibString::isDigits($_POST['id'])) {
            $pictures = LibGallery::getPictures($_POST['id'], 2);

            foreach ($pictures as $picture) {
                LibImage::deleteEventPhoto(LibValue::id($_POST['id']), LibValue::text($picture));
            }

            LibMessages::addNotification('Die Galerie wurde gelöscht.');
        }
    }
}


echo '<h1>Foto-Verwaltung</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<section class="flex flex-col gap-4">';
echo '<h2>Galerie anlegen</h2>';
echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=event_admin_galerie" method="post">';
echo '<fieldset>';

LibForm::printEventDropDownBox('id', 'Veranstaltung', '', false);
LibForm::printSubmitButton('Galerie anlegen &frasl; bearbeiten');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
echo '</section>';


echo '<section class="flex flex-col gap-4">';
echo '<h2>Bestehende Galerien</h2>';

$eventPhotosDir = 'custom/veranstaltungsfotos';

$files = array_diff(scandir($eventPhotosDir), ['.', '..']);
$folders = [];

foreach ($files as $file) {
    if (is_dir($eventPhotosDir. '/' .$file)) {
        $folders[] = $file;
    }
}

rsort($folders);
reset($folders);

// semester selection
$stmt = LibDb::prepare("SELECT id, DATE_FORMAT(datum, '%Y-%m-01') AS datum FROM base_veranstaltung WHERE datum IS NOT NULL ORDER BY datum DESC");
$stmt->execute();

$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    if (in_array($row['id'], $folders)) {
        $data[] = $row['datum'];
    }
}

echo LibTime::getSemesterMenu(LibTime::getSemestersFromDates($data), LibValue::text(LibRequest::getSemester()));


//list events
echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
echo '<thead>';
echo '<tr><th>Bild</th><th>Titel</th><th>Datum</th><th></th></tr>';
echo '</thead>';

$period = LibTime::getPeriod(LibValue::text(LibRequest::getSemester()));

$stmt = LibDb::prepare('SELECT * FROM base_veranstaltung WHERE datum IS NULL OR datum = :datum_equal OR (DATEDIFF(datum, :semester_start) >= 0 AND DATEDIFF(datum, :semester_ende) < 0) ORDER BY datum DESC');
$stmt->bindValue(':datum_equal', $period[0]);
$stmt->bindValue(':semester_start', $period[0]);
$stmt->bindValue(':semester_ende', $period[1]);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    // is there a gallery for the event?
    if (in_array($row['id'], $folders)) {
        echo '<tr>';
        echo '<td class="img-column">';

        //are there images?
        if (LibGallery::hasPictures(LibValue::id($row['id']), 2)) {
            echo '<div class="ui-card ui-card-img">';
            echo '<div class="img-frame">';
            echo '<a href="index.php?pid=event_admin_galerie&amp;id=' .$row['id']. '">';
            echo '<img ';

            //are there pooled images?
            if (LibGallery::getPictures(LibValue::id($row['id']), 2) > LibGallery::getPictures(LibValue::id($row['id']), 1)) {
                echo 'class="private"';
            }

            echo ' src="api.php?iid=event_picture&amp;eventid=' .$row['id']. '&amp;id=' .LibGallery::getFirstVisiblePictureId(LibValue::id($row['id']), 2). '" alt="Foto" />';
            echo '</a>';
            echo '</div>';
            echo '</div>';
        }

        echo '</td>';
        echo '<td>' .LibString::protectXSS((string) $row['titel']). '</td>';
        echo '<td>' .$row['datum']. '</td>';
        echo '<td class="tool-column">';
        echo '<a href="index.php?pid=event_admin_galerie&amp;id=' .$row['id']. '">';
        echo '<i class="fa fa-cog" aria-hidden="true"></i>';
        echo '</a>';
        echo '</td>';
        echo '</tr>';
    }
}

echo '</table>';
echo '</section>';
