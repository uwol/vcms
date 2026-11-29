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
    $stmt = LibDb::prepare('SELECT id, kuerzel, aktivitas, ahahschaft, dachverband, dachverbandnr, zusatz1, strasse1, ort1, plz1, land1, telefon1, mutterverein, fusioniertin, datum_gruendung, webseite, wahlspruch, farbenstrophe, farbenstrophe_inoffiziell, fuchsenstrophe, bundeslied, farbe1, farbe2, farbe3, farbe4, beschreibung FROM base_verein WHERE id=:id');
    $stmt->bindValue(':id', $_GET['id'], PDO::PARAM_INT);
    $stmt->execute();
    $association = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!is_array($association)) {
        echo '<h1>Verein</h1>';
        echo '<p>Der Verein existiert nicht.</p>';
        return;
    }

    echo '<h1>' . LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($association['id']))) . '</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<div class="grid grid-cols-12 gap-6">';
    echo '<div class="col-span-12 sm:col-span-9 flex flex-col gap-6">';

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<address>';

    if ($association['zusatz1']) {
        echo LibString::protectXSS($association['zusatz1']) . '<br />';
    }

    if ($association['strasse1']) {
        echo LibString::protectXSS($association['strasse1']) . '<br />';
    }

    if ($association['ort1']) {
        echo LibString::protectXSS($association['plz1']) . ' ' . LibString::protectXSS($association['ort1']) . '<br />';
    }

    if ($association['land1']) {
        echo LibString::protectXSS($association['land1']) . '<br />';
    }

    if ($association['telefon1']) {
        echo LibString::protectXSS($association['telefon1']) . '<br />';
    }

    if ($association['webseite']) {
        $website = LibString::assureHttpScheme($association['webseite']);

        echo '<a href="' . LibString::protectXSS($website) . '">' . LibString::protectXSS($website) . '</a><br />';
    }

    echo '</address>';
    echo '</div>';
    echo '</div>';

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    if ($association['farbe1']) {
        echo '<div>';
        echo '<div style="width:50px">';
        echo '<div style="height:10px;background-color:' . LibAssociation::getColor(LibValue::text($association['farbe1'])) . '"></div>';

        if ($association['farbe2']) {
            echo '<div style="height:10px;background-color:' . LibAssociation::getColor(LibValue::text($association['farbe2'])) . '"></div>';
        }

        if ($association['farbe3']) {
            echo '<div style="height:10px;background-color:' . LibAssociation::getColor(LibValue::text($association['farbe3'])) . '"></div>';
        }

        if ($association['farbe4']) {
            echo '<div style="height:10px;background-color:' . LibAssociation::getColor(LibValue::text($association['farbe4'])) . '"></div>';
        }

        echo '</div>';

        echo '<p>';
        echo LibString::protectXSS($association['farbe1']) . ' ' . LibString::protectXSS($association['farbe2']) . ' ' . LibString::protectXSS($association['farbe3']);
        echo '</p>';
        echo '</div>';
    }

    echo '<p>';

    if ($association['datum_gruendung']) {
        echo 'Gründung ';
        echo LibAssociation::getFoundationString(LibValue::text($association['datum_gruendung']));
        echo '<br />';
    }

    if ($association['dachverband']) {
        echo 'Dachverband: ' . LibString::protectXSS($association['dachverband']) . '<br />';
    }

    if ($association['dachverbandnr']) {
        echo 'Nr.: ' . LibString::protectXSS($association['dachverbandnr']) . '<br />';
    }

    $activeString = '';

    if ($association['aktivitas'] == 1) {
        $activeString = ' !';
    }

    if ($association['kuerzel']) {
        echo 'Kürzel: ' . LibString::protectXSS($association['kuerzel']) . $activeString . '<br />';
    }

    if ($association['aktivitas'] == 1) {
        echo 'Aktivitas: Ja<br />';
    } else {
        echo 'Aktivitas: Nein<br />';
    }

    if ($association['ahahschaft'] == 1) {
        echo 'Altherrenschaft: Ja<br />';
    } else {
        echo 'Altherrenschaft: Nein<br />';
    }

    if ($association['mutterverein']) {
        echo 'Mutter: ';
        echo '<a href="index.php?pid=verein&amp;id=' . $association['mutterverein'] . '">';
        echo LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($association['mutterverein']))) . '</a>';
        echo '<br />';
    }

    if ($association['fusioniertin']) {
        echo 'Fusioniert in: ';
        echo '<a href="index.php?pid=verein&amp;id=' . $association['fusioniertin'] . '">';
        echo LibString::protectXSS(LibAssociation::getAssociationNameString(LibValue::id($association['fusioniertin']))) . '</a>';
        echo '<br />';
    }

    $daughters = LibAssociation::getDaughtersString(LibValue::id($association['id']), 'verein');

    if ($daughters) {
        echo 'Töchter: ' . $daughters . '<br />';
    }

    $merged = LibAssociation::getMergedString(LibValue::id($association['id']), 'verein');

    if ($merged) {
        echo 'Fusioniert aus: ' . $merged . '<br />';
    }

    if ($association['wahlspruch']) {
        echo 'Wahlspruch: ' . LibString::protectXSS($association['wahlspruch']) . '<br />';
    }

    echo '</p>';
    echo '</div>';
    echo '</div>';

    if ($association['farbenstrophe']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Farbenstrophe</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $association['farbenstrophe']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($association['farbenstrophe_inoffiziell']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Inoffizielle Farbenstrophe</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $association['farbenstrophe_inoffiziell']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($association['fuchsenstrophe']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Fuchsenstrophe</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $association['fuchsenstrophe']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($association['bundeslied']) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h3>Bundeslied</h3>';
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $association['bundeslied']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
        echo '</section>';
    }

    if ($association['beschreibung']) {
        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<p>';
        echo nl2br(LibString::protectXSS((string) $association['beschreibung']));
        echo '</p>';
        echo '</div>';
        echo '</div>';
    }

    echo '</div>';

    echo '<div class="col-span-12 sm:col-span-3">';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    $images = [];

    $filePathZirkelSvg = 'custom/vereine/zirkel/' . $association['id'] . '.svg';
    $filePathZirkelGif = 'custom/vereine/zirkel/' . $association['id'] . '.gif';

    if (is_file($filePathZirkelSvg)) {
        $images['Zirkel'] = $filePathZirkelSvg;
    } elseif (is_file($filePathZirkelGif)) {
        $images['Zirkel'] = $filePathZirkelGif;
    }

    $filePathWappenSvg = 'custom/vereine/wappen/' . $association['id'] . '.svg';
    $filePathWappenJpg = 'custom/vereine/wappen/' . $association['id'] . '.jpg';

    if (is_file($filePathWappenSvg)) {
        $images['Wappen'] = $filePathWappenSvg;
    } elseif (is_file($filePathWappenJpg)) {
        $images['Wappen'] = $filePathWappenJpg;
    }

    $filePathHausJpg = 'custom/vereine/haus/' . $association['id'] . '.jpg';

    if (is_file($filePathHausJpg)) {
        $images['Haus'] = $filePathHausJpg;
    }

    foreach ($images as $alt => $path) {
        echo '<img loading="lazy" decoding="async" src="' . $path . '" alt="' . $alt . '" class="max-w-full h-auto block mx-auto" />';
    }

    echo '</div>';
    echo '</div>';
    echo '</div>';

    echo '</div>';

    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_verein_mitgliedschaft, base_person WHERE base_verein_mitgliedschaft.verein = :verein AND base_verein_mitgliedschaft.mitglied = base_person.id');
    $stmt->bindValue(':verein', $association['id'], PDO::PARAM_INT);
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        echo '<section class="flex flex-col gap-4">';
        echo '<h2>Mitglieder</h2>';

        echo '<div class="ui-card">';
        echo '<div class="ui-card-body">';
        echo '<div class="persons-grid">';

        $stmt = LibDb::prepare('SELECT base_verein_mitgliedschaft.mitglied, base_verein_mitgliedschaft.ehrenmitglied, base_person.gruppe FROM base_verein_mitgliedschaft, base_person WHERE base_verein_mitgliedschaft.verein = :verein AND base_verein_mitgliedschaft.mitglied = base_person.id ORDER BY base_verein_mitgliedschaft.ehrenmitglied DESC, base_person.name ASC');
        $stmt->bindValue(':verein', $association['id'], PDO::PARAM_INT);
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
