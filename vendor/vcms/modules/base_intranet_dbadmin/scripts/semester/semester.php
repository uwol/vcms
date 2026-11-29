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
use vcms\LibForm;
use vcms\LibImage;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


$action = '';

if (isset($_REQUEST['action'])) {
    $action = $_REQUEST['action'];
}

$semesterRow = [];

// Specify the fields of the table -> metadata
$board = ['senior', 'sen_dech', 'consenior', 'con_dech', 'fuchsmajor', 'fm_dech', 'fuchsmajor2', 'fm2_dech', 'scriptor', 'scr_dech', 'quaestor', 'quaes_dech', 'jubelsenior', 'jubelsen_dech'];
$ahv = ['ahv_senior', 'ahv_consenior', 'ahv_keilbeauftragter', 'ahv_scriptor', 'ahv_quaestor', 'ahv_beisitzer1', 'ahv_beisitzer2'];
$hv = ['hv_vorsitzender', 'hv_kassierer', 'hv_beisitzer1', 'hv_beisitzer2'];
$warte = [
    'archivar', 'ausflugswart',
    'bierwart', 'bootshauswart',
    'couleurartikelwart',
    'dachverbandsberichterstatter', 'datenpflegewart',
    'fechtwart', 'ferienordner', 'fotowart',
    'hauswart', 'huettenwart',
    'internetwart',
    'kuehlschrankwart',
    'musikwart',
    'redaktionswart',
    'sportwart', 'stammtischwart',
    'technikwart', 'thekenwart',
    'wichswart', 'wirtschaftskassenwart'];
$vorort = ['vop', 'vvop', 'vopxx', 'vopxxx', 'vopxxxx'];
$fields = array_merge(['semester'], $board, $ahv, $hv, $warte, $vorort);

// The administrative offices grant access to all accounts, so only an Internetwart may assign them
$adminOffices = ['internetwart', 'datenpflegewart'];
$isInternetwart = in_array('internetwart', LibAuth::getOffices());
$editableFields = $isInternetwart ? $fields : array_values(array_diff($fields, $adminOffices));

/**
*
* Perform different actions on the database, depending on the context
* defined by action
*
*/

