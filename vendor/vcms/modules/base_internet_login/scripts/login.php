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
use vcms\LibGlobal;
use vcms\LibMail;
use vcms\LibMessages;
use vcms\LibPasskey;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibThrottle;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

/*
* Login with a login link sent by e-mail or with a passkey; there is no login with password. The
* e-mail field offers the passkeys of the site via autofill, see passkey.js. Requesting a link answers the same whether an account exists or not, and the link
* only opens a confirmation, so that mail scanners that open links do not use it up; index.php
* logs in with the confirmed token.
*/

// Lifetime of a login link in seconds
$lifetime = 900;

$token = LibValue::string($_GET['token'] ?? '');

// 1. Request a login link
if (isset($_POST['action']) && $_POST['action'] == 'link') {
    $email = trim(strtolower(LibValue::string($_POST['email'] ?? '')));

    if (!LibString::isValidEmail($email)) {
        LibMessages::addError('Die angegebene Adresse ist keine E-Mail-Adresse.');
    } elseif (LibGlobal::getSiteUrl() == '') {
        // Without the address of the site, the link would be relative and useless in a mail
        LibMessages::addError('Für diese Seite ist keine Adresse konfiguriert, daher können keine Anmeldelinks verschickt werden. Bitte wende Dich an den Internetwart.');
    } else {
        $delay = LibThrottle::getDelay('link', $email);

        if ($delay > 0) {
            LibMessages::addError('Es gab zu viele Anfragen für einen Anmeldelink. Bitte versuche es in ' . LibThrottle::formatDelay($delay) . ' erneut.');
        } else {
            LibThrottle::record('link', $email);

            $stmt = LibDb::prepare("SELECT id, email FROM base_person WHERE email=:email AND gruppe != 'T' AND gruppe != 'X' AND gruppe != 'V' AND gruppe != '' LIMIT 0,1");
            $stmt->bindValue(':email', $email);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($row) && LibString::isDigits($row['id']) && $row['id'] != 0) {
                $id = LibValue::id($row['id']) ?? 0;
                $link = LibGlobal::getSiteUrl() . '/index.php?pid=login&token=' . LibAuth::createToken($id, 'login', $lifetime);

                $firstName = trim(LibPerson::getNameString($id, 3));

                // The mail is plain text, therefore no HTML escaping
                $text
                    = ($firstName != '' ? 'Hallo ' . $firstName . ',' : 'Hallo,') . PHP_EOL . PHP_EOL
                    . 'auf ' . LibGlobal::getSiteUrl() . ' wurde für Dein Konto ' . LibValue::string($row['email']) . ' ein Anmeldelink angefordert.' . PHP_EOL . PHP_EOL
                    . 'Über den folgenden Link meldest Du Dich im Intranet an. Er ist bis ' . date('H:i', time() + $lifetime) . ' Uhr gültig und kann nur einmal verwendet werden.' . PHP_EOL . PHP_EOL
                    . $link . PHP_EOL . PHP_EOL;

                if (LibPasskey::isAvailable()) {
                    $text .= 'Schneller geht es mit einem Passkey: Leg ihn nach der Anmeldung unter "Mein Profil" an, dann schlägt Dein Browser ihn auf der Login-Seite vor und Du meldest Dich per Fingerabdruck, Gesichtserkennung oder Geräte-PIN an.' . PHP_EOL . PHP_EOL;
                }

                $text .= 'Falls Du keinen Anmeldelink angefordert hast, kannst Du diese E-Mail ignorieren.';

                $mail = LibMail::createPHPMailer();

                $mail->addAddress(LibValue::string($row['email']));
                $mail->Subject = '[' . LibSystemConfig::get()->verbindungName . '] Anmeldelink';
                $mail->Body = $text;
                $mail->addReplyTo(LibSystemConfig::get()->emailWebmaster);

                // The error goes to the log only, so that the page does not reveal whether the account exists
                if (!$mail->send()) {
                    error_log('VCMS: The login link mail could not be sent: ' . $mail->ErrorInfo);
                }

                LibAuth::log($id, 11);
            }

            LibMessages::addNotification('Falls zu der E-Mail-Adresse ein Intranetzugang besteht, wurde ein Anmeldelink dorthin verschickt. Der Link ist ' . ($lifetime / 60) . ' Minuten gültig.');
        }
    }
}

echo '<h1>Intranet-Login</h1>';

// 2. Confirm a login link
if ($token != '' && LibAuth::getTokenPerson($token, 'login') === null) {
    LibMessages::addError('Der Anmeldelink ist ungültig oder abgelaufen. Bitte fordere unten einen neuen an.');
    $token = '';
}

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

if ($token != '') {
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<p>Du meldest Dich mit dem Link aus Deiner E-Mail im Intranet an.</p>';
    echo '<form action="index.php?pid=intranet_home" method="post">';
    echo '<fieldset class="flex-row">';
    echo '<input type="hidden" name="intranet_login_token" value="' . LibString::protectXSS($token) . '" />';

    LibForm::printSubmitButtonInline('<i class="fa fa-sign-in" aria-hidden="true"></i> Jetzt anmelden');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    return;
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<p>Gib die E-Mail-Adresse Deines Intranetzugangs ein. Hast Du einen Passkey angelegt, schlägt Dein Browser ihn vor, sobald Du in das Feld klickst, und Du bist mit Fingerabdruck, Gesichtserkennung oder Geräte-PIN angemeldet. Andernfalls erhältst Du einen Link, mit dem Du Dich anmeldest.</p>';

// The passkey autofill of passkey.js shows a rejected login here
if (LibPasskey::isAvailable()) {
    echo '<div class="ui-alert ui-alert-danger hidden" role="alert" data-passkey-autofill="api.php?iid=passkey_login"></div>';
}

echo '<form action="index.php?pid=login" method="post">';
echo '<fieldset>';
echo '<input type="hidden" name="action" value="link" />';

LibForm::printTextInput('email', 'E-Mail-Adresse', '', 'email', false, true, [], 'username webauthn');
LibForm::printSubmitButton('<i class="fa fa-envelope-o" aria-hidden="true"></i> Anmeldelink senden');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

if (LibPasskey::isAvailable()) {
    echo '<script src="' . LibString::addCacheVersion('vendor/vcms/styles/passkey.js') . '"></script>';
}

echo '<section class="flex flex-col gap-4">';
echo '<h2>Registrierung</h2>';
echo '<p>Um in das Intranet zu gelangen, muss Deine E-Mail-Adresse in Deinem Personendatensatz eingetragen sein. Falls Du keinen Anmeldelink erhältst, kannst Du den Zugang auf der <a href="index.php?pid=registration">Registrierungsseite</a> beim Internetwart anfordern.</p>';
echo '</section>';
