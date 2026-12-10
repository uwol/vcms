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
use vcms\LibCronjobs;
use vcms\LibDb;
use vcms\LibForm;
use vcms\LibIcon;
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibSecurityManager;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

$order = 0;

if (isset($_POST['order'])) {
    $order = $_POST['order'];
}

if (isset($_POST['action']) && $_POST['action'] == 'delete') {
    if (isset($_POST['id']) && $_POST['id'] != '') {
        // Only an Internetwart or a Datenpflegewart may delete persons
        if (!in_array('internetwart', LibAuth::getOffices()) && !in_array('datenpflegewart', LibAuth::getOffices())) {
            die('Diese Aktion darf nur von einem Internetwart ausgeführt werden.');
        }

        // A person who was Internetwart in any semester is never deleted, so that an admin always remains
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE internetwart=:internetwart');
        $stmt->bindValue(':internetwart', $_POST['id'], PDO::PARAM_INT);
        $stmt->execute();
        $count = LibDb::fetchValue($stmt, 'number');

        if ($count > 0) {
            LibMessages::addError('Die Person kann nicht gelöscht werden, weil sie ein Internetwart in mindestens einem Semester ist. Internetwarte können nicht gelöscht werden, weil sie die Administratoren sind und im Extremfall somit kein Administrator im System existiert. Falls diese Person gelöscht werden soll, so muss sie erst manuell von einem Internetwart in allen Semestern aus den Internetwartsposten entfernt werden.');
        } else {
            // The tables are MyISAM without foreign keys, so the references are deleted or released first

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
                $stmt = LibDb::prepare('UPDATE base_semester SET ' . $office . ' = NULL WHERE ' . $office . '=:id');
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

            // Delete passkeys and open links, so that a later person with the same id cannot use them
            foreach (['sys_auth_passkey', 'sys_auth_token'] as $table) {
                $stmt = LibDb::prepare('DELETE FROM ' . $table . ' WHERE person=:id');
                $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                $stmt->execute();
            }

            // Delete the personal data of the modules, as far as they are installed; news keep their text
            $moduleReferences = [
                ['mod_chargierkalender_teilnahme', 'mitglied', 'delete'],
                ['mod_reservierung_reservierung', 'person', 'delete'],
                ['mod_rundbrief_empfaenger', 'id', 'delete'],
                ['mod_zipfelranking_anzahl', 'id', 'delete'],
                ['mod_news_news', 'autor', 'release'],
                ['mod_news_news', 'betroffenesmitglied', 'release'],
            ];

            foreach ($moduleReferences as [$table, $column, $action]) {
                if (LibCronjobs::tableExists($table)) {
                    $sql = $action == 'delete'
                        ? 'DELETE FROM ' . $table . ' WHERE ' . $column . '=:id'
                        : 'UPDATE ' . $table . ' SET ' . $column . ' = NULL WHERE ' . $column . '=:id';

                    $stmt = LibDb::prepare($sql);
                    $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
                    $stmt->execute();
                }
            }

            $stmt = LibDb::prepare('DELETE FROM base_person WHERE id=:id');
            $stmt->bindValue(':id', $_POST['id'], PDO::PARAM_INT);
            $stmt->execute();

            LibMessages::addNotification('Datensatz gelöscht');

            LibImage::deletePersonPhoto(LibValue::id($_POST['id']));
        }
    }
}

switch ($order) {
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

echo '<label class="sr-only" for="order">Sortierung</label>';
echo '<select id="order" name="order" class="ui-form-select w-auto" data-submit-on-change>';
echo '<option value="0" ';

if (isset($_POST['order']) && $_POST['order'] == 0) {
    echo 'selected="selected"';
}

echo '>Receptionssemester</option>';
echo '<option value="1" ';

if (isset($_POST['order']) && $_POST['order'] == 1) {
    echo 'selected="selected"';
}

echo '>Name</option>';
echo '<option value="2" ';

if (isset($_POST['order']) && $_POST['order'] == 2) {
    echo 'selected="selected"';
}

echo '>Gruppe</option>';
echo '<option value="3" ';

if (isset($_POST['order']) && $_POST['order'] == 3) {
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

$stmt = LibDb::prepare('SELECT id, praefix, name, suffix, vorname, gruppe, status, semester_reception FROM base_person ORDER BY ' . $order);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<tr>';
    echo '<td>' . $row['id'] . '</td>';
    echo '<td>' . LibString::protectXSS($row['praefix']) . '</td>';
    echo '<td>' . LibString::protectXSS($row['name']) . '</td>';
    echo '<td>' . LibString::protectXSS($row['suffix']) . '</td>';
    echo '<td>' . LibString::protectXSS($row['vorname']) . '</td>';
    echo '<td>' . LibString::protectXSS($row['gruppe']) . '</td>';
    echo '<td>' . LibString::protectXSS($row['status']) . '</td>';
    echo '<td>' . LibString::protectXSS((string) $row['semester_reception']) . '</td>';
    echo '<td class="tool-column">';
    echo '<a href="index.php?pid=intranet_admin_person&amp;id=' . $row['id'] . '"" aria-label="Bearbeiten">';
    echo LibIcon::get('settings');
    echo '</a>';
    echo '</td>';
    echo '</tr>';
}

echo '</table>';

echo '</div>';
echo '</div>';
