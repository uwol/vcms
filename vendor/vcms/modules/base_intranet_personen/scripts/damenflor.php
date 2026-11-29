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
use vcms\LibMessages;
use vcms\LibPerson;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

require('lib/persons.php');

echo '<h1>Der Damenflor</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'C'");
$stmt->execute();
$count = LibDb::fetchValue($stmt, 'number');

if ($count > 0) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Die Couleurdamen (' . $count . ')</h2>';

    $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'C' ORDER BY name");
    printPersons($stmt);
    echo '</section>';
}

$stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'G' OR gruppe = 'W'");
$stmt->execute();
$count = LibDb::fetchValue($stmt, 'number');

if ($count > 0) {
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Die Gattinnen (' . $count . ')</h2>';

    $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'G' OR gruppe = 'W' ORDER BY name");
    printPersons($stmt);
    echo '</section>';
}
