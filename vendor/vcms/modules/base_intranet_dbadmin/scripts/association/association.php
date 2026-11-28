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

    $array = [];
    // Specify the fields of the table -> metadata
    $fields = ['name', 'kuerzel', 'aktivitas', 'ahahschaft', 'titel', 'rang', 'dachverband', 'dachverbandnr', 'zusatz1', 'strasse1', 'ort1', 'plz1', 'land1', 'telefon1', 'anschreiben_zusenden', 'mutterverein', 'fusioniertin', 'datum_gruendung', 'webseite', 'wahlspruch', 'farbenstrophe', 'farbenstrophe_inoffiziell', 'fuchsenstrophe', 'bundeslied', 'farbe1', 'farbe2', 'farbe3', 'farbe4', 'beschreibung'];

    /**
    *
    * Perform different actions on the database, depending on the context
    * defined by action
    *
    */

    // New association, empty record
    if ($action == 'blank') {
        foreach ($fields as $field) {
            $array[$field] = '';
        }

        $array['id'] = '';
        $array['name'] = 'Namen angeben!';
        $array['aktivitas'] = 1;
        $array['ahahschaft'] = 1;
        $array['anschreiben_zusenden'] = 1;
        $array['datum_adresse1_stand'] = '';
    }
    // Data was entered with blank, now being saved
    elseif ($action == 'insert') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $valueArray = $_REQUEST;
        $valueArray['datum_gruendung'] = LibTime::assureMysqlDate($valueArray['datum_gruendung']);
        $array = LibDb::insertRow($fields, $valueArray, 'base_verein', ['id' => '']);
        updateAddressAsOf('base_verein', 'datum_adresse1_stand', $array['id']);
    }
    // Existing data is being modified
    elseif ($action == 'update') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $stmt = LibDb::prepare('SELECT * FROM base_verein WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $array = $stmt->fetch(PDO::FETCH_ASSOC);

        // Detect address changes and record them in the as-of field
        if ($_REQUEST['strasse1'] != $array['strasse1'] || $_REQUEST['ort1'] != $array['ort1'] || $_REQUEST['plz1'] != $array['plz1']) {
            updateAddressAsOf('base_verein', 'datum_adresse1_stand', $array['id']);
        }

        $valueArray = $_REQUEST;
        $valueArray['datum_gruendung'] = LibTime::assureMysqlDate($valueArray['datum_gruendung']);
        $array = LibDb::updateRow($fields, $valueArray, 'base_verein', ['id' => $id]);
    } else {
        $stmt = LibDb::prepare('SELECT * FROM base_verein WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $array = $stmt->fetch(PDO::FETCH_ASSOC);
    }



    /**
    *
    * Introductory text
    *
    */

    echo '<h1>Verein</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    /**
    *
    * Deletion option
    *
    */
    if ($array['id'] != '') {
        echo '<form method="post" action="index.php?pid=intranet_admin_associations" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="id" value="' .$array['id']. '" />';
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
    echo '<form action="index.php?pid=intranet_admin_association' .$extraActionParam. '" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="formType" value="associationData" />';
    echo '<input type="hidden" name="id" value="' .$array['id']. '" />';

    LibForm::printTextInput('id', 'Id', $array['id'], 'text', true);
    LibForm::printTextInput('name', 'Name', $array['name']);
    LibForm::printTextInput('kuerzel', 'Kürzel', $array['kuerzel']);

    LibForm::printBoolSelectBox('aktivitas', 'Aktivitas', $array['aktivitas']);
    LibForm::printBoolSelectBox('ahahschaft', 'Altherrenschaft', $array['ahahschaft']);

    LibForm::printTextInput('titel', 'Titel', $array['titel']);
    LibForm::printTextInput('rang', 'Rang', $array['rang']);
    LibForm::printTextInput('dachverband', 'Dachverband', $array['dachverband']);
    LibForm::printTextInput('dachverbandnr', 'Dachverbandnummer', $array['dachverbandnr']);
    LibForm::printTextInput('zusatz1', 'Zusatz', $array['zusatz1']);
    LibForm::printTextInput('strasse1', 'Strasse', $array['strasse1']);
    LibForm::printTextInput('ort1', 'Ort', $array['ort1']);
    LibForm::printTextInput('plz1', 'Plz', $array['plz1']);
    LibForm::printTextInput('land1', 'Land', $array['land1']);
    LibForm::printDateInput('datum_adresse1_stand', 'Stand', $array['datum_adresse1_stand'], true);
    LibForm::printTextInput('telefon1', 'Telefon 1', $array['telefon1']);

    LibForm::printBoolSelectBox('anschreiben_zusenden', 'Anschreiben zusenden', $array['anschreiben_zusenden']);
    LibForm::printAssociationsDropDownBox('mutterverein', 'Mutterverein', $array['mutterverein']);
    LibForm::printAssociationsDropDownBox('fusioniertin', 'Fusioniert in', $array['fusioniertin']);

    LibForm::printDateInput('datum_gruendung', 'Gründungsdatum', $array['datum_gruendung']);
    LibForm::printTextInput('webseite', 'Webseite', $array['webseite']);
    LibForm::printTextInput('wahlspruch', 'Wahlspruch', $array['wahlspruch']);
    LibForm::printTextarea('farbenstrophe', 'Farbenstrophe', $array['farbenstrophe']);
    LibForm::printTextarea('farbenstrophe_inoffiziell', 'inoffizielle Farbenstrophe', $array['farbenstrophe_inoffiziell']);
    LibForm::printTextarea('fuchsenstrophe', 'Fuchsenstrophe', $array['fuchsenstrophe']);
    LibForm::printTextarea('bundeslied', 'Bundeslied', $array['bundeslied']);

    LibForm::printTextInput('farbe1', 'Farbe 1', $array['farbe1']);
    LibForm::printTextInput('farbe2', 'Farbe 2', $array['farbe2']);
    LibForm::printTextInput('farbe3', 'Farbe 3', $array['farbe3']);
    LibForm::printTextInput('farbe4', 'Farbe 4', $array['farbe4']);

    LibForm::printTextarea('beschreibung', 'Beschreibung', $array['beschreibung']);

    echo '<input type="hidden" name="form_complete" value="1" />';

    LibForm::printSubmitButton('Speichern');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
}

function updateAddressAsOf($table, $field, $id)
{
    $stmt = LibDb::prepare('UPDATE ' .$table. ' SET ' .$field. '=NOW() WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}
