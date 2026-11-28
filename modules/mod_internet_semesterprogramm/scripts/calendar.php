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
use vcms\LibGlobal;
use vcms\LibMessages;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;

if (!defined('VCMS')) {
    exit();
}


echo '<h1>Semesterprogramm ' .LibTime::getSemesterString(LibRequest::getSemester()). '</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();


echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 sm:col-span-6 max-sm:empty:hidden">';

$stmt = LibDb::prepare("SELECT DATE_FORMAT(datum,'%Y-%m-01') AS datum FROM base_veranstaltung WHERE datum IS NOT NULL GROUP BY datum ORDER BY datum DESC");
$stmt->execute();

$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = $row['datum'];
}

echo LibTime::getSemesterMenu(LibTime::getSemestersFromDates($data), LibRequest::getSemester());

echo '</div>';

echo '<div class="col-span-12 sm:col-span-6">';
echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<div class="flex flex-wrap justify-start gap-2">';
echo '<a href="webcal://' .LibString::protectXSS(LibGlobal::getSiteUrlAuthority()). '/api.php?iid=semesterprogramm_icalendar" class="ui-btn ui-btn-outline-secondary"><i class="fa fa-calendar" aria-hidden="true"></i> Semesterprogramm abonnieren</a>';
echo '</div>';
echo '</div>';
echo '</div>';
echo '</div>';

echo '</div>';


echo '<div>';

$period = LibTime::getPeriod(LibRequest::getSemester());
$calendar = new \vcms\calendar\LibCalendar($period[0], $period[1]);
$intern = LibAuth::isLoggedin() ? 1 : 0;

$stmt = LibDb::prepare("SELECT * FROM base_veranstaltung WHERE intern <= :intern AND ((DATEDIFF(datum, :startdatum1) >= 0 AND DATEDIFF(datum, :startdatum2) <= 0) OR (DATEDIFF(datum_ende, :enddatum1) >= 0 AND DATEDIFF(datum_ende, :enddatum2) <= 0)) ORDER BY datum");
$stmt->bindValue(':startdatum1', $period[0]);
$stmt->bindValue(':startdatum2', $period[1]);
$stmt->bindValue(':enddatum1', $period[0]);
$stmt->bindValue(':enddatum2', $period[1]);
$stmt->bindValue(':intern', $intern);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $level = LibAuth::isLoggedin() ? 1 : 0;

    //build event
    $event = new \vcms\calendar\LibCalendarEvent($row['datum']);
    $event->setId($row['id']);
    $event->setLocation($row['ort']);
    $event->setSummary($row['titel']);
    $event->setLinkUrl('index.php?pid=event&amp;id=' .$row['id']);
    $event->setStatus($row['status']);

    if (substr((string) $row['datum'], 11, 8) == "00:00:00") {
        $event->isAllDay(true);
    }

    if ($row['datum_ende'] != '' && $row['datum_ende'] != '0000-00-00 00:00:00') {
        $event->setEndDateTime($row['datum_ende']);
    }

    $description = "";
    $pictureId = LibGallery::getMainPictureId($row['id']);

    if ($pictureId > -1) {
        $event->setImageUrl('api.php?iid=event_picture&amp;eventid=' .$row['id']. '&amp;id=' .$pictureId);
    }

    $stmt2 = LibDb::prepare("SELECT COUNT(*) AS number FROM base_veranstaltung_teilnahme WHERE person=:person AND veranstaltung=:veranstaltung");
    $stmt2->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
    $stmt2->bindValue(':veranstaltung', $row['id'], PDO::PARAM_INT);
    $stmt2->execute();
    $stmt2->bindColumn('number', $count);
    $stmt2->fetch();

    if (LibAuth::isloggedin() == true && $count > 0) {
        $event->isAttended(true);
        $event->setAttendedIcon('<i class="fa fa-check-square-o" aria-hidden="true"></i>');
    }

    $event->setDescription($description);

    $calendar->addEvent($event);
}

echo $calendar->toString();
echo '</div>';
