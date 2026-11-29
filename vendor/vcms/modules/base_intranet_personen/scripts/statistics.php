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
use vcms\LibIcon;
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

$semesters = [];

$stmt = LibDb::prepare('SELECT semester FROM base_semester ORDER BY SUBSTRING(semester, 3) DESC LIMIT 0,25');
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $semesters[LibValue::string($row['semester'])] = [];
}

$stmt = LibDb::prepare("SELECT id, vorname, praefix, name, status, gruppe, semester_reception, YEAR(FROM_DAYS(TO_DAYS(NOW()) - TO_DAYS(datum_geburtstag) + 1)) AS age FROM base_person WHERE (gruppe='B' OR gruppe='F') AND (YEAR(CURDATE()) - SUBSTRING(semester_reception, 3, 4) < 40) ORDER BY SUBSTRING(semester_reception, 3) DESC, status ASC");
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $semesterReception = LibValue::string($row['semester_reception']);
    $id = LibValue::id($row['id']) ?? '';

    if (isset($row['semester_reception']) && isset($semesters[$semesterReception])) {
        $firstNames = explode(' ', (string) $row['vorname']);
        $firstName = $firstNames[0];

        $stmt2 = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person, base_semester WHERE id = :id AND (base_semester.senior = base_person.id OR base_semester.consenior = base_person.id OR base_semester.fuchsmajor = base_person.id OR base_semester.fuchsmajor2 = base_person.id OR base_semester.scriptor = base_person.id OR base_semester.quaestor = base_person.id OR base_semester.jubelsenior = base_person.id OR base_semester.vop = base_person.id OR base_semester.vovp = base_person.id OR base_semester.vopxx = base_person.id OR base_semester.vopxxx = base_person.id OR base_semester.vopxxxx = base_person.id)');
        $stmt2->bindValue(':id', $row['id'], PDO::PARAM_INT);
        $stmt2->execute();
        $count = LibDb::fetchValue($stmt2, 'number');

        $semesters[$semesterReception][$id]['gruppe'] = $row['gruppe'];
        $semesters[$semesterReception][$id]['status'] = $row['status'];

        if ($row['age'] > 0 && $row['age'] < 200) {
            $semesters[$semesterReception][$id]['age'] = $row['age'];
        }

        $semesters[$semesterReception][$id]['vorname'] = trim($firstName);
        $semesters[$semesterReception][$id]['name'] = $row['name'];
        $semesters[$semesterReception][$id]['praefix'] = $row['praefix'];
        $semesters[$semesterReception][$id]['chargen'] = $count;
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

echo '<section class="flex flex-col gap-4">';
echo '<h2>Struktur der Aktivitas</h2>';
echo '<p>Füchse sind <span style="background-color: #66FF66">hellgrün</span> markiert, Burschen <span style="background-color: #33DD33">dunkelgrün</span>, ex loco <span style="background-color: #F5A9A9">rot</span>. Die Zahlen hinter den Namen geben das Alter und die Anzahl geleisteter Chargen an.</p>';

echo '<div class="grid grid-cols-12 gap-x-6 gap-y-4">';

$stmt = LibDb::prepare("SELECT COUNT(id) AS number FROM base_person WHERE gruppe='F' OR gruppe='B'");
$stmt->execute();
$active = LibDb::fetchValue($stmt, 'number');

echo '<div class="col-span-12 sm:col-span-4">';
echo '<p>';
echo '<span class="ui-badge">' . $active . '</span> Aktive';
echo '</p>';
echo '</div>';

$stmt = LibDb::prepare("SELECT COUNT(id) AS number FROM base_person WHERE (gruppe='F' OR gruppe='B') AND (status IS NULL OR status NOT LIKE '%ex loco%')");
$stmt->execute();
$inLoco = LibDb::fetchValue($stmt, 'number');

echo '<div class="col-span-12 sm:col-span-4">';
echo '<p>';
echo '<span class="ui-badge">' . $inLoco . '</span> in loco';
echo '</p>';
echo '</div>';

$stmt = LibDb::prepare("SELECT COUNT(id) AS number FROM base_person WHERE (gruppe='F' OR gruppe='B') AND (status LIKE '%ex loco%' OR status LIKE '%Inaktiv%')");
$stmt->execute();
$inactive = LibDb::fetchValue($stmt, 'number');

echo '<div class="col-span-12 sm:col-span-4">';
echo '<p>';
echo '<span class="ui-badge">' . $inactive . '</span> ex loco oder inaktiv';
echo '</p>';
echo '</div>';

echo '</div>';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<table class="ui-table ui-table-bordered ui-table-sm">';

foreach ($semesters as $key1 => $value1) {
    if ($key1 == $physikumSemester) {
        echo '<tr><td colspan="20" style="text-align: center">' . LibIcon::get('graduation-cap') . ' 1. Staatsexamen Medizin</td></tr>';
    }

    if ($key1 == $bachelorSemester) {
        echo '<tr><td colspan="20" style="text-align: center">' . LibIcon::get('graduation-cap') . ' Bachelor</td></tr>';
    } elseif ($key1 == $masterSemester) {
        echo '<tr><td colspan="20" style="text-align: center">' . LibIcon::get('graduation-cap') . ' Master / 1. Staatsexamen Jura / 2. Staatsexamen Medizin</td></tr>';
    }

    echo '<tr>';
    $rowspan = max(1, ceil(count($value1) / $personsPerRow));
    echo '<td rowspan=' . $rowspan . '>';
    echo '<a href="index.php?pid=intranet_home&amp;semester=' . $key1 . '">' . $key1 . '</a>';
    echo '</td>';

    $i = 0;

    foreach ($value1 as $key2 => $value2) {
        if ($i != 0 && $i % $personsPerRow == 0) {
            echo '</tr><tr>';
        }

        echo '<td style="';

        if (str_contains(mb_strtolower((string) $value2['status']), 'ex loco')) {
            echo 'background-color: #F5A9A9">';
        } elseif ($value2['gruppe'] == 'F') {
            echo 'background-color: #66FF66">';
        } else {
            echo 'background-color: #33DD33">';
        }

        echo '<a href="index.php?pid=intranet_person&amp;id=' . $key2 . '">';
        echo LibString::protectXSS($value2['vorname']);

        if ($value2['praefix'] != '') {
            echo ' ' . LibString::protectXSS(mb_substr((string) $value2['praefix'], 0, 1)) . '.';
        }

        echo ' ' . LibString::protectXSS(mb_substr((string) $value2['name'], 0, 1)) . '.';
        echo '</a>';

        if (isset($value2['age']) && is_numeric($value2['age'])) {
            echo ' (' . $value2['age'] . ')';
        }

        echo ' (' . $value2['chargen'] . ')';
        echo '</td>';

        $i++;
    }

    echo '</tr>';
}

echo '</table>';
echo '</div>';
echo '</div>';
echo '</section>';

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
    printAgeClasses($ageClassesAhAh, $classWidth);
}

