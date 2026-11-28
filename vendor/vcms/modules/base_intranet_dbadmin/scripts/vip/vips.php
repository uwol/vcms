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
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {
    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        if (isset($_POST['id']) && $_POST['id'] != '') {
            // Delete from the database
            $stmt = LibDb::prepare('DELETE FROM base_vip WHERE id=:id');
            $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
            $stmt->execute();

            LibMessages::addNotification('Datensatz gelöscht.');
        }
    }

    echo '<h1>Vips</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<div class="flex flex-wrap justify-start gap-2">';
    echo '<a href="index.php?pid=intranet_admin_vip&amp;action=blank" class="ui-btn ui-btn-outline-secondary">Einen neuen Vip anlegen</a>';
    echo '</div>';
    echo '</div>';
    echo '</div>';


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr><th>Id</th><th>Praefix</th><th>Name</th><th>Suffix</th><th>Vorname</th><th></th></tr>';
    echo '</thead>';

    $stmt = LibDb::prepare('SELECT * FROM base_vip ORDER BY name');
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<tr>';
        echo '<td>' .$row['id']. '</td>';
        echo '<td>' .LibString::protectXSS($row['praefix']). '</td>';
        echo '<td>' .LibString::protectXSS($row['name']). '</td>';
        echo '<td>' .LibString::protectXSS($row['suffix']). '</td>';
        echo '<td>' .LibString::protectXSS($row['vorname']). '</td>';
        echo '<td class="tool-column">';
        echo '<a href="index.php?pid=intranet_admin_vip&amp;id=' .$row['id']. '">';
        echo '<i class="fa fa-cog" aria-hidden="true"></i>';
        echo '</a>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '</div>';
    echo '</div>';
}
