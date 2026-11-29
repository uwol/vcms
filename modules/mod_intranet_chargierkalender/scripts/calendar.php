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
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


echo '<h1>Chargierkalender ' .LibTime::getSemesterString(LibValue::text(LibRequest::getSemester())). '</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

/*
* actions
*/
if (isset($_POST["changeRegistrationState"]) && $_POST["changeRegistrationState"] != "") {
    if ($_POST["changeRegistrationState"] == "register") {
        $stmt = LibDb::prepare("INSERT INTO mod_chargierkalender_teilnahme (chargierveranstaltung, mitglied) VALUES (:chargierveranstaltung, :mitglied)");
        $stmt->bindValue(':chargierveranstaltung', $_POST['eventid'], PDO::PARAM_INT);
        $stmt->bindValue(':mitglied', LibAuth::getId(), PDO::PARAM_INT);
        $stmt->execute();
    } else {
        $stmt = LibDb::prepare("DELETE FROM mod_chargierkalender_teilnahme WHERE chargierveranstaltung=:chargierveranstaltung AND mitglied=:mitglied");
        $stmt->bindValue(':chargierveranstaltung', $_POST['eventid'], PDO::PARAM_INT);
        $stmt->bindValue(':mitglied', LibAuth::getId(), PDO::PARAM_INT);
        $stmt->execute();
    }
}

/*
* output
*/

//semester
$stmt = LibDb::prepare("SELECT DATE_FORMAT(datum,'%Y-%m-01') AS datum FROM mod_chargierkalender_veranstaltung WHERE datum IS NOT NULL GROUP BY datum ORDER BY datum DESC");
$stmt->execute();

$data = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $data[] = $row['datum'];
}

echo LibTime::getSemesterMenu(LibTime::getSemestersFromDates($data), LibValue::text(LibRequest::getSemester()));

$period = LibTime::getPeriod(LibValue::text(LibRequest::getSemester()));
$calendar = new \vcms\calendar\LibCalendar(LibValue::text($period[0]), LibValue::text($period[1]));

$stmt = LibDb::prepare("SELECT * FROM mod_chargierkalender_veranstaltung WHERE DATEDIFF(datum, :semester_start) > 0 AND DATEDIFF(datum, :semester_ende) < 0 ORDER BY datum");
$stmt->bindValue(':semester_start', $period[0]);
$stmt->bindValue(':semester_ende', $period[1]);
$stmt->execute();

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    //build event
    $event = new LibChargierCalendarEvent(LibValue::text($row['datum']));
    $event->setId(LibValue::id($row['id']));

    if (LibString::isDigits($row['verein'])) {
        $event->setLinkUrl('index.php?pid=verein&amp;id=' .$row['verein']);
        $event->setSummary(LibAssociation::getAssociationNameString($row['verein']));
    }

    if (substr((string) $row['datum'], 11, 8) == "00:00:00") {
        $event->isAllDay(true);
    }

    $event->setDescription(LibValue::text($row['beschreibung']));

    //registered members
    $stmt2 = LibDb::prepare("SELECT mitglied FROM mod_chargierkalender_teilnahme WHERE chargierveranstaltung=:chargierveranstaltung");
    $stmt2->bindValue(':chargierveranstaltung', $row['id'], PDO::PARAM_INT);
    $stmt2->execute();

    $members = [];

    while ($row2 = $stmt2->fetch(PDO::FETCH_ASSOC)) {
        $members[LibValue::id($row2['mitglied']) ?? ''] = LibPerson::getNameString(LibValue::id($row2['mitglied']), 8);
    }

    $event->setRegisteredMembers($members);

    //registration button
    if ($row['datum'] > @date("Y-m-d h:i:s")) {
        $event->enableRegistrationButton();

        $stmt3 = LibDb::prepare("SELECT COUNT(*) AS number FROM mod_chargierkalender_teilnahme WHERE mitglied=:mitglied AND chargierveranstaltung=:chargierveranstaltung");
        $stmt3->bindValue(':mitglied', LibAuth::getId(), PDO::PARAM_INT);
        $stmt3->bindValue(':chargierveranstaltung', $row['id'], PDO::PARAM_INT);
        $stmt3->execute();
        $registrationsCount = LibDb::fetchValue($stmt3, 'number');

        if ($registrationsCount > 0) {
            $event->setRegistered(true);
        } else {
            $event->setRegistered(false);
        }
    }

    $calendar->addEvent($event);
}

echo $calendar->toString();


class LibChargierCalendarEvent
{
    //time infos
    public ?string $startDateTime = null; //2008-12-24 20:15:00
    public ?bool $allDay = null;

