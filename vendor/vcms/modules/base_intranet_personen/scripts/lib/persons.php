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
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

function printPersons(\PDOStatement $stmt, bool $isGroupMarked = false): void
{
    $stmt->execute();

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<div class="persons-grid">';

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo '<div class="persons-grid-element">';

        echo '<div>';
        echo LibPerson::getSignature(LibValue::id($row['id']));
        echo '</div>';

        echo '<div class="persons-grid-description">';
        echo '<b>' . LibString::protectXSS(LibPerson::formatNameString(LibValue::text($row['anrede']), LibValue::text($row['titel']), LibValue::text($row['rang']), LibValue::text($row['vorname']), LibValue::text($row['praefix']), LibValue::text($row['name']), LibValue::text($row['suffix']), 0)) . '</b><br />';
        echo LibString::protectXSS((string) LibPerson::getChargenString(LibValue::id($row['id']))) . ' ' . LibPerson::getAssociationsString(LibValue::id($row['id']));

        if ($row['tod_datum'] != '') {
            echo '<br />';

            if ($row['datum_geburtstag'] != '') {
                echo substr((string) $row['datum_geburtstag'], 0, 4);
            }

            echo ' - ' . substr((string) $row['tod_datum'], 0, 4);
        } elseif ($row['ort1'] != '') {
            echo '<br />' . LibString::protectXSS($row['ort1']);
        }

        if ($isGroupMarked && $row['gruppe'] == 'X') {
            echo '<br /><span class="ui-badge">ausgetreten</span>';
        } elseif ($isGroupMarked && in_array($row['gruppe'], ['T', 'V']) && $row['tod_datum'] == '') {
            // With a date of death, the years of life above already tell it
            echo '<br /><span class="ui-badge">verstorben</span>';
        }

        echo '</div>';
        echo '</div>';
    }

    echo '</div>';
    echo '</div>';
    echo '</div>';
}
