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
        if (isset($_POST['bezeichnung']) && $_POST['bezeichnung'] != '') {
            $stmt = LibDb::prepare('INSERT INTO base_gruppe (bezeichnung, beschreibung) VALUES (:bezeichnung, :beschreibung)');
            $stmt->bindValue(':bezeichnung', $_POST['bezeichnung']);
            $stmt->bindValue(':beschreibung', $_POST['beschreibung']);
            $stmt->execute();
        } else {
            LibMessages::addError('Keine Gruppe angegeben.');
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
        if ($_POST['bezeichnung'] != '' && $_POST['bezeichnung'] != 'F' && $_POST['bezeichnung'] != 'B' && $_POST['bezeichnung'] != 'P' && $_POST['bezeichnung'] != 'C' && $_POST['bezeichnung'] != 'X' && $_POST['bezeichnung'] != 'T' && $_POST['bezeichnung'] != 'G' && $_POST['bezeichnung'] != 'W' && $_POST['bezeichnung'] != 'V' && $_POST['bezeichnung'] != 'Y') {
            $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE gruppe = :gruppe');
            $stmt->bindValue(':gruppe', $_POST['bezeichnung']);
            $stmt->execute();
            $stmt->bindColumn('number', $count);
            $stmt->fetch();

            // Is this group still used in base_person?
            if ($count > 0) {
                LibMessages::addError('Diese Gruppe wird von Mitgliedern verwendet.');
            } else {
                $stmt = LibDb::prepare('DELETE FROM base_gruppe WHERE bezeichnung = :bezeichnung');
                $stmt->bindValue(':bezeichnung', $_POST['bezeichnung']);
                $stmt->execute();

                LibMessages::addNotification('Gruppe gelöscht.');
            }
        } else {
            LibMessages::addError('Keine Gruppe angegeben.');
        }
    }

    echo '<h1>Gruppen</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr><th>Bezeichnung</th><th>Beschreibung</th><th></th></tr>';
    echo '</thead>';

    $stmt = LibDb::prepare('SELECT * FROM base_gruppe');
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<tr>';
        echo '<td>' .LibString::protectXSS($row['bezeichnung']). '</td>';
        echo '<td>' .LibString::protectXSS((string) $row['beschreibung']). '</td>';
        echo '<td class="tool-column">';

        if ($row['bezeichnung'] != 'F' && $row['bezeichnung'] != 'B' && $row['bezeichnung'] != 'P' && $row['bezeichnung'] != 'X' && $row['bezeichnung'] != 'T' && $row['bezeichnung'] != 'C' && $row['bezeichnung'] != 'G' && $row['bezeichnung'] != 'W' && $row['bezeichnung'] != 'V' && $row['bezeichnung'] != 'Y') {
            echo '<form method="post" action="index.php?pid=intranet_admin_groups" class="inline" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
            echo '<input type="hidden" name="action" value="delete" />';
            echo '<input type="hidden" name="bezeichnung" value="' .LibString::protectXSS($row['bezeichnung']). '" />';
            echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            echo '</form>';
        }

        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '</div>';
    echo '</div>';


    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Neue Gruppe anlegen</h2>';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_admin_groups" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="action" value="create" />';

    LibForm::printTextInput('bezeichnung', 'Bezeichnung (1 Buchstabe)', '');
    LibForm::printTextInput('beschreibung', 'Beschreibung', '');
    LibForm::printSubmitButton('Anlegen');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    echo '</section>';
}
