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
use vcms\LibGenericStorage;
use vcms\LibIcon;
use vcms\LibMessages;
use vcms\LibPerson;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_group_y')) {
    LibGenericStorage::saveValueInCurrentModule('show_group_y', 1);
}

require('lib/persons.php');

echo '<h1>' . LibString::protectConfigXSS(LibSystemConfig::get()->verbindungName) . ' - Die Mitglieder</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

$search = trim(LibValue::string($_POST['search'] ?? ''));
$words = preg_split('/[ ,\t\r\n]+/', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_mitglied_listelebende" method="post">';
echo '<fieldset class="flex flex-row flex-wrap items-center gap-2">';
echo '<div>';
echo '<label for="search" class="sr-only">Suchbegriff</label>';
echo '<input type="text" id="search" name="search" class="ui-form-control w-auto" placeholder="Suchbegriff" value="' . LibString::protectXSS($search) . '" />';
echo '</div> ';
echo '<button type="submit" class="ui-btn ui-btn-outline-secondary">' . LibIcon::get('search') . ' Suchen</button>';
echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

if ($search !== '') {
    // Every word has to occur in one of the columns, so that "Max Müller" finds first and last name
    $columns = 'titel, rang, vorname, praefix, name, suffix, geburtsname, spitzname,
        zusatz1, strasse1, plz1, ort1, land1, telefon1, zusatz2, strasse2, plz2, ort2, land2, telefon2,
        mobiltelefon, email, webseite, status, beruf, vita,
        semester_reception, semester_promotion, semester_philistrierung, semester_aufnahme, semester_fusion';
    // A search text of nothing but separators finds nobody
    $conditions = $words === [] ? ['FALSE'] : [];

    foreach (array_keys($words) as $index) {
        $conditions[] = "CONCAT_WS(' ', " . $columns . ') LIKE :word' . $index;
    }

    $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . ' FROM base_person WHERE ' . implode(' AND ', $conditions) . ' ORDER BY name, vorname');

    foreach ($words as $index => $word) {
        $stmt->bindValue(':word' . $index, '%' . addcslashes($word, '%_\\') . '%');
    }

    $stmt->execute();
    $count = $stmt->rowCount();

    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Gefundene Personen (' . $count . ')</h2>';

    if ($count > 0) {
        printPersons($stmt, true);
    } else {
        echo '<p>Keine Personen gefunden.</p>';
    }

    echo '</section>';
} else {
    // Without group
    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_person WHERE gruppe = "" OR gruppe IS NULL');
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Mitglieder ohne Zuordnung</h2>';
        echo '<p>Die folgenden Mitglieder sind keiner Gruppe zugeordnet. Die Zuordnung kann von einem Internetwart vorgenommen werden.</p>';

        $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . ' FROM base_person WHERE gruppe = "" OR gruppe IS NULL ORDER BY name');
        printPersons($stmt);
        echo '</section>';
    }

    // Foxes
    $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'F'");
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Die Fuchsia (' . $count . ')</h2>';

        $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'F' ORDER BY name");
        printPersons($stmt);
        echo '</section>';
    }

    // Brothers
    $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'B'");
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Die Burschen (' . $count . ')</h2>';

        // Active brothers
        $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'B' AND (status IS NULL OR (status NOT LIKE '%ex loco%' AND status NOT LIKE '%Inaktiv%'))");
        $stmt->execute();
        $countActive = LibDb::fetchValue($stmt, 'number');

        if ($countActive > 0) {
            $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'B' AND (status IS NULL OR (status NOT LIKE '%ex loco%' AND status NOT LIKE '%Inaktiv%')) ORDER BY name");
            printPersons($stmt);
        }

        // Inactive brothers
        $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'B' AND (status LIKE '%ex loco%' OR status LIKE '%Inaktiv%')");
        $stmt->execute();
        $countInactiveExLoco = LibDb::fetchValue($stmt, 'number');

        if ($countInactiveExLoco > 0) {
            $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'B' AND (status LIKE '%ex loco%' OR status LIKE '%Inaktiv%') ORDER BY name");
            printPersons($stmt);
        }
        echo '</section>';
    }

    // Alumni
    $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'P'");
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Die alten Herren (' . $count . ')</h2>';

        $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'P' ORDER BY name");
        printPersons($stmt);
        echo '</section>';
    }

    if (LibGenericStorage::loadValueInCurrentModule('show_group_y')) {
        // Association friends
        $stmt = LibDb::prepare("SELECT COUNT(*) AS number FROM base_person WHERE gruppe = 'Y'");
        $stmt->execute();
        $count = LibDb::fetchValue($stmt, 'number');

        if ($count > 0) {
            echo '<section class="flex flex-col gap-4">';
            echo '<h2>Vereinsfreunde (' . $count . ')</h2>';

            $stmt = LibDb::prepare('SELECT ' . LibPerson::LIST_COLUMNS . " FROM base_person WHERE gruppe = 'Y' ORDER BY name");
            printPersons($stmt);
            echo '</section>';
        }
    }
}
