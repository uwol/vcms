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
use vcms\LibPerson;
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

    $personRow = [];
    $personRow['id'] = '';
    // Specify the fields of the person table -> metadata
    $fields = [
        'anrede', 'titel', 'rang', 'vorname', 'praefix', 'name', 'suffix', 'geburtsname',
        'zusatz1', 'strasse1', 'ort1', 'plz1', 'land1',
        'zusatz2', 'strasse2', 'ort2', 'plz2', 'land2',
        'region1', 'region2', 'telefon1', 'telefon2', 'mobiltelefon', 'skype', 'webseite',
        'beruf', 'heirat_datum', 'heirat_partner', 'tod_datum', 'tod_ort', 'status',
        'semester_reception', 'semester_promotion', 'semester_philistrierung', 'semester_aufnahme', 'semester_fusion',
        'austritt_datum', 'spitzname', 'leibmitglied',
        'anschreiben_zusenden', 'spendenquittung_zusenden',
        'bemerkung', 'vita'];

    // Is the editor an Internetwart or Datenpflegewart?
    $isInternetwart = in_array('internetwart', LibAuth::getOffices());
    $isAdmin = $isInternetwart || in_array('datenpflegewart', LibAuth::getOffices());

    // The account data of an Internetwart may only be changed by an Internetwart,
    // otherwise a Datenpflegewart could take over the Internetwart account
    if ($isAdmin && !$isInternetwart && $id != '' && isInternetwartPerson($id)) {
        $isAdmin = false;
    }

    if ($isAdmin) {
        // Then also edit the sensitive fields. Email and birthday identify the account
        // in login and password reset, so they are as sensitive as the password hash.
        $fields = array_merge($fields, ['email', 'datum_geburtstag', 'gruppe', 'password_hash']);
    }

    /**
    *
    * Perform different actions on the database, depending on the context
    * defined by action
    *
    */

    // New person, empty record
    if ($action == 'blank') {
        foreach ($fields as $field) {
            $personRow[$field] = '';
        }

        $personRow['anrede'] = 'Anrede angeben!';
        $personRow['vorname'] = 'Vornamen angeben!';
        $personRow['name'] = 'Namen angeben!';
        $personRow['anschreiben_zusenden'] = '1';
        $personRow['spendenquittung_zusenden'] = '1';
        $personRow['datum_adresse1_stand'] = '';
        $personRow['datum_adresse2_stand'] = '';
        $personRow['gruppe'] = '';
        $personRow['datum_gruppe_stand'] = '';
        $personRow['password_hash'] = '';
    }
    // Data was entered with blank, now being saved: INSERT
    elseif ($action == 'insert') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        // Is the editor not an Internetwart?
        if (!in_array('internetwart', LibAuth::getOffices()) && !in_array('datenpflegewart', LibAuth::getOffices())) {
            die('Diese Aktion darf nur von einem Internetwart ausgeführt werden.');
        }

        $valueArray = $_REQUEST;
        $valueArray['email'] = strtolower((string) ($valueArray['email'] ?? ''));
        $valueArray['datum_geburtstag'] = LibTime::assureMysqlDate($valueArray['datum_geburtstag'] ?? '');
        $valueArray['heirat_datum'] = LibTime::assureMysqlDate($valueArray['heirat_datum'] ?? '');
        $valueArray['tod_datum'] = LibTime::assureMysqlDate($valueArray['tod_datum'] ?? '');
        $valueArray['austritt_datum'] = LibTime::assureMysqlDate($valueArray['austritt_datum'] ?? '');
        $personRow = LibDb::insertRow($fields, $valueArray, 'base_person', ['id' => '']);

        updateAddressAsOf('base_person', 'datum_adresse1_stand', $personRow['id']);
        updateAddressAsOf('base_person', 'datum_adresse2_stand', $personRow['id']);
        updateGroupAsOf($personRow['id']);

        // If a spouse is given, this member must also be set as spouse in that person's record
        updateCorrespondingSpouse($_REQUEST['heirat_partner'], $personRow['id']);
    }
    // Existing member data is being modified: UPDATE
    elseif ($action == 'update') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        // Fetch current data
        $stmt = LibDb::prepare('SELECT * FROM base_person WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $personRow = $stmt->fetch(PDO::FETCH_ASSOC);

        // Detect address changes and record them in the as-of field
        if ($_REQUEST['strasse1'] != $personRow['strasse1'] || $_REQUEST['ort1'] != $personRow['ort1'] || $_REQUEST['plz1'] != $personRow['plz1'] || $_REQUEST['land1'] != $personRow['land1'] || $_REQUEST['telefon1'] != $personRow['telefon1']) {
            updateAddressAsOf('base_person', 'datum_adresse1_stand', $personRow['id']);
        }

        if ($_REQUEST['strasse2'] != $personRow['strasse2'] || $_REQUEST['ort2'] != $personRow['ort2'] || $_REQUEST['plz2'] != $personRow['plz2'] || $_REQUEST['land2'] != $personRow['land2'] || $_REQUEST['telefon2'] != $personRow['telefon2']) {
            updateAddressAsOf('base_person', 'datum_adresse2_stand', $personRow['id']);
        }

        if (in_array('gruppe', $fields) && isset($_REQUEST['gruppe']) && $_REQUEST['gruppe'] != $personRow['gruppe']) {
            updateGroupAsOf($personRow['id']);
        }

        //if a spouse is given, this member must also be set as spouse in that person's record
        if ($_REQUEST['heirat_partner'] != $personRow['heirat_partner']) {
            updateCorrespondingSpouse($_REQUEST['heirat_partner'], $personRow['id']);
        }

        $valueArray = $_REQUEST;
        $valueArray['email'] = strtolower((string) ($valueArray['email'] ?? ''));
        $valueArray['datum_geburtstag'] = LibTime::assureMysqlDate($valueArray['datum_geburtstag'] ?? '');
        $valueArray['heirat_datum'] = LibTime::assureMysqlDate($valueArray['heirat_datum'] ?? '');
        $valueArray['tod_datum'] = LibTime::assureMysqlDate($valueArray['tod_datum'] ?? '');
        $valueArray['austritt_datum'] = LibTime::assureMysqlDate($valueArray['austritt_datum'] ?? '');

        // A leibmitglied that descends from the person would close a cycle, so keep the previous value
        if (LibPerson::createsLeibCycle($id, $valueArray['leibmitglied'] ?? '')) {
            LibMessages::addError('Das Leibmitglied darf nicht von der Person abstammen.');
            $valueArray['leibmitglied'] = $personRow['leibmitglied'];
        }

        $personRow = LibDb::updateRow($fields, $valueArray, 'base_person', ['id' => $id]);
    } else {
        $stmt = LibDb::prepare('SELECT * FROM base_person WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $personRow = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Perform image upload
    // Was a file uploaded?
    if (isset($_POST['formType']) && $_POST['formType'] == 'photoUpload') {
        // Was a file uploaded?
        if ($_FILES['bilddatei']['tmp_name'] != '') {
            if ($personRow['id'] != '') {
                LibImage::savePersonPhotoByFilesArray($personRow['id'], 'bilddatei');
            }
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'photoDelete') {
        if ($personRow['id'] != '') {
            LibImage::deletePersonPhoto($personRow['id']);
        }
    }


    /**
    *
    * Introductory text
    *
    */

    echo '<h1>Person</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<p>Hier können sämtliche Daten einer Person bearbeitet werden. Die Gruppe (Fuchs, Bursch etc.), die E-Mail-Adresse und das Geburtsdatum können nur von einem Internetwart geändert werden, da sie der Zugangskontrolle und der Anmeldung im VCMS dienen.</p>';
    echo '<hr />';

    /**
    *
    * Deletion option
    *
    */
    if (in_array('internetwart', LibAuth::getOffices()) || in_array('datenpflegewart', LibAuth::getOffices())) {
        if ($personRow['id'] != '') {
            echo '<form method="post" action="index.php?pid=intranet_admin_persons" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
            echo '<input type="hidden" name="action" value="delete" />';
            echo '<input type="hidden" name="id" value="' .$personRow['id']. '" />';
            echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i> Datensatz löschen</button>';
            echo '</form>';
        }
    }

    echo '<div class="grid grid-cols-12 gap-6">';
    echo '<div class="col-span-12 sm:col-span-9">';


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
    echo '<form action="index.php?pid=intranet_admin_person' .$extraActionParam. '" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="formType" value="personData" />';
    echo '<input type="hidden" name="id" value="' .$personRow['id']. '" />';

    LibForm::printTextInput('id', 'Id', $personRow['id'], 'text', true);
    LibForm::printTextInput('anrede', 'Anrede', $personRow['anrede']);
    LibForm::printTextInput('titel', 'Titel', $personRow['titel']);
    LibForm::printTextInput('rang', 'Rang', $personRow['rang']);
    LibForm::printTextInput('vorname', 'Vorname', $personRow['vorname']);
    LibForm::printTextInput('praefix', 'Präfix', $personRow['praefix']);
    LibForm::printTextInput('name', 'Name', $personRow['name']);
    LibForm::printTextInput('suffix', 'Suffix', $personRow['suffix']);
    LibForm::printTextInput('geburtsname', 'Geburtsname', $personRow['geburtsname']);

    LibForm::printTextInput('zusatz1', 'Zusatz 1', $personRow['zusatz1']);
    LibForm::printTextInput('strasse1', 'Strasse 1', $personRow['strasse1']);
    LibForm::printTextInput('ort1', 'Ort 1', $personRow['ort1']);
    LibForm::printTextInput('plz1', 'Plz 1', $personRow['plz1']);
    LibForm::printTextInput('land1', 'Land 1', $personRow['land1']);
    LibForm::printTextInput('telefon1', 'Telefon 1', $personRow['telefon1'], 'tel');
    LibForm::printDateInput('datum_adresse1_stand', 'Stand 1', $personRow['datum_adresse1_stand'], true);

    LibForm::printTextInput('zusatz2', 'Zusatz 2', $personRow['zusatz2']);
    LibForm::printTextInput('strasse2', 'Strasse 2', $personRow['strasse2']);
    LibForm::printTextInput('ort2', 'Ort 2', $personRow['ort2']);
    LibForm::printTextInput('plz2', 'Plz 2', $personRow['plz2']);
    LibForm::printTextInput('land2', 'Land 2', $personRow['land2']);
    LibForm::printTextInput('telefon2', 'Telefon 2', $personRow['telefon2'], 'tel');
    LibForm::printDateInput('datum_adresse2_stand', 'Stand 2', $personRow['datum_adresse2_stand'], true);

    LibForm::printRegionDropDownBox('region1', 'Region 1', $personRow['region1']);
    LibForm::printRegionDropDownBox('region2', 'Region 2', $personRow['region2']);

    LibForm::printTextInput('mobiltelefon', 'Mobiltelefon', $personRow['mobiltelefon'], 'tel');
    LibForm::printTextInput('email', 'E-Mail-Adresse', $personRow['email'], 'email', !$isAdmin);
    LibForm::printTextInput('skype', 'Skype', $personRow['skype']);
    LibForm::printTextInput('webseite', 'Webseite', $personRow['webseite']);
    LibForm::printDateInput('datum_geburtstag', 'Geburtsdatum', $personRow['datum_geburtstag'], !$isAdmin);
    LibForm::printTextInput('beruf', 'Beruf', $personRow['beruf']);
    LibForm::printDateInput('heirat_datum', 'Heiratsdatum', $personRow['heirat_datum']);

    LibForm::printMembersDropDownBox('heirat_partner', 'Ehepartner', $personRow['heirat_partner']);

    LibForm::printDateInput('tod_datum', 'Todesdatum', $personRow['tod_datum']);
    LibForm::printTextInput('tod_ort', 'Todesort', $personRow['tod_ort']);

    LibForm::printStatusDropDownBox('status', 'Status', $personRow['status']);

    LibForm::printSemesterDropDownBox('semester_reception', 'Semester Reception', $personRow['semester_reception']);
    LibForm::printSemesterDropDownBox('semester_promotion', 'Semester Promotion', $personRow['semester_promotion']);
    LibForm::printSemesterDropDownBox('semester_philistrierung', 'Semester Philistrierung', $personRow['semester_philistrierung']);
    LibForm::printSemesterDropDownBox('semester_aufnahme', 'Semester Aufnahme', $personRow['semester_aufnahme']);
    LibForm::printSemesterDropDownBox('semester_fusion', 'Semester Fusion', $personRow['semester_fusion']);

    LibForm::printDateInput('austritt_datum', 'Austrittsdatum', $personRow['austritt_datum']);
    LibForm::printTextInput('spitzname', 'Spitzname', $personRow['spitzname']);

    LibForm::printMembersDropDownBox('leibmitglied', 'Leibmitglied', $personRow['leibmitglied']);

    // Send letter
    LibForm::printBoolSelectBox('anschreiben_zusenden', 'Anschreiben zusenden', $personRow['anschreiben_zusenden']);

    // Send donation receipt
    LibForm::printBoolSelectBox('spendenquittung_zusenden', 'Spendenquittung zusenden', $personRow['spendenquittung_zusenden']);

    LibForm::printTextInput('bemerkung', 'Bemerkung', $personRow['bemerkung']);
    LibForm::printTextarea('vita', 'Vita', $personRow['vita']);

    // Only the Internetwart and the Datenpflegewart may access sensitive data
    if ($isAdmin) {
        LibForm::printGroupDropDownBox('gruppe', 'Gruppe', $personRow['gruppe'], false);
        LibForm::printDateInput('datum_gruppe_stand', 'Stand', $personRow['datum_gruppe_stand'], true);
        LibForm::printTextInput('password_hash', 'Passwort-Hash', $personRow['password_hash']);
    }

    echo '<input type="hidden" name="form_complete" value="1" />';

    LibForm::printSubmitButton('Speichern');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';

    echo '</div>';
    echo '<div class="col-span-12 sm:col-span-3 flex flex-col gap-4 empty:hidden">';

    if ($personRow['id'] != '') {
        echo '<div class="block mx-auto person-signature-box">';
        echo '<div class="img-box">';

        echo '<span class="delete-icon-box">';
        echo '<form method="post" action="index.php?pid=intranet_admin_person" class="inline" onsubmit="return confirm(\'Willst Du das Foto wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="photoDelete" />';
        echo '<input type="hidden" name="id" value="' .$personRow['id']. '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
        echo '</span>';

        echo LibPerson::getImage($personRow['id'], 'lg');
        echo '</div>';
        echo '</div>';

        //image upload form
        echo '<form action="index.php?pid=intranet_admin_person&amp;id='. $personRow['id'] .'" method="post" enctype="multipart/form-data" class="text-center">';
        echo '<input type="hidden" name="formType" value="photoUpload" />';
        LibForm::printFileUpload('bilddatei', 'Foto (4x3) hochladen', false, false, [], ['image/jpeg']);
        echo '</form>';
    }

    echo '</div>';
    echo '</div>';
}

function isInternetwartPerson($id)
{
    // LibAuth also grants the office to the last Internetwart of previous semesters, so every semester counts
    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE internetwart=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() > 0;
}

function updateGroupAsOf($id)
{
    $stmt = LibDb::prepare('UPDATE base_person SET datum_gruppe_stand=NOW() WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function updateAddressAsOf($table, $field, $id)
{
    $stmt = LibDb::prepare('UPDATE '.$table.' SET ' .$field. '=NOW() WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function updateCorrespondingSpouse($spouseId, $memberId)
{
    if (is_numeric($memberId) && is_numeric($spouseId)) {
        $stmt = LibDb::prepare('UPDATE base_person SET heirat_partner=:heirat_partner WHERE id=:id');
        $stmt->bindValue(':heirat_partner', $memberId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $spouseId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
