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
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibSecurityManager;
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {
    $orderby = 0;

    if (isset($_POST['orderby'])) {
        $orderby = $_POST['orderby'];
    }

    if (isset($_POST['action']) && $_POST['action'] == 'delete') {
        if (isset($_POST['id']) && $_POST['id'] != '') {
            // Is the editor not an Internetwart?
            if (!in_array('internetwart', LibAuth::getOffices()) && !in_array('datenpflegewart', LibAuth::getOffices())) {
                die('Diese Aktion darf nur von einem Internetwart ausgeführt werden.');
            }

            // Internetwart edge case: he may never be deleted so that there is always an admin in the system
            $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE internetwart=:internetwart');
            $stmt->bindValue(':internetwart', $_POST['id'], PDO::PARAM_INT);
            $stmt->execute();
            $stmt->bindColumn('number', $count);
            $stmt->fetch();

            if ($count > 0) {
                LibMessages::addError('Die Person kann nicht gelöscht werden, weil sie ein Internetwart in mindestens einem Semester ist. Internetwarte können nicht gelöscht werden, weil sie die Administratoren sind und im Extremfall somit kein Administrator im System existiert. Falls diese Person gelöscht werden soll, so muss sie erst manuell von einem Internetwart in allen Semestern aus den Internetwartsposten entfernt werden.');
            } else {
                // Check for usage of the person in other tables
                // Delete those entries first or release them from the member

                // Delete event registrations
                $stmt = LibDb::prepare('DELETE FROM base_veranstaltung_teilnahme WHERE person=:id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();

                // Delete association memberships
                $stmt = LibDb::prepare('DELETE FROM base_verein_mitgliedschaft WHERE mitglied=:id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();

                // Delete semester offices
                foreach (LibSecurityManager::getPossibleOffices() as $office) {
                    $stmt = LibDb::prepare('UPDATE base_semester SET '.$office.' = NULL WHERE '.$office.'=:id');
                    $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                    $stmt->execute();
                }

                // Remove leib father entries
                $stmt = LibDb::prepare('UPDATE base_person SET leibmitglied = NULL WHERE leibmitglied=:id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();

                // Remove spouse entries
                $stmt = LibDb::prepare('UPDATE base_person SET heirat_partner = NULL WHERE heirat_partner=:id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();

                // Delete the member from the database
                $stmt = LibDb::prepare('DELETE FROM base_person WHERE id=:id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();

                LibMessages::addNotification('Datensatz gelöscht');

                // Delete the photo file
                LibImage::deletePersonPhoto($_POST['id']);
            }
        }
    }

    switch ($orderby) {
        case 0:
            $order = 'SUBSTRING(semester_reception, 3) DESC';
            break;
        case 1:
            $order = 'name, vorname, datum_geburtstag ASC';
            break;
        case 2:
            $order = 'gruppe, name, vorname ASC';
            break;
        case 3:
            $order = 'id ASC';
            break;
        default:
            $order = 'SUBSTRING(semester_reception, 3) DESC';
    }

    echo '<h1>Personen</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    if (in_array('internetwart', LibAuth::getOffices()) || in_array('datenpflegewart', LibAuth::getOffices())) {
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<div class="flex flex-wrap justify-start gap-2">';
        echo '<a href="index.php?pid=intranet_admin_person&amp;action=blank" class="ui-btn ui-btn-outline-secondary">Eine neue Person anlegen</a>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_admin_persons" method="post">';
    echo '<fieldset class="flex flex-row flex-wrap items-center gap-2">';

    echo '<label class="sr-only" for="orderby">Sortierung</label>';
    echo '<select id="orderby" name="orderby" class="ui-form-select w-auto" onchange="this.form.submit()">';
    echo '<option value="0" ';

    if (isset($_POST['orderby']) && $_POST['orderby'] == 0) {
        echo 'selected="selected"';
    }

    echo '>Receptionssemester</option>';
    echo '<option value="1" ';

    if (isset($_POST['orderby']) && $_POST['orderby'] == 1) {
        echo 'selected="selected"';
    }

    echo '>Name</option>';
    echo '<option value="2" ';

    if (isset($_POST['orderby']) && $_POST['orderby'] == 2) {
        echo 'selected="selected"';
    }

    echo '>Gruppe</option>';
    echo '<option value="3" ';

    if (isset($_POST['orderby']) && $_POST['orderby'] == 3) {
        echo 'selected="selected"';
    }

    echo '>Id</option>';
    echo '</select>';

    LibForm::printSubmitButtonInline('Sortieren');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr><th>Id</th><th>Präfix</th><th>Name</th><th>Suffix</th><th>Vorname</th><th>Gruppe</th><th>Status</th><th>Reception</th><th></th></tr>';
    echo '</thead>';

    $stmt = LibDb::prepare('SELECT * FROM base_person ORDER BY ' .$order);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<tr>';
        echo '<td>' .$row['id']. '</td>';
        echo '<td>' .LibString::protectXSS($row['praefix']). '</td>';
        echo '<td>' .LibString::protectXSS($row['name']). '</td>';
        echo '<td>' .LibString::protectXSS($row['suffix']). '</td>';
        echo '<td>' .LibString::protectXSS($row['vorname']). '</td>';
        echo '<td>' .LibString::protectXSS($row['gruppe']). '</td>';
        echo '<td>' .LibString::protectXSS($row['status']). '</td>';
        echo '<td>' .LibString::protectXSS((string) $row['semester_reception']). '</td>';
        echo '<td class="tool-column">';
        echo '<a href="index.php?pid=intranet_admin_person&amp;id=' .$row['id']. '">';
        echo '<i class="fa fa-cog" aria-hidden="true"></i>';
        echo '</a>';
        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';

    echo '</div>';
    echo '</div>';
}
