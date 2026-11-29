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

use vcms\LibAssociation;
use vcms\LibAuth;
use vcms\LibDb;
use vcms\LibForm;
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibPasskey;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

require('lib/persons.php');

if (isset($_GET['id']) && LibString::isDigits($_GET['id'])) {
    $id = $_GET['id'];
} else {
    $id = LibAuth::getId();
}

$ownprofile = false;

if (LibAuth::getId() == $id) {
    $ownprofile = true;
}

$stmt = LibDb::prepare('SELECT id, strasse1, ort1, plz1, land1, telefon1, strasse2, ort2, plz2, land2, telefon2 FROM base_person WHERE id=:id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!is_array($row)) {
    echo '<h1>Mitglied</h1>';
    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();
    echo '<p>Das Mitglied existiert nicht.</p>';
    return;
}

if ($ownprofile) {
    if (isset($_POST['form']) && $_POST['form'] == 'data') {
        $leibMember = '';

        if (isset($_POST['leibmitglied'])) {
            $leibMember = $_POST['leibmitglied'];
        }

        if ($leibMember == $id) {
            LibMessages::addError('Das Mitglied darf nicht von sich selbst der Leibbursch sein.');
        } elseif (LibPerson::createsLeibCycle($id, LibValue::id($leibMember))) {
            LibMessages::addError('Der Leibbursch darf nicht von Dir abstammen.');
        } else {
            $stmt = LibDb::prepare('UPDATE base_person SET anrede=:anrede, titel=:titel, rang=:rang, zusatz1=:zusatz1, strasse1=:strasse1, ort1=:ort1, plz1=:plz1, land1=:land1,
				telefon1=:telefon1, zusatz2=:zusatz2, strasse2=:strasse2, ort2=:ort2, plz2=:plz2, land2=:land2,telefon2=:telefon2, mobiltelefon=:mobiltelefon,
				email=:email, skype=:skype, webseite=:webseite, spitzname=:spitzname, beruf=:beruf, leibmitglied=:leibmitglied, region1=:region1, region2=:region2, vita=:vita WHERE id=:id');
            $stmt->bindValue(':anrede', trim(LibValue::string($_POST['anrede'] ?? '')));
            $stmt->bindValue(':titel', trim(LibValue::string($_POST['titel'] ?? '')));
            $stmt->bindValue(':rang', trim(LibValue::string($_POST['rang'] ?? '')));
            $stmt->bindValue(':zusatz1', trim(LibValue::string($_POST['zusatz1'] ?? '')));
            $stmt->bindValue(':strasse1', trim(LibValue::string($_POST['strasse1'] ?? '')));
            $stmt->bindValue(':ort1', trim(LibValue::string($_POST['ort1'] ?? '')));
            $stmt->bindValue(':plz1', trim(LibValue::string($_POST['plz1'] ?? '')));
            $stmt->bindValue(':land1', trim(LibValue::string($_POST['land1'] ?? '')));
            $stmt->bindValue(':telefon1', trim(LibValue::string($_POST['telefon1'] ?? '')));
            $stmt->bindValue(':zusatz2', trim(LibValue::string($_POST['zusatz2'] ?? '')));
            $stmt->bindValue(':strasse2', trim(LibValue::string($_POST['strasse2'] ?? '')));
            $stmt->bindValue(':ort2', trim(LibValue::string($_POST['ort2'] ?? '')));
            $stmt->bindValue(':plz2', trim(LibValue::string($_POST['plz2'] ?? '')));
            $stmt->bindValue(':land2', trim(LibValue::string($_POST['land2'] ?? '')));
            $stmt->bindValue(':telefon2', trim(LibValue::string($_POST['telefon2'] ?? '')));
            $stmt->bindValue(':mobiltelefon', trim(LibValue::string($_POST['mobiltelefon'] ?? '')));
            $stmt->bindValue(':email', strtolower(trim(LibValue::string($_POST['email'] ?? ''))));
            $stmt->bindValue(':skype', trim(LibValue::string($_POST['skype'] ?? '')));
            $stmt->bindValue(':webseite', trim(LibValue::string($_POST['webseite'] ?? '')));
            $stmt->bindValue(':spitzname', trim(LibValue::string($_POST['spitzname'] ?? '')));
            $stmt->bindValue(':beruf', trim(LibValue::string($_POST['beruf'] ?? '')));
            $stmt->bindValue(':leibmitglied', $leibMember, PDO::PARAM_INT);
            $stmt->bindValue(':region1', $_POST['region1'] ?? '', PDO::PARAM_INT);
            $stmt->bindValue(':region2', $_POST['region2'] ?? '', PDO::PARAM_INT);
            $stmt->bindValue(':vita', trim(LibValue::string($_POST['vita'] ?? '')));
            $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        }

        if (LibModuleHandler::moduleIsAvailable('mod_intranet_rundbrief')) {
            // Create the missing rows of all persons
            $stmt = LibDb::prepare('INSERT INTO mod_rundbrief_empfaenger (id, empfaenger) SELECT id, 1 FROM base_person WHERE (SELECT COUNT(*) FROM mod_rundbrief_empfaenger WHERE id = base_person.id) = 0');
            $stmt->execute();

            if (isset($_POST['empfaenger'])) {
                $stmt = LibDb::prepare('UPDATE mod_rundbrief_empfaenger SET empfaenger=:empfaenger WHERE id = :id');
                $stmt->bindValue(':empfaenger', $_POST['empfaenger'], PDO::PARAM_BOOL);
                $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
                $stmt->execute();
            }

            if (isset($_POST['interessiert'])) {
                $stmt = LibDb::prepare('UPDATE mod_rundbrief_empfaenger SET interessiert=:interessiert WHERE id = :id');
                $stmt->bindValue(':interessiert', $_POST['interessiert'], PDO::PARAM_BOOL);
                $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
                $stmt->execute();
            }
        }

        if (LibModuleHandler::moduleIsAvailable('mod_intranet_zipfelranking')) {
            // Create the missing rows of all persons
            $stmt = LibDb::prepare('INSERT INTO mod_zipfelranking_anzahl (id, anzahlzipfel) SELECT id, 0 FROM base_person WHERE (SELECT COUNT(*) FROM mod_zipfelranking_anzahl WHERE id = base_person.id) = 0');
            $stmt->execute();

            if (isset($_POST['anzahlzipfel'])) {
                $stmt = LibDb::prepare('UPDATE mod_zipfelranking_anzahl SET anzahlzipfel=:anzahlzipfel WHERE id = :id');
                $stmt->bindValue(':anzahlzipfel', $_POST['anzahlzipfel'], PDO::PARAM_INT);
                $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
                $stmt->execute();
            }
        }

        if (($_POST['strasse1'] ?? '') != $row['strasse1'] || ($_POST['ort1'] ?? '') != $row['ort1'] || ($_POST['plz1'] ?? '') != $row['plz1'] || ($_POST['land1'] ?? '') != $row['land1'] || ($_POST['telefon1'] ?? '') != $row['telefon1']) {
            $stmt = LibDb::prepare('UPDATE base_person SET datum_adresse1_stand=NOW() WHERE id = :id');
            $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        }

        if (($_POST['strasse2'] ?? '') != $row['strasse2'] || ($_POST['ort2'] ?? '') != $row['ort2'] || ($_POST['plz2'] ?? '') != $row['plz2'] || ($_POST['land2'] ?? '') != $row['land2'] || ($_POST['telefon2'] ?? '') != $row['telefon2']) {
            $stmt = LibDb::prepare('UPDATE base_person SET datum_adresse2_stand=NOW() WHERE id = :id');
            $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        }
    } elseif (isset($_POST['form']) && $_POST['form'] == 'photo') {
        $file = LibValue::array($_FILES['image'] ?? null);

        if (isset($file['tmp_name']) && $file['tmp_name'] != '') {
            LibImage::savePersonPhotoByFilesArray(LibAuth::getId(), 'image');
        }
    } elseif (isset($_POST['form']) && $_POST['form'] == 'password') {
        $oldPassword = $_POST['password'] ?? '';
        $newPassword1 = LibValue::string($_POST['password1'] ?? '');
        $newPassword2 = LibValue::string($_POST['password2'] ?? '');

        if (!LibAuth::checkPasswordForPerson(LibAuth::getId(), $oldPassword)) {
            LibMessages::addError('Das alte Passwort ist nicht korrekt.');
        } elseif ($newPassword1 === '') {
            LibMessages::addError('Es wurde kein neues Passwort angegeben.');
        } elseif ($newPassword2 !== $newPassword1) {
            LibMessages::addError('Das neue Passwort und die Passwortwiederholung stimmen nicht überein.');
        } else {
            LibAuth::savePassword(LibAuth::getId(), $newPassword1);
        }
    } elseif (isset($_POST['form']) && $_POST['form'] == 'passkey_delete') {
        if (LibPasskey::deletePasskey(LibAuth::getId() ?? 0, $_POST['passkey'] ?? '')) {
            LibMessages::addNotification('Der Passkey wurde gelöscht.');
        }
    } elseif (isset($_POST['action']) && $_POST['action'] == 'delete') {
        LibImage::deletePersonPhoto(LibAuth::getId());
    }
}

// ------------------------------------------------------------------------------------------------

/*
* Reload the row, as the actions above may have changed it
*/

$stmt = LibDb::prepare('SELECT id, anrede, titel, rang, vorname, praefix, name, suffix, geburtsname, zusatz1, strasse1, ort1, plz1, land1, telefon1, datum_adresse1_stand, zusatz2, strasse2, ort2, plz2, land2, telefon2, datum_adresse2_stand, region1, region2, mobiltelefon, email, skype, webseite, datum_geburtstag, beruf, heirat_partner, tod_datum, gruppe, status, semester_reception, semester_promotion, semester_philistrierung, semester_aufnahme, semester_fusion, spitzname, leibmitglied, vita FROM base_person WHERE id=:id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!is_array($row)) {
    echo '<h1>Mitglied</h1>';
    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();
    echo '<p>Das Mitglied existiert nicht.</p>';
    return;
}

$schema = LibPerson::getPersonSchema($row);

echo '<script type="application/ld+json">';
echo json_encode($schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
echo '</script>';

echo '<h1>';
echo LibString::protectXSS(LibPerson::formatNameString(LibValue::text($row['anrede']), LibValue::text($row['titel']), LibValue::text($row['rang']), LibValue::text($row['vorname']), LibValue::text($row['praefix']), LibValue::text($row['name']), LibValue::text($row['suffix']), 0));
echo ' ';
echo LibString::protectXSS((string) LibPerson::getChargenString($id));
echo '</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="grid grid-cols-12 gap-6">';

echo '<div class="col-span-12 sm:col-span-3 flex flex-col gap-4">';
printPersonSignature($row, $ownprofile);
echo '</div>';

echo '<div class="col-span-12 sm:col-span-9 flex flex-col gap-6">';
echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
printPersonData($row);

echo '<div class="grid grid-cols-12 gap-x-6 gap-y-4 empty:hidden">';
printPrimaryAddress($row);
printSecondaryAddress($row);
echo '</div>';

printCommunication($row);
printAssociationDetails($row);
echo '</div>';
echo '</div>';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
printVita($row);
echo '</div>';

echo '</div>';
echo '</div>';
echo '</div>';

/*
* Forms for the password and the master data of the own profile
*/
if ($ownprofile) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Passwort ändern</h2>';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_person&amp;id=' . $id . '" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="form" value="password" />';

    LibForm::printTextInput('password', 'Altes Passwort', '', 'password', false, true);
    LibForm::printTextInput('password1', 'Neues Passwort', '', 'password', false, true);
    LibForm::printTextInput('password2', 'Neues Passwort (Wiederholung)', '', 'password', false, true);

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<div class="col-span-12 sm:col-span-3"></div>';
    echo '<div class="col-span-12 sm:col-span-9">' . LibAuth::getPasswordRequirements() . '</div>';
    echo '</div>';

    LibForm::printSubmitButton('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Passwort speichern');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    echo '</section>';

    /*
    * Passkeys of the own account; the form to add one is revealed by passkey.js in browsers that
    * support passkeys
    */
    if (LibPasskey::isAvailable()) {
        $passkeys = LibPasskey::getPasskeys(LibAuth::getId() ?? 0);

        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Passkeys</h2>';
        echo '<p>Mit einem Passkey meldest Du Dich ohne Passwort an, per Fingerabdruck, Gesichtserkennung oder Geräte-PIN. Der Passkey liegt auf Deinem Gerät oder in Deinem Passwortmanager, die Seite speichert nur seinen öffentlichen Schlüssel.</p>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';

        if (count($passkeys) == 0) {
            echo '<p>Du hast noch keinen Passkey angelegt.</p>';
        }

        foreach ($passkeys as $passkey) {
            $created = LibTime::formatDateString(LibValue::text($passkey['created']));
            $used = $passkey['last_used'] != '' ? 'zuletzt verwendet am ' . LibTime::formatDateString(LibValue::text($passkey['last_used'])) : 'noch nicht verwendet';

            echo '<div class="flex flex-row items-center justify-between gap-4">';
            echo '<div><strong>' . LibString::protectXSS((string) $passkey['name']) . '</strong><br />angelegt am ' . $created . ', ' . $used . '</div>';
            echo '<form action="index.php?pid=intranet_person&amp;id=' . $id . '" method="post" onsubmit="return confirm(\'Willst Du den Passkey wirklich löschen? Du kannst Dich dann nicht mehr damit anmelden.\')">';
            echo '<input type="hidden" name="form" value="passkey_delete" />';
            echo '<input type="hidden" name="passkey" value="' . LibString::protectXSS((string) $passkey['id']) . '" />';
            echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer" title="Passkey löschen" aria-label="Passkey löschen"><i class="fa fa-trash" aria-hidden="true"></i></button>';
            echo '</form>';
            echo '</div>';
        }

        echo '<div class="hidden" data-passkey-container>';
        echo '<div class="flex flex-col gap-4">';
        echo '<div class="ui-alert ui-alert-danger hidden" role="alert" data-passkey-error></div>';
        echo '<fieldset>';

        LibForm::printTextInput('passkey_name', 'Bezeichnung', '', 'text');

        echo '<div class="grid grid-cols-12 gap-x-6">';
        echo '<div class="col-span-12 sm:col-span-3"></div>';
        echo '<div class="col-span-12 sm:col-span-9"><button type="button" class="ui-btn ui-btn-outline-secondary" data-passkey="register" data-passkey-url="api.php?iid=passkey_register" data-passkey-name="passkey_name"><i class="fa fa-key" aria-hidden="true"></i> Passkey hinzufügen</button></div>';
        echo '</div>';

        echo '</fieldset>';
        echo '</div>';
        echo '</div>';

        echo '</div>';
        echo '</div>';
        echo '</section>';
        echo '<script src="' . LibString::addCacheVersion('vendor/vcms/styles/passkey.js') . '"></script>';
    }

    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Stammdaten ändern</h2>';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_person" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="form" value="data" />';

    // The own profile, so the row loaded above after the actions
    $row2 = $row;

    LibForm::printTextInput('anrede', 'Anrede', $row2['anrede']);
    LibForm::printTextInput('titel', 'Titel', $row2['titel']);
    LibForm::printTextInput('rang', 'Rang', $row2['rang']);
    LibForm::printTextInput('vorname', 'Vorname', $row2['vorname'], 'text', true);
    LibForm::printTextInput('praefix', 'Präfix', $row2['praefix'], 'text', true);
    LibForm::printTextInput('name', 'Nachname', $row2['name'], 'text', true);
    LibForm::printTextInput('suffix', 'Suffix', $row2['suffix'], 'text', true);
    LibForm::printTextInput('spitzname', 'Spitzname', $row2['spitzname']);
    LibForm::printTextInput('beruf', 'Beruf', $row2['beruf']);

    if ($row['gruppe'] != 'C' && $row['gruppe'] != 'G' && $row['gruppe'] != 'W' && $row['gruppe'] != 'Y') {
        LibForm::printMembersDropDownBox('leibmitglied', 'Leibbursch', LibValue::id($row2['leibmitglied']), true);
    }

    echo '<hr />';

    LibForm::printTextInput('zusatz1', 'Zusatz', $row2['zusatz1']);
    LibForm::printTextInput('strasse1', 'Straße', $row2['strasse1']);
    LibForm::printTextInput('ort1', 'Ort', $row2['ort1']);
    LibForm::printTextInput('plz1', 'PLZ', $row2['plz1']);
    LibForm::printTextInput('land1', 'Land', $row2['land1']);
    LibForm::printTextInput('telefon1', 'Telefon', $row2['telefon1']);

    echo '<hr />';

    LibForm::printTextInput('zusatz2', 'Zusatz', $row2['zusatz2']);
    LibForm::printTextInput('strasse2', 'Straße', $row2['strasse2']);
    LibForm::printTextInput('ort2', 'Ort', $row2['ort2']);
    LibForm::printTextInput('plz2', 'PLZ', $row2['plz2']);
    LibForm::printTextInput('land2', 'Land', $row2['land2']);
    LibForm::printTextInput('telefon2', 'Telefon', $row2['telefon2']);

    echo '<hr />';

    LibForm::printTextInput('mobiltelefon', 'Mobiltelefon', $row2['mobiltelefon']);
    LibForm::printTextInput('email', 'E-Mail-Adresse', $row2['email'], 'email', false, true);
    LibForm::printTextInput('skype', 'Skype', $row2['skype']);
    LibForm::printTextInput('webseite', 'Webseite', $row2['webseite']);

    echo '<hr />';

    LibForm::printRegionDropDownBox('region1', 'Region 1', LibValue::id($row['region1']));
    LibForm::printRegionDropDownBox('region2', 'Region 2', LibValue::id($row['region2']));

    if (LibModuleHandler::moduleIsAvailable('mod_intranet_rundbrief')) {
        $stmt = LibDb::prepare('SELECT empfaenger FROM mod_rundbrief_empfaenger WHERE id=:id');
        $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
        $stmt->execute();
        $recipient = LibDb::fetchValue($stmt, 'empfaenger');

        LibForm::printBoolSelectBox('empfaenger', 'Rundbriefe erhalten', LibValue::id($recipient));

        if ($row['gruppe'] == 'P' || $row['gruppe'] == 'G' || $row['gruppe'] == 'W') {
            $stmt = LibDb::prepare('SELECT interessiert FROM mod_rundbrief_empfaenger WHERE id=:id');
            $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
            $interested = LibDb::fetchValue($stmt, 'interessiert');

            LibForm::printBoolSelectBox('interessiert', 'Rundbriefe aus Aktivenleben erhalten', LibValue::id($interested));
        }
    }

    if (LibModuleHandler::moduleIsAvailable('mod_intranet_zipfelranking')) {
        $stmt = LibDb::prepare('SELECT anzahlzipfel FROM mod_zipfelranking_anzahl WHERE id=:id');
        $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
        $stmt->execute();
        $zipfelCount = LibDb::fetchValue($stmt, 'anzahlzipfel');

        LibForm::printTextInput('anzahlzipfel', 'Zipfelanzahl', $zipfelCount);
    }

    LibForm::printTextarea('vita', 'Vita', $row['vita']);
    LibForm::printSubmitButton('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Speichern');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    echo '</section>';
}

$stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person AS bs, base_person AS bv WHERE bs.id=:id AND bs.leibmitglied = bv.id');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$count = LibDb::fetchValue($stmt, 'number');

if ($count > 0) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Leibbursche</h2>';

    $stmt = LibDb::prepare('SELECT bv.id, bv.anrede, bv.titel, bv.rang, bv.vorname, bv.praefix, bv.name, bv.suffix, bv.status, bv.beruf, bv.ort1, bv.tod_datum, bv.datum_geburtstag, bv.gruppe, bv.leibmitglied FROM base_person AS bs, base_person AS bv WHERE bs.id=:id AND bs.leibmitglied=bv.id');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    printPersons($stmt);
    echo '</section>';
}

$stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person AS bs WHERE bs.leibmitglied = :leibmitglied');
$stmt->bindValue(':leibmitglied', $id, PDO::PARAM_INT);
$stmt->execute();
$count = LibDb::fetchValue($stmt, 'number');

if ($count > 0) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Leibverhältnisse</h2>';

    $stmt = LibDb::prepare('SELECT bs.id, bs.anrede, bs.titel, bs.rang, bs.vorname, bs.praefix, bs.name, bs.suffix, bs.status, bs.beruf, bs.ort1, bs.tod_datum, bs.datum_geburtstag, bs.gruppe, bs.leibmitglied FROM base_person AS bs WHERE bs.leibmitglied=:leibmitglied');
    $stmt->bindValue(':leibmitglied', $id, PDO::PARAM_INT);
    printPersons($stmt);
    echo '</section>';
}

$stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person AS confuchs, base_person AS me WHERE confuchs.semester_reception = me.semester_reception AND me.id=:id AND confuchs.id!=:id2');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->bindValue(':id2', $id, PDO::PARAM_INT);
$stmt->execute();
$count = LibDb::fetchValue($stmt, 'number');

if ($count > 0) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Confuchsen</h2>';

    $stmt = LibDb::prepare('SELECT confuchs.id, confuchs.anrede, confuchs.titel, confuchs.rang, confuchs.vorname, confuchs.praefix, confuchs.name, confuchs.suffix, confuchs.status, confuchs.beruf, confuchs.ort1, confuchs.tod_datum, confuchs.datum_geburtstag, confuchs.gruppe, confuchs.leibmitglied FROM base_person AS confuchs, base_person AS me WHERE confuchs.semester_reception = me.semester_reception AND me.id=:id1 AND confuchs.id!=:id2');
    $stmt->bindValue(':id1', $id, PDO::PARAM_INT);
    $stmt->bindValue(':id2', $id, PDO::PARAM_INT);
    printPersons($stmt);
    echo '</section>';
}

$stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE
	base_semester.senior=:senior OR base_semester.consenior=:consenior OR base_semester.fuchsmajor=:fuchsmajor OR
	base_semester.fuchsmajor2=:fuchsmajor2 OR base_semester.scriptor=:scriptor OR base_semester.quaestor=:quaestor OR
	base_semester.jubelsenior=:jubelsenior OR base_semester.vop=:vop OR base_semester.vovp=:vovp OR
	base_semester.vopxx=:vopxx OR base_semester.vopxxx=:vopxxx OR base_semester.vopxxxx=:vopxxxx');
$stmt->bindValue(':senior', $id, PDO::PARAM_INT);
$stmt->bindValue(':consenior', $id, PDO::PARAM_INT);
$stmt->bindValue(':fuchsmajor', $id, PDO::PARAM_INT);
$stmt->bindValue(':fuchsmajor2', $id, PDO::PARAM_INT);
$stmt->bindValue(':scriptor', $id, PDO::PARAM_INT);
$stmt->bindValue(':quaestor', $id, PDO::PARAM_INT);
$stmt->bindValue(':jubelsenior', $id, PDO::PARAM_INT);
$stmt->bindValue(':vop', $id, PDO::PARAM_INT);
$stmt->bindValue(':vovp', $id, PDO::PARAM_INT);
$stmt->bindValue(':vopxx', $id, PDO::PARAM_INT);
$stmt->bindValue(':vopxxx', $id, PDO::PARAM_INT);
$stmt->bindValue(':vopxxxx', $id, PDO::PARAM_INT);
$stmt->execute();
$count = LibDb::fetchValue($stmt, 'number');

