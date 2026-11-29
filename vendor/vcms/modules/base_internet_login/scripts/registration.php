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
use vcms\LibForm;
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibMail;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

/*
* actions
*/

$formSent = false;
$formError = false;

if (isset($_POST['name']) || isset($_POST['phone'])
    || isset($_POST['email']) || isset($_POST['birthdate'])
    || isset($_POST['password1']) || isset($_POST['password2'])) {

    $formSent = true;

    if (!isset($_POST['name']) || $_POST['name'] == '') {
        LibMessages::addError('Bitte geben Sie einen Namen an.');
        $formError = true;
    }

    if (!isset($_POST['phone']) || $_POST['phone'] == '') {
        LibMessages::addError('Bitte geben Sie eine Telefonnummer an.');
        $formError = true;
    }

    if (!isset($_POST['email']) || $_POST['email'] == '') {
        LibMessages::addError('Bitte geben Sie eine E-Mail-Adresse an.');
        $formError = true;
    } elseif (!LibString::isValidEmail($_POST['email'])) {
        LibMessages::addError('Die E-Mail-Adresse ist nicht gültig.');
        $formError = true;
    }

    if (!isset($_POST['password1']) || trim(LibValue::string($_POST['password1'])) == '') {
        LibMessages::addError('Bitte geben Sie ein Passwort ein.');
        $formError = true;
    } elseif (!LibAuth::isValidPassword($_POST['password1'])) {
        LibMessages::addError('Das Passwort ist nicht komplex genug. ' . LibAuth::getPasswordRequirements());
        $formError = true;
    } else {
        if (!isset($_POST['password2']) || trim(LibValue::string($_POST['password2'])) == '') {
            LibMessages::addError('Bitte geben Sie das Passwort ein zweites Mal ein.');
            $formError = true;
        } else {
            if ($_POST['password1'] != $_POST['password2']) {
                LibMessages::addError('Die beiden Passwörter stimmen nicht überein.');
                $formError = true;
            }
        }
    }
}

/*
* output
*/

if ($formSent && !$formError) {
    $hash = LibAuth::encryptPassword(LibValue::string($_POST['password1']));

    // The mail is plain text, therefore no HTML escaping
    $text = 'Auf ' . LibGlobal::getSiteUrl() . ' wurde folgende Registrierungsanfrage für das Intranet gestellt: ' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Name: ' . LibValue::string($_POST['name']) . PHP_EOL;
    $text .= 'E-Mail-Adresse: ' . strtolower(LibValue::string($_POST['email'])) . PHP_EOL;
    $text .= 'Telefonnummer: ' . LibValue::string($_POST['phone']) . PHP_EOL;
    $text .= 'Geburtsdatum: ' . LibValue::string($_POST['birthdate']) . PHP_EOL;
    $text .= 'Passwort-Hash: ' . $hash . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Die Freischaltung für das Intranet erfolgt, indem der Internetwart die Daten nach einer Plausibilitätsprüfung im Personenprofil speichert.' . PHP_EOL;
    $text .= 'Im Fall einer Freischaltung lautet die Antwortmail:' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Lieber Bb ' . LibValue::string($_POST['name']) . ',' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Du wurdest mit der E-Mail-Adresse ' . LibValue::string($_POST['email']) . ' für das Intranet freigeschaltet.' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'MBuH,';

    $mail = LibMail::createPHPMailer();

    $mail->addAddress(LibSystemConfig::get()->emailWebmaster);
    $mail->Subject = '[' . LibSystemConfig::get()->verbindungName . '] Intranet-Registrierung';
    $mail->Body = $text;
    $mail->addReplyTo(LibValue::string($_POST['email']));

    $mailsent = false;

    if ($mail->send()) {
        $mailsent = true;
    } else {
        LibMessages::addError($mail->ErrorInfo);
    }

    if ($mailsent) {
        echo '<h1>E-Mail verschickt</h1>';

        echo LibMessages::getErrorBoxText();
        echo LibMessages::getNotificationBoxText();

        echo '<p>Die Daten wurden weitergeleitet. Der Internetwart wird die Registrierung bearbeiten und über den Status der Aktivierung per E-Mail informieren. Bitte achten Sie auch in Ihrem Spam-Ordner auf Nachrichten vom Internetwart.</p>';
    } else {
        echo '<h1>Fehler</h1>';

        echo LibMessages::getErrorBoxText();
        echo LibMessages::getNotificationBoxText();

        echo '<p>Die Nachricht konnte nicht verschickt werden. Bitte schreiben Sie direkt an die E-Mail-Adresse ' . LibSystemConfig::get()->emailWebmaster . '</p>';
    }
} else {
    echo '<h1>Registrierung</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<div class="flex flex-col gap-4">';
    echo '<p>Mit diesem Formular kann man sich für das Intranet registrieren. Nachdem der Intranetwart den Zugang freigeschaltet hat, wird an die E-Mail-Adresse eine Benachrichtigung geschickt. Das Passwort wird automatisch verschlüsselt, bevor es an den Internetwart weitergeleitet wird.</p>';
    echo '<p>' . LibAuth::getPasswordRequirements() . '</p>';
    echo '</div>';

    $name = '';
    if (isset($_POST['name'])) {
        $name = $_POST['name'];
    }

    $phone = '';
    if (isset($_POST['phone'])) {
        $phone = $_POST['phone'];
    }

    $email = '';
    if (isset($_POST['email'])) {
        $email = $_POST['email'];
    }

    $birthdate = '';
    if (isset($_POST['birthdate'])) {
        $birthdate = $_POST['birthdate'];
    }

    $prefix = '';

    if (LibGlobal::getSiteUrlAuthority() != '') {
        $sslProxyUrl = LibGenericStorage::loadValueInCurrentModule('ssl_proxy_url');

        if ($sslProxyUrl != '') {
            $prefix = 'https://' . $sslProxyUrl . '/' . LibGlobal::getSiteUrlAuthority() . '/';
        }
    }

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form method="post" action="' . LibString::protectXSS($prefix) . 'index.php?pid=registration">';
    echo '<fieldset>';

    LibForm::printTextInput('name', 'Vorname und Nachname', $name, 'text', false, true);
    LibForm::printTextInput('phone', 'Telefonnummer', $phone, 'tel', false, true);
    LibForm::printTextInput('email', 'E-Mail-Adresse', $email, 'email', false, true);
    LibForm::printDateInput('birthdate', 'Geburtsdatum', $birthdate, false, true, [], '', date('Y-m-d'));
    LibForm::printTextInput('password1', 'Passwort', '', 'password', false, true);
    LibForm::printTextInput('password2', 'Passwort-Wiederholung', '', 'password', false, true);
    LibForm::printSubmitButton('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Abschicken');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
}