// New semester, empty record
if ($action == 'blank') {
    $stmt = LibDb::prepare('SELECT * FROM base_semester ORDER BY SUBSTRING(semester,3) DESC LIMIT 0,1');
    $stmt->execute();
    $lastSemester = $stmt->fetch(PDO::FETCH_ASSOC);

    $semesterRow['semester'] = LibTime::getFollowingSemesterName();

    foreach ($board as $office) {
        $semesterRow[$office] = '';
    }

    foreach ($vorort as $office) {
        $semesterRow[$office] = '';
    }

    // Copy data over from the last semester
    foreach ($warte as $office) {
        $semesterRow[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
    }

    foreach ($ahv as $office) {
        $semesterRow[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
    }

    foreach ($hv as $office) {
        $semesterRow[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
    }
}
// Data was entered with blank, now being saved: INSERT
elseif ($action == 'insert') {
    if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    if (!LibTime::isValidSemesterString($_REQUEST['semester'])) {
        die('Das Format des Semesters '.LibString::protectXSS($_REQUEST['semester']).' ist nicht korrekt. Erlaubt sind z. B. SS2015 oder WS20152016.');
    }

    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', $_REQUEST['semester']);
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        LibMessages::addError('Das Semester ist bereits vorhanden.');
        $semesterRow = $_REQUEST;
    } else {
        $valueArray = $_REQUEST;

        // Without the Internetwart office, the administrative offices are copied from the last semester
        if (!$isInternetwart) {
            $stmt = LibDb::prepare('SELECT * FROM base_semester ORDER BY SUBSTRING(semester,3) DESC LIMIT 0,1');
            $stmt->execute();
            $lastSemester = $stmt->fetch(PDO::FETCH_ASSOC);

            foreach ($adminOffices as $office) {
                $valueArray[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
            }
        }

        $semesterRow = LibDb::insertRow($fields, $valueArray, 'base_semester', ['semester' => $_REQUEST['semester']]);
    }
}
// Existing member data is being modified: UPDATE
elseif ($action == 'update') {
    if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    if (!LibTime::isValidSemesterString($_REQUEST['semester'])) {
        die('Das Format des Semesters '.LibString::protectXSS($_REQUEST['semester']).' ist nicht korrekt. Erlaubt sind z. B. SS2015 oder WS20152016.');
    }

    $stmt = LibDb::prepare('SELECT * FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', $_REQUEST['semester']);
    $stmt->execute();
    $semesterRow = $stmt->fetch(PDO::FETCH_ASSOC);

    $semesterRow = LibDb::updateRow($editableFields, $_REQUEST, 'base_semester', ['semester' => $_REQUEST['semester']]);
}
// No action
else {
    $stmt = LibDb::prepare('SELECT * FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', $_REQUEST['semester']);
    $stmt->execute();
    $semesterRow = $stmt->fetch(PDO::FETCH_ASSOC);
}

// An unknown id
if (!is_array($semesterRow)) {
    echo '<h1>Semester</h1>';
    echo '<p>Das Semester existiert nicht.</p>';
    return;
}

// Perform image upload
// Was a file uploaded?
if (isset($_POST['formType']) && $_POST['formType'] == 'semesterCoverUpload') {
    if ($semesterRow['semester'] != '') {
        LibImage::saveSemesterCoverByFilesArray(LibValue::text($semesterRow['semester']), 'semestercover');
    }
} elseif (isset($_POST['action']) && $_POST['action'] == 'semesterCoverDelete') {
    if ($semesterRow['semester'] != '') {
        LibImage::deleteSemesterCover(LibValue::text($semesterRow['semester']));
    }
}


/**
*
* Introductory text
*
*/
echo '<h1>Semester</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<p>Hier können sämtliche Daten eines Semesters bearbeitet werden. Diese Seite ist nur für den Internetwart und den Datenpflegewart zugänglich, weil über die Vergabe von Vorstands- und Wartsposten im Semester die Zugangsberechtigungen geregelt werden. Die Ämter Internetwart und Datenpflegewart kann nur ein Internetwart vergeben.</p>';
echo '<hr />';

/**
*
* Deletion option
*
*/
if ($semesterRow['semester'] != '') {
    echo '<form method="post" action="index.php?pid=intranet_admin_semesters" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
    echo '<input type="hidden" name="action" value="delete" />';
    echo '<input type="hidden" name="semester" value="' .LibString::protectXSS($semesterRow['semester']). '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i> Datensatz löschen</button>';
    echo '</form>';
}

echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 sm:col-span-9">';


/**
*
* Start form output
*
*/
if ($action == 'blank') {
    $extraActionParam = "&amp;action=insert";
} else {
    $extraActionParam = "&amp;action=update";
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_admin_semester' .$extraActionParam. '" method="post">';
echo '<fieldset>';
echo '<input type="hidden" name="formType" value="semesterData" />';
echo '<input type="hidden" name="semester" value="' .LibString::protectXSS($semesterRow['semester']). '" />';

$semesterDisabled = false;

if ($action != 'blank') {
    $semesterDisabled = true;
}

LibForm::printTextInput('semester', 'Semester', $semesterRow['semester'], 'text', $semesterDisabled);

// Board
echo '<h2>Vorstand</h2>';
LibForm::printMembersDropDownBox('senior', 'Senior', LibValue::id($semesterRow['senior']));
LibForm::printBoolSelectBox('sen_dech', 'Senior Decharge', LibValue::id($semesterRow['sen_dech']));
LibForm::printMembersDropDownBox('consenior', 'Consenior', LibValue::id($semesterRow['consenior']));
LibForm::printBoolSelectBox('con_dech', 'Consenior Decharge', LibValue::id($semesterRow['con_dech']));
LibForm::printMembersDropDownBox('fuchsmajor', 'Fuchsmajor', LibValue::id($semesterRow['fuchsmajor']));
LibForm::printBoolSelectBox('fm_dech', 'Fuchsmajor Decharge', LibValue::id($semesterRow['fm_dech']));
LibForm::printMembersDropDownBox('scriptor', 'Scriptor', LibValue::id($semesterRow['scriptor']));
LibForm::printBoolSelectBox('scr_dech', 'Scriptor Decharge', LibValue::id($semesterRow['scr_dech']));
LibForm::printMembersDropDownBox('quaestor', 'Quaestor', LibValue::id($semesterRow['quaestor']));
LibForm::printBoolSelectBox('quaes_dech', 'Quaestor Decharge', LibValue::id($semesterRow['quaes_dech']));
LibForm::printMembersDropDownBox('jubelsenior', 'Jubelsenior', LibValue::id($semesterRow['jubelsenior']));
LibForm::printBoolSelectBox('jubelsen_dech', 'Jubelsenior Decharge', LibValue::id($semesterRow['jubelsen_dech']));
LibForm::printMembersDropDownBox('fuchsmajor2', 'Fuchsmajor 2', LibValue::id($semesterRow['fuchsmajor2']));
LibForm::printBoolSelectBox('fm2_dech', 'Fuchsmajor 2 Decharge', LibValue::id($semesterRow['fm2_dech']));

echo '<h2>Philister-Vorstand</h2>';
LibForm::printMembersDropDownBox('ahv_senior', 'AHV Senior', LibValue::id($semesterRow['ahv_senior']));
LibForm::printMembersDropDownBox('ahv_consenior', 'AHV Consenior', LibValue::id($semesterRow['ahv_consenior']));
LibForm::printMembersDropDownBox('ahv_keilbeauftragter', 'AHV Keilbeauftragter', LibValue::id($semesterRow['ahv_keilbeauftragter']));
LibForm::printMembersDropDownBox('ahv_scriptor', 'AHV Scriptor', LibValue::id($semesterRow['ahv_scriptor']));
LibForm::printMembersDropDownBox('ahv_quaestor', 'AHV Quaestor', LibValue::id($semesterRow['ahv_quaestor']));
LibForm::printMembersDropDownBox('ahv_beisitzer1', 'AHV Beisitzer 1', LibValue::id($semesterRow['ahv_beisitzer1']));
LibForm::printMembersDropDownBox('ahv_beisitzer2', 'AHV Beisitzer 2', LibValue::id($semesterRow['ahv_beisitzer2']));

echo '<h2>Hausvereins-Vorstand</h2>';
LibForm::printMembersDropDownBox('hv_vorsitzender', 'HV Vorsitzender', LibValue::id($semesterRow['hv_vorsitzender']));
LibForm::printMembersDropDownBox('hv_kassierer', 'HV Kassierer', LibValue::id($semesterRow['hv_kassierer']));
LibForm::printMembersDropDownBox('hv_beisitzer1', 'HV Beisitzer 1', LibValue::id($semesterRow['hv_beisitzer1']));
LibForm::printMembersDropDownBox('hv_beisitzer2', 'HV Beisitzer 2', LibValue::id($semesterRow['hv_beisitzer2']));

echo '<h2>Warte</h2>';
LibForm::printMembersDropDownBox('archivar', 'Archivar', LibValue::id($semesterRow['archivar']));
LibForm::printMembersDropDownBox('ausflugswart', 'Ausflugswart', LibValue::id($semesterRow['ausflugswart']));
LibForm::printMembersDropDownBox('bierwart', 'Bierwart', LibValue::id($semesterRow['bierwart']));
LibForm::printMembersDropDownBox('bootshauswart', 'Bootshauswart', LibValue::id($semesterRow['bootshauswart']));
LibForm::printMembersDropDownBox('couleurartikelwart', 'Couleurartikelwart', LibValue::id($semesterRow['couleurartikelwart']));
LibForm::printMembersDropDownBox('dachverbandsberichterstatter', 'Dachverbandsberichterstatter', LibValue::id($semesterRow['dachverbandsberichterstatter']));
LibForm::printMembersDropDownBox('datenpflegewart', 'Datenpflegewart', LibValue::id($semesterRow['datenpflegewart']), true, !$isInternetwart);
LibForm::printMembersDropDownBox('fechtwart', 'Fechtwart', LibValue::id($semesterRow['fechtwart']));
LibForm::printMembersDropDownBox('ferienordner', 'Ferienordner', LibValue::id($semesterRow['ferienordner']));
LibForm::printMembersDropDownBox('fotowart', 'Fotowart', LibValue::id($semesterRow['fotowart']));
LibForm::printMembersDropDownBox('hauswart', 'Hauswart', LibValue::id($semesterRow['hauswart']));
LibForm::printMembersDropDownBox('huettenwart', 'Hüttenwart', LibValue::id($semesterRow['huettenwart']));
LibForm::printMembersDropDownBox('internetwart', 'Internetwart', LibValue::id($semesterRow['internetwart']), true, !$isInternetwart);
LibForm::printMembersDropDownBox('kuehlschrankwart', 'Kühlschrankwart', LibValue::id($semesterRow['kuehlschrankwart']));
LibForm::printMembersDropDownBox('musikwart', 'Musikwart', LibValue::id($semesterRow['musikwart']));
LibForm::printMembersDropDownBox('redaktionswart', 'Redaktionswart', LibValue::id($semesterRow['redaktionswart']));
LibForm::printMembersDropDownBox('sportwart', 'Sportwart', LibValue::id($semesterRow['sportwart']));
LibForm::printMembersDropDownBox('stammtischwart', 'Stammtischwart', LibValue::id($semesterRow['stammtischwart']));
LibForm::printMembersDropDownBox('technikwart', 'Technikwart', LibValue::id($semesterRow['technikwart']));
LibForm::printMembersDropDownBox('thekenwart', 'Thekenwart', LibValue::id($semesterRow['thekenwart']));
LibForm::printMembersDropDownBox('wirtschaftskassenwart', 'Wirtschaftskassenwart', LibValue::id($semesterRow['wirtschaftskassenwart']));
LibForm::printMembersDropDownBox('wichswart', 'Wichswart', LibValue::id($semesterRow['wichswart']));

LibForm::printMembersDropDownBox('vop', 'VOP', LibValue::id($semesterRow['vop']));
LibForm::printMembersDropDownBox('vvop', 'VVOP', LibValue::id($semesterRow['vvop']));
LibForm::printMembersDropDownBox('vopxx', 'VOPxx', LibValue::id($semesterRow['vopxx']));
LibForm::printMembersDropDownBox('vopxxx', 'VOPxxx', LibValue::id($semesterRow['vopxxx']));
LibForm::printMembersDropDownBox('vopxxxx', 'VOPxxxx', LibValue::id($semesterRow['vopxxxx']));

echo '<input type="hidden" name="form_complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

echo '</div>';
echo '<div class="col-span-12 sm:col-span-3 flex flex-col gap-4 empty:hidden">';

/**
*
* Show photo form
*
*/
if ($action != 'blank' && $semesterRow['semester'] != '') {
    echo '<div class="block mx-auto">';
    echo '<div class="img-box">';

    $hasSemesterCover = LibTime::hasSemesterCover(LibValue::text($semesterRow['semester']));

    if ($hasSemesterCover) {
        echo '<span class="delete-icon-box">';
        echo '<form method="post" action="index.php?pid=intranet_admin_semester" class="inline" onsubmit="return confirm(\'Willst Du das Semestercover wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="semesterCoverDelete" />';
        echo '<input type="hidden" name="semester" value="' .LibString::protectXSS($semesterRow['semester']). '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
        echo '</span>';
    }

    echo LibTime::getSemesterCoverString(LibValue::text($semesterRow['semester']));
    echo '</div>';
    echo '</div>';

    //image upload form
    echo '<form method="post" enctype="multipart/form-data" action="index.php?pid=intranet_admin_semester&amp;semester='. LibString::protectXSS($semesterRow['semester']) .'" class="text-center">';
    echo '<input type="hidden" name="formType" value="semesterCoverUpload" />';
    LibForm::printFileUpload('semestercover', 'Semestercover hochladen', false, false, [], ['image/jpeg']);
    echo '</form>';
}

echo '</div>';
echo '</div>';