if ($count > 0) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Conchargen</h2>';

    $stmt = LibDb::prepare('
SELECT senior.id, senior.anrede, senior.titel, senior.rang, senior.vorname, senior.praefix, senior.name, senior.suffix, senior.status, senior.beruf, senior.ort1, senior.tod_datum, senior.datum_geburtstag, senior.gruppe, senior.leibmitglied FROM base_person AS senior, base_semester WHERE senior.id = base_semester.senior AND base_semester.senior != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT consenior.id, consenior.anrede, consenior.titel, consenior.rang, consenior.vorname, consenior.praefix, consenior.name, consenior.suffix, consenior.status, consenior.beruf, consenior.ort1, consenior.tod_datum, consenior.datum_geburtstag, consenior.gruppe, consenior.leibmitglied FROM base_person AS consenior, base_semester WHERE consenior.id = base_semester.consenior AND base_semester.consenior != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT fuchsmajor.id, fuchsmajor.anrede, fuchsmajor.titel, fuchsmajor.rang, fuchsmajor.vorname, fuchsmajor.praefix, fuchsmajor.name, fuchsmajor.suffix, fuchsmajor.status, fuchsmajor.beruf, fuchsmajor.ort1, fuchsmajor.tod_datum, fuchsmajor.datum_geburtstag, fuchsmajor.gruppe, fuchsmajor.leibmitglied FROM base_person AS fuchsmajor, base_semester WHERE fuchsmajor.id = base_semester.fuchsmajor AND base_semester.fuchsmajor != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT fuchsmajor2.id, fuchsmajor2.anrede, fuchsmajor2.titel, fuchsmajor2.rang, fuchsmajor2.vorname, fuchsmajor2.praefix, fuchsmajor2.name, fuchsmajor2.suffix, fuchsmajor2.status, fuchsmajor2.beruf, fuchsmajor2.ort1, fuchsmajor2.tod_datum, fuchsmajor2.datum_geburtstag, fuchsmajor2.gruppe, fuchsmajor2.leibmitglied FROM base_person AS fuchsmajor2, base_semester WHERE fuchsmajor2.id = base_semester.fuchsmajor2 AND base_semester.fuchsmajor2 != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT scriptor.id, scriptor.anrede, scriptor.titel, scriptor.rang, scriptor.vorname, scriptor.praefix, scriptor.name, scriptor.suffix, scriptor.status, scriptor.beruf, scriptor.ort1, scriptor.tod_datum, scriptor.datum_geburtstag, scriptor.gruppe, scriptor.leibmitglied FROM base_person AS scriptor, base_semester WHERE scriptor.id = base_semester.scriptor AND base_semester.scriptor != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT quaestor.id, quaestor.anrede, quaestor.titel, quaestor.rang, quaestor.vorname, quaestor.praefix, quaestor.name, quaestor.suffix, quaestor.status, quaestor.beruf, quaestor.ort1, quaestor.tod_datum, quaestor.datum_geburtstag, quaestor.gruppe, quaestor.leibmitglied FROM base_person AS quaestor, base_semester WHERE quaestor.id = base_semester.quaestor AND base_semester.quaestor != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT jubelsenior.id, jubelsenior.anrede, jubelsenior.titel, jubelsenior.rang, jubelsenior.vorname, jubelsenior.praefix, jubelsenior.name, jubelsenior.suffix, jubelsenior.status, jubelsenior.beruf, jubelsenior.ort1, jubelsenior.tod_datum, jubelsenior.datum_geburtstag, jubelsenior.gruppe, jubelsenior.leibmitglied FROM base_person AS jubelsenior, base_semester WHERE jubelsenior.id = base_semester.jubelsenior AND base_semester.jubelsenior != :id AND (base_semester.senior = :id OR base_semester.consenior = :id OR base_semester.fuchsmajor = :id OR base_semester.fuchsmajor2 = :id OR base_semester.scriptor = :id OR base_semester.quaestor = :id OR base_semester.jubelsenior = :id)
UNION DISTINCT
SELECT vop.id, vop.anrede, vop.titel, vop.rang, vop.vorname, vop.praefix, vop.name, vop.suffix, vop.status, vop.beruf, vop.ort1, vop.tod_datum, vop.datum_geburtstag, vop.gruppe, vop.leibmitglied FROM base_person AS vop, base_semester WHERE vop.id = base_semester.vop AND base_semester.vop != :id AND (base_semester.vovp = :id OR base_semester.vopxx = :id OR base_semester.vopxxx = :id OR base_semester.vopxxxx = :id)
UNION DISTINCT
SELECT vovp.id, vovp.anrede, vovp.titel, vovp.rang, vovp.vorname, vovp.praefix, vovp.name, vovp.suffix, vovp.status, vovp.beruf, vovp.ort1, vovp.tod_datum, vovp.datum_geburtstag, vovp.gruppe, vovp.leibmitglied FROM base_person AS vovp, base_semester WHERE vovp.id = base_semester.vovp AND base_semester.vovp != :id AND (base_semester.vop = :id OR base_semester.vopxx = :id OR base_semester.vopxxx = :id OR base_semester.vopxxxx = :id)
UNION DISTINCT
SELECT vopxx.id, vopxx.anrede, vopxx.titel, vopxx.rang, vopxx.vorname, vopxx.praefix, vopxx.name, vopxx.suffix, vopxx.status, vopxx.beruf, vopxx.ort1, vopxx.tod_datum, vopxx.datum_geburtstag, vopxx.gruppe, vopxx.leibmitglied FROM base_person AS vopxx, base_semester WHERE vopxx.id = base_semester.vopxx AND base_semester.vopxx != :id AND (base_semester.vop = :id OR base_semester.vovp = :id OR base_semester.vopxxx = :id OR base_semester.vopxxxx = :id)
UNION DISTINCT
SELECT vopxxx.id, vopxxx.anrede, vopxxx.titel, vopxxx.rang, vopxxx.vorname, vopxxx.praefix, vopxxx.name, vopxxx.suffix, vopxxx.status, vopxxx.beruf, vopxxx.ort1, vopxxx.tod_datum, vopxxx.datum_geburtstag, vopxxx.gruppe, vopxxx.leibmitglied FROM base_person AS vopxxx, base_semester WHERE vopxxx.id = base_semester.vopxxx AND base_semester.vopxxx != :id AND (base_semester.vop = :id OR base_semester.vovp = :id OR base_semester.vopxx = :id OR base_semester.vopxxxx = :id)
UNION DISTINCT
SELECT vopxxxx.id, vopxxxx.anrede, vopxxxx.titel, vopxxxx.rang, vopxxxx.vorname, vopxxxx.praefix, vopxxxx.name, vopxxxx.suffix, vopxxxx.status, vopxxxx.beruf, vopxxxx.ort1, vopxxxx.tod_datum, vopxxxx.datum_geburtstag, vopxxxx.gruppe, vopxxxx.leibmitglied FROM base_person AS vopxxxx, base_semester WHERE vopxxxx.id = base_semester.vopxxxx AND base_semester.vopxxxx != :id AND (base_semester.vop = :id OR base_semester.vovp = :id OR base_semester.vopxx = :id OR base_semester.vopxxx = :id)
');
    $stmt->bindValue(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    printPersons($stmt);
    echo '</section>';
}

/** @param array<string, int|float|string|null> $row */
function printPersonSignature(array $row, ?bool $ownprofile): void
{
    echo '<div class="block mx-auto person-signature-box">';
    echo '<div class="img-box">';

    if ($ownprofile) {
        echo '<span class="delete-icon-box">';
        echo '<form method="post" action="index.php?pid=intranet_person" class="inline" onsubmit="return confirm(\'Willst Du Dein Foto wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
        echo '</span>';
    }

    echo LibPerson::getImage(LibValue::id($row['id']), 'lg');
    echo '</div>';

    echo LibPerson::getIntranetActivityBox(LibValue::id($row['id']));
    echo '</div>';

    if ($ownprofile) {
        echo '<form action="index.php?pid=intranet_person" method="post" enctype="multipart/form-data" class="text-center">';
        echo '<input type="hidden" name="form" value="photo" />';
        LibForm::printFileUpload('image', 'Foto (4x3) hochladen', false, false, [], ['image/jpeg']);
        echo '</form>';
    }
}

/** @param array<string, int|float|string|null> $row */
function printPersonData(array $row): void
{
    echo '<div>';
    echo '<div>';

    if ($row['anrede'] != '') {
        echo LibString::protectXSS($row['anrede']) . ' ';
    }

    if ($row['titel'] != '') {
        echo LibString::protectXSS($row['titel']) . ' ';
    }

    echo LibString::protectXSS($row['vorname']) . ' ';

    if ($row['praefix'] != '') {
        echo LibString::protectXSS($row['praefix']) . ' ';
    }

    echo LibString::protectXSS($row['name']);

    if ($row['suffix'] != '') {
        echo ' ' . LibString::protectXSS($row['suffix']);
    }

    if ($row['geburtsname'] != '') {
        echo ', geb. ';
        echo LibString::protectXSS($row['geburtsname']);
        echo ' ';
    }

    echo '</div>';

    if ($row['rang'] != '') {
        echo '<div>' . LibString::protectXSS($row['rang']) . '</div>';
    }

    if ($row['spitzname'] != '') {
        echo '<div>Spitzname ' . LibString::protectXSS($row['spitzname']) . '</div>';
    }

    if ($row['beruf'] != '') {
        echo '<div>' . LibString::protectXSS($row['beruf']) . '</div>';
    }

    if ($row['gruppe'] != '') {
        echo '<div>';

        $stmt = LibDb::prepare('SELECT beschreibung FROM base_gruppe WHERE bezeichnung=:bezeichnung');
        $stmt->bindValue(':bezeichnung', $row['gruppe']);
        $stmt->execute();
        $description = LibDb::fetchValue($stmt, 'beschreibung');

        echo LibString::protectXSS((string) $description);

        if ($row['status'] != '') {
            echo ', ' . LibString::protectXSS($row['status']);
        }

        echo '</div>';
    }

    if ($row['heirat_partner'] != '' && $row['heirat_partner'] != 0) {
        echo '<div>';
        echo 'Ehepartner <a href="index.php?pid=intranet_person&amp;id=' . (int) $row['heirat_partner'] . '">' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['heirat_partner']), 5)) . '</a>';
        echo '</div>';
    }

    if ($row['datum_geburtstag'] != '') {
        echo '<div><i class="fa fa-birthday-cake fa-fw" aria-hidden="true"></i> ';
        echo LibTime::formatDateString(LibValue::text($row['datum_geburtstag']));
        echo '</div>';
    }

    if ($row['tod_datum'] != '') {
        echo '<div><i class="fa fa-fw">&dagger;</i> ';
        echo LibTime::formatDateString(LibValue::text($row['tod_datum']));
        echo '</div>';
    }

    echo '</div>';
}

