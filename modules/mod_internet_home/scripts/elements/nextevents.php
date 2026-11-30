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

use vcms\LibDb;
use vcms\LibEvent;
use vcms\LibIcon;
use vcms\LibModuleHandler;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

$stmtCount = LibDb::prepare('SELECT COUNT(*) AS number FROM base_veranstaltung WHERE intern = 0 AND datum > NOW()');
$stmtCount->execute();
$count = LibDb::fetchValue($stmtCount, 'number');

$semesterCoverAvailable = false;

if (LibModuleHandler::moduleIsAvailable('mod_internet_semesterprogramm')) {
    $cover = LibTime::getSemesterCoverString(LibRequest::getSemester());
    $semesterCoverAvailable = $cover != '';
}

if ($semesterCoverAvailable || $count > 0) {
    echo '<section class="nextevents-box">';
    echo '<div class="ui-container flex flex-col gap-12">';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<div class="text-center col-span-12 lg:col-span-8 lg:col-start-3">';
    echo '<h1 class="section-heading">Nächste Veranstaltungen</h1>';
    echo '</div>';
    echo '</div>';

    echo '<div class="grid grid-cols-12 gap-6">';

    if ($count > 0) {
        if ($semesterCoverAvailable) {
            $limit = 2;
        } else {
            $limit = 3;
        }

        $stmt = LibDb::prepare('SELECT id, titel, datum, ort, intern FROM base_veranstaltung WHERE intern = 0 AND datum > NOW() ORDER BY datum LIMIT 0, :limit');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<div class="col-span-12 sm:col-span-4">';
            echo '<div class="ui-card reveal">';
            echo '<div class="ui-card-body">';
            echo '<div class="ui-card ui-card-img">';

            echo '<div class="ui-card-body">';
            echo '<h3><a href="index.php?pid=event&amp;id=' . $row['id'] . '">';

            printEventTitle($row);

            echo '</a></h3>';

            echo '<p>';
            printEventDateTime($row);
            echo '</p>';

            // No empty address, it would add a gap
            if ($row['ort'] != '') {
                echo '<address>' . LibString::protectXSS($row['ort']) . '</address>';
            }

            echo '<p class="social-buttons">';

            // From engine 15.37 on these print one share button, before that the three links
            LibEvent::printFacebookShareButton(LibValue::id($row['id']));
            LibEvent::printTwitterShareButton(LibValue::id($row['id']));
            LibEvent::printWhatsAppShareButton(LibValue::id($row['id']));

            echo '</p>';

            echo '</div>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
            echo '</div>';
        }
    }

    if ($semesterCoverAvailable) {
        echo '<div class="col-span-12 sm:col-span-4">';
        echo '<div class="ui-card reveal">';
        echo '<div class="ui-card-body">';
        echo '<div class="ui-card ui-card-img">';

        echo '<div class="semestercover-box block mx-auto">';
        echo '<a href="index.php?pid=semesterprogramm&amp;semester=' . LibRequest::getSemester() . '">';
        echo $cover;
        echo '</a>';
        echo '</div>';

        echo '<div class="ui-card-body">';
        echo '<h3>' . LibIcon::get('calendar') . ' <a href="index.php?pid=semesterprogramm&amp;semester=' . LibRequest::getSemester() . '">Semesterprogramm</a></h3>';
        echo '<p>Weitere Veranstaltungen im <a href="index.php?pid=semesterprogramm&amp;semester=' . LibRequest::getSemester() . '">Semesterprogramm ' . LibTime::getSemesterString(LibRequest::getSemester()) . '</a></p>';
        echo '</div>';

        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
    echo '</div>';
    echo '</section>';
}
