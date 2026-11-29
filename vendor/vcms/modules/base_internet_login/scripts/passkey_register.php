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

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

/*
* Adds a passkey to the account of the logged-in member, called by styles/passkey.js: the action
* options returns the options for navigator.credentials.create(), the action verify checks its
* response and saves the passkey
*/

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';
$id = LibAuth::getId() ?? 0;
$result = ['error' => 'Die Anfrage ist ungültig.'];

try {
    if (!LibPasskey::isAvailable()) {
        $result = ['error' => 'Für diese Seite ist keine Anmeldung mit Passkey eingerichtet.'];
    } elseif ($action == 'options') {
        $result = LibPasskey::getRegistrationOptions($id);
    } elseif ($action == 'verify') {
        $error = LibPasskey::register($id, $_POST['clientDataJSON'] ?? '', $_POST['attestationObject'] ?? '', $_POST['name'] ?? '');
        $result = $error === null ? ['redirect' => 'index.php?pid=intranet_person'] : ['error' => $error];
    }
} catch (WebAuthnException $e) {
    error_log('VCMS: Passkey registration: ' . $e->getMessage());
    $result = ['error' => 'Passkeys sind auf diesem Server nicht möglich.'];
}

echo json_encode($result, JSON_THROW_ON_ERROR);