/** @param array<string, int|float|string|null> $row */
function printPrimaryAddress(array $row): void
{
    if ($row['zusatz1'] != '' || $row['strasse1'] != '' || $row['ort1'] != '' || $row['plz1'] != '' || $row['land1'] != '' || $row['telefon1'] != '') {
        echo '<div class="col-span-12 sm:col-span-6 flex flex-col gap-4">';
        echo '<hr />';
        echo '<address>';

        if ($row['zusatz1'] != '') {
            echo '<div>' . LibString::protectXSS($row['zusatz1']) . '</div>';
        }

        if ($row['strasse1'] != '') {
            echo '<div>' . LibString::protectXSS($row['strasse1']) . '</div>';
        }

        if ($row['plz1'] != '' || $row['ort1'] != '') {
            echo '<div>' . LibString::protectXSS($row['plz1']) . ' ' . LibString::protectXSS($row['ort1']) . '</div>';
        }

        if ($row['land1'] != '') {
            echo '<div>' . LibString::protectXSS($row['land1']) . '</div>';
        }

        if ($row['telefon1'] != '') {
            echo '<div><i class="fa fa-phone fa-fw" aria-hidden="true"></i> ' . LibString::protectXSS($row['telefon1']) . '</div>';
        }

        if ($row['datum_adresse1_stand'] != '') {
            echo '<div>Stand ' . LibTime::formatDateString(LibValue::text($row['datum_adresse1_stand'])) . '</div>';
        }

        echo '</address>';
        echo '</div>';
    }
}

