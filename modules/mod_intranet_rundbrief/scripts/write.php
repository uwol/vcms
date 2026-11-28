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
use vcms\LibGenericStorage;
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibSystemConfig;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


// synchronize tables
LibDb::query("INSERT INTO mod_rundbrief_empfaenger (id, empfaenger) SELECT id, 1 FROM base_person WHERE (SELECT COUNT(*) FROM mod_rundbrief_empfaenger WHERE id=base_person.id) = 0");

/*
* receiver counters
*/
$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND gruppe='F'");
$stmt->execute();
$stmt->bindColumn('number', $countFuechse);
$stmt->fetch();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND gruppe='B'");
$stmt->execute();
$stmt->bindColumn('number', $countBurschen);
$stmt->fetch();

$streetNormalized = LibString::normalizeStreet(LibSystemConfig::get()->verbindungStrasse);

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND (gruppe='F' OR gruppe='B') AND plz1=:plz AND strasse1 LIKE :street");
$stmt->bindValue(':plz', LibSystemConfig::get()->verbindungPlz);
$stmt->bindValue(':street', '%' .$streetNormalized. '%');
$stmt->execute();
$stmt->bindColumn('number', $countResidents);
$stmt->fetch();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND gruppe='P'");
$stmt->execute();
$stmt->bindColumn('number', $countAhah);
$stmt->fetch();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND gruppe='P' AND interessiert= 1");
$stmt->execute();
$stmt->bindColumn('number', $countParticularlyInterestedAhah);
$stmt->fetch();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND gruppe='C'");
$stmt->execute();
$stmt->bindColumn('number', $countCouleurdamen);
$stmt->fetch();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND (gruppe='G' OR gruppe='W')");
$stmt->execute();
$stmt->bindColumn('number', $countGattinnen);
$stmt->fetch();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, mod_rundbrief_empfaenger WHERE base_person.id = mod_rundbrief_empfaenger.id AND email != '' AND email IS NOT NULL AND empfaenger=1 AND (gruppe='G' OR gruppe='W') AND interessiert=1");
$stmt->execute();
$stmt->bindColumn('number', $countParticularlyInterestedGattinnen);
$stmt->fetch();


/*
* configuration
*/

if (!LibGenericStorage::attributeExistsInCurrentModule('preselect_int_ahah')) {
    LibGenericStorage::saveValueInCurrentModule('preselect_int_ahah', 1);
}


echo '<h1>Rundbrief an Mitglieder verschicken</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();


echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_rundbrief_senden" method="post" enctype="multipart/form-data" onsubmit="return confirm(\'Willst Du die Nachricht wirklich verschicken?\');">';
echo '<fieldset>';

echo '<div class="grid grid-cols-12 gap-x-6">';
echo '<label class="ui-col-form-label col-span-12 sm:col-span-3">Adressaten</label>';
echo '<div class="col-span-12 sm:col-span-4 flex flex-col gap-0.5">';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="fuchsia" checked="checked"><label class="ui-form-check-label">';
echo $countFuechse. ' Füchse &amp; Fuchsmajor';
echo '</label></div>';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="burschen" checked="checked"><label class="ui-form-check-label">';
echo $countBurschen. ' Burschen';
echo '</label></div>';

$ahahInterestedChecked = '';

if (LibGenericStorage::loadValueInCurrentModule('preselect_int_ahah') == 1) {
    $ahahInterestedChecked = 'checked="checked"';
}

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="ahah_interested" ' .$ahahInterestedChecked. '><label class="ui-form-check-label">';
echo $countParticularlyInterestedAhah. ' besonders interessierte alte Herren';
echo '</label></div>';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="ahah"><label class="ui-form-check-label">';
echo $countAhah. ' alte Herren';
echo '</label></div>';

echo '</div>';
echo '<div class="col-span-12 sm:col-span-4 flex flex-col gap-0.5">';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="residents"><label class="ui-form-check-label">';
echo $countResidents. ' Hausbewohner';
echo '</label></div>';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="couleurdamen"><label class="ui-form-check-label">';
echo $countCouleurdamen. ' Couleurdamen';
echo '</label></div>';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="gattinnen_interested"><label class="ui-form-check-label">';
echo $countParticularlyInterestedGattinnen. ' besonders interessierte Gattinnen';
echo '</label></div>';

echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="gattinnen"><label class="ui-form-check-label">';
echo $countGattinnen. ' Gattinnen';
echo '</label></div>';

echo '</div></div>';

LibForm::printRegionDropDownBox("region", "Nach Region", "");

echo '<hr />';

$formattedMemberNameString = LibPerson::formatNameString(LibAuth::getSalutation(), LibAuth::getTitle(), '', LibAuth::getFirstName(), LibAuth::getPrefix(), LibAuth::getLastName(), LibAuth::getSuffix(), 4);

$stmt = LibDb::prepare("SELECT email FROM base_person WHERE id=:id");
$stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
$stmt->execute();
$stmt->bindColumn('email', $email);
$stmt->fetch();

// printStaticText escapes itself, therefore the special characters are passed through unescaped
$formattedSenderString = $formattedMemberNameString. ' <' .$email. '>';

LibForm::printStaticText('Absender', $formattedSenderString);
LibForm::printTextInput('subject', 'Betreff', '');
LibForm::printFileInput('anhang', 'Anhang');
LibForm::printTextarea('message', 'Nachricht', '');
LibForm::printSubmitButton('<i class="fa fa-envelope-o" aria-hidden="true"></i> Nachricht verschicken');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
