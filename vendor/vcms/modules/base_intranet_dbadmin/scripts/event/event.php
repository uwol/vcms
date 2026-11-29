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
use vcms\LibEvent;
use vcms\LibForm;
use vcms\LibGenericStorage;
use vcms\LibMessages;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}



$id = '';

if (isset($_REQUEST['id'])) {
    $id = $_REQUEST['id'];
}

$action = '';

if (isset($_REQUEST['action'])) {
    $action = $_REQUEST['action'];
}

$event = [];
// Specify the fields of the table -> metadata
$fields = ['titel', 'datum', 'datum_ende', 'spruch', 'beschreibung', 'status', 'ort', 'fb_eventid', 'intern'];

/**
*
* Perform different actions on the database, depending on the context
* defined by action
*
*/

// New event, empty record
if ($action == 'blank') {
    $event['id'] = '';
    $event['datum'] = @date('Y-m-d H:i:s');
    $event['datum_ende'] = '';
    $event['titel'] = 'Titel angeben!';
    $event['spruch'] = '';
    $event['beschreibung'] = '';
    $event['status'] = '';
    $event['ort'] = '';
    $event['fb_eventid'] = '';
    $event['intern'] = LibGenericStorage::loadValue('base_core', 'event_preselect_intern');
}
// Data was entered with blank, now being saved
elseif ($action == 'insert') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $values = $_REQUEST;
    $values['datum'] = LibTime::assureMysqlDateTime($values['datum']);
    $values['datum_ende'] = LibTime::assureMysqlDateTime($values['datum_ende']);

    if ($values['datum_ende'] != '0000-00-00 00:00:00' &&
            $values['datum_ende'] != '' &&
            $values['datum_ende'] < $values['datum']) {
        $values['datum_ende'] = '';
        LibMessages::addError('Das Enddatum liegt vor dem Startdatum.');
    }

    $event = LibDb::insertRow($fields, $values, 'base_veranstaltung', ['id' => '']);
}
// Existing data is being modified
elseif ($action == 'update') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $values = $_REQUEST;
    $values['datum'] = LibTime::assureMysqlDateTime($values['datum']);
    $values['datum_ende'] = LibTime::assureMysqlDateTime($values['datum_ende']);

    if ($values['datum_ende'] != '0000-00-00 00:00:00' &&
            $values['datum_ende'] != '' &&
            $values['datum_ende'] < $values['datum']) {
        $values['datum_ende'] = '';
        LibMessages::addError('Das Enddatum liegt vor dem Startdatum.');
    }

    $event = LibDb::updateRow($fields, $values, 'base_veranstaltung', ['id' => $id]);
} else {
    $stmt = LibDb::prepare('SELECT * FROM base_veranstaltung WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $event = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (LibEvent::hasBannedTitle(LibValue::id($id))) {
    LibMessages::addError('Der Veranstaltungstitel ist nicht optimal.');
}

// An unknown id
if (!is_array($event)) {
    echo '<h1>Veranstaltung</h1>';
    echo '<p>Die Veranstaltung existiert nicht.</p>';
    return;
}

/**
*
* Introductory text
*
*/

echo '<h1>Veranstaltung</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<p>Hier können sämtliche Daten einer Veranstaltung bearbeitet werden.</p>';
echo '<hr />';

/**
*
* Deletion option
*
*/
if ($event['id'] != '') {
    echo '<form method="post" action="index.php?pid=intranet_admin_events" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
    echo '<input type="hidden" name="action" value="delete" />';
    echo '<input type="hidden" name="id" value="' .$event['id']. '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i> Datensatz löschen</button>';
    echo '</form>';
}

/**
*
* Start form output
*
*/

if ($action == 'blank') {
    $extraActionParam = '&amp;action=insert';
} else {
    $extraActionParam = '&amp;action=update';
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_admin_event' .$extraActionParam. '" method="post">';
echo '<fieldset>';
echo '<input type="hidden" name="form" value="data" />';
echo '<input type="hidden" name="id" value="' .$event['id']. '" />';

LibForm::printTextInput('id', 'Id', $event['id'], 'text', true);
LibForm::printDateTimeInput('datum', 'Beginn (Uhrzeit 00:00 = ganztägig)', $event['datum']);
LibForm::printDateTimeInput('datum_ende', 'Ende (optional, Uhrzeit 00:00 = ganztägig)', $event['datum_ende']);
LibForm::printTextInput('titel', 'Titel', $event['titel']);
LibForm::printTextInput('spruch', 'Spruch', $event['spruch']);
LibForm::printTextarea('beschreibung', 'Beschreibung', $event['beschreibung']);
LibForm::printTextInput('status', 'Status (Maximal 2 Buchstaben, z. B. ho oder o)', $event['status']);
LibForm::printTextInput('ort', 'Ort', $event['ort']);
LibForm::printTextInput('fb_eventid', '<i class="fa fa-facebook-official" aria-hidden="true"></i> Event-Id', $event['fb_eventid']);
LibForm::printBoolSelectBox('intern', 'Intern', LibValue::id($event['intern']));

echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
