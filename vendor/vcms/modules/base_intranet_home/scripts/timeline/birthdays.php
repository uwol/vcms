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
use vcms\LibGlobal;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


class LibBirthdayTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'birthday';
    }

    public function getBadgeIcon(): string
    {
        return '<i class="fa fa-birthday-cake" aria-hidden="true"></i>';
    }
}


/** @param array<mixed> $period */
function addBirthdayTimelineEvents(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $period): void
{
    $dateTimeStart = new DateTime(LibValue::string($period[0]));
    $dateTimeEnd = new DateTime(LibValue::string($period[1]));

    $datePeriod = new DatePeriod($dateTimeStart, new DateInterval('P1Y'), $dateTimeEnd);
    $years = [];

    foreach ($datePeriod as $date) {
        $years[] = $date->format('Y');
    }

    foreach ($years as $year) {
        addBirthdayTimelineEventsOfYear($timelineEventSet, $year, $period);
    }
}

/** @param array<mixed> $period */
function addBirthdayTimelineEventsOfYear(\vcms\timeline\LibTimelineEventSet $timelineEventSet, int|string|null $year, array $period): void
{
    // Compare with 1000-01-01, which excludes NULL and legacy zero dates; an empty string or a zero date literal fails in strict sql_mode
    $stmt = LibDb::prepare("SELECT id, datum_geburtstag FROM base_person WHERE (gruppe='P' OR gruppe='B' OR gruppe='F') AND datum_geburtstag >= '1000-01-01'");
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $birthdayYear = LibTime::formatYearString(LibValue::text($row['datum_geburtstag']));
        $age = LibTime::checkSignificantBirthdayYear($birthdayYear, $year);

        if ($age) {
            $dateObject = new DateTime(LibValue::string($row['datum_geburtstag']));
            $dateObject->add(new DateInterval('P' .$age. 'Y'));
            $date = $dateObject->format('Y-m-d');

            if ($period[0] <= $date && $date <= $period[1] && $date <= date('Y-m-d')) {
                addBirthdayTimelineEvent($timelineEventSet, $row, $date, $age);
            }
        }
    }
}

/** @param array<string, int|float|string|null> $row */
function addBirthdayTimelineEvent(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $row, ?string $date, int|string|null $age): void
{
    $title = $age. '. Geburtstag von ' .LibPerson::getNameString(LibValue::id($row['id']), 0);

    $description = '<p>';
    $description .= '<i class="fa fa-calendar" aria-hidden="true"></i> ';
    $description .= '<a href="webcal://' .LibGlobal::getSiteUrlAuthority(). '/api.php?iid=intranet_kalender_geburtstageaktivitas&amp;user=' .LibString::protectXSS((string) LibGenericStorage::loadValueInCurrentModule('icalendar_username')). '&amp;pass='. LibString::protectXSS((string) LibGenericStorage::loadValueInCurrentModule('icalendar_password')). '">';
    $description .= 'Geburtstage abonnieren';
    $description .= '</a>';
    $description .= '</p>';

    $url = 'index.php?pid=intranet_person&amp;id=' .$row['id'];

    $timelineEvent = new LibBirthdayTimelineEvent();

    $timelineEvent->setTitle($title);
    $timelineEvent->setDatetime($date);
    $timelineEvent->setDescription($description);
    $timelineEvent->setReferencedPersonId(LibValue::id($row['id']));
    $timelineEvent->setUrl($url);

    // $timelineEvent->hideReferencedPersonSignature();

    $timelineEventSet->addEvent($timelineEvent);
}
