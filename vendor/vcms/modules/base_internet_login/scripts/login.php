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
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibMessages;
use vcms\LibString;

if (!defined('VCMS')) {
    exit();
}

/*
* Create the configuration values with their defaults
*/

if (!LibGenericStorage::attributeExistsInCurrentModule('ssl_proxy_url')) {
    LibGenericStorage::saveValueInCurrentModule('ssl_proxy_url', '');
}

echo '<h1>Intranet-Login</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

$prefix = '';

if (LibGlobal::getSiteUrlAuthority() != '') {
    $sslProxyUrl = LibGenericStorage::loadValueInCurrentModule('ssl_proxy_url');

    if ($sslProxyUrl != '') {
        $prefix = 'https://' . $sslProxyUrl . '/' . LibGlobal::getSiteUrlAuthority() . '/';
    }
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="' . LibString::protectXSS($prefix) . 'index.php?pid=intranet_home" method="post">';
echo '<fieldset>';

LibForm::printTextInput('intranet_login_email', 'E-Mail-Adresse', '', 'email', false, true);
LibForm::printTextInput('intranet_login_password', 'Passwort', '', 'password', false, true);
LibForm::printSubmitButton('<i class="fa fa-sign-in" aria-hidden="true"></i> Anmelden');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

echo '<section class="flex flex-col gap-4">';
echo '<h2>Registrierung</h2>';
echo '<p>Um in das Intranet zu gelangen, wird ein Zugang benötigt, der von Mitgliedern auf der <a href="index.php?pid=registration">Registrierungsseite</a> angefordert werden kann.</p>';
echo '</section>';

echo '<section class="flex flex-col gap-4">';
echo '<h2>Passwort vergessen?</h2>';
echo '<p>Falls Du bereits einen Intranetzugang hast, aber das Passwort vergessen hast, kannst Du Dir einen <a href="index.php?pid=password">Link zum Festlegen eines neuen Passworts</a> per E-Mail zuschicken lassen.</p>';
echo '</section>';
