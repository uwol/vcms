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
use vcms\LibGallery;
use vcms\LibRequest;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


/*
* actions
*/

if (isset($_POST['eventsChangeRegistrationState']) && $_POST['eventsChangeRegistrationState'] != '' && isset($_POST['eventid']) && $_POST['eventid'] != '') {
    $stmt = LibDb::prepare('SELECT * FROM base_veranstaltung WHERE id=:id');
    $stmt->bindValue(':id', $_POST['eventid'], PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    //event in future?
    if (is_array($row) && date('Y-m-d H:i:s') < $row['datum']) {
        if ($_POST['eventsChangeRegistrationState'] == 'register') {
            $stmt = LibDb::prepare('INSERT IGNORE INTO base_veranstaltung_teilnahme (veranstaltung, person) VALUES (:veranstaltung, :person)');
            $stmt->bindValue(':veranstaltung', $_POST['eventid'], PDO::PARAM_INT);
            $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = LibDb::prepare('DELETE FROM base_veranstaltung_teilnahme WHERE veranstaltung=:veranstaltung AND person=:person');
            $stmt->bindValue(':veranstaltung', $_POST['eventid'], PDO::PARAM_INT);
            $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        }
    }
}


/*
* output
*/

class LibEventTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'event';
    }

    public function getBadgeIcon(): string
    {
        return '<i class="fa fa-calendar" aria-hidden="true"></i>';
    }
}


/** @param array<mixed> $period */
function addEventTimelineEvents(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $period, int|string|null $periodLimit): void
{
    $stmt = LibDb::prepare('SELECT id, datum, titel FROM base_veranstaltung WHERE DATEDIFF(datum, NOW()) <= :zeitraumlimit AND DATEDIFF(datum, :semesterstart) >= 0 AND DATEDIFF(datum, :semesterende) <= 0 ORDER BY datum');
    $stmt->bindValue(':semesterstart', $period[0]);
    $stmt->bindValue(':semesterende', $period[1]);
    $stmt->bindValue(':zeitraumlimit', $periodLimit, PDO::PARAM_INT);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stmt2 = LibDb::prepare('SELECT COUNT(*) AS number FROM base_veranstaltung_teilnahme WHERE person=:person AND veranstaltung=:veranstaltung');
        $stmt2->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
        $stmt2->bindValue(':veranstaltung', $row['id'], PDO::PARAM_INT);
        $stmt2->execute();
        $isRegistered = LibDb::fetchValue($stmt2, 'number');

        $title = $row['titel'];
        $url = 'index.php?pid=event&amp;id=' .$row['id'];
        $form = '';
        $description = '';

        /*
        * card card-img
        */
        if (LibGallery::hasPictures(LibValue::id($row['id']), 1)) {
            $description .= '<div class="ui-card ui-card-img">';
            $description .= '<div class="img-frame">';
            $description .= '<a href="index.php?pid=event&amp;id=' .$row['id']. '">';
            $description .= '<img src="api.php?iid=event_picture&amp;eventid=' .$row['id']. '&amp;id=' .LibGallery::getFirstVisiblePictureId(LibValue::id($row['id']), 1). '" alt="" />';
            $description .= '</a>';
            $description .= '</div>';
            $description .= '</div>';
        }

        /*
        * attend
        */
        if (date('Y-m-d H:i:s') < $row['datum']) {
            $form .= '<form action="index.php?pid=intranet_home" method="post">';
            $form .= '<input type="hidden" name="eventid" value="' .$row['id']. '" />';
            $form .= '<input type="hidden" name="semester" value="' .LibRequest::getSemester(). '" />';

            if ($isRegistered) {
                $form .= '<input type="hidden" name="eventsChangeRegistrationState" value="unregister" />';
                $form .= '<button type="submit" class="ui-btn ui-btn-outline-secondary ui-btn-sm">';
                $form .= '<i class="fa fa-check-square-o" aria-hidden="true"></i> Abmelden';
                $form .= '</button>';
            } else {
                $form .= '<input type="hidden" name="eventsChangeRegistrationState" value="register" />';
                $form .= '<button type="submit" class="ui-btn ui-btn-outline-secondary ui-btn-sm">';
                $form .= '<i class="fa fa-square-o" aria-hidden="true"></i> Anmelden';
                $form .= '</button>';
            }

            $form .= '</form>';
        } else {
            if ($isRegistered) {
                $description .= '<p><i class="fa fa-check-square-o" aria-hidden="true"></i> angemeldet</p>';
            } else {
                $description .= '<p><i class="fa fa-square-o" aria-hidden="true"></i> nicht angemeldet</p>';
            }
        }

        $timelineEvent = new LibEventTimelineEvent();
        $timelineEvent->setTitle(LibValue::text($title));
        $timelineEvent->setDatetime(LibValue::text($row['datum']));
        $timelineEvent->setUrl($url);
        $timelineEvent->setDescription($description);
        $timelineEvent->setForm($form);
        $timelineEventSet->addEvent($timelineEvent);
    }
}
