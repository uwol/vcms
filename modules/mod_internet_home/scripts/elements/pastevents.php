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
use vcms\LibGallery;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

$stmt = LibDb::prepare('SELECT id FROM base_veranstaltung WHERE intern = 0 AND DATEDIFF(NOW(), datum) < 365 ORDER BY datum DESC');
$stmt->execute();

$maxNumberOfThumbnails = 6;
$i = 0;

$ids = [];

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $pictureId = LibGallery::getMainPictureId(LibValue::id($row['id']));

    if ($pictureId > -1) {
        $ids[] = $row['id'];
        $i++;

        if ($i > $maxNumberOfThumbnails - 1) {
            break;
        }
    }
}

if (count($ids) > 0) {
    echo '<section id="pastevents" class="pastevents-box">';
    echo '<div class="grid grid-cols-12">';

    foreach ($ids as $id) {
        $stmt = LibDb::prepare('SELECT id, titel, datum, ort, intern FROM base_veranstaltung WHERE id = :id');
        $stmt->bindValue(':id', $id);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            continue;
        }

        $pictureId = LibGallery::getMainPictureId(LibValue::id($id));

        echo '<div class="col-span-12 lg:col-span-4 sm:col-span-6">';

        echo '<div class="ui-card ui-card-img">';
        echo '<div class="img-frame">';
        echo '<a href="index.php?pid=event&amp;id=' . $id . '" class="event-box">';
        echo '<img loading="lazy" decoding="async" src="api.php?iid=event_picture&amp;eventid=' . $id . '&amp;id=' . $pictureId . '" alt="" />';
        echo '<div class="event-box-caption">';
        echo '<div class="event-box-caption-content">';
        echo '<div class="event-name text-faded">';
        printEventTitle($row);
        echo '</div>';
        echo '<div class="event-time">';
        printEventDateTime($row);
        echo '</div>';
        echo '</div>';
        echo '</div>';

        echo '</a>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
    echo '</section>';
}
