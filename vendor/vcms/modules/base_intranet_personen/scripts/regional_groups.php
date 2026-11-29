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
use vcms\LibString;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

require('lib/persons.php');

echo '<h1>Regionalzirkel</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

$stmt = LibDb::prepare('SELECT id, bezeichnung FROM base_region ORDER BY bezeichnung');
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $stmt2 = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE (base_person.region1 = :region1 OR base_person.region2 = :region2)');
    $stmt2->bindValue(':region1', $row['id'], PDO::PARAM_INT);
    $stmt2->bindValue(':region2', $row['id'], PDO::PARAM_INT);
    $stmt2->execute();
    $count = LibDb::fetchValue($stmt2, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>' . LibString::protectXSS($row['bezeichnung']) . '</h2>';

        $stmt2 = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE (base_person.region1 = :region1 OR base_person.region2 = :region2) AND gruppe != 'X' AND gruppe != 'T' AND gruppe != 'V' ORDER BY name");
        $stmt2->bindValue(':region1', $row['id'], PDO::PARAM_INT);
        $stmt2->bindValue(':region2', $row['id'], PDO::PARAM_INT);

        printPersons($stmt2);
        echo '</section>';
    }
}
