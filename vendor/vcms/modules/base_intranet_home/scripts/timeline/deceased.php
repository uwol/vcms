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
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


class LibDeceasedTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'deceased';
    }

    public function getBadgeIcon(): string
    {
        return '&dagger;';
    }
}


/** @param array<mixed> $period */
function addDeceasedTimelineEvents(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $period): void
{
    // Compare with 1000-01-01, which excludes NULL and legacy zero dates; an empty string or a zero date literal fails in strict sql_mode
    $stmt = LibDb::prepare("SELECT id, tod_datum, datum_geburtstag FROM base_person WHERE tod_datum >= '1000-01-01' AND DATEDIFF(tod_datum, :semesterstart) >= 0 AND DATEDIFF(tod_datum, :semesterende) <= 0 ORDER BY tod_datum");
    $stmt->bindValue(':semesterstart', $period[0]);
    $stmt->bindValue(':semesterende', $period[1]);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $title = 'Todesfall ' .LibPerson::getNameString(LibValue::id($row['id']), 0);

        $age = false;
        $description = '<p>';

        if ($row['datum_geburtstag'] != '' && $row['datum_geburtstag'] != '0000-00-00') {
            $dateObjectBirthday = new DateTime(LibValue::string($row['datum_geburtstag']));
            $dateObjectDeceased = new DateTime(LibValue::string($row['tod_datum']));
            $diff = $dateObjectDeceased->diff($dateObjectBirthday);
            $age = $diff->y;
        }

        if ($age) {
            $description .= 'Verstorben mit ' .$age. ' Jahren ';
        }

        $description .= '<a href="webcal://' .LibGlobal::getSiteUrlAuthority(). '/api.php?iid=intranet_kalender_todestage&amp;user=' .LibString::protectXSS((string) LibGenericStorage::loadValueInCurrentModule('icalendar_username')). '&amp;pass=' .LibString::protectXSS((string) LibGenericStorage::loadValueInCurrentModule('icalendar_password')). '">';
        $description .= '<i class="fa fa-calendar" aria-hidden="true"></i>';
        $description .= '</a>';
        $description .= '</p>';

        $url = 'index.php?pid=intranet_person&amp;id=' .$row['id'];

        $timelineEvent = new LibDeceasedTimelineEvent();

        $timelineEvent->setTitle($title);
        $timelineEvent->setDatetime(LibValue::text($row['tod_datum']));
        $timelineEvent->setUrl($url);
        $timelineEvent->setDescription($description);
        $timelineEvent->setReferencedPersonId(LibValue::id($row['id']));

        $timelineEventSet->addEvent($timelineEvent);
    }
}
