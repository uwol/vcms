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
use vcms\LibIcon;
use vcms\LibMail;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

$test = null;

// The delete buttons are part of the surrounding save form, so deletion has to be checked first
if (isset($_POST['action']) && $_POST['action'] == 'test_mail') {
    $stmt = LibDb::prepare('SELECT email FROM base_person WHERE id = :id');
    $stmt->bindValue(':id', LibAuth::getId(), PDO::PARAM_INT);
    $stmt->execute();
    $email = LibValue::string(LibDb::fetchValue($stmt, 'email'));

    if (!LibString::isValidEmail($email)) {
        LibMessages::addError('In Deinem Personenprofil ist keine gültige E-Mail-Adresse hinterlegt.');
    } else {
        $test = LibMail::sendTest($email);

        if ($test['sent']) {
            LibMessages::addNotification('Die Test-E-Mail wurde an ' . $email . ' verschickt.');
        } else {
            LibMessages::addError('Die Test-E-Mail konnte nicht verschickt werden: ' . $test['error']);
        }
    }
} elseif (isset($_POST['delete']) && $_POST['delete'] != '') {
    $target = explode('#', LibValue::string($_POST['delete']));

    if (count($target) == 3 && $target[0] != '' && $target[1] != '' && $target[2] != '') {
        LibGenericStorage::deleteArrayValue($target[0], $target[1], $target[2]);
        LibMessages::addNotification('Der Wert wurde gelöscht.');
    }
} elseif (isset($_POST['complete']) && $_POST['complete'] && isset($_POST['action']) && $_POST['action'] == 'save') {
    foreach ($_POST as $key => $value) {
        if ($key != 'complete') {
            $array = explode('#', $key);

            $moduleid = $array[0];

            $arrayName = '';

            if (isset($array[1])) {
                $arrayName = $array[1];
            }

            $position = '';

            if (isset($array[2])) {
                $position = $array[2];
            }

            if ($moduleid != '' && $arrayName != '' && $position != '') {
                LibGenericStorage::saveArrayValue($moduleid, $arrayName, $position, $value);
            }
        }
    }
}

echo '<h1>Konfiguration</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<section class="flex flex-col gap-4">';
echo '<h2>E-Mail-Versand</h2>';
echo '<p>Die Test-E-Mail geht an die E-Mail-Adresse Deines Personenprofils. Schlägt sie fehl, zeigt das Protokoll der Verbindung zum SMTP-Server, woran es liegt, z. B. an einem falschen Passwort oder Port. Die SMTP-Einstellungen stehen unten unter base_core.</p>';
echo '<form action="index.php?pid=configuration" method="post">';
echo '<fieldset class="flex-row">';
echo '<input type="hidden" name="action" value="test_mail" />';
LibForm::printSubmitButtonInline('Test-E-Mail senden');
echo '</fieldset>';
echo '</form>';

if ($test !== null && $test['dialogue'] != '') {
    $lines = array_map([LibString::class, 'protectXSS'], explode(PHP_EOL, trim($test['dialogue'])));

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<p class="text-sm">' . implode('<br />', $lines) . '</p>';
    echo '</div>';
    echo '</div>';
}

echo '</section>';

$storage = LibGenericStorage::listAllArrayValues();

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=configuration" method="post">';
echo '<fieldset>';

foreach ($storage as $moduleid => $arrays) {
    echo '<h2>' . LibString::protectXSS($moduleid) . '</h2>';

    foreach ($arrays as $arrayName => $positions) {
        foreach ($positions as $position => $value) {
            echo '<div class="grid grid-cols-12 gap-x-6">';
            echo '<label class="ui-col-form-label col-span-12 sm:col-span-4">' . LibString::protectXSS($arrayName) . '</label>';

            echo '<div class="col-span-12 sm:col-span-1">';
            echo '<input type="text" name="' . LibString::protectXSS($moduleid) . '#' . LibString::protectXSS($arrayName) . '#position' . '" value="' . LibString::protectXSS((string) $position) . '" disabled="disabled" class="ui-form-control ui-form-control-sm" />';
            echo '</div>';

            echo '<div class="col-span-12 sm:col-span-6">';
            echo '<input type="text" name="' . LibString::protectXSS($moduleid) . '#' . LibString::protectXSS($arrayName) . '#' . LibString::protectXSS((string) $position) . '#value" value="' . LibString::protectXSS((string) $value) . '" class="ui-form-control ui-form-control-sm" />';
            echo '</div>';

            echo '<div class="col-span-12 sm:col-span-1">';
            echo '<div class="ui-form-control-plaintext p-0">';
            echo '<button type="submit" name="delete" value="' . LibString::protectXSS($moduleid) . '#' . LibString::protectXSS($arrayName) . '#' . LibString::protectXSS((string) $position) . '" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer" data-confirm="Willst Du den Eintrag wirklich löschen?" aria-label="Löschen">' . LibIcon::get('trash-2', 'size-[1.25em]') . '</button>';
            echo '</div>';
            echo '</div>';

            echo '</div>';
        }
    }
}

echo '<input type="hidden" name="action" value="save" />';
echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