/** @param array<string, int|float|string|null> $row */
function printSecondaryAddress(array $row): void
{
    if ($row['zusatz2'] != '' || $row['strasse2'] != '' || $row['ort2'] != '' || $row['plz2'] != '' || $row['land2'] != '' || $row['telefon2'] != '') {
        echo '<div class="col-span-12 sm:col-span-6 flex flex-col gap-4">';
        echo '<hr />';
        echo '<address>';

        if ($row['zusatz2'] != '') {
            echo '<div>' . LibString::protectXSS($row['zusatz2']) . '</div>';
        }

        if ($row['strasse2'] != '') {
            echo '<div>' . LibString::protectXSS($row['strasse2']) . '</div>';
        }

        if ($row['plz2'] != '' || $row['ort2'] != '') {
            echo '<div>' . LibString::protectXSS($row['plz2']) . ' ' . LibString::protectXSS($row['ort2']) . '</div>';
        }

        if ($row['land2'] != '') {
            echo '<div>' . LibString::protectXSS($row['land2']) . '</div>';
        }

        if ($row['telefon2'] != '') {
            echo '<div><i class="fa fa-phone fa-fw" aria-hidden="true"></i> ' . LibString::protectXSS($row['telefon2']) . '</div>';
        }

        if ($row['datum_adresse2_stand'] != '') {
            echo '<div>Stand ' . LibTime::formatDateString(LibValue::text($row['datum_adresse2_stand'])) . '</div>';
        }

        echo '</address>';
        echo '</div>';
    }
}

