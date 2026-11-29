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
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


class LibWeddingTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'wedding';
    }

    public function getBadgeIcon(): string
    {
        return '<i class="fa fa-circle-o" aria-hidden="true" style="margin-right:-0.2em"></i><i class="fa fa-circle-o" aria-hidden="true" style="margin-left:-0.2em"></i>';
    }
}


/** @param array<mixed> $period */
function addWeddingTimelineEvents(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $period): void
{
    // Compare with 1000-01-01, which excludes NULL and legacy zero dates; an empty string or a zero date literal fails in strict sql_mode
    $stmt = LibDb::prepare("SELECT id, heirat_datum, heirat_partner FROM base_person WHERE (gruppe='P' OR gruppe='B' OR gruppe='F') AND heirat_datum >= '1000-01-01' AND DATEDIFF(heirat_datum, :semesterstart) >= 0 AND DATEDIFF(heirat_datum, :semesterende) <= 0 ORDER BY heirat_datum");
    $stmt->bindValue(':semesterstart', $period[0]);
    $stmt->bindValue(':semesterende', $period[1]);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $title = 'Trauung von ' .LibPerson::getNameString(LibValue::id($row['id']), 0);

        $description = '<p>';
        $description .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['id']), 0));
        $description .= ' ';
        $description .= '<i class="fa fa-circle-o" aria-hidden="true" style="margin-right:-0.2em"></i>';
        $description .= '<i class="fa fa-circle-o" aria-hidden="true" style="margin-left:-0.2em"></i>';

        if (LibString::isDigits($row['heirat_partner'])) {
            $urlPartner = 'index.php?pid=intranet_person&amp;id=' .$row['heirat_partner'];

            $description .= ' ';
            $description .= '<a href="' .$urlPartner. '">';
            $description .= LibString::protectXSS(LibPerson::getNameString($row['heirat_partner'], 0));
            $description .= '</a>';
        }

        $description .= '</p>';

        $url = 'index.php?pid=intranet_person&amp;id=' .$row['id'];

        $timelineEvent = new LibWeddingTimelineEvent();

        $timelineEvent->setTitle($title);
        $timelineEvent->setDatetime(LibValue::text($row['heirat_datum']));
        $timelineEvent->setUrl($url);
        $timelineEvent->setDescription($description);
        $timelineEvent->setReferencedPersonId(LibValue::id($row['id']));

        $timelineEventSet->addEvent($timelineEvent);
    }
}
