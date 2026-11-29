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

use lbuchs\WebAuthn\WebAuthnException;
use vcms\LibAuth;
use vcms\LibPasskey;
use vcms\LibThrottle;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

/*
* Login with a passkey, called by styles/passkey.js: the action options returns the options for
* navigator.credentials.get(), for the passkey autofill or, with an e-mail address, for the passkeys
* of that account; the action verify checks its response and logs in
*/

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';
$result = ['error' => 'Die Anfrage ist ungültig.'];

try {
    if (!LibPasskey::isAvailable()) {
        $result = ['error' => 'Für diese Seite ist keine Anmeldung mit Passkey eingerichtet.'];
    } elseif ($action == 'options' && isset($_POST['email'])) {
        // Options for one account, after the login page found passkeys for the e-mail address
        $email = trim(strtolower(LibValue::string($_POST['email'])));
        $delay = LibThrottle::getDelay('options', $email);

        if ($delay > 0) {
            $result = ['error' => 'Es gab zu viele Anfragen. Bitte versuche es in ' . LibThrottle::formatDelay($delay) . ' erneut.'];
        } else {
            LibThrottle::record('options', $email);
            $result = LibPasskey::getLoginOptionsForEmail($email) ?? ['error' => 'Für diese E-Mail-Adresse ist kein Passkey hinterlegt.'];
        }
    } elseif ($action == 'options') {
        $result = LibPasskey::getLoginOptions();
    } elseif ($action == 'verify') {
        if (LibPasskey::login($_POST['id'] ?? '', $_POST['clientDataJSON'] ?? '', $_POST['authenticatorData'] ?? '', $_POST['signature'] ?? '', $_POST['userHandle'] ?? '')) {
            LibAuth::storeInSession();
            $result = ['redirect' => 'index.php?pid=intranet_home'];
        } else {
            $result = ['error' => 'Die Anmeldung mit dem Passkey ist fehlgeschlagen. Ist der Passkey in Deinem Profil noch vorhanden?'];
        }
    }
} catch (WebAuthnException $e) {
    error_log('VCMS: Passkey login: ' . $e->getMessage());
    $result = ['error' => 'Die Anmeldung mit Passkey ist auf diesem Server nicht möglich.'];
}

echo json_encode($result, JSON_THROW_ON_ERROR);
