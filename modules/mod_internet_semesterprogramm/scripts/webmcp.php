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

use vcms\LibDb;
use vcms\LibEvent;
use vcms\LibTime;
use vcms\LibValue;
use vcms\LibWebMcp;

if (!defined('VCMS')) {
    exit();
}

/*
* WebMCP tool get_semester_programme. It only serves public events, also for logged-in members,
* because the result is handed to an external agent.
*/

if (LibWebMcp::isDefinitionRequest()) {
    $current = LibTime::getSemesterName();

    LibWebMcp::printDefinition(
        'get_semester_programme',
        'Semesterprogramm',
        'Liefert die öffentlichen Veranstaltungen eines Semesters mit Datum, Uhrzeit, Ort, Status und Link. '
        . 'Ohne Parameter das aktuelle Semester (' . LibTime::getSemesterString($current) . '). '
        . 'Die Antwort nennt auch die Kennungen des vorherigen und des folgenden Semesters zum Weiterblättern. '
        . 'Details und Beschreibung einer Veranstaltung liefert get_event.',
        ['semester' => [
            'type' => 'string',
            'maxLength' => 40,
            'description' => getSemesterParameterDescription(),
        ]],
    );
    return;
}

$semester = LibTime::getSemesterName();
$requested = trim(LibValue::string($_GET['semester'] ?? ''));

if ($requested !== '') {
    $normalized = normalizeSemester($requested);

    if ($normalized === '') {
        LibWebMcp::printError('Unbekanntes Semester: ' . $requested, [
            'format' => getSemesterParameterDescription(),
            'currentSemester' => $semester,
        ]);
        return;
    }

    $semester = $normalized;
}

[$startDate, $endDate] = LibTime::getPeriod($semester);

$stmt = LibDb::prepare('SELECT id, datum, datum_ende, titel, ort, status FROM base_veranstaltung WHERE intern = 0 AND ((DATEDIFF(datum, :startdatum1) >= 0 AND DATEDIFF(datum, :startdatum2) <= 0) OR (DATEDIFF(datum_ende, :enddatum1) >= 0 AND DATEDIFF(datum_ende, :enddatum2) <= 0)) ORDER BY datum');
$stmt->bindValue(':startdatum1', $startDate);
$stmt->bindValue(':startdatum2', $endDate);
$stmt->bindValue(':enddatum1', $startDate);
$stmt->bindValue(':enddatum2', $endDate);
$stmt->execute();

$events = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $event = [
        'id' => LibValue::int($row['id']),
        'title' => LibValue::string($row['titel']),
        'start' => LibWebMcp::formatDateTime(LibValue::text($row['datum'])),
        'end' => LibWebMcp::formatDateTime(LibValue::text($row['datum_ende'])),
        'allDay' => LibWebMcp::isAllDay(LibValue::text($row['datum'])),
        'location' => LibValue::string($row['ort']),
        'status' => LibEvent::getStatusString(LibValue::text($row['status'])),
        'url' => LibEvent::getEventUrl(LibValue::id($row['id'])),
    ];

    $events[] = array_filter($event, fn($value) => $value !== '');
}

LibWebMcp::printResult([
    'semester' => $semester,
    'name' => str_replace("\xc2\xa0", ' ', LibTime::getSemesterString($semester)),
    'startDate' => $startDate,
    'endDate' => $endDate,
    'previousSemester' => LibTime::getPreviousSemesterNameOfSemester($semester),
    'nextSemester' => LibTime::getFollowingSemesterNameOfSemester($semester),
    'events' => $events,
]);

/*
* Explains the semester ids from the semester configuration of the installation, which may
* deviate from WS and SS, with the semesters around the current one as examples
*/
function getSemesterParameterDescription(): string
{
    $current = LibTime::getSemesterFromSemesterString(LibTime::getSemesterName());

    if (!is_array($current)) {
        return 'Semester-Kennung aus Kürzel und Startjahr, bei Semestern über den Jahreswechsel zusätzlich mit Endjahr.';
    }

    $semesters = [$current];
    $following = LibTime::getFollowingSemester($current);

    if (is_array($following)) {
        $semesters[] = $following;
    }

    $examples = [];

    foreach ($semesters as $semester) {
        $months = LibTime::getMonth((int) substr($semester['startdate'], 5, 2)) . ' bis ' . LibTime::getMonth((int) substr($semester['enddate'], 5, 2));
        $examples[] = $semester['name'] . ' = ' . str_replace("\xc2\xa0", ' ', LibTime::getSemesterString($semester['name'])) . ' (' . $months . ')';
    }

    $description = 'Semester-Kennung: zwei Buchstaben als Kürzel, dann das Startjahr mit vier Ziffern; '
        . 'bei einem Semester über den Jahreswechsel folgt das Endjahr mit vier Ziffern, ohne Leer- oder Trennzeichen. '
        . 'Beispiele: ' . implode(', ', $examples) . '. '
        . 'Die Schreibweisen der Anzeige wie „WS 2026/27“, „Wintersemester 2026/27“ oder „SoSe 2027“ werden ebenfalls verstanden, '
        . 'die Antwort nennt die Kennung im Feld semester. '
        . 'Für ein Datum das Semester wählen, in dessen Monate es fällt. Weglassen für das aktuelle Semester.';

    $stmt = LibDb::prepare('SELECT MIN(datum) AS datum FROM base_veranstaltung WHERE intern = 0 AND datum IS NOT NULL');
    $stmt->execute();
    $first = LibTime::getSemesterNameAtDate(LibValue::text(LibDb::fetchValue($stmt, 'datum')));

    if ($first != '') {
        $description .= ' Veranstaltungen gibt es ab ' . $first . '.';
    }

    return $description;
}

/*
* The semester id for a semester as an agent may write it: the id itself (WS20262027), the
* display name (WS 2026/27, ws 2026/2027, SS 2027), the long names (Wintersemester 2026/27,
* SoSe 2027) or a winter semester with its start year only (WS 2026). '' for no known semester.
*/
function normalizeSemester(string $value): string
{
    if (LibTime::isValidSemesterString($value)) {
        return $value;
    }

    $value = preg_replace(['/^(wintersemester|wise)\b\.?/i', '/^(sommersemester|sose)\b\.?/i'], ['WS', 'SS'], trim($value)) ?? '';
    $matches = [];

    if (!preg_match('#^([A-Za-z]{2})\.?\s*([0-9]{4})(?:\s*[/-]?\s*([0-9]{4}|[0-9]{2}))?$#', $value, $matches)) {
        return '';
    }

    $startYear = (int) $matches[2];
    $endYears = [];

    if (isset($matches[3])) {
        $endYear = (int) $matches[3];

        // A two-digit end year follows the start year, e.g. 1999/00 -> 2000
        if (strlen($matches[3]) == 2) {
            $endYear += intdiv($startYear, 100) * 100;

            if ($endYear < $startYear) {
                $endYear += 100;
            }
        }

        $endYears[] = $endYear == $startYear ? '' : (string) $endYear;
    } else {
        $endYears = ['', (string) ($startYear + 1)];
    }

    // The configured prefixes are case-sensitive
    foreach (array_unique([$matches[1], strtoupper($matches[1]), strtolower($matches[1])]) as $prefix) {
        foreach ($endYears as $endYear) {
            $candidate = $prefix . $matches[2] . $endYear;

            if (LibTime::isValidSemesterString($candidate)) {
                return $candidate;
            }
        }
    }

    return '';
}
