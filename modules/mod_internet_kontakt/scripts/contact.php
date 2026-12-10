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
use vcms\LibForm;
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibIcon;
use vcms\LibMail;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibThrottle;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

/*
* Actions
*/
if (!LibGenericStorage::attributeExistsInCurrentModule('show_senior')) {
    LibGenericStorage::saveValueInCurrentModule('show_senior', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_jubelsenior')) {
    LibGenericStorage::saveValueInCurrentModule('show_jubelsenior', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_consenior')) {
    LibGenericStorage::saveValueInCurrentModule('show_consenior', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_fuchsmajor')) {
    LibGenericStorage::saveValueInCurrentModule('show_fuchsmajor', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_fuchsmajor2')) {
    LibGenericStorage::saveValueInCurrentModule('show_fuchsmajor2', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_scriptor')) {
    LibGenericStorage::saveValueInCurrentModule('show_scriptor', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_quaestor')) {
    LibGenericStorage::saveValueInCurrentModule('show_quaestor', 0);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_form')) {
    LibGenericStorage::saveValueInCurrentModule('show_form', 1);
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_haftungshinweis')) {
    LibGenericStorage::saveValueInCurrentModule('show_haftungshinweis', 0);
}

$mailsent = false;

if (LibGenericStorage::loadValueInCurrentModule('show_form')) {
    if (isset($_POST['name']) && isset($_POST['phone']) && isset($_POST['email']) && isset($_POST['message'])) {
        $invalidEmail = false;
        $emptyMessage = false;

        if (!LibString::isValidEmail($_POST['email'])) {
            $invalidEmail = true;
            LibMessages::addError('Die angegebene E-Mail-Adresse ist nicht korrekt.');
        }

        if (trim(LibValue::string($_POST['message'])) == '') {
            $emptyMessage = true;
            LibMessages::addError('Es wurde keine Nachricht eingegeben.');
        }

        $delay = 0;

        if (!$invalidEmail && !$emptyMessage) {
            $delay = LibThrottle::getDelay('contact', LibValue::string($_POST['email']));

            if ($delay > 0) {
                LibMessages::addError('Es wurden zu viele Nachrichten verschickt. Bitte versuchen Sie es in ' . LibThrottle::formatDelay($delay) . ' erneut.');
            }
        }

        if (!$invalidEmail && !$emptyMessage && $delay == 0) {
            LibThrottle::record('contact', LibValue::string($_POST['email']));

            $message = LibValue::string($_POST['name']) . ' mit der Telefonnummer ' . LibValue::string($_POST['phone']) . ' und der E-Mail-Adresse ' . LibValue::string($_POST['email']) . ' hat über das Kontaktformular folgende Nachricht geschrieben:' . PHP_EOL;
            $message .= PHP_EOL;
            $message .= LibValue::string($_POST['message']);

            $mail = LibMail::createPHPMailer();

            $mail->addAddress(LibSystemConfig::get()->emailInfo);
            // The mail is plain text, therefore no HTML escaping
            $mail->Subject = 'E-Mail von ' . LibValue::string($_POST['name']) . ' über ' . LibGlobal::getSiteUrl();
            $mail->Body = $message;
            $mail->addReplyTo(LibValue::string($_POST['email']));

            if (LibMail::send($mail, 'Kontaktformular')) {
                $mailsent = true;
                LibMessages::addNotification('Vielen Dank, Ihre Nachricht wurde weitergeleitet.');
            } else {
                LibMessages::addError('Die Nachricht konnte leider nicht verschickt werden. Bitte schreiben Sie direkt an ' . LibSystemConfig::get()->emailInfo . '.');
            }
        }
    }
}

/*
* Output
*/
echo '<h1>Kontakt und Impressum</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 sm:col-span-6">';
echo '<section class="address-box flex flex-col gap-6">';

echo '<p>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungName) . '</p>';
echo '<address class="contact-address">';

if (LibSystemConfig::get()->verbindungZusatz != '') {
    echo '<span>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungZusatz) . '</span><br />';
}

echo '<span>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungStrasse) . '</span><br />';
echo '<span>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungPlz) . '</span> <span>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungOrt) . '</span><br />';
echo '<span>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungLand) . '</span><br />';
echo LibIcon::get('phone') . ' <span>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungTelefon) . '</span><br />';
echo LibIcon::get('mail') . ' <span>' . LibString::protectConfigXSS(LibSystemConfig::get()->emailInfo) . '</span><br />';
echo '</address>';

echo '<p class="contact-vorstand">';

$board = LibAssociation::getContactableActiveBoardIds();

if (LibGenericStorage::loadValueInCurrentModule('show_senior') && $board['senior']) {
    echo 'Senior: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['senior']), 0)) . '<br />';
}

if (LibGenericStorage::loadValueInCurrentModule('show_jubelsenior') && $board['jubelsenior']) {
    echo 'Jubelsenior: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['jubelsenior']), 0)) . '<br />';
}

if (LibGenericStorage::loadValueInCurrentModule('show_consenior') && $board['consenior']) {
    echo 'Consenior: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['consenior']), 0)) . '<br />';
}

if (LibGenericStorage::loadValueInCurrentModule('show_fuchsmajor') && $board['fuchsmajor']) {
    echo 'Fuchsmajor: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['fuchsmajor']), 0)) . '<br />';
}

if (LibGenericStorage::loadValueInCurrentModule('show_fuchsmajor2') && $board['fuchsmajor2']) {
    echo 'Fuchsmajor 2: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['fuchsmajor2']), 0)) . '<br />';
}

if (LibGenericStorage::loadValueInCurrentModule('show_scriptor') && $board['scriptor']) {
    echo 'Scriptor: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['scriptor']), 0)) . '<br />';
}

if (LibGenericStorage::loadValueInCurrentModule('show_quaestor') && $board['quaestor']) {
    echo 'Quaestor: ' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($board['quaestor']), 0)) . '<br />';
}

echo '</p>';
echo '</section>';
echo '</div>';

echo '<aside class="col-span-12 sm:col-span-6">';
echo '<div class="ui-card reveal">';
echo '<div class="ui-card ui-card-img">';
echo '<img src="' . LibModuleHandler::getModuleDirectory() . '/custom/img/haus.jpg" alt="" class="max-w-full h-auto block mx-auto" />';
echo '</div>';
echo '</div>';
echo '</aside>';

echo '</div>';

if (LibGenericStorage::loadValueInCurrentModule('show_form')) {
    echo '<section class="contact-form-box flex flex-col gap-4">';
    echo '<h2>Kontakt aufnehmen</h2>';

    if ($mailsent) {
        echo '<p>Vielen Dank, Ihre Nachricht wurde weitergeleitet.</p>';
    } else {
        $name = '';

        if (isset($_POST['name']) && $_POST['name'] != '') {
            $name = $_POST['name'];
        }

        $email = '';

        if (isset($_POST['email']) && $_POST['email'] != '') {
            $email = $_POST['email'];
        }

        $phone = '';

        if (isset($_POST['phone']) && $_POST['phone'] != '') {
            $phone = $_POST['phone'];
        }

        $message = '';

        if (isset($_POST['message']) && $_POST['message'] != '') {
            $message = $_POST['message'];
        }

        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<form action="index.php?pid=kontakt" method="post">';
        echo '<fieldset>';

        LibForm::printTextInput('name', 'Name', $name, 'text', false, true);
        LibForm::printTextInput('email', 'E-Mail-Adresse', $email, 'email', false, true);
        LibForm::printTextInput('phone', 'Telefonnummer', $phone, 'tel', false, true);
        LibForm::printTextarea('message', 'Nachricht', $message, false, true);
        LibForm::printSubmitButton(LibIcon::get('mail') . ' Abschicken');

        echo '</fieldset>';
        echo '</form>';
        echo '</div>';
        echo '</div>';
    }

    echo '</section>';
}

if (LibGenericStorage::loadValueInCurrentModule('show_haftungshinweis')) {
    echo '<section class="disclaimer-box flex flex-col gap-4">';
    echo '<h2>Haftungshinweis</h2>';
    echo '<p>Haftungshinweis: Trotz sorgfältiger inhaltlicher Kontrolle übernehmen wir keine Haftung für die Inhalte externer Links. Für den Inhalt der verlinkten Seiten sind ausschließlich deren Betreiber verantwortlich.</p>';
    echo '</section>';
}

echo '<section class="cms-box flex flex-col gap-4">';
echo '<h2>VCMS</h2>';
echo '<p>Content Management System: <a href="http://www.' . LibGlobal::VCMS_HOSTNAME . '">VCMS</a> (GNU General Public License)</p>';
echo '</section>';
