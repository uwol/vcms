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
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}


if (isset($_POST['email']) && $_POST['email'] != '' &&
        isset($_POST['geburtsdatum']) && $_POST['geburtsdatum'] != '') {

    if (!LibString::isValidEmail($_POST['email'])) {
        LibMessages::addError('Die angegebene Adresse ist keine E-Mail-Adresse.');
    } else {
        $stmt = LibDb::prepare("SELECT id, email, datum_geburtstag FROM base_person WHERE email=:email AND gruppe != 'T' AND gruppe != 'X' AND gruppe != 'V' AND gruppe != '' LIMIT 0,1");
        $stmt->bindValue(':email', strtolower(LibValue::string($_POST['email'])));
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || !LibString::isDigits($row['id'])) {
            //burn CPU-cycles
            LibAuth::encryptPassword('dummyPassword');
        } elseif ($row['datum_geburtstag'] == '' || $row['datum_geburtstag'] == '0000-00-00') {
            //no birthday stored, password reset is not allowed
            //burn CPU-cycles
            LibAuth::encryptPassword('dummyPassword');
        } elseif ($row['datum_geburtstag'] != LibTime::assureMysqlDate($_POST['geburtsdatum'])) {
            //burn CPU-cycles
            LibAuth::encryptPassword('dummyPassword');
        } else {
            //generate new password
            $newPassword = LibString::randomAlphaNumericString(20);

            while (!LibAuth::isValidPassword($newPassword)) {
                $newPassword = LibString::randomAlphaNumericString(20);
            }

            //save new password
            LibAuth::savePassword($row['id'], $newPassword, true);

            //send reset password
            $text =
                'Auf ' .LibGlobal::getSiteUrl(). ' wurde ein neues Passwort für den Benutzer ' .$row['email']. ' erzeugt. ' .PHP_EOL.PHP_EOL.
                'Das neue Passwort lautet ' .$newPassword. ' und kann im Intranet geändert werden.';

            $mail = LibMail::createPHPMailer();

            $mail->addAddress(LibValue::string($row['email']));
            $mail->Subject = '[' .LibSystemConfig::get()->verbindungName. '] Passwortänderung';
            $mail->Body = $text;
            $mail->addReplyTo(LibSystemConfig::get()->emailWebmaster);

            if (!$mail->send()) {
                LibMessages::addError($mail->ErrorInfo);
            }
        }

        LibMessages::addNotification('Das neue Passwort wurde an Deine E-Mail-Adresse verschickt, falls die E-Mail-Adresse in Deinem Nutzerkonto eingetragen ist und das dort hinterlegte Geburtsdatum korrekt angegeben wurde.');
    }
}

echo '<h1>Neues Passwort anfordern</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=password" method="post">';
echo '<fieldset>';

LibForm::printTextInput('email', 'E-Mail-Adresse', '', 'email', false, true);
LibForm::printDateInput('geburtsdatum', 'Geburtsdatum', '', false, true, [], '', date('Y-m-d'));
LibForm::printSubmitButton('<i class="fa fa-pencil-square-o" aria-hidden="true"></i> Neues Passwort anfordern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
