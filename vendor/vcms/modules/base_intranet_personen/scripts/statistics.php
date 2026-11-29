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
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


echo '<h1>Statistik</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

$personsPerRow = 4;

$tArray = [];

$stmt = LibDb::prepare("SELECT semester FROM base_semester ORDER BY SUBSTRING(semester, 3) DESC LIMIT 0,25");
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $tArray[LibValue::string($row['semester'])] = [];
}


$stmt = LibDb::prepare("SELECT id, vorname, praefix, name, status, gruppe, semester_reception, YEAR(FROM_DAYS(TO_DAYS(NOW()) - TO_DAYS(datum_geburtstag) + 1)) AS age FROM base_person WHERE (gruppe='B' OR gruppe='F') AND (YEAR(CURDATE()) - SUBSTRING(semester_reception, 3, 4) < 40) ORDER BY SUBSTRING(semester_reception, 3) DESC, status ASC");
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $semesterReception = LibValue::string($row['semester_reception']);
    $personId = LibValue::id($row['id']) ?? '';

    if (isset($row['semester_reception']) && isset($tArray[$semesterReception])) {
        $firstNameArray = explode(" ", (string) $row['vorname']);
        $firstName = $firstNameArray[0];

        $stmt2 = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person, base_semester WHERE id = :id AND (base_semester.senior = base_person.id OR base_semester.consenior = base_person.id OR base_semester.fuchsmajor = base_person.id OR base_semester.fuchsmajor2 = base_person.id OR base_semester.scriptor = base_person.id OR base_semester.quaestor = base_person.id OR base_semester.jubelsenior = base_person.id OR base_semester.vop = base_person.id OR base_semester.vvop = base_person.id OR base_semester.vopxx = base_person.id OR base_semester.vopxxx = base_person.id OR base_semester.vopxxxx = base_person.id)");
        $stmt2->bindValue(':id', $row['id'], PDO::PARAM_INT);
        $stmt2->execute();
        $countChargen = LibDb::fetchValue($stmt2, 'number');

        $tArray[$semesterReception][$personId]['gruppe'] = $row['gruppe'];
        $tArray[$semesterReception][$personId]['status'] = $row['status'];

        if ($row['age'] > 0 && $row['age'] < 200) {
            $tArray[$semesterReception][$personId]['age'] = $row['age'];
        }

        $tArray[$semesterReception][$personId]['vorname'] = trim($firstName);
        $tArray[$semesterReception][$personId]['name'] = $row['name'];
        $tArray[$semesterReception][$personId]['praefix'] = $row['praefix'];
        $tArray[$semesterReception][$personId]['chargenCount'] = $countChargen;
    }
}

$physikumSemester = LibTime::getSemesterName();

for ($i = 0; $i < 4; $i++) {
    $physikumSemester = LibTime::getPreviousSemesterNameOfSemester($physikumSemester);
}

$bachelorSemester = LibTime::getSemesterName();

for ($i = 0; $i < 6; $i++) {
    $bachelorSemester = LibTime::getPreviousSemesterNameOfSemester($bachelorSemester);
}

$masterSemester = LibTime::getSemesterName();

for ($i = 0; $i < 10; $i++) {
    $masterSemester = LibTime::getPreviousSemesterNameOfSemester($masterSemester);
}

/*
* output age structure of Aktivitas
*/

echo '<section class="flex flex-col gap-4">';
echo '<h2>Struktur der Aktivitas</h2>';
echo '<p>Füchse sind <span style="background-color: #66FF66">hellgrün</span> markiert, Burschen <span style="background-color: #33DD33">dunkelgrün</span>, ex loco <span style="background-color: #F5A9A9">rot</span>. Die Zahlen hinter den Namen geben das Alter und die Anzahl geleisteter Chargen an.</p>';


echo '<div class="grid grid-cols-12 gap-x-6 gap-y-4">';

$stmt = LibDb::prepare("SELECT COUNT(id) AS number FROM base_person WHERE gruppe='F' OR gruppe='B'");
$stmt->execute();
$activeCount = LibDb::fetchValue($stmt, 'number');

echo '<div class="col-span-12 sm:col-span-4">';
echo '<p>';
echo '<span class="ui-badge">' .$activeCount. '</span> Aktive';
echo '</p>';
echo '</div>';


$stmt = LibDb::prepare("SELECT COUNT(id) AS number FROM base_person WHERE (gruppe='F' OR gruppe='B') AND (status IS NULL OR status NOT LIKE '%ex loco%')");
$stmt->execute();
$inLoco = LibDb::fetchValue($stmt, 'number');

echo '<div class="col-span-12 sm:col-span-4">';
echo '<p>';
echo '<span class="ui-badge">' .$inLoco. '</span> in loco';
echo '</p>';
echo '</div>';


$stmt = LibDb::prepare("SELECT COUNT(id) AS number FROM base_person WHERE (gruppe='F' OR gruppe='B') AND (status LIKE '%ex loco%' OR status LIKE '%Inaktiv%')");
$stmt->execute();
$inactiveCount = LibDb::fetchValue($stmt, 'number');

echo '<div class="col-span-12 sm:col-span-4">';
echo '<p>';
echo '<span class="ui-badge">' .$inactiveCount. '</span> ex loco oder inaktiv';
echo '</p>';
echo '</div>';

echo '</div>';


echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<table class="ui-table ui-table-bordered ui-table-sm">';

