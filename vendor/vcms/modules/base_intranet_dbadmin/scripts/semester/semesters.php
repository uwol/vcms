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
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {
    /**
    * perform deletion
    */
    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        if (isset($_POST['semester']) && $_POST['semester'] != '') {
            $stmt = LibDb::prepare('SELECT internetwart FROM base_semester WHERE semester=:semester');
            $stmt->bindValue(':semester', $_POST['semester']);
            $stmt->execute();
            $stmt->bindColumn('internetwart', $internetwart);
            $stmt->fetch();

            // Is no Internetwart given in the semester to be deleted?
            if ($internetwart == '' || $internetwart == 0) {
                // Delete from the database
                $stmt = LibDb::prepare('DELETE FROM base_semester WHERE semester=:semester');
                $stmt->bindValue(':semester', $_POST['semester']);
                $stmt->execute();

                LibMessages::addNotification('Datensatz gelöscht');

                // Delete semester cover
                LibImage::deleteSemesterCover($_POST['semester']);
            } else {
                LibMessages::addError('Das Semester kann nicht gelöscht werden, da es einen Internetwart-Eintrag enthält. Um das Semester zu löschen, muss erst von einem Internetwart der Internetwarteintrag aus dem Semester ausgetragen werden.');
            }
        }
    }

    echo '<h1>Semester</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<div class="flex flex-wrap justify-start gap-2">';
    echo '<a href="index.php?pid=intranet_admin_semester&amp;action=blank" class="ui-btn ui-btn-outline-secondary">Ein neues Semester anlegen</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr><th>Semester</th><th>Senior</th><th>Fuchsmajor</th><th>Internetwart</th><th></th></tr>';
    echo '</thead>';

    $stmt = LibDb::prepare('SELECT * FROM base_semester ORDER BY SUBSTRING(semester,3) DESC');
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<tr>';
        echo '<td>' .$row['semester']. '</td>';
        echo '<td>' .LibString::protectXSS(LibPerson::getNameString($row['senior'], 5)). '</td>';
        echo '<td>' .LibString::protectXSS(LibPerson::getNameString($row['fuchsmajor'], 5)). '</td>';
        echo '<td>' .LibString::protectXSS(LibPerson::getNameString($row['internetwart'], 5)). '</td>';
        echo '<td class="tool-column">';
        echo '<a href="index.php?pid=intranet_admin_semester&amp;semester=' .$row['semester']. '">';
        echo '<i class="fa fa-cog" aria-hidden="true"></i>';
        echo '</a>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '</div>';
    echo '</div>';
}
