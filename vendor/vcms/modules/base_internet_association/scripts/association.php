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
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (isset($_GET['id'])) {
    $stmt = LibDb::prepare('SELECT * FROM base_verein WHERE id=:id');
    $stmt->bindValue(':id', $_GET['id'], PDO::PARAM_INT);
    $stmt->execute();
    $associationRow = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!is_array($associationRow)) {
        echo '<h1>Verein</h1>';
        echo '<p>Der Verein existiert nicht.</p>';
        return;
    }

    echo '<h1>' .LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($associationRow['id']))). '</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<div class="grid grid-cols-12 gap-6">';
    echo '<div class="col-span-12 sm:col-span-9 flex flex-col gap-6">';

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<address>';

    if ($associationRow['zusatz1']) {
        echo LibString::protectXSS($associationRow['zusatz1']). '<br />';
    }

    if ($associationRow['strasse1']) {
        echo LibString::protectXSS($associationRow['strasse1']). '<br />';
    }

    if ($associationRow['ort1']) {
        echo LibString::protectXSS($associationRow['plz1']). ' ' .LibString::protectXSS($associationRow['ort1']). '<br />';
    }

    if ($associationRow['land1']) {
        echo LibString::protectXSS($associationRow['land1']). '<br />';
    }

    if ($associationRow['telefon1']) {
        echo LibString::protectXSS($associationRow['telefon1']). '<br />';
    }

    if ($associationRow['webseite']) {
        $website = LibString::assureHttpScheme($associationRow['webseite']);

        echo '<a href="' .LibString::protectXSS($website). '">' .LibString::protectXSS($website). '</a><br />';
    }

    echo '</address>';
    echo '</div>';
    echo '</div>';


    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    if ($associationRow['farbe1']) {
        echo '<div>';
        echo '<div style="width:50px">';
        echo '<div style="height:10px;background-color:' .LibAssociation::getColor(LibValue::text($associationRow['farbe1'])). '"></div>';

        if ($associationRow['farbe2']) {
            echo '<div style="height:10px;background-color:' .LibAssociation::getColor(LibValue::text($associationRow['farbe2'])). '"></div>';
        }

        if ($associationRow['farbe3']) {
            echo '<div style="height:10px;background-color:' .LibAssociation::getColor(LibValue::text($associationRow['farbe3'])). '"></div>';
        }

        if ($associationRow['farbe4']) {
            echo '<div style="height:10px;background-color:' .LibAssociation::getColor(LibValue::text($associationRow['farbe4'])). '"></div>';
        }

        echo '</div>';

        echo '<p>';
        echo LibString::protectXSS($associationRow['farbe1']). ' ' .LibString::protectXSS($associationRow['farbe2']). ' ' .LibString::protectXSS($associationRow['farbe3']);
        echo '</p>';
        echo '</div>';
    }

    echo '<p>';

    if ($associationRow['datum_gruendung']) {
        echo 'Gründung ';
        echo LibAssociation::getFoundationString(LibValue::text($associationRow['datum_gruendung']));
        echo '<br />';
    }

    if ($associationRow['dachverband']) {
        echo 'Dachverband: ' .LibString::protectXSS($associationRow['dachverband']). '<br />';
    }

    if ($associationRow['dachverbandnr']) {
        echo 'Nr.: ' .LibString::protectXSS($associationRow['dachverbandnr']). '<br />';
    }

    $activeString = '';

    if ($associationRow['aktivitas'] == 1) {
        $activeString = ' !';
    }

    if ($associationRow['kuerzel']) {
        echo 'Kürzel: ' .LibString::protectXSS($associationRow['kuerzel']) . $activeString. '<br />';
    }

    if ($associationRow['aktivitas'] == 1) {
        echo 'Aktivitas: Ja<br />';
    } else {
        echo 'Aktivitas: Nein<br />';
    }

    if ($associationRow['ahahschaft'] == 1) {
        echo 'Altherrenschaft: Ja<br />';
    } else {
        echo 'Altherrenschaft: Nein<br />';
    }

    if ($associationRow['mutterverein']) {
        echo 'Mutter: ';
        echo '<a href="index.php?pid=verein&amp;id=' .$associationRow['mutterverein']. '">';
        echo LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($associationRow['mutterverein']))). '</a>';
        echo '<br />';
    }

    if ($associationRow['fusioniertin']) {
        echo 'Fusioniert in: ';
        echo '<a href="index.php?pid=verein&amp;id=' .$associationRow['fusioniertin']. '">';
        echo LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($associationRow['fusioniertin']))). '</a>';
        echo '<br />';
    }

    $daughtersString = LibAssociation::getDaughtersString(LibValue::id($associationRow['id']), 'verein');

    if ($daughtersString) {
        echo 'Töchter: ' .$daughtersString. '<br />';
    }

    $mergedString = LibAssociation::getMergedString(LibValue::id($associationRow['id']), 'verein');

    if ($mergedString) {
        echo 'Fusioniert aus: ' .$mergedString. '<br />';
    }

    if ($associationRow['wahlspruch']) {
        echo 'Wahlspruch: ' .LibString::protectXSS($associationRow['wahlspruch']). '<br />';
    }

    echo '</p>';
    echo '</div>';
    echo '</div>';


    if ($associationRow['farbenstrophe']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Farbenstrophe</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $associationRow['farbenstrophe']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($associationRow['farbenstrophe_inoffiziell']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Inoffizielle Farbenstrophe</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $associationRow['farbenstrophe_inoffiziell']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($associationRow['fuchsenstrophe']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Fuchsenstrophe</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $associationRow['fuchsenstrophe']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($associationRow['bundeslied']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Bundeslied</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $associationRow['bundeslied']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($associationRow['beschreibung']) {
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $associationRow['beschreibung']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';

    echo '<div class="col-span-12 sm:col-span-3">';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    $imagePaths = [];

    $filePathZirkelSvg = 'custom/vereine/zirkel/' .$associationRow['id']. '.svg';
    $filePathZirkelGif = 'custom/vereine/zirkel/' .$associationRow['id']. '.gif';

    if (is_file($filePathZirkelSvg)) {
        $imagePaths['Zirkel'] = $filePathZirkelSvg;
    } elseif (is_file($filePathZirkelGif)) {
        $imagePaths['Zirkel'] = $filePathZirkelGif;
    }

    $filePathWappenSvg = 'custom/vereine/wappen/' .$associationRow['id']. '.svg';
    $filePathWappenJpg = 'custom/vereine/wappen/' .$associationRow['id']. '.jpg';

    if (is_file($filePathWappenSvg)) {
        $imagePaths['Wappen'] = $filePathWappenSvg;
    } elseif (is_file($filePathWappenJpg)) {
        $imagePaths['Wappen'] = $filePathWappenJpg;
    }

    $filePathHausJpg = 'custom/vereine/haus/' .$associationRow['id']. '.jpg';

    if (is_file($filePathHausJpg)) {
        $imagePaths['Haus'] = $filePathHausJpg;
    }

    foreach ($imagePaths as $imageAlt => $imagePath) {
        echo '<img src="' .$imagePath. '" alt="' .$imageAlt. '" class="max-w-full h-auto block mx-auto" />';
    }

    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '</div>';


    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_verein_mitgliedschaft, base_person WHERE base_verein_mitgliedschaft.verein = :verein AND base_verein_mitgliedschaft.mitglied = base_person.id');
    $stmt->bindValue(':verein', $associationRow['id'], PDO::PARAM_INT);
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Mitglieder</h2>';

        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<div class="persons-grid">';

        $stmt = LibDb::prepare('SELECT base_verein_mitgliedschaft.mitglied, base_verein_mitgliedschaft.ehrenmitglied, base_person.gruppe FROM base_verein_mitgliedschaft, base_person WHERE base_verein_mitgliedschaft.verein = :verein AND base_verein_mitgliedschaft.mitglied = base_person.id ORDER BY base_verein_mitgliedschaft.ehrenmitglied DESC, base_person.name ASC');
        $stmt->bindValue(':verein', $associationRow['id'], PDO::PARAM_INT);
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            echo '<div class="persons-grid-element">';

            echo '<div>';
            echo LibPerson::getSignature(LibValue::id($row['mitglied']));
            echo '</div>';

            echo '<div class="persons-grid-description">';
            echo LibString::protectXSS(LibPerson::getNameString(LibValue::id($row['mitglied']), 0));

            if ($row['ehrenmitglied'] == 1) {
                echo '<p>Ehrenmitglied</p>';
            }

            echo '</div>';
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }
}