//for all semesters
foreach ($tArray as $key1 => $value1) {
    if ($key1 == $physikumSemester) {
        echo '<tr><td colspan="20" style="text-align: center"><i class="fa fa-graduation-cap" aria-hidden="true"></i> 1. Staatsexamen Medizin</td></tr>';
    }

    if ($key1 == $bachelorSemester) {
        echo '<tr><td colspan="20" style="text-align: center"><i class="fa fa-graduation-cap" aria-hidden="true"></i> Bachelor</td></tr>';
    } elseif ($key1 == $masterSemester) {
        echo '<tr><td colspan="20" style="text-align: center"><i class="fa fa-graduation-cap" aria-hidden="true"></i> Master / 1. Staatsexamen Jura / 2. Staatsexamen Medizin</td></tr>';
    }

    echo '<tr>';
    $rowspan = max(1, ceil(count($value1) / $personsPerRow));
    echo '<td rowspan=' .$rowspan. '>';
    echo '<a href="index.php?pid=intranet_home&amp;semester=' .$key1. '">' .$key1. '</a>';
    echo '</td>';

    $i = 0;

    //for all members in that semester
    foreach ($value1 as $key2 => $value2) {
        if ($i != 0 && $i % $personsPerRow == 0) {
            echo '</tr><tr>';
        }

        echo '<td style="';

        if (strstr(strtolower((string) $value2['status']), 'ex loco')) {
            echo 'background-color: #F5A9A9">';
        } elseif ($value2['gruppe'] == 'F') {
            echo 'background-color: #66FF66">';
        } else {
            echo 'background-color: #33DD33">';
        }

        echo '<a href="index.php?pid=intranet_person&amp;id=' .$key2. '">';
        echo LibString::protectXSS($value2['vorname']);

        if ($value2['praefix'] != '') {
            echo ' ' .LibString::protectXSS(substr((string) $value2['praefix'], 0, 1)). '.';
        }

        echo ' ' .LibString::protectXSS(substr((string) $value2['name'], 0, 1)). '.';
        echo '</a>';

        if (isset($value2['age']) && is_numeric($value2['age'])) {
            echo ' (' .$value2['age']. ')';
        }

        echo ' (' .$value2['chargenCount']. ')';
        echo '</td>';

        $i++;
    }

    echo '</tr>';
}

echo '</table>';
echo '</div>';
echo '</div>';
echo '</section>';


/*
* age structure of AHAH
*/

echo '<section class="flex flex-col gap-4">';
echo '<h2>Altersstruktur der Altherrenschaft</h2>';

$classWidth = 5;
$agesAhAh = fetchAges('P');
$ageClassesAhAh = calculateAgeClasses($agesAhAh, $classWidth);


echo '<div class="ui-card">';
echo '<div class="ui-card-body">';

if (empty($ageClassesAhAh)) {
    echo '<p>Bei den alten Herren sind keine Geburtstage hinterlegt.</p>';
} else {
    echo '<canvas id="age_structure" style="width:100%;height:300px"></canvas>' . PHP_EOL;
    echo '<script>' . PHP_EOL;
    echo 'var ageStructureContext = document.getElementById(\'age_structure\').getContext(\'2d\');' . PHP_EOL;
    echo 'var ahahLabels = [' .implode(', ', array_keys($ageClassesAhAh)). '];' . PHP_EOL;
    echo 'var ahahData = [' .implode(', ', array_values($ageClassesAhAh)). '];' . PHP_EOL;

    echo 'var data = {' . PHP_EOL;
    echo '  labels: ahahLabels, ' . PHP_EOL;
    echo '  datasets: [' . PHP_EOL;
    echo '    {' . PHP_EOL;
    echo '      label: "AHAH", ' . PHP_EOL;
    echo '      data: ahahData' . PHP_EOL;
    echo '    }' . PHP_EOL;
    echo '  ]' . PHP_EOL;
    echo '};' . PHP_EOL;

    echo 'var myBarChart = new Chart(ageStructureContext, { type: \'bar\', data: data, options: {} });' . PHP_EOL;
    echo '</script>' . PHP_EOL;
}

echo '</div>';
echo '</div>';
echo '</section>';


/**
 * @return array<int, int> The number of persons by age
 */
function fetchAges(?string $group): array
{
    $stmt = LibDb::prepare("SELECT YEAR(FROM_DAYS(TO_DAYS(NOW()) - TO_DAYS(datum_geburtstag) + 1)) AS age FROM base_person WHERE gruppe=:gruppe HAVING age > 0 ORDER BY datum_geburtstag DESC");
    $stmt->bindValue(':gruppe', $group);
    $stmt->execute();

    $ageArray = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $age = LibValue::int($row['age']);

        if (!isset($ageArray[$age])) {
            $ageArray[$age] = 0;
        }

        $ageArray[$age] = $ageArray[$age] + 1;
    }

    return $ageArray;
}

/**
 * @return float[]|int[]
* @param array<int, int> $ageArray
 */
function calculateAgeClasses(array $ageArray, int $classWidth): array
{
    $ageClasses = [];

    foreach ($ageArray as $key => $value) {
        $ageClass = $key - ($key % $classWidth);

        if (!isset($ageClasses[$ageClass])) {
            $ageClasses[$ageClass] = 0;
        }

        $ageClasses[$ageClass] = $ageClasses[$ageClass] + $value;
    }

    return $ageClasses;
}
