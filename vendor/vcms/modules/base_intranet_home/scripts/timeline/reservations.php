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


class LibReservationTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'reservation';
    }

    public function getBadgeIcon(): string
    {
        return '<i class="fa fa-map-marker" aria-hidden="true"></i>';
    }
}


/** @param array<mixed> $period */
function addReservationTimelineEvents(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $period, int|string|null $periodLimit): void
{
    $stmt = LibDb::prepare("SELECT id, person, datum, beschreibung FROM mod_reservierung_reservierung WHERE DATEDIFF(NOW(), datum) <= 0 AND DATEDIFF(datum, NOW()) <= :zeitraumlimit AND DATEDIFF(datum, :semesterstart) >= 0 AND DATEDIFF(datum, :semesterende) <= 0 ORDER BY datum");
    $stmt->bindValue(':semesterstart', $period[0]);
    $stmt->bindValue(':semesterende', $period[1]);
    $stmt->bindValue(':zeitraumlimit', $periodLimit, PDO::PARAM_INT);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $title = 'Reservierung durch ' .LibPerson::getNameString(LibValue::id($row['person']), 0);
        $url = 'index.php?pid=intranet_reservations#' .$row['id'];

        $timelineEvent = new LibReservationTimelineEvent();

        $timelineEvent->setTitle($title);
        $timelineEvent->setDatetime(LibValue::text($row['datum']));

        if (trim((string) $row['beschreibung']) != '') {
            $timelineEvent->setDescription('<p>' .LibString::protectXSS((string) $row['beschreibung']). '</p>');
        }

        $timelineEvent->setAuthorId(LibValue::id($row['person']));
        $timelineEvent->setUrl($url);

        $timelineEvent->hideAuthorSignature();

        $timelineEventSet->addEvent($timelineEvent);
    }
}
