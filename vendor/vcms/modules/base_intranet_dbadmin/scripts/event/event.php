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

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {

    $id = '';

    if (isset($_REQUEST['id'])) {
        $id = $_REQUEST['id'];
    }

    $action = '';

    if (isset($_REQUEST['action'])) {
        $action = $_REQUEST['action'];
    }

    $eventRow = [];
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
        $eventRow['id'] = '';
        $eventRow['datum'] = @date('Y-m-d H:i:s');
        $eventRow['datum_ende'] = '';
        $eventRow['titel'] = 'Titel angeben!';
        $eventRow['spruch'] = '';
        $eventRow['beschreibung'] = '';
        $eventRow['status'] = '';
        $eventRow['ort'] = '';
        $eventRow['fb_eventid'] = '';
        $eventRow['intern'] = LibGenericStorage::loadValue('base_core', 'event_preselect_intern');
    }
    // Data was entered with blank, now being saved
    elseif ($action == 'insert') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $valueArray = $_REQUEST;
        $valueArray['datum'] = LibTime::assureMysqlDateTime($valueArray['datum']);
        $valueArray['datum_ende'] = LibTime::assureMysqlDateTime($valueArray['datum_ende']);

        if ($valueArray['datum_ende'] != '0000-00-00 00:00:00' &&
                $valueArray['datum_ende'] != '' &&
                $valueArray['datum_ende'] < $valueArray['datum']) {
            $valueArray['datum_ende'] = '';
            LibMessages::addError('Das Enddatum liegt vor dem Startdatum.');
        }

        $eventRow = LibDb::insertRow($fields, $valueArray, 'base_veranstaltung', ['id' => '']);
    }
    // Existing data is being modified
    elseif ($action == 'update') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $valueArray = $_REQUEST;
        $valueArray['datum'] = LibTime::assureMysqlDateTime($valueArray['datum']);
        $valueArray['datum_ende'] = LibTime::assureMysqlDateTime($valueArray['datum_ende']);

        if ($valueArray['datum_ende'] != '0000-00-00 00:00:00' &&
                $valueArray['datum_ende'] != '' &&
                $valueArray['datum_ende'] < $valueArray['datum']) {
            $valueArray['datum_ende'] = '';
            LibMessages::addError('Das Enddatum liegt vor dem Startdatum.');
        }

        $eventRow = LibDb::updateRow($fields, $valueArray, 'base_veranstaltung', ['id' => $id]);
    } else {
        $stmt = LibDb::prepare('SELECT * FROM base_veranstaltung WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $eventRow = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    if (LibEvent::hasBannedTitle($id)) {
        LibMessages::addError('Der Veranstaltungstitel ist nicht optimal.');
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
    if ($eventRow['id'] != '') {
        echo '<form method="post" action="index.php?pid=intranet_admin_events" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="id" value="' .$eventRow['id']. '" />';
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
    echo '<input type="hidden" name="formType" value="eventData" />';
    echo '<input type="hidden" name="id" value="' .$eventRow['id']. '" />';

    LibForm::printTextInput('id', 'Id', $eventRow['id'], 'text', true);
    LibForm::printDateTimeInput('datum', 'Beginn (Uhrzeit 00:00 = ganztägig)', $eventRow['datum']);
    LibForm::printDateTimeInput('datum_ende', 'Ende (optional, Uhrzeit 00:00 = ganztägig)', $eventRow['datum_ende']);
    LibForm::printTextInput('titel', 'Titel', $eventRow['titel']);
    LibForm::printTextInput('spruch', 'Spruch', $eventRow['spruch']);
    LibForm::printTextarea('beschreibung', 'Beschreibung', $eventRow['beschreibung']);
    LibForm::printTextInput('status', 'Status (Maximal 2 Buchstaben, z. B. ho oder o)', $eventRow['status']);
    LibForm::printTextInput('ort', 'Ort', $eventRow['ort']);
    LibForm::printTextInput('fb_eventid', '<i class="fa fa-facebook-official" aria-hidden="true"></i> Event-Id', $eventRow['fb_eventid']);
    LibForm::printBoolSelectBox('intern', 'Intern', $eventRow['intern']);

    echo '<input type="hidden" name="form_complete" value="1" />';

    LibForm::printSubmitButton('Speichern');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
}