    //event infos
    public int|string|null $id = null;
    public ?string $summary = null;
    public ?string $description = null;
    public ?string $location = null;
    public ?string $linkUrl = null;

    public ?bool $isRegistered = null;
    public ?bool $registrationButtonEnabled = null;
    /** @var array<mixed> */
    public array $registeredMembers = [];

    public function __construct(?string $startDateTime)
    {
        $this->startDateTime = $startDateTime;
    }

    public function isAllDay(?bool $allDay): void
    {
        $this->allDay = $allDay;
    }

    public function setId(int|string|null $id): void
    {
        $this->id = $id;
    }

    public function setSummary(?string $summary): void
    {
        $this->summary = $summary;
    }

    public function setDescription(?string $description): void
    {
        $this->description = $description;
    }

    public function setLocation(?string $location): void
    {
        $this->location = $location;
    }

    public function setLinkUrl(?string $linkUrl): void
    {
        $this->linkUrl = $linkUrl;
    }

    public function setRegistered(?bool $boolean): void
    {
        $this->isRegistered = $boolean;
    }

    public function enableRegistrationButton(): void
    {
        $this->registrationButtonEnabled = true;
    }

    /** @param array<mixed> $members */
    public function setRegisteredMembers(array $members): void
    {
        $this->registeredMembers = $members;
    }

    public function getStartDateTime(): ?string
    {
        return $this->startDateTime;
    }

    public function getStartDate(): string
    {
        return $this->getDateOfDateTime($this->startDateTime);
    }

    public function getEndDateTime(): string
    {
        return '';
    }

    public function getEndDate(): string
    {
        return '';
    }

    public function getDateOfDateTime(?string $dateTime): string
    {
        return substr((string) $dateTime, 0, 10);
    }

    public function toString(?string $forDate = ''): string
    {
        $retstr = '';
        $timeString = '';

        if (!$this->allDay) { //event with timeinfo?
            $timeString = LibTime::formatTimeString($this->startDateTime);
        }

        /*
        * print event
        */
        //header
        $retstr .= '<div id="t' .$this->id. '" class="calendar-event">';
        $retstr .= '<div><time datetime="' .LibTime::formatUtcString($this->startDateTime). '">' .$timeString. '</time></div>';

        //link
        if ($this->linkUrl != '') {
            $retstr .= '<a href="' .$this->linkUrl. '">';
        }

        //summary
        if ($this->summary != '') {
            $retstr .= '<div>';
            $retstr .= LibString::protectXSS((string) $this->summary);
            $retstr .= '</div>';
        }

        if ($this->linkUrl != '') {
            $retstr .= '</a>';
        }

        //description
        if ($this->description != '') {
            $retstr .= '<div>';
            $retstr .= LibString::protectXSS((string) $this->description);
            $retstr .= '</div>';
        }

        //location
        $retstr .= '<address>';

        if ($this->location != '') {
            $retstr .= '<span>' .LibString::protectXSS((string) $this->location). '</span>';
        }

        $retstr .= '</address>';

        if (count($this->registeredMembers) > 0) {
            $memberLinks = [];

            foreach ($this->registeredMembers as $key => $value) {
                $memberLinks[] = '<a href="index.php?pid=intranet_person&amp;id=' .(int) $key. '">' .LibString::protectXSS(LibValue::string($value)). '</a>';
            }

            $retstr .= '<div>';
            $retstr .= implode(', ', $memberLinks);
            $retstr .= '</div>';
        }

        if ($this->registrationButtonEnabled) {
            $retstr .= '<form action="index.php?pid=intranet_chargierkalender" method="post">';
            $retstr .= '<input type="hidden" name="eventid" value="' .$this->id. '" />';
            $retstr .= '<input type="hidden" name="semester" value="' .LibRequest::getSemester(). '" />';

            if ($this->isRegistered) {
                $retstr .= '<input type="hidden" name="changeRegistrationState" value="unregister" />';
                $retstr .= '<button type="submit" class="ui-btn ui-btn-outline-secondary ui-btn-sm">';
                $retstr .= '<i class="fa fa-check-square-o" aria-hidden="true"></i> Abmelden';
                $retstr .= '</button>';
            } else {
                $retstr .= '<input type="hidden" name="changeRegistrationState" value="register" />';
                $retstr .= '<button type="submit" class="ui-btn ui-btn-outline-secondary ui-btn-sm">';
                $retstr .= '<i class="fa fa-square-o" aria-hidden="true"></i> Anmelden';
                $retstr .= '</button>';
            }

            $retstr .= '</form>';
        }

        $retstr .= '</div>';
        return $retstr;
    }
}
