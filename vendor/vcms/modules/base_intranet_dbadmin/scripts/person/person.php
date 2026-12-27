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
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibPasskey;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

$id = '';
if (isset($_REQUEST['id'])) {
    $id = $_REQUEST['id'];
}

// The checks below and the database must read the same id: PHP truncates 4.5, MySQL may round it
if ($id != '' && !LibString::isDigits($id)) {
    echo '<h1>Person</h1>';
    echo '<p>Die Person existiert nicht.</p>';
    return;
}

$action = '';
// A new record is opened with a link, every change arrives by POST
if (isset($_POST['action'])) {
    $action = $_POST['action'];
} elseif (($_GET['action'] ?? '') == 'blank') {
    $action = 'blank';
}

$person = [];
$person['id'] = '';
// The columns edited by the form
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
if ($isAdmin && !$isInternetwart && $id != '' && isInternetwartPerson(LibValue::id($id))) {
    $isAdmin = false;
}

if ($isAdmin) {
    // Admins also edit the sensitive fields. The e-mail address receives the login links, so
    // whoever changes it can take over the account.
    $fields = array_merge($fields, ['email', 'datum_geburtstag', 'gruppe']);
}

// New person, empty record
if ($action == 'blank') {
    foreach ($fields as $field) {
        $person[$field] = '';
    }

    $person['anrede'] = 'Anrede angeben!';
    $person['vorname'] = 'Vornamen angeben!';
    $person['name'] = 'Namen angeben!';
    $person['anschreiben_zusenden'] = '1';
    $person['spendenquittung_zusenden'] = '1';
    $person['datum_adresse1_stand'] = '';
    $person['datum_adresse2_stand'] = '';
    $person['gruppe'] = '';
    $person['datum_gruppe_stand'] = '';
}
// Save the form opened with blank as a new record
elseif ($action == 'insert') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    // Only an Internetwart or a Datenpflegewart may create persons
    if (!in_array('internetwart', LibAuth::getOffices()) && !in_array('datenpflegewart', LibAuth::getOffices())) {
        die('Diese Aktion darf nur von einem Internetwart ausgeführt werden.');
    }

    $values = $_POST;
    $values['email'] = strtolower(trim(LibValue::string(($values['email'] ?? ''))));
    $values['datum_geburtstag'] = LibTime::assureMysqlDate($values['datum_geburtstag'] ?? '');
    $values['heirat_datum'] = LibTime::assureMysqlDate($values['heirat_datum'] ?? '');
    $values['tod_datum'] = LibTime::assureMysqlDate($values['tod_datum'] ?? '');
    $values['austritt_datum'] = LibTime::assureMysqlDate($values['austritt_datum'] ?? '');

    // The e-mail address receives the login links and belongs to one person only
    if (LibPerson::isEmailTaken($values['email'], 0)) {
        LibMessages::addError('Die E-Mail-Adresse ' . $values['email'] . ' gehört bereits zu einem anderen Mitglied und wurde nicht gespeichert.');
        $values['email'] = '';
    }

    $person = LibDb::insertRow($fields, $values, 'base_person', ['id' => '']);

    updateAddressAsOf('base_person', 'datum_adresse1_stand', LibValue::id($person['id']));
    updateAddressAsOf('base_person', 'datum_adresse2_stand', LibValue::id($person['id']));
    updateGroupAsOf(LibValue::id($person['id']));

    // If a spouse is given, this member must also be set as spouse in that person's record
    updateCorrespondingSpouse(LibValue::id($_POST['heirat_partner']), LibValue::id($person['id']));
}
// Existing data is being modified
elseif ($action == 'update') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $stmt = LibDb::prepare('SELECT id, strasse1, ort1, plz1, land1, telefon1, strasse2, ort2, plz2, land2, telefon2, email, gruppe, heirat_partner, leibmitglied FROM base_person WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $person = $stmt->fetch(PDO::FETCH_ASSOC);

    // The person may have been deleted in the meantime
    if (!is_array($person)) {
        die('Die Person existiert nicht.');
    }

    // Detect address changes and record them in the as-of field
    if ($_POST['strasse1'] != $person['strasse1'] || $_POST['ort1'] != $person['ort1'] || $_POST['plz1'] != $person['plz1'] || $_POST['land1'] != $person['land1'] || $_POST['telefon1'] != $person['telefon1']) {
        updateAddressAsOf('base_person', 'datum_adresse1_stand', LibValue::id($person['id']));
    }

    if ($_POST['strasse2'] != $person['strasse2'] || $_POST['ort2'] != $person['ort2'] || $_POST['plz2'] != $person['plz2'] || $_POST['land2'] != $person['land2'] || $_POST['telefon2'] != $person['telefon2']) {
        updateAddressAsOf('base_person', 'datum_adresse2_stand', LibValue::id($person['id']));
    }

    if (in_array('gruppe', $fields) && isset($_POST['gruppe']) && $_POST['gruppe'] != $person['gruppe']) {
        updateGroupAsOf(LibValue::id($person['id']));
    }

    // If a spouse is given, this member must also be set as spouse in that person's record
    if ($_POST['heirat_partner'] != $person['heirat_partner']) {
        updateCorrespondingSpouse(LibValue::id($_POST['heirat_partner']), LibValue::id($person['id']));
    }

    $values = $_POST;
    $values['email'] = strtolower(trim(LibValue::string(($values['email'] ?? ''))));

    // The e-mail address receives the login links and belongs to one person only
    if (LibPerson::isEmailTaken($values['email'], LibValue::id($id))) {
        LibMessages::addError('Die E-Mail-Adresse ' . $values['email'] . ' gehört bereits zu einem anderen Mitglied, die bisherige wurde beibehalten.');
        $values['email'] = $person['email'];
    }
    $values['datum_geburtstag'] = LibTime::assureMysqlDate($values['datum_geburtstag'] ?? '');
    $values['heirat_datum'] = LibTime::assureMysqlDate($values['heirat_datum'] ?? '');
    $values['tod_datum'] = LibTime::assureMysqlDate($values['tod_datum'] ?? '');
    $values['austritt_datum'] = LibTime::assureMysqlDate($values['austritt_datum'] ?? '');

    // A leibmitglied that descends from the person would close a cycle, so keep the previous value
    if (LibPerson::createsLeibCycle(LibValue::id($id), LibValue::id($values['leibmitglied'] ?? ''))) {
        LibMessages::addError('Das Leibmitglied darf nicht von der Person abstammen.');
        $values['leibmitglied'] = $person['leibmitglied'];
    }

    $person = LibDb::updateRow($fields, $values, 'base_person', ['id' => LibValue::id($person['id'])]);
} else {
    $stmt = LibDb::prepare('SELECT ' . implode(', ', array_unique(array_merge(['id', 'datum_adresse1_stand', 'datum_adresse2_stand', 'email', 'datum_geburtstag', 'gruppe', 'datum_gruppe_stand'], $fields))) . ' FROM base_person WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $person = $stmt->fetch(PDO::FETCH_ASSOC);
}

// An unknown id
if (!is_array($person)) {
    echo '<h1>Person</h1>';
    echo '<p>Die Person existiert nicht.</p>';
    return;
}

// Upload or delete the photo
if (isset($_POST['form']) && $_POST['form'] == 'photo') {
    // Was a file uploaded?
    if ((LibValue::array($_FILES['image'] ?? null)['tmp_name'] ?? '') != '') {
        if ($person['id'] != '') {
            LibImage::savePersonPhotoByFilesArray(LibValue::id($person['id']), 'image');
        }
    }
} elseif (isset($_POST['action']) && $_POST['action'] == 'photoDelete') {
    if ($person['id'] != '') {
        LibImage::deletePersonPhoto(LibValue::id($person['id']));
    }
} elseif (isset($_POST['action']) && $_POST['action'] == 'passkeysDelete') {
    // Resets the passkeys after a lost security key, so that the person logs in with a link again
    if ($isAdmin && $person['id'] != '') {
        $count = LibPasskey::deleteAllPasskeys(LibValue::id($person['id']) ?? 0);
        LibAuth::log(LibAuth::getId() ?? 0, 13);
        LibMessages::addNotification($count . ' Passkeys gelöscht. Die Person meldet sich jetzt wieder mit einem Anmeldelink an.');
    }
}

echo '<h1>Person</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<p>Hier können sämtliche Daten einer Person bearbeitet werden. Die Gruppe (Fuchs, Bursch etc.), die E-Mail-Adresse und das Geburtsdatum können nur von einem Internetwart geändert werden. Gruppe und E-Mail-Adresse dienen der Zugangskontrolle: Ein Mitglied einer Gruppe mit Intranetzugang meldet sich mit einem Anmeldelink an, der an die eingetragene E-Mail-Adresse geht.</p>';
echo '<hr />';

if (in_array('internetwart', LibAuth::getOffices()) || in_array('datenpflegewart', LibAuth::getOffices())) {
    if ($person['id'] != '') {
        echo '<form method="post" action="index.php?pid=intranet_admin_persons" data-confirm="Willst Du den Datensatz wirklich löschen?">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="id" value="' . $person['id'] . '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer">' . LibIcon::get('trash-2') . ' Datensatz löschen</button>';
        echo '</form>';
    }
}

// An account with passkeys logs in only with them, so a lost security key needs a reset
if ($isAdmin && $person['id'] != '' && LibPasskey::hasPasskeys(LibValue::id($person['id']) ?? 0)) {
    $passkeyCount = count(LibPasskey::getPasskeys(LibValue::id($person['id']) ?? 0));

    echo '<form method="post" action="index.php?pid=intranet_admin_person&amp;id=' . $person['id'] . '" class="flex flex-row flex-wrap items-center gap-4" data-confirm="Willst Du alle Passkeys der Person löschen? Sie meldet sich dann wieder mit einem Anmeldelink an.">';
    echo '<input type="hidden" name="action" value="passkeysDelete" />';
    echo '<span>Für diese Person ' . ($passkeyCount == 1 ? 'ist 1 Passkey' : 'sind ' . $passkeyCount . ' Passkeys') . ' hinterlegt, sie meldet sich nur damit an.</span>';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer">' . LibIcon::get('key-round') . ' Passkeys zurücksetzen</button>';
    echo '</form>';
}

echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 sm:col-span-9">';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_admin_person" method="post">';
echo '<fieldset>';
echo '<input type="hidden" name="form" value="data" />';
echo '<input type="hidden" name="action" value="' . ($action == 'blank' ? 'insert' : 'update') . '" />';
echo '<input type="hidden" name="id" value="' . $person['id'] . '" />';

LibForm::printTextInput('id', 'Id', $person['id'], 'text', true);
LibForm::printTextInput('anrede', 'Anrede', $person['anrede']);
LibForm::printTextInput('titel', 'Titel', $person['titel']);
LibForm::printTextInput('rang', 'Rang', $person['rang']);
LibForm::printTextInput('vorname', 'Vorname', $person['vorname']);
LibForm::printTextInput('praefix', 'Präfix', $person['praefix']);
LibForm::printTextInput('name', 'Name', $person['name']);
LibForm::printTextInput('suffix', 'Suffix', $person['suffix']);
LibForm::printTextInput('geburtsname', 'Geburtsname', $person['geburtsname']);

LibForm::printTextInput('zusatz1', 'Zusatz 1', $person['zusatz1']);
LibForm::printTextInput('strasse1', 'Strasse 1', $person['strasse1']);
LibForm::printTextInput('ort1', 'Ort 1', $person['ort1']);
LibForm::printTextInput('plz1', 'Plz 1', $person['plz1']);
LibForm::printTextInput('land1', 'Land 1', $person['land1']);
LibForm::printTextInput('telefon1', 'Telefon 1', $person['telefon1'], 'tel');
LibForm::printDateInput('datum_adresse1_stand', 'Stand 1', $person['datum_adresse1_stand'], true);

LibForm::printTextInput('zusatz2', 'Zusatz 2', $person['zusatz2']);
LibForm::printTextInput('strasse2', 'Strasse 2', $person['strasse2']);
LibForm::printTextInput('ort2', 'Ort 2', $person['ort2']);
LibForm::printTextInput('plz2', 'Plz 2', $person['plz2']);
LibForm::printTextInput('land2', 'Land 2', $person['land2']);
LibForm::printTextInput('telefon2', 'Telefon 2', $person['telefon2'], 'tel');
LibForm::printDateInput('datum_adresse2_stand', 'Stand 2', $person['datum_adresse2_stand'], true);

LibForm::printRegionDropDownBox('region1', 'Region 1', LibValue::id($person['region1']));
LibForm::printRegionDropDownBox('region2', 'Region 2', LibValue::id($person['region2']));

LibForm::printTextInput('mobiltelefon', 'Mobiltelefon', $person['mobiltelefon'], 'tel');
LibForm::printTextInput('email', 'E-Mail-Adresse', $person['email'], 'email', !$isAdmin);
LibForm::printTextInput('skype', 'Skype', $person['skype']);
LibForm::printTextInput('webseite', 'Webseite', $person['webseite']);
LibForm::printDateInput('datum_geburtstag', 'Geburtsdatum', $person['datum_geburtstag'], !$isAdmin);
LibForm::printTextInput('beruf', 'Beruf', $person['beruf']);
LibForm::printDateInput('heirat_datum', 'Heiratsdatum', $person['heirat_datum']);

LibForm::printMembersDropDownBox('heirat_partner', 'Ehepartner', LibValue::id($person['heirat_partner']));

LibForm::printDateInput('tod_datum', 'Todesdatum', $person['tod_datum']);
LibForm::printTextInput('tod_ort', 'Todesort', $person['tod_ort']);

LibForm::printStatusDropDownBox('status', 'Status', LibValue::text($person['status']));

LibForm::printSemesterDropDownBox('semester_reception', 'Semester Reception', LibValue::text($person['semester_reception']));
LibForm::printSemesterDropDownBox('semester_promotion', 'Semester Promotion', LibValue::text($person['semester_promotion']));
LibForm::printSemesterDropDownBox('semester_philistrierung', 'Semester Philistrierung', LibValue::text($person['semester_philistrierung']));
LibForm::printSemesterDropDownBox('semester_aufnahme', 'Semester Aufnahme', LibValue::text($person['semester_aufnahme']));
LibForm::printSemesterDropDownBox('semester_fusion', 'Semester Fusion', LibValue::text($person['semester_fusion']));

LibForm::printDateInput('austritt_datum', 'Austrittsdatum', $person['austritt_datum']);
LibForm::printTextInput('spitzname', 'Spitzname', $person['spitzname']);

LibForm::printMembersDropDownBox('leibmitglied', 'Leibmitglied', LibValue::id($person['leibmitglied']));

LibForm::printBoolSelectBox('anschreiben_zusenden', 'Anschreiben zusenden', LibValue::id($person['anschreiben_zusenden']));

LibForm::printBoolSelectBox('spendenquittung_zusenden', 'Spendenquittung zusenden', LibValue::id($person['spendenquittung_zusenden']));

LibForm::printTextInput('bemerkung', 'Bemerkung', $person['bemerkung']);
LibForm::printTextarea('vita', 'Vita', $person['vita']);

// Only the Internetwart and the Datenpflegewart may access sensitive data
if ($isAdmin) {
    LibForm::printGroupDropDownBox('gruppe', 'Gruppe', LibValue::text($person['gruppe']), false);
    LibForm::printDateInput('datum_gruppe_stand', 'Stand', $person['datum_gruppe_stand'], true);
}

echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

echo '</div>';
echo '<div class="col-span-12 sm:col-span-3 flex flex-col gap-4 empty:hidden">';

if ($person['id'] != '') {
    echo '<div class="block mx-auto person-signature-box">';
    echo '<div class="img-box">';

    echo '<span class="delete-icon-box">';
    echo '<form method="post" action="index.php?pid=intranet_admin_person" class="inline" data-confirm="Willst Du das Foto wirklich löschen?">';
    echo '<input type="hidden" name="action" value="photoDelete" />';
    echo '<input type="hidden" name="id" value="' . $person['id'] . '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer" aria-label="Löschen">' . LibIcon::get('trash-2') . '</button>';
    echo '</form>';
    echo '</span>';

    echo LibPerson::getImage(LibValue::id($person['id']), 'lg');
    echo '</div>';
    echo '</div>';

    echo '<form action="index.php?pid=intranet_admin_person&amp;id=' . $person['id'] . '" method="post" enctype="multipart/form-data" class="text-center">';
    echo '<input type="hidden" name="form" value="photo" />';
    LibForm::printFileUpload('image', 'Foto (4x3) hochladen', false, false, [], ['image/jpeg']);
    echo '</form>';
}

echo '</div>';
echo '</div>';

function isInternetwartPerson(int|string|null $id): bool
{
    // LibAuth also grants the office to the last Internetwart of previous semesters, so every semester counts
    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE internetwart=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    return $stmt->fetchColumn() > 0;
}

function updateGroupAsOf(int|string|null $id): void
{
    $stmt = LibDb::prepare('UPDATE base_person SET datum_gruppe_stand=NOW() WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function updateAddressAsOf(?string $table, ?string $field, int|string|null $id): void
{
    $stmt = LibDb::prepare('UPDATE ' . $table . ' SET ' . $field . '=NOW() WHERE id=:id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
}

function updateCorrespondingSpouse(int|string|null $spouseId, int|string|null $memberId): void
{
    if (LibString::isDigits($memberId) && LibString::isDigits($spouseId)) {
        $stmt = LibDb::prepare('UPDATE base_person SET heirat_partner=:heirat_partner WHERE id=:id');
        $stmt->bindValue(':heirat_partner', $memberId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $spouseId, PDO::PARAM_INT);
        $stmt->execute();
    }
}
