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
use vcms\LibPerson;
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {

    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        if (isset($_POST['verein']) && $_POST['verein'] != '' && isset($_POST['mitglied']) && $_POST['mitglied'] != '') {
            // Delete the membership from the database
            $stmt = LibDb::prepare('DELETE FROM base_verein_mitgliedschaft WHERE verein=:verein AND mitglied=:mitglied');
            $stmt->bindValue(':verein', $_POST['verein'], PDO::PARAM_INT);
            $stmt->bindValue(':mitglied', $_POST['mitglied'], PDO::PARAM_INT);
            $stmt->execute();

            LibMessages::addNotification('Datensatz gelöscht.');
        }
    }

    echo '<h1>Vereinsmitgliedschaften</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<div class="flex flex-wrap justify-start gap-2">';
    echo '<a href="index.php?pid=intranet_admin_membership&amp;action=blank" class="ui-btn ui-btn-outline-secondary">Eine neue Vereinsmitgliedschaft anlegen</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr><th>Verein</th><th>Mitglied</th><th></th></tr>';
    echo '</thead>';

    $stmt = LibDb::prepare('SELECT * FROM base_verein_mitgliedschaft,base_verein WHERE base_verein_mitgliedschaft.verein = base_verein.id ORDER BY base_verein.titel ASC');
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<tr>';
        echo '<td>' .LibString::protectXSS($row['titel']). ' ' .LibString::protectXSS($row['name']). '</td>';
        echo '<td>' .LibString::protectXSS(LibPerson::getNameString($row['mitglied'], 7)). '</td>';
        echo '<td class="tool-column">';
        echo '<a href="index.php?pid=intranet_admin_membership&amp;verein=' .$row['verein']. '&amp;mitglied=' .$row['mitglied']. '">';
        echo '<i class="fa fa-cog" aria-hidden="true"></i>';
        echo '</a>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '</div>';
    echo '</div>';
}
