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
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibPerson;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

$calendarId = LibGlobal::getSiteUrlAuthority() . '_geburtstage_aktivitas_';

if (isset($_GET['user'])
        && $_GET['user'] == LibGenericStorage::loadValueInCurrentModule('icalendar_username')
        && isset($_GET['pass'])
        && $_GET['pass'] == LibGenericStorage::loadValueInCurrentModule('icalendar_password')
        && LibGenericStorage::loadValueInCurrentModule('icalendar_username') != ''
        && LibGenericStorage::loadValueInCurrentModule('icalendar_password') != '') {

    $calendar = new vcms\LibICalendar();

    // Compare with 1000-01-01, which excludes NULL and legacy zero dates; an empty string or a zero date literal fails in strict sql_mode
    $stmt = LibDb::prepare("SELECT id, datum_geburtstag FROM base_person WHERE (gruppe = 'F' OR gruppe = 'B') AND datum_geburtstag >= '1000-01-01'");
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $name = LibPerson::getNameString(LibValue::id($row['id']), 0);

        $e = new vcms\LibICalendarEvent();
        $e->summary = $name;
        $e->setStartAndEndDateTime(LibValue::text($row['datum_geburtstag']), '');
        $e->description = $name . ' - ' . $row['datum_geburtstag'];
        $e->uid = $calendarId . $row['id'];
        $e->rrule = 'FREQ=YEARLY';
        $calendar->addEvent($e);
    }

    $calendar->printCalendar();
}
