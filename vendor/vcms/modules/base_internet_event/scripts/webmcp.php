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
use vcms\LibGallery;
use vcms\LibGlobal;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;
use vcms\LibWebMcp;

if (!defined('VCMS')) {
    exit();
}

/*
* WebMCP tool get_event. Internal events are not served, also not to logged-in members, because
* the result is handed to an external agent.
*/

if (LibWebMcp::isDefinitionRequest()) {
    LibWebMcp::printDefinition(
        'get_event',
        'Veranstaltung',
        'Liefert eine öffentliche Veranstaltung mit Titel, Motto, Beschreibung, Datum, Uhrzeit, Ort, Status, '
        . 'Semester und Link. Die Id steht in den Ergebnissen von get_semester_programme und im Parameter id '
        . 'der Veranstaltungsseiten (index.php?pid=event&id=...).',
        ['id' => [
            'type' => 'integer',
            'minimum' => 1,
            'description' => 'Id der Veranstaltung, z. B. 1234',
        ]],
        ['id'],
    );
    return;
}

$id = $_GET['id'] ?? '';

if (!LibString::isDigits($id)) {
    LibWebMcp::printError('Der Parameter id muss eine positive ganze Zahl sein.');
    return;
}

$stmt = LibDb::prepare('SELECT id, datum, datum_ende, titel, spruch, beschreibung, status, ort FROM base_veranstaltung WHERE id = :id AND intern = 0');
$stmt->bindValue(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!is_array($row)) {
    LibWebMcp::printError('Es gibt keine öffentliche Veranstaltung mit der Id ' . $id . '.');
    return;
}

$semester = LibTime::getSemesterNameAtDate(LibValue::text($row['datum']));
$pictureId = LibGallery::getMainPictureId(LibValue::id($row['id']));

$event = [
    'id' => LibValue::int($row['id']),
    'title' => LibValue::string($row['titel']),
    'motto' => trim(LibValue::string($row['spruch'])),
    'description' => trim(LibValue::string($row['beschreibung'])),
    'start' => LibWebMcp::formatDateTime(LibValue::text($row['datum'])),
    'end' => LibWebMcp::formatDateTime(LibValue::text($row['datum_ende'])),
    'allDay' => LibWebMcp::isAllDay(LibValue::text($row['datum'])),
    'location' => LibValue::string($row['ort']),
    'status' => LibEvent::getStatusString(LibValue::text($row['status'])),
    'semester' => $semester,
    'semesterName' => str_replace("\xc2\xa0", ' ', LibTime::getSemesterString($semester)),
    'url' => LibEvent::getEventUrl(LibValue::id($row['id'])),
    'imageUrl' => $pictureId > -1 ? LibGlobal::getSiteUrl() . '/api.php?iid=event_picture&eventid=' . $row['id'] . '&id=' . $pictureId : '',
];

LibWebMcp::printResult(array_filter($event, fn($value) => $value !== ''));
