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
use vcms\LibIcon;
use vcms\LibMessages;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

/*
* Actions
*/

$array = [];
$fields = ['datum', 'beschreibung', 'verein'];

$id = '';

$action = '';
// A new record is opened with a link, every change arrives by POST
if (isset($_POST['action'])) {
    $action = $_POST['action'];
} elseif (($_GET['action'] ?? '') == 'blank') {
    $action = 'blank';
}

if (isset($_REQUEST['id'])) {
    $id = $_REQUEST['id'];
}

// New event: an empty record dated now
if ($action == 'blank') {
    foreach ($fields as $field) {
        $array[$field] = '';
    }

    $array['id'] = '';
    $array['datum'] = @date('Y-m-d H:i:s');
} elseif ($action == 'insert') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $values = $_POST;
    $values['datum'] = LibTime::assureMysqlDateTime($values['datum']);

    $array = LibDb::insertRow($fields, $values, 'mod_chargierkalender_veranstaltung', ['id' => '']);
    LibMessages::addNotification('Die Chargierveranstaltung wurde gespeichert.');
} elseif ($action == 'update') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $values = $_POST;
    $values['datum'] = LibTime::assureMysqlDateTime($values['datum']);

    $array = LibDb::updateRow($fields, $values, 'mod_chargierkalender_veranstaltung', ['id' => $id]);
    LibMessages::addNotification('Die Chargierveranstaltung wurde gespeichert.');
} else {
    $stmt = LibDb::prepare('SELECT id, datum, beschreibung, verein FROM mod_chargierkalender_veranstaltung WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $array = $stmt->fetch(PDO::FETCH_ASSOC);
}

/*
* Output
*/

echo '<h1>Chargierveranstaltung</h1>';

// An unknown id
if (!is_array($array)) {
    echo '<p>Die Chargierveranstaltung existiert nicht.</p>';
    return;
}

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

if ($array['id'] != '') {
    echo '<form method="post" action="index.php?pid=intranet_chargierkalender_adminliste" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
    echo '<input type="hidden" name="action" value="delete" />';
    echo '<input type="hidden" name="id" value="' . $array['id'] . '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer">' . LibIcon::get('trash-2') . ' Datensatz löschen</button>';
    echo '</form>';
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_chargierkalender_adminveranstaltung" method="post">';
echo '<fieldset>';

echo '<input type="hidden" name="form" value="data" />';
echo '<input type="hidden" name="action" value="' . ($action == 'blank' ? 'insert' : 'update') . '" />';
echo '<input type="hidden" name="id" value="' . $array['id'] . '" />';

LibForm::printTextInput('id', 'Id', $array['id'], 'text', true);
LibForm::printDateTimeInput('datum', 'Datum und Uhrzeit (00:00 = ganztägig)', $array['datum']);
LibForm::printAssociationsDropDownBox('verein', 'Verein', LibValue::id($array['verein']), true, false);
LibForm::printTextInput('beschreibung', 'Beschreibung', $array['beschreibung']);

echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