/** @param array<string, int|float|string|null> $row */
function printCommunication(array $row): void
{
    if ($row['email'] != '' || $row['mobiltelefon'] != '' || $row['webseite'] != '' ||  $row['skype'] != '') {
        echo '<hr />';
        echo '<div>';

        if ($row['email'] != '') {
            echo '<div><i class="fa fa-envelope-o fa-fw" aria-hidden="true"></i> <a href="mailto:' . LibString::protectXSS($row['email']) . '">' . LibString::protectXSS($row['email']) . '</a></div>';
        }

        if ($row['mobiltelefon'] != '') {
            echo '<div><i class="fa fa-mobile fa-fw" aria-hidden="true"></i> ' . LibString::protectXSS($row['mobiltelefon']) . '</div>';
        }

        if ($row['webseite'] != '') {
            $website = LibString::assureHttpScheme($row['webseite']);

            $icon = '';

            if (strstr($website, 'linkedin')) {
                $icon = '<i class="fa fa-linkedin-square fa-fw" aria-hidden="true"></i>';
            } elseif (strstr($website, 'xing')) {
                $icon = '<i class="fa fa-xing-square fa-fw" aria-hidden="true"></i>';
            } elseif (strstr($website, 'twitter')) {
                $icon = '<i class="fa fa-twitter-square fa-fw" aria-hidden="true"></i>';
            } elseif (strstr($website, 'facebook')) {
                $icon = '<i class="fa fa-facebook-official fa-fw" aria-hidden="true"></i>';
            } elseif (strstr($website, 'wikipedia')) {
                $icon = '<i class="fa fa-wikipedia-w fa-fw" aria-hidden="true"></i>';
            } elseif (strstr($website, 'instagram')) {
                $icon = '<i class="fa fa-instagram fa-fw" aria-hidden="true"></i>';
            } elseif (strstr($website, 'github')) {
                $icon = '<i class="fa fa-github fa-fw" aria-hidden="true"></i>';
            } else {
                $icon = '<i class="fa fa-globe fa-fw" aria-hidden="true"></i>';
            }

            echo '<div>';
            echo $icon . ' <a href="' . LibString::protectXSS($website) . '">' . LibString::protectXSS($website) . '</a>';
            echo '</div>';
        }

        if ($row['skype'] != '') {
            echo '<div>';
            echo '<i class="fa fa-skype fa-fw" aria-hidden="true"></i> <a href="skype:' . LibString::protectXSS($row['skype']) . '">' . LibString::protectXSS($row['skype']) . '</a>';
            echo '</div>';
        }

        echo '</div>';
    }
}

