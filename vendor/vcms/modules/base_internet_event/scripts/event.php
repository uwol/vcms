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
use vcms\LibEvent;
use vcms\LibForm;
use vcms\LibGallery;
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}


/*
* actions
*/

$id = '';

if (isset($_REQUEST['id'])) {
    $id = $_REQUEST['id'];
}

if ($id == '') {
    exit;
}


$stmt = LibDb::prepare('SELECT * FROM base_veranstaltung WHERE id=:id');
$stmt->bindValue(':id', $id);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!is_array($row)) {
    echo '<h1>Veranstaltung</h1>';
    echo '<p>Die Veranstaltung existiert nicht.</p>';
    return;
}


if ($row['intern'] && !LibAuth::isLoggedIn()) {
    echo '<p>Für diese Veranstaltung ist eine <a href="index.php?pid=login">Anmeldung im Intranet</a> nötig.</p>';
} else {
    if (LibAuth::isLoggedIn()) {
        if (isset($_POST['changeRegistrationState']) && $_POST['changeRegistrationState'] != '') {
            // event in future?
            if (date('Y-m-d H:i:s') < $row['datum']) {
                if ($_POST['changeRegistrationState'] == 'register') {
                    $stmt = LibDb::prepare('INSERT IGNORE INTO base_veranstaltung_teilnahme (veranstaltung, person) VALUES (:veranstaltung, :person)');
                    $stmt->bindValue(':veranstaltung', $row['id'], PDO::PARAM_INT);
                    $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
                    $stmt->execute();
                } else {
                    $stmt = LibDb::prepare('DELETE FROM base_veranstaltung_teilnahme WHERE veranstaltung=:veranstaltung AND person=:person');
                    $stmt->bindValue(':veranstaltung', $row['id'], PDO::PARAM_INT);
                    $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
                    $stmt->execute();
                }
            }
        }
    }


    /*
    * output
    */
    $semester = LibTime::getSemesterNameAtDate(LibValue::text($row['datum']));
    $pictures = getPictures(LibValue::id($row['id']));
    $hasPictures = count($pictures) > 0;
    $eventSchema = LibEvent::getEventSchema($row);

    echo '<script type="application/ld+json">';
    echo json_encode($eventSchema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    echo '</script>';

    echo '<h1>' .LibString::protectXSS($row['titel']). '</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    $class = '';
    $style = '';

    if (!$hasPictures) {
        $semesterCover = LibTime::determineSemesterCover($semester);

        if ($semesterCover) {
            $class = 'event-semestercover-box pb-4 pt-4';
            $style = "background-image: url('custom/semestercover/" .$semesterCover. "')";
        }
    }

    echo '<div class="event">';
    echo '<div class="grid grid-cols-12 gap-6 ' .$class. '" style="' .$style. '">';

    // date and time panel
    echo '<div class="col-span-12 sm:col-span-4 lg:col-span-3">';
    echo '<div class="ui-card reveal">';
    echo '<div class="ui-card-body">';

    printEventDetailDateTime($row);

    echo '<hr />';

    // Location, status and registration form one block of details
    echo '<div class="flex flex-col gap-1 empty:hidden">';

    if ($row['ort'] != '') {
        echo '<address>';
        echo '<i class="fa fa-fw fa-map-marker" aria-hidden="true"></i> ' .LibString::protectXSS($row['ort']);
        echo '</address>';
    }

    $status = LibEvent::getStatusString(LibValue::text($row['status']));

    if ($status) {
        echo '<div><i class="fa fa-fw fa-info" aria-hidden="true"></i> ' .LibString::protectXSS($status). '</div>';
    }

    printRegistrationStatus($row);

    echo '</div>';

    printSocialButtons($row);

    echo '</div>';
    echo '</div>';
    echo '</div>';

    // description
    $descriptionText = printMotto($row);
    $descriptionText .= printDescription($row);
    $descriptionText .= printRegistrations($row);

    if ($hasPictures) {
        echo '<div class="col-span-12 sm:col-span-8 lg:col-span-9 flex flex-col gap-6">';

        if ($descriptionText) {
            echo '<div class="ui-card reveal">';
            echo '<div class="ui-card-body">';
            echo $descriptionText;
            echo '</div>';
            echo '</div>';
        }

        printGallery(LibValue::id($row['id']), $pictures);

        echo '</div>';
    } else {
        if (LibEvent::isFacebookEvent($row)) {
            echo '<div class="col-span-12 sm:col-span-4 lg:col-span-3">';
            printFacebookEvent($row);
            echo '</div>';
        }

        if ($descriptionText) {
            if (LibEvent::isFacebookEvent($row)) {
                echo '<div class="col-span-12 sm:col-span-4 lg:col-span-6">';
            } else {
                echo '<div class="col-span-12 sm:col-span-8 lg:col-span-9">';
            }

            echo '<div class="ui-card reveal">';
            echo '<div class="ui-card-body">';
            echo $descriptionText;
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    }

    echo '</div>';
    echo '</div>';
}

// -----------------------------------------------------------

/** @param array<string, int|float|string|null> $row */
function printEventDetailDateTime(array $row): void
{
    /*
    * date and time
    */
    echo '<div class="text-center">';
    echo '<h3>';

    $monatName = LibTime::getMonth(LibTime::formatMonthString(LibValue::text($row['datum'])));
    $monatNameSubstr = substr($monatName, 0, 3);

    echo $monatNameSubstr;
    echo ' ';
    echo LibTime::formatYearString(LibValue::text($row['datum']));
    echo '</h3>';

    echo '<h1><time datetime="' .LibTime::formatUtcString(LibValue::text($row['datum'])). '">' .LibTime::formatDayString(LibValue::text($row['datum'])). '.</time></h1>';

    $timeString = LibTime::formatTimeString(LibValue::text($row['datum']));

    if ($timeString != '') {
        echo '<h3>' .$timeString. '</h3>';
    }

    echo '</div>';
}

/** @param array<string, int|float|string|null> $row */
function printSocialButtons(array $row): void
{
    echo '<hr />';
    echo '<p class="social-buttons">';

    if (!LibEvent::isFacebookEvent($row)) {
        LibEvent::printFacebookShareButton(LibValue::id($row['id']));
    }

    LibEvent::printTwitterShareButton(LibValue::id($row['id']));
    LibEvent::printWhatsAppShareButton(LibValue::id($row['id']));

    echo '</p>';
}

/** @param array<string, int|float|string|null> $row */
function printRegistrationStatus(array $row): void
{
    if (LibAuth::isLoggedin()) {
        $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_veranstaltung_teilnahme WHERE person=:person AND veranstaltung=:veranstaltung");
        $stmt->bindValue(':person', LibAuth::getId(), PDO::PARAM_INT);
        $stmt->bindValue(':veranstaltung', $row["id"], PDO::PARAM_INT);
        $stmt->execute();
        $isRegistered = LibDb::fetchValue($stmt, 'number');

        if (date('Y-m-d H:i:s') < $row['datum']) {
            echo '<form action="index.php?pid=event&amp;id=' .$row['id']. '" method="post" class="flex flex-wrap items-center gap-2">';

            if ($isRegistered) {
                echo '<input type="hidden" name="changeRegistrationState" value="unregister" />';
                LibForm::printSubmitButtonInline('<i class="fa fa-fw fa-check-square-o" aria-hidden="true"></i> Abmelden', ['ui-btn-sm']);
            } else {
                echo '<input type="hidden" name="changeRegistrationState" value="register" />';
                LibForm::printSubmitButtonInline('<i class="fa fa-fw fa-square-o" aria-hidden="true"></i> Anmelden', ['ui-btn-sm']);
            }

            echo '</form>';
        } else {
            if ($isRegistered) {
                echo '<p><i class="fa fa-fw fa-check-square-o" aria-hidden="true"></i> angemeldet</p>';
            } else {
                echo '<p><i class="fa fa-fw fa-square-o" aria-hidden="true"></i> nicht angemeldet</p>';
            }
        }
    }
}

/** @param array<string, int|float|string|null> $row */
function printFacebookEvent(array $row): void
{
    echo '<div class="facebookEventPlugin" data-eventid="' .$row['id']. '"></div>';
}

/** @param array<string, int|float|string|null> $row */
function printDescription(array $row): ?string
{
    $description = LibValue::string($row['beschreibung']);

    if (trim($description)) {
        return '<p>' .nl2br(LibString::protectXSS($description)). '</p>';
    }

    return null;
}

/** @param array<string, int|float|string|null> $row */
function printMotto(array $row): ?string
{
    $motto = LibValue::string($row['spruch']);

    if (trim($motto)) {
        return '<p>' .nl2br(LibString::protectXSS($motto)). '</p>';
    }

    return null;
}

/** @param array<string, int|float|string|null> $row */
function printRegistrations(array $row): string
{
    $retstr = '';

    if (LibAuth::isLoggedin()) {
        $stmt = LibDb::prepare("SELECT base_veranstaltung_teilnahme.person FROM base_veranstaltung_teilnahme, base_person WHERE base_veranstaltung_teilnahme.veranstaltung = :veranstaltung AND base_veranstaltung_teilnahme.person = base_person.id AND base_person.gruppe != 'T' ORDER BY base_person.name, base_person.vorname");
        $stmt->bindValue(':veranstaltung', $row['id'], PDO::PARAM_INT);
        $stmt->execute();

        $registrations = [];

        while ($eventrow = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $registrations[] = '<span><a href="index.php?pid=intranet_person&amp;id=' .$eventrow['person']. '">' .LibString::protectXSS(LibPerson::getNameString(LibValue::id($eventrow['person']), 0)). '</a></span>';
        }

        // No empty paragraph without registrations, it would add a margin below the description
        if (count($registrations) > 0) {
            $retstr .= '<p>' .implode(', ', $registrations). '</p>';
        }
    }

    return $retstr;
}

/** @param array<mixed> $pictures */
function printGallery(int|string|null $id, array $pictures): void
{
    echo '<div class="grid grid-cols-12 gap-x-6 gap-y-2 gallery">';

    foreach ($pictures as $key => $value) {
        echo '<div class="col-span-12 sm:col-span-6 md:col-span-4 lg:col-span-3">';
        echo '<div class="ui-card ui-card-img reveal">';
        echo '<div class="img-frame">';
        echo '<a href="api.php?iid=event_picture&amp;eventid=' .$id. '&amp;id=' .$key. '">';
        echo '<img src="api.php?iid=event_picture&amp;eventid=' .$id. '&amp;id=' .$key. '" alt="" />';
        echo '</a>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
}

/** @return array<mixed> */
function getPictures(int|string|null $id): array
{
    $level = 0;

    if (LibAuth::isLoggedin()) {
        $level = 1;
    }

    if (LibGallery::hasPictures($id, $level)) {
        return LibGallery::getPictures($id, $level);
    }

    return [];
}
