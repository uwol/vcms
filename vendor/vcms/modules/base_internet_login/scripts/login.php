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
use vcms\LibMessages;
use vcms\LibPasskey;
use vcms\LibString;

if (!defined('VCMS')) {
    exit();
}

echo '<h1>Intranet-Login</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_home" method="post">';
echo '<fieldset>';

LibForm::printTextInput('intranet_login_email', 'E-Mail-Adresse', '', 'email', false, true);
LibForm::printTextInput('intranet_login_password', 'Passwort', '', 'password', false, true);
LibForm::printSubmitButton('<i class="fa fa-sign-in" aria-hidden="true"></i> Anmelden');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

/*
* Login with a passkey, revealed by passkey.js in browsers that support passkeys
*/
if (LibPasskey::isAvailable()) {
    echo '<div class="hidden" data-passkey-container>';
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Mit Passkey anmelden</h2>';
    echo '<p>Mit einem Passkey meldest Du Dich ohne Passwort an, per Fingerabdruck, Gesichtserkennung oder Geräte-PIN. Einen Passkey legst Du nach der Anmeldung in Deinem Profil an.</p>';
    echo '<div class="ui-alert ui-alert-danger hidden" role="alert" data-passkey-error></div>';
    echo '<div><button type="button" class="ui-btn ui-btn-outline-secondary" data-passkey="login" data-passkey-url="api.php?iid=passkey_login"><i class="fa fa-key" aria-hidden="true"></i> Mit Passkey anmelden</button></div>';
    echo '</section>';
    echo '</div>';
    echo '<script src="' . LibString::addCacheVersion('vendor/vcms/styles/passkey.js') . '"></script>';
}

echo '<section class="flex flex-col gap-4">';
echo '<h2>Registrierung</h2>';
echo '<p>Um in das Intranet zu gelangen, wird ein Zugang benötigt, der von Mitgliedern auf der <a href="index.php?pid=registration">Registrierungsseite</a> angefordert werden kann.</p>';
echo '</section>';

echo '<section class="flex flex-col gap-4">';
echo '<h2>Passwort vergessen?</h2>';
echo '<p>Falls Du bereits einen Intranetzugang hast, aber das Passwort vergessen hast, kannst Du Dir einen <a href="index.php?pid=password">Link zum Festlegen eines neuen Passworts</a> per E-Mail zuschicken lassen.</p>';
echo '</section>';