/** @param array<string, int|float|string|null> $row */
function printAssociationDetails(array $row): void
{
    /*
    * Semesters of reception, promotion, Philistrierung, admission and merger
    */
    if ($row['semester_reception'] != '' || $row['semester_promotion'] != '' || $row['semester_philistrierung'] != '' || $row['semester_aufnahme'] != '' || $row['semester_fusion'] != '') {
        echo '<hr />';
        echo '<div>';

        if ($row['semester_reception'] != '') {
            echo '<div>Reception ' . LibTime::getSemesterString(LibValue::text($row['semester_reception'])) . '</div>';
        }

        if ($row['semester_promotion'] != '') {
            echo '<div>Promotion ' . LibTime::getSemesterString(LibValue::text($row['semester_promotion'])) . '</div>';
        }

        if ($row['semester_philistrierung'] != '') {
            echo '<div>Philistrierung ' . LibTime::getSemesterString(LibValue::text($row['semester_philistrierung'])) . '</div>';
        }

        if ($row['semester_aufnahme'] != '') {
            echo '<div>Aufnahme ' . LibTime::getSemesterString(LibValue::text($row['semester_aufnahme'])) . '</div>';
        }

        if ($row['semester_fusion'] != '') {
            echo '<div>Fusion ' . LibTime::getSemesterString(LibValue::text($row['semester_fusion'])) . '</div>';
        }

        echo '</div>';
    }

    if ($row['gruppe'] == 'F' || $row['gruppe'] == 'B' || $row['gruppe'] == 'P' || $row['gruppe'] == 'T') {
        if ($row['leibmitglied'] > 0) {
            echo '<div>Stammbaum <a href="index.php?pid=intranet_person_stammbaum&amp;mitgliedid=' . $row['id'] . '">öffnen</a></div>';
        }
    }

    /*
    * Memberships in other associations
    */
    $stmt = LibDb::prepare('SELECT base_verein.id, base_verein.titel, base_verein.name, base_verein.dachverband, base_verein.ort1 FROM base_verein_mitgliedschaft, base_verein WHERE base_verein_mitgliedschaft.mitglied = :mitglied AND base_verein_mitgliedschaft.verein = base_verein.id');
    $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
    $stmt->execute();

    $associations = [];

    while ($association = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $associationString = '<a href="index.php?pid=verein&amp;id=' . $association['id'] . '">';
        $associationString .= LibString::protectXSS($association['titel']) . ' ' . LibString::protectXSS($association['name']);
        $associationString .= '</a>';

        $associations[] = $associationString;
    }

    $associationsCount = count($associations);

    if ($associationsCount > 0) {
        echo '<p>';
        echo '<span class="ui-badge">' . $associationsCount . '</span>';
        echo ' ';
        echo 'Mitgliedschaften in weiteren Verbindungen: ' . implode(', ', $associations);
        echo '</p>';
    }

    /*
    * Chargier events
    */
    if (LibModuleHandler::moduleIsAvailable('mod_intranet_chargierkalender')) {
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM mod_chargierkalender_teilnahme WHERE mitglied = :mitglied');
        $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
        $stmt->execute();
        $chargierCount = LibDb::fetchValue($stmt, 'number');

        if ($chargierCount > 0) {
            echo '<p>';
            echo '<span class="ui-badge">' . $chargierCount . '</span>';
            echo ' ';
            echo 'Chargierter bei ';

            $stmt = LibDb::prepare('SELECT datum, beschreibung, verein FROM mod_chargierkalender_veranstaltung, mod_chargierkalender_teilnahme WHERE mod_chargierkalender_veranstaltung.id = mod_chargierkalender_teilnahme.chargierveranstaltung AND mod_chargierkalender_teilnahme.mitglied = :mitglied ORDER BY mod_chargierkalender_veranstaltung.datum DESC');
            $stmt->bindValue(':mitglied', $row['id'], PDO::PARAM_INT);
            $stmt->execute();

            $chargierEvents = [];

            while ($event = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $chargierEvent = '';

                if (isset($event['verein']) && LibString::isDigits($event['verein'])) {
                    $chargierEvent .= '<a href="index.php?pid=verein&amp;id=' . $event['verein'] . '">';
                    $chargierEvent .= LibString::protectXSS(LibAssociation::getAssociationNameString($event['verein']));
                    $chargierEvent .= '</a>';
                } else {
                    $chargierEvent .= LibString::protectXSS($event['beschreibung']);
                }

                $chargierEvent .= ' (<time datetime="' . LibTime::formatUtcString(LibValue::text($event['datum'])) . '">' . LibTime::formatYearString(LibValue::text($event['datum'])) . '</time>)';

                $chargierEvents[] = $chargierEvent;
            }

            echo implode(', ', $chargierEvents);
            echo '</p>';
        }
    }
}

/** @param array<string, int|float|string|null> $row */
function printVita(array $row): void
{
    echo '<article>';

    $vita = trim(LibValue::string($row['vita']));

    if ($vita != '') {
        echo nl2br(LibString::protectXSS($vita));
    } else {
        echo 'Keine Vita erfasst.';
    }

    echo '</article>';
}
