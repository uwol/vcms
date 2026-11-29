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

use vcms\LibAssociation;
use vcms\LibAuth;
use vcms\LibDb;
use vcms\LibPerson;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


/*
* actions
*/

if (isset($_POST["chargierCalendarChangeRegistrationState"]) && $_POST["chargierCalendarChangeRegistrationState"] != "" && isset($_POST['chargierveranstaltungid']) && $_POST['chargierveranstaltungid'] != "") {
    $stmt = LibDb::prepare("SELECT * FROM mod_chargierkalender_veranstaltung WHERE id=:id");
    $stmt->bindValue(':id', $_POST['chargierveranstaltungid'], PDO::PARAM_INT);
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // event in future?
    if (is_array($row) && @date("Y-m-d H:i:s") <= $row["datum"]) {
        if ($_POST["chargierCalendarChangeRegistrationState"] == "register") {
            $stmt = LibDb::prepare("INSERT IGNORE INTO mod_chargierkalender_teilnahme (chargierveranstaltung, mitglied) VALUES (:chargierveranstaltung, :mitglied)");
            $stmt->bindValue(':chargierveranstaltung', $_POST['chargierveranstaltungid'], PDO::PARAM_INT);
            $stmt->bindValue(':mitglied', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = LibDb::prepare("DELETE FROM mod_chargierkalender_teilnahme WHERE chargierveranstaltung=:chargierveranstaltung AND mitglied=:mitglied");
            $stmt->bindValue(':chargierveranstaltung', $_POST['chargierveranstaltungid'], PDO::PARAM_INT);
            $stmt->bindValue(':mitglied', LibAuth::getId(), PDO::PARAM_INT);
            $stmt->execute();
        }
    }
}


/*
* output
*/

class LibChargiereventTimelineEvent extends \vcms\timeline\LibTimelineEvent
{
    public function getBadgeClass(): string
    {
        return 'chargierevent';
    }

    public function getBadgeIcon(): string
    {
        return '<i class="fa fa-flag" aria-hidden="true"></i>';
    }
}


/** @param array<mixed> $period */
function addChargiereventTimelineEvents(\vcms\timeline\LibTimelineEventSet $timelineEventSet, array $period, int|string|null $periodLimit): void
{
    $stmt = LibDb::prepare('SELECT id, datum, verein, beschreibung FROM mod_chargierkalender_veranstaltung WHERE DATEDIFF(datum, :semesterstart) >= 0 AND DATEDIFF(datum, :semesterende) <= 0 AND DATEDIFF(datum, NOW()) >= 0 AND DATEDIFF(datum, NOW()) <= :zeitraumlimit ORDER BY datum');
    $stmt->bindValue(':semesterstart', $period[0]);
    $stmt->bindValue(':semesterende', $period[1]);
    $stmt->bindValue(':zeitraumlimit', $periodLimit, PDO::PARAM_INT);
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $stmt2 = LibDb::prepare("SELECT COUNT(*) AS number FROM mod_chargierkalender_teilnahme WHERE mitglied=:mitglied AND chargierveranstaltung=:chargierveranstaltung");
        $stmt2->bindValue(':mitglied', LibAuth::getId(), PDO::PARAM_INT);
        $stmt2->bindValue(':chargierveranstaltung', $row['id'], PDO::PARAM_INT);
        $stmt2->execute();
        $isRegistered = LibDb::fetchValue($stmt2, 'number');

        $title = 'Chargieren bei ';
        $url = 'index.php?pid=intranet_chargierkalender&amp;semester=' .LibTime::getSemesterNameAtDate(LibValue::text($row['datum'])). '#t' .$row['id'];
        $form = '';
        $description = '';

        if (isset($row['verein']) && LibString::isDigits($row['verein'])) {
            $title .= LibAssociation::getAssociationNameString($row['verein']);
        } else {
            $title .= $row['beschreibung'];
        }

        if (date('Y-m-d H:i:s') < $row['datum']) {
            $form .= '<form action="index.php?pid=intranet_home" method="post">';
            $form .= '<input type="hidden" name="chargierveranstaltungid" value="' .$row['id']. '" />';
            $form .= '<input type="hidden" name="semester" value="' .LibRequest::getSemester(). '" />';

            if ($isRegistered) {
                $form .= '<input type="hidden" name="chargierCalendarChangeRegistrationState" value="unregister" />';
                $form .= '<button type="submit" class="ui-btn ui-btn-outline-secondary ui-btn-sm">';
                $form .= '<i class="fa fa-check-square-o" aria-hidden="true"></i> Abmelden';
                $form .= '</button>';
            } else {
                $form .= '<input type="hidden" name="chargierCalendarChangeRegistrationState" value="register" />';
                $form .= '<button type="submit" class="ui-btn ui-btn-outline-secondary ui-btn-sm">';
                $form .= '<i class="fa fa-square-o" aria-hidden="true"></i> Anmelden';
                $form .= '</button>';
            }

            $form .= '</form>';
        } else {
            if ($isRegistered) {
                $description .= '<p><i class="fa fa-check-square-o" aria-hidden="true"></i> angemeldet</p>';
            }
        }

        /*
        * attendees
        */
        $stmt3 = LibDb::prepare("SELECT mitglied FROM mod_chargierkalender_teilnahme WHERE chargierveranstaltung=:chargierveranstaltung");
        $stmt3->bindValue(':chargierveranstaltung', $row['id'], PDO::PARAM_INT);
        $stmt3->execute();

        $attendees = [];

        while ($row3 = $stmt3->fetch(PDO::FETCH_ASSOC)) {
            $attendee = '<a href="index.php?pid=intranet_person&amp;id=' .$row3['mitglied']. '">';
            $attendee .= LibString::protectXSS(LibPerson::getNameString(LibValue::id($row3['mitglied']), 8));
            $attendee .= '</a>';

            $attendees[] = $attendee;
        }

        if (count($attendees) > 0) {
            $description .= '<p>' .implode(', ', $attendees). '</p>';
        }

        $timelineEvent = new LibChargiereventTimelineEvent();
        $timelineEvent->setTitle($title);
        $timelineEvent->setDatetime(LibValue::text($row['datum']));
        $timelineEvent->setUrl($url);
        $timelineEvent->setDescription($description);
        $timelineEvent->setForm($form);
        $timelineEventSet->addEvent($timelineEvent);
    }
}
