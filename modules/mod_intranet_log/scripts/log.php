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
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

echo '<h1>System-Protokoll</h1>';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';

echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
echo '<thead>';
echo '<tr><th>Datum</th><th>Meldung</th><th>Person</th><th>IP-Adresse</th></tr>';
echo '</thead>';

$stmt = LibDb::prepare('SELECT aktion, datum, mitglied, ipadresse FROM sys_log_intranet WHERE datum >= DATE_SUB(CURDATE(), INTERVAL 1 MONTH) AND aktion IS NOT NULL ORDER BY datum DESC');
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo '<tr>';
    echo '<td>' . $row['datum'] . '</td>';
    echo '<td>';

    switch ($row['aktion']) {
        case 1:
            echo 'Login erfolgreich';
            break;
        case 2:
            echo 'Passwort falsch';
            break;
        case 3:
            echo 'Login mit unbekanntem oder gesperrtem Konto';
            break;
        case 4:
            echo 'Link für neues Passwort angefordert';
            break;
        case 5:
            echo 'Neues Passwort über Link gespeichert';
            break;
        case 6:
            echo 'Login mit Passkey erfolgreich';
            break;
        case 7:
            echo 'Login mit Passkey fehlgeschlagen';
            break;
        case 8:
            echo 'Passkey angelegt';
            break;
        case 9:
            echo 'Passkey gelöscht';
            break;
        case 10:
            echo 'Cronjobs ausgeführt';
            break;
        case 11:
            echo 'Anmeldelink angefordert';
            break;
        case 12:
            echo 'Login mit Anmeldelink erfolgreich';
            break;
        case 13:
            echo 'Passkeys einer Person zurückgesetzt';
            break;
        case 14:
            echo 'Änderung der E-Mail-Adresse angefordert';
            break;
        case 15:
            echo 'Änderung der E-Mail-Adresse bestätigt';
            break;
        case 20:
            echo 'Versionsprüfung für Auto-Update ausgeführt';
            break;
        case 21:
            echo 'Auto-Update ausgeführt';
            break;
    }

    echo '</td>';
    echo '<td>' . LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['mitglied']), $mode = 4)) . '</td>';
    echo '<td>' . LibString::protectXSS((string) $row['ipadresse']) . '</td>';
    echo '</tr>';
}

echo '</table>';

echo '</div>';
echo '</div>';
