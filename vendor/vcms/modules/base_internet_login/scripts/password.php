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
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibThrottle;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

/*
* The password is reset in two steps: the member requests a single-use link to the e-mail address
* of the account, and sets a new password on the page the link opens. The password does not change
* before the link is used, so that a request by somebody else does not lock the member out.
*/

// Lifetime of a reset link in seconds
$lifetime = 1800;

$token = LibValue::string($_REQUEST['token'] ?? '');
$isDone = false;

// 1. Request a reset link
if (isset($_POST['action']) && $_POST['action'] == 'request') {
    $email = trim(strtolower(LibValue::string($_POST['email'] ?? '')));

    if (!LibString::isValidEmail($email)) {
        LibMessages::addError('Die angegebene Adresse ist keine E-Mail-Adresse.');
    } else {
        $delay = LibThrottle::getDelay('reset', $email);

        if ($delay > 0) {
            LibMessages::addError('Es gab zu viele Anfragen für ein neues Passwort. Bitte versuche es in ' . LibThrottle::formatDelay($delay) . ' erneut.');
        } else {
            LibThrottle::record('reset', $email);

            $stmt = LibDb::prepare("SELECT id, email FROM base_person WHERE email=:email AND gruppe != 'T' AND gruppe != 'X' AND gruppe != 'V' AND gruppe != '' LIMIT 0,1");
            $stmt->bindValue(':email', $email);
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);

            if (is_array($row) && LibString::isDigits($row['id']) && $row['id'] != 0) {
                $id = LibValue::id($row['id']) ?? 0;
                $link = LibGlobal::getSiteUrl() . '/index.php?pid=password&token=' . LibAuth::createToken($id, 'reset', $lifetime);

                // The mail is plain text, therefore no HTML escaping
                $text
                    = 'Auf ' . LibGlobal::getSiteUrl() . ' wurde für das Konto ' . LibValue::string($row['email']) . ' ein neues Passwort angefordert.' . PHP_EOL . PHP_EOL
                    . 'Über den folgenden Link kannst Du innerhalb von ' . ($lifetime / 60) . ' Minuten ein neues Passwort festlegen. Der Link kann nur einmal verwendet werden.' . PHP_EOL . PHP_EOL
                    . $link . PHP_EOL . PHP_EOL
                    . 'Falls Du kein neues Passwort angefordert hast, kannst Du diese E-Mail ignorieren. Dein bisheriges Passwort bleibt dann gültig.';

                $mail = LibMail::createPHPMailer();

                $mail->addAddress(LibValue::string($row['email']));
                $mail->Subject = '[' . LibSystemConfig::get()->verbindungName . '] Neues Passwort';
                $mail->Body = $text;
                $mail->addReplyTo(LibSystemConfig::get()->emailWebmaster);

                // The error goes to the log only, so that the page does not reveal whether the account exists
                if (!$mail->send()) {
                    error_log('VCMS: The password reset mail could not be sent: ' . $mail->ErrorInfo);
                }

                LibAuth::log($id, 4);
            }

            LibMessages::addNotification('Falls zu der E-Mail-Adresse ein Intranetzugang besteht, wurde ein Link zum Festlegen eines neuen Passworts dorthin verschickt. Der Link ist ' . ($lifetime / 60) . ' Minuten gültig.');
        }
    }
}
// 2. Set a new password with the link
elseif (isset($_POST['action']) && $_POST['action'] == 'reset') {
    $id = LibAuth::getTokenPerson($token, 'reset');
    $password1 = LibValue::string($_POST['password1'] ?? '');
    $password2 = LibValue::string($_POST['password2'] ?? '');

    if ($id === null) {
        LibMessages::addError('Der Link ist ungültig oder abgelaufen. Bitte fordere einen neuen an.');
    } elseif ($password1 === '') {
        LibMessages::addError('Es wurde kein neues Passwort angegeben.');
    } elseif ($password1 !== $password2) {
        LibMessages::addError('Das neue Passwort und die Passwortwiederholung stimmen nicht überein.');
    } elseif (LibAuth::savePassword($id, $password1, true)) {
        LibAuth::deleteTokens($id, 'reset');
        LibAuth::log($id, 5);
        LibMessages::addNotification('Das neue Passwort wurde gespeichert.');
        $isDone = true;
    } else {
        LibMessages::addError('Das neue Passwort ist nicht lang genug. ' . LibAuth::getPasswordRequirements());
    }
}

echo '<h1>Neues Passwort</h1>';

if ($token != '' && !$isDone && LibAuth::getTokenPerson($token, 'reset') === null) {
    LibMessages::addError('Der Link ist ungültig oder abgelaufen. Bitte fordere einen neuen an.');
    $token = '';
}

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

if ($isDone) {
    echo '<p>Du kannst Dich jetzt mit dem neuen Passwort <a href="index.php?pid=login">anmelden</a>.</p>';
    return;
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=password" method="post">';
echo '<fieldset>';

if ($token != '') {
    echo '<p>' . LibAuth::getPasswordRequirements() . '</p>';
    echo '<input type="hidden" name="action" value="reset" />';
    echo '<input type="hidden" name="token" value="' . LibString::protectXSS($token) . '" />';

    LibForm::printTextInput('password1', 'Neues Passwort', '', 'password', false, true);
    LibForm::printTextInput('password2', 'Passwort-Wiederholung', '', 'password', false, true);
    LibForm::printSubmitButton('<i class="fa fa-floppy-o" aria-hidden="true"></i> Passwort speichern');
} else {
    echo '<p>Gib die E-Mail-Adresse Deines Intranetzugangs ein. Du erhältst dann einen Link, mit dem Du ein neues Passwort festlegen kannst.</p>';
    echo '<input type="hidden" name="action" value="request" />';

    LibForm::printTextInput('email', 'E-Mail-Adresse', '', 'email', false, true);
    LibForm::printSubmitButton('<i class="fa fa-envelope-o" aria-hidden="true"></i> Link anfordern');
}

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
