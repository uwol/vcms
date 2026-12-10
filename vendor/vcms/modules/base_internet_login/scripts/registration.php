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

use vcms\LibForm;
use vcms\LibGlobal;
use vcms\LibIcon;
use vcms\LibMail;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibThrottle;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

$formSent = false;
$formError = false;

if (isset($_POST['name']) || isset($_POST['phone'])
    || isset($_POST['email']) || isset($_POST['birthdate'])) {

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

    if (!$formError) {
        $delay = LibThrottle::getDelay('registration', LibValue::string($_POST['email']));

        if ($delay > 0) {
            LibMessages::addError('Es wurden zu viele Registrierungen verschickt. Bitte versuchen Sie es in ' . LibThrottle::formatDelay($delay) . ' erneut.');
            $formError = true;
        } else {
            LibThrottle::record('registration', LibValue::string($_POST['email']));
        }
    }
}

if ($formSent && !$formError) {
    // The mail is plain text, therefore no HTML escaping
    $text = 'Auf ' . LibGlobal::getSiteUrl() . ' wurde folgende Registrierungsanfrage für das Intranet gestellt: ' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Name: ' . LibValue::string($_POST['name']) . PHP_EOL;
    $text .= 'E-Mail-Adresse: ' . strtolower(LibValue::string($_POST['email'])) . PHP_EOL;
    $text .= 'Telefonnummer: ' . LibValue::string($_POST['phone']) . PHP_EOL;
    $text .= 'Geburtsdatum: ' . LibValue::string($_POST['birthdate']) . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Die Freischaltung für das Intranet erfolgt, indem der Internetwart nach einer Plausibilitätsprüfung die E-Mail-Adresse und die Gruppe im Personenprofil speichert. Danach meldet sich das Mitglied auf der Login-Seite mit einem Anmeldelink an, der an diese E-Mail-Adresse geht.' . PHP_EOL;
    $text .= 'Im Fall einer Freischaltung lautet die Antwortmail:' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Lieber Bb ' . LibValue::string($_POST['name']) . ',' . PHP_EOL;
    $text .= PHP_EOL;
    $text .= 'Du wurdest mit der E-Mail-Adresse ' . LibValue::string($_POST['email']) . ' für das Intranet freigeschaltet. Auf ' . LibGlobal::getSiteUrl() . '/index.php?pid=login erhältst Du mit dieser E-Mail-Adresse einen Anmeldelink.' . PHP_EOL;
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

        echo '<p>Die Nachricht konnte nicht verschickt werden. Bitte schreiben Sie direkt an die E-Mail-Adresse ' . LibString::protectConfigXSS(LibSystemConfig::get()->emailWebmaster) . '</p>';
    }
} else {
    echo '<h1>Registrierung</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<p>Mit diesem Formular kann man sich für das Intranet registrieren. Nachdem der Internetwart den Zugang freigeschaltet hat, wird an die E-Mail-Adresse eine Benachrichtigung geschickt. Die Anmeldung erfolgt dann ohne Passwort mit einem Anmeldelink, der an diese E-Mail-Adresse geht.</p>';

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

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form method="post" action="index.php?pid=registration">';
    echo '<fieldset>';

    LibForm::printTextInput('name', 'Vorname und Nachname', $name, 'text', false, true);
    LibForm::printTextInput('phone', 'Telefonnummer', $phone, 'tel', false, true);
    LibForm::printTextInput('email', 'E-Mail-Adresse', $email, 'email', false, true);
    LibForm::printDateInput('birthdate', 'Geburtsdatum', $birthdate, false, true, [], '', date('Y-m-d'));
    LibForm::printSubmitButton(LibIcon::get('square-pen') . ' Abschicken');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
}
