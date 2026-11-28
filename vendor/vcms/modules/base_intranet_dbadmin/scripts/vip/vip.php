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
    $fields = ['praefix', 'name', 'suffix', 'vorname', 'anrede', 'titel', 'rang', 'zusatz1', 'strasse1', 'plz1', 'ort1', 'land1', 'telefon1', 'status', 'grund', 'bemerkung'];

    /**
    *
    * Perform different actions on the database, depending on the context
    * defined by action
    *
    */

    // New record, empty dataset
    if ($action == 'blank') {
        foreach ($fields as $field) {
            $array[$field] = '';
        }

        $array['id'] = '';
        $array['name'] = 'Namen angeben!';
        $array['datum_adresse1_stand'] = '';
    }
    // Data was entered with blank, now being saved
    elseif ($action == 'insert') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $array = LibDb::insertRow($fields, $_REQUEST, 'base_vip', ['id' => '']);
        updateAddressAsOf('base_vip', 'datum_adresse1_stand', $array['id']);
    }
    // Existing data is being modified
    elseif ($action == 'update') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $stmt = LibDb::prepare('SELECT * FROM base_vip WHERE id=:id');
        $stmt->bindValue(':id', $_REQUEST['id'], PDO::PARAM_INT);
        $stmt->execute();
        $array = $stmt->fetch(PDO::FETCH_ASSOC);

        // Detect address changes and record them in the as-of field
        if ($_REQUEST['strasse1'] != $array['strasse1'] || $_REQUEST['ort1'] != $array['ort1'] || $_REQUEST['plz1'] != $array['plz1']) {
            updateAddressAsOf('base_vip', 'datum_adresse1_stand', $array['id']);
        }

        $array = LibDb::updateRow($fields, $_REQUEST, 'base_vip', ['id' => $id]);
    } else {
        $stmt = LibDb::prepare('SELECT * FROM base_vip WHERE id=:id');
        $stmt->bindValue(':id', $_REQUEST['id'], PDO::PARAM_INT);
        $stmt->execute();
        $array = $stmt->fetch(PDO::FETCH_ASSOC);
    }


    /**
    *
    * Introductory text
    *
    */
    echo '<h1>Vip</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    /**
    *
    * Deletion option
    *
    */
    if ($array['id'] != '') {
        echo '<form method="post" action="index.php?pid=intranet_admin_vips" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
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
    echo '<form action="index.php?pid=intranet_admin_vip' .$extraActionParam. '" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="formType" value="vipData" />';
    echo '<input type="hidden" name="id" value="' .$array['id']. '" />';

    LibForm::printTextInput('id', 'Id', $array['id'], 'text', true);
    LibForm::printTextInput('praefix', 'Präfix', $array['praefix']);
    LibForm::printTextInput('name', 'Name', $array['name']);
    LibForm::printTextInput('suffix', 'Suffix', $array['suffix']);
    LibForm::printTextInput('vorname', 'Vorname', $array['vorname']);
    LibForm::printTextInput('anrede', 'Anrede', $array['anrede']);
    LibForm::printTextInput('titel', 'Titel', $array['titel']);
    LibForm::printTextInput('rang', 'Rang', $array['rang']);
    LibForm::printTextInput('zusatz1', 'Zusatz 1', $array['zusatz1']);
    LibForm::printTextInput('strasse1', 'Strasse 1', $array['strasse1']);
    LibForm::printTextInput('plz1', 'Plz 1', $array['plz1']);
    LibForm::printTextInput('ort1', 'Ort 1', $array['ort1']);
    LibForm::printTextInput('land1', 'Land 1', $array['land1']);
    LibForm::printDateInput('datum_adresse1_stand', 'Stand 1', $array['datum_adresse1_stand'], true);
    LibForm::printTextInput('telefon1', 'Telefon 1', $array['telefon1'], 'tel');
    LibForm::printTextInput('status', 'Status', $array['status']);
    LibForm::printTextInput('grund', 'Grund', $array['grund']);
    LibForm::printTextInput('bemerkung', 'Bemerkung', $array['bemerkung']);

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
