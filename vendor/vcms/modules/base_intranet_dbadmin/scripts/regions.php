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
use vcms\LibMessages;
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {
    if (isset($_POST['action']) && $_POST['action'] == 'create') {
        if ($_POST['bezeichnung'] != '') {
            $stmt = LibDb::prepare('INSERT INTO base_region (bezeichnung) VALUES (:bezeichnung)');
            $stmt->bindValue(':bezeichnung', $_POST['bezeichnung']);
            $stmt->execute();
        } else {
            LibMessages::addError('Keine Bezeichnung angegeben.');
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
        if (isset($_POST['id']) && $_POST['id'] != '') {
            $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE region1 = :region OR region2 = :region');
            $stmt->bindValue(':region', $_POST['id'], PDO::PARAM_INT);
            $stmt->execute();
            $stmt->bindColumn('number', $count);
            $stmt->fetch();

            // Is this region still used in base_person?
            if ($count > 0) {
                LibMessages::addError('Diese Region ist bei Personen angegeben.');
            } else {
                $stmt = LibDb::prepare('DELETE FROM base_region WHERE id = :id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();

                LibMessages::addNotification('Region gelöscht.');
            }
        } else {
            LibMessages::addError('Keine Region angegeben.');
        }
    }

    echo '<h1>Region</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr><th>Region</th><th>Anzahl Personen</th><th></th></tr>';
    echo '</thead>';

    $stmt = LibDb::prepare('SELECT bezeichnung,id FROM base_region');
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stmt2 = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE region1 = :region OR region2 = :region');
        $stmt2->bindValue(':region', $row['id'], PDO::PARAM_INT);
        $stmt2->execute();
        $stmt2->bindColumn('number', $count);
        $stmt2->fetch();

        echo '<tr>';
        echo '<td>' .LibString::protectXSS($row['bezeichnung']). '</td>';
        echo '<td>' .$count. ' Personen</td>';
        echo '<td class="tool-column">';
        echo '<form method="post" action="index.php?pid=intranet_admin_regions" class="inline" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="id" value="' .$row['id']. '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '</div>';
    echo '</div>';


    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Neue Region anlegen</h2>';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_admin_regions" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="action" value="create" />';

    LibForm::printTextInput('bezeichnung', 'Bezeichnung', '');
    LibForm::printSubmitButton('Anlegen');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    echo '</section>';
}
