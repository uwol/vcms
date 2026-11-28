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
use vcms\LibTime;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}



if (LibAuth::isLoggedin()) {
    if (!is_numeric($_GET['jahr'])) {
        die('Das angegebene Jahr ist keine Zahl.');
    }

    // Compare with 1000-01-01, which excludes NULL and legacy zero dates; an empty string or a zero date literal fails in strict sql_mode
    $stmt = LibDb::prepare("SELECT * FROM base_person WHERE (gruppe = 'P' OR gruppe = 'W' OR gruppe = 'G') AND datum_geburtstag >= '1000-01-01' ORDER BY DATE_FORMAT(datum_geburtstag, '%m%d')");
    $stmt->execute();

    $table = new vcms\LibTable();
    $table->addHeader(['datum_geburtstag', 'alter', 'anrede', 'rang', 'titel', 'vorname', 'praefix', 'name', 'suffix', 'zusatz1', 'strasse1', 'ort1', 'plz1', 'land1', 'telefon1', 'email', 'status', 'gruppe']);

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $year = LibTime::formatYearString($row['datum_geburtstag']);
        $significantAge = LibTime::checkSignificantBirthdayYear($year, $_GET['jahr']);

        if ($significantAge) {
            $table->addRowByArray([$row['datum_geburtstag'], $significantAge, $row['anrede'], $row['rang'], $row['titel'], $row['vorname'], $row['praefix'], $row['name'], $row['suffix'], $row['zusatz1'], $row['strasse1'], $row['ort1'], $row['plz1'], $row['land1'], $row['telefon1'], $row['email'], $row['status'], $row['gruppe']]);
        }
    }

    if (isset($_GET['type']) && $_GET['type'] == 'csv') {
        $table->writeContentAsCSV('rundegeburtstage' .$_GET['jahr']. '.csv');
    } else {
        $table->writeContentAsHtmlTable('rundegeburtstage' .$_GET['jahr']. '.html');
    }
}
