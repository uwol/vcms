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
use vcms\LibGenericStorage;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibRequest;
use vcms\LibSecurityManager;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (!LibGenericStorage::attributeExistsInCurrentModule('icalendar_username') || !LibGenericStorage::attributeExistsInCurrentModule('icalendar_password')) {
    LibGenericStorage::saveValueInCurrentModule('icalendar_username', LibString::randomAlphaNumericString(40));
    LibGenericStorage::saveValueInCurrentModule('icalendar_password', LibString::randomAlphaNumericString(40));
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_reservations')) {
    LibGenericStorage::saveValueInCurrentModule('show_reservations', '1');
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_chargierevents')) {
    LibGenericStorage::saveValueInCurrentModule('show_chargierevents', '1');
}


echo '<h1>Intranet-Portal</h1>';

require_once('check/log.php');
require_once('check/system.php');

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();


// -----------------------------------------------------------------------

/*
* semester menu
*/

$stmt = LibDb::prepare('SELECT * FROM base_semester ORDER BY SUBSTRING(semester, 3) DESC');
$stmt->execute();

$semesters = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $semesters[] = $row['semester'];
}

echo LibTime::getSemesterMenu($semesters, LibValue::text(LibRequest::getSemester()));

$period = LibTime::getPeriod(LibValue::text(LibRequest::getSemester()));
$periodLimit = 7;


// -----------------------------------------------------------------------

/*
* timeline
*/

$timelineEventSet = new \vcms\timeline\LibTimelineEventSet();

require_once('timeline/birthdays.php');
require_once('timeline/deceased.php');
require_once('timeline/wedding.php');
require_once('timeline/events.php');

addBirthdayTimelineEvents($timelineEventSet, $period);
addDeceasedTimelineEvents($timelineEventSet, $period);
addWeddingTimelineEvents($timelineEventSet, $period);
addEventTimelineEvents($timelineEventSet, $period, $periodLimit);

if (LibModuleHandler::moduleIsAvailable('mod_intranet_news')) {
    require_once('timeline/news.php');
    addNewsTimelineEvents($timelineEventSet, $period);
}

// The timeline also registers for chargier events, so it requires access to the chargier calendar itself
if (LibModuleHandler::moduleIsAvailable('mod_intranet_chargierkalender')
        && LibGenericStorage::loadValueInCurrentModule('show_chargierevents')
        && LibModuleHandler::pageExists('intranet_chargierkalender')
        && LibSecurityManager::hasAccess(LibModuleHandler::getPage('intranet_chargierkalender'))) {
    require_once('timeline/chargierkalender.php');
    addChargiereventTimelineEvents($timelineEventSet, $period, $periodLimit);
}

if (LibModuleHandler::moduleIsAvailable('mod_intranet_reservierungen')
        && LibGenericStorage::loadValueInCurrentModule('show_reservations')) {
    require_once('timeline/reservations.php');
    addReservationTimelineEvents($timelineEventSet, $period, $periodLimit);
}

$timelineEventSet->sortEvents();

require_once('timeline/semester.php');
addSemesterTimelineEvent($timelineEventSet, $period);


// -----------------------------------------------------------------------

echo '<div class="timeline">';
echo '<div class="timeline-divider"></div>';
echo '<div class="timeline-body">';

$timelineEvents = $timelineEventSet->getEvents();

foreach ($timelineEvents as $timelineEvent) {
    echo $timelineEvent->toString();
}

echo '</div>';
echo '<div class="timeline-footer"></div>';
echo '</div>';