echo '</div>';
echo '</div>';
echo '</section>';

/**
 * Horizontal bars, one per age class, as plain HTML instead of a chart library. Classes without
 * members between the youngest and the oldest are shown as empty bars, so that gaps stay visible.
 *
 * @param non-empty-array<int, int> $ageClasses
 */
function printAgeClasses(array $ageClasses, int $classWidth): void
{
    $first = min(array_keys($ageClasses));
    $last = max(array_keys($ageClasses));
    $max = max($ageClasses);

    echo '<div class="flex flex-col gap-2">';

    for ($ageClass = $first; $ageClass <= $last; $ageClass += $classWidth) {
        $count = $ageClasses[$ageClass] ?? 0;
        $label = $ageClass . '–' . ($ageClass + $classWidth - 1);
        $width = $max > 0 ? round($count / $max * 100, 1) : 0;

        echo '<div class="grid grid-cols-[4rem_1fr_2.5rem] items-center gap-3">';
        echo '<span class="text-sm text-muted tabular-nums">' . $label . '</span>';
        echo '<div class="h-4 rounded-full bg-zinc-100" role="img" aria-label="' . $label . ' Jahre: ' . $count . '">';
        echo '<div class="h-4 rounded-full bg-primary" style="width:' . $width . '%"></div>';
        echo '</div>';
        echo '<span class="text-sm text-end tabular-nums">' . $count . '</span>';
        echo '</div>';
    }

    echo '</div>';
}

/**
 * @return array<int, int> The number of persons by age
 */
function fetchAges(?string $group): array
{
    $stmt = LibDb::prepare('SELECT YEAR(FROM_DAYS(TO_DAYS(NOW()) - TO_DAYS(datum_geburtstag) + 1)) AS age FROM base_person WHERE gruppe=:gruppe HAVING age > 0 ORDER BY datum_geburtstag DESC');
    $stmt->bindValue(':gruppe', $group);
    $stmt->execute();

    $ages = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $age = LibValue::int($row['age']);

        if (!isset($ages[$age])) {
            $ages[$age] = 0;
        }

        $ages[$age] = $ages[$age] + 1;
    }

    return $ages;
}

/**
 * @return array<int, int>
 * @param array<int, int> $ages
 */
function calculateAgeClasses(array $ages, int $classWidth): array
{
    $ageClasses = [];

    foreach ($ages as $key => $value) {
        $ageClass = $key - ($key % $classWidth);

        if (!isset($ageClasses[$ageClass])) {
            $ageClasses[$ageClass] = 0;
        }

        $ageClasses[$ageClass] = $ageClasses[$ageClass] + $value;
    }

    return $ageClasses;
}
