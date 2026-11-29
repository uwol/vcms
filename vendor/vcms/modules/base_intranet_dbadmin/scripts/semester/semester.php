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

// A new record is opened with a link, every change arrives by POST
if (isset($_POST['action'])) {
    $action = $_POST['action'];
} elseif (($_GET['action'] ?? '') == 'blank') {
    $action = 'blank';
}

$semester = [];

// The office columns of base_semester, by group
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
$vorort = ['vop', 'vovp', 'vopxx', 'vopxxx', 'vopxxxx'];
$fields = array_merge(['semester'], $board, $ahv, $hv, $warte, $vorort);

// The administrative offices grant access to all accounts, so only an Internetwart may assign them
$adminOffices = ['internetwart', 'datenpflegewart'];
$isInternetwart = in_array('internetwart', LibAuth::getOffices());
$editableFields = $isInternetwart ? $fields : array_values(array_diff($fields, $adminOffices));

// New semester, empty record
if ($action == 'blank') {
    $stmt = LibDb::prepare('SELECT ' . implode(', ', array_merge($warte, $ahv, $hv)) . ' FROM base_semester ORDER BY SUBSTRING(semester,3) DESC LIMIT 0,1');
    $stmt->execute();
    $lastSemester = $stmt->fetch(PDO::FETCH_ASSOC);

    $semester['semester'] = LibTime::getFollowingSemesterName();

    foreach ($board as $office) {
        $semester[$office] = '';
    }

    foreach ($vorort as $office) {
        $semester[$office] = '';
    }

    // Copy data over from the last semester
    foreach ($warte as $office) {
        $semester[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
    }

    foreach ($ahv as $office) {
        $semester[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
    }

    foreach ($hv as $office) {
        $semester[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
    }
}
// Save the form opened with blank as a new record
elseif ($action == 'insert') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    if (!LibTime::isValidSemesterString($_POST['semester'])) {
        die('Das Format des Semesters ' . LibString::protectXSS($_POST['semester']) . ' ist nicht korrekt. Erlaubt sind z. B. SS2015 oder WS20152016.');
    }

    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', $_POST['semester']);
    $stmt->execute();
    $count = LibDb::fetchValue($stmt, 'number');

    if ($count > 0) {
        LibMessages::addError('Das Semester ist bereits vorhanden.');
        $semester = $_POST;
        // Show the form as a new record again, so that saving it cannot overwrite the existing semester
        $action = 'blank';
    } else {
        $values = $_POST;

        // Without the Internetwart office, the administrative offices are copied from the last semester
        if (!$isInternetwart) {
            $stmt = LibDb::prepare('SELECT ' . implode(', ', $adminOffices) . ' FROM base_semester ORDER BY SUBSTRING(semester,3) DESC LIMIT 0,1');
            $stmt->execute();
            $lastSemester = $stmt->fetch(PDO::FETCH_ASSOC);

            foreach ($adminOffices as $office) {
                $values[$office] = is_array($lastSemester) ? $lastSemester[$office] : '';
            }
        }

        $semester = LibDb::insertRow($fields, $values, 'base_semester', ['semester' => $_POST['semester']]);
    }
}
// Existing data is being modified
elseif ($action == 'update') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    if (!LibTime::isValidSemesterString($_POST['semester'])) {
        die('Das Format des Semesters ' . LibString::protectXSS($_POST['semester']) . ' ist nicht korrekt. Erlaubt sind z. B. SS2015 oder WS20152016.');
    }

    $stmt = LibDb::prepare('SELECT semester FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', $_POST['semester']);
    $stmt->execute();
    $semester = $stmt->fetch(PDO::FETCH_ASSOC);

    $semester = LibDb::updateRow($editableFields, $_POST, 'base_semester', ['semester' => $_POST['semester']]);
} else {
    $stmt = LibDb::prepare('SELECT ' . implode(', ', $fields) . ' FROM base_semester WHERE semester=:semester');
    $stmt->bindValue(':semester', $_REQUEST['semester']);
    $stmt->execute();
    $semester = $stmt->fetch(PDO::FETCH_ASSOC);
}

// An unknown id
if (!is_array($semester)) {
    echo '<h1>Semester</h1>';
    echo '<p>Das Semester existiert nicht.</p>';
    return;
}

// Upload or delete the semester cover
if (isset($_POST['form']) && $_POST['form'] == 'cover') {
    if ($semester['semester'] != '') {
        LibImage::saveSemesterCoverByFilesArray(LibValue::text($semester['semester']), 'semestercover');
    }
} elseif (isset($_POST['action']) && $_POST['action'] == 'semesterCoverDelete') {
    if ($semester['semester'] != '') {
        LibImage::deleteSemesterCover(LibValue::text($semester['semester']));
    }
}

echo '<h1>Semester</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<p>Hier können sämtliche Daten eines Semesters bearbeitet werden. Diese Seite ist nur für den Internetwart und den Datenpflegewart zugänglich, weil über die Vergabe von Vorstands- und Wartsposten im Semester die Zugangsberechtigungen geregelt werden. Die Ämter Internetwart und Datenpflegewart kann nur ein Internetwart vergeben.</p>';
echo '<hr />';

if ($action != 'blank' && $semester['semester'] != '') {
    echo '<form method="post" action="index.php?pid=intranet_admin_semesters" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
    echo '<input type="hidden" name="action" value="delete" />';
    echo '<input type="hidden" name="semester" value="' . LibString::protectXSS($semester['semester']) . '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i> Datensatz löschen</button>';
    echo '</form>';
}

echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 sm:col-span-9">';

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_admin_semester" method="post">';
echo '<fieldset>';
echo '<input type="hidden" name="form" value="data" />';
echo '<input type="hidden" name="action" value="' . ($action == 'blank' ? 'insert' : 'update') . '" />';
echo '<input type="hidden" name="semester" value="' . LibString::protectXSS($semester['semester']) . '" />';

$semesterDisabled = false;

if ($action != 'blank') {
    $semesterDisabled = true;
}

LibForm::printTextInput('semester', 'Semester', $semester['semester'], 'text', $semesterDisabled);

echo '<h2>Vorstand</h2>';
LibForm::printMembersDropDownBox('senior', 'Senior', LibValue::id($semester['senior']));
LibForm::printBoolSelectBox('sen_dech', 'Senior Decharge', LibValue::id($semester['sen_dech']));
LibForm::printMembersDropDownBox('consenior', 'Consenior', LibValue::id($semester['consenior']));
LibForm::printBoolSelectBox('con_dech', 'Consenior Decharge', LibValue::id($semester['con_dech']));
LibForm::printMembersDropDownBox('fuchsmajor', 'Fuchsmajor', LibValue::id($semester['fuchsmajor']));
LibForm::printBoolSelectBox('fm_dech', 'Fuchsmajor Decharge', LibValue::id($semester['fm_dech']));
LibForm::printMembersDropDownBox('scriptor', 'Scriptor', LibValue::id($semester['scriptor']));
LibForm::printBoolSelectBox('scr_dech', 'Scriptor Decharge', LibValue::id($semester['scr_dech']));
LibForm::printMembersDropDownBox('quaestor', 'Quaestor', LibValue::id($semester['quaestor']));
LibForm::printBoolSelectBox('quaes_dech', 'Quaestor Decharge', LibValue::id($semester['quaes_dech']));
LibForm::printMembersDropDownBox('jubelsenior', 'Jubelsenior', LibValue::id($semester['jubelsenior']));
LibForm::printBoolSelectBox('jubelsen_dech', 'Jubelsenior Decharge', LibValue::id($semester['jubelsen_dech']));
LibForm::printMembersDropDownBox('fuchsmajor2', 'Fuchsmajor 2', LibValue::id($semester['fuchsmajor2']));
LibForm::printBoolSelectBox('fm2_dech', 'Fuchsmajor 2 Decharge', LibValue::id($semester['fm2_dech']));

echo '<h2>Philister-Vorstand</h2>';
LibForm::printMembersDropDownBox('ahv_senior', 'AHV Senior', LibValue::id($semester['ahv_senior']));
LibForm::printMembersDropDownBox('ahv_consenior', 'AHV Consenior', LibValue::id($semester['ahv_consenior']));
LibForm::printMembersDropDownBox('ahv_keilbeauftragter', 'AHV Keilbeauftragter', LibValue::id($semester['ahv_keilbeauftragter']));
LibForm::printMembersDropDownBox('ahv_scriptor', 'AHV Scriptor', LibValue::id($semester['ahv_scriptor']));
LibForm::printMembersDropDownBox('ahv_quaestor', 'AHV Quaestor', LibValue::id($semester['ahv_quaestor']));
LibForm::printMembersDropDownBox('ahv_beisitzer1', 'AHV Beisitzer 1', LibValue::id($semester['ahv_beisitzer1']));
LibForm::printMembersDropDownBox('ahv_beisitzer2', 'AHV Beisitzer 2', LibValue::id($semester['ahv_beisitzer2']));

echo '<h2>Hausvereins-Vorstand</h2>';
LibForm::printMembersDropDownBox('hv_vorsitzender', 'HV Vorsitzender', LibValue::id($semester['hv_vorsitzender']));
LibForm::printMembersDropDownBox('hv_kassierer', 'HV Kassierer', LibValue::id($semester['hv_kassierer']));
LibForm::printMembersDropDownBox('hv_beisitzer1', 'HV Beisitzer 1', LibValue::id($semester['hv_beisitzer1']));
LibForm::printMembersDropDownBox('hv_beisitzer2', 'HV Beisitzer 2', LibValue::id($semester['hv_beisitzer2']));

echo '<h2>Warte</h2>';
LibForm::printMembersDropDownBox('archivar', 'Archivar', LibValue::id($semester['archivar']));
LibForm::printMembersDropDownBox('ausflugswart', 'Ausflugswart', LibValue::id($semester['ausflugswart']));
LibForm::printMembersDropDownBox('bierwart', 'Bierwart', LibValue::id($semester['bierwart']));
LibForm::printMembersDropDownBox('bootshauswart', 'Bootshauswart', LibValue::id($semester['bootshauswart']));
LibForm::printMembersDropDownBox('couleurartikelwart', 'Couleurartikelwart', LibValue::id($semester['couleurartikelwart']));
LibForm::printMembersDropDownBox('dachverbandsberichterstatter', 'Dachverbandsberichterstatter', LibValue::id($semester['dachverbandsberichterstatter']));
LibForm::printMembersDropDownBox('datenpflegewart', 'Datenpflegewart', LibValue::id($semester['datenpflegewart']), true, !$isInternetwart);
LibForm::printMembersDropDownBox('fechtwart', 'Fechtwart', LibValue::id($semester['fechtwart']));
LibForm::printMembersDropDownBox('ferienordner', 'Ferienordner', LibValue::id($semester['ferienordner']));
LibForm::printMembersDropDownBox('fotowart', 'Fotowart', LibValue::id($semester['fotowart']));
LibForm::printMembersDropDownBox('hauswart', 'Hauswart', LibValue::id($semester['hauswart']));
LibForm::printMembersDropDownBox('huettenwart', 'Hüttenwart', LibValue::id($semester['huettenwart']));
LibForm::printMembersDropDownBox('internetwart', 'Internetwart', LibValue::id($semester['internetwart']), true, !$isInternetwart);
LibForm::printMembersDropDownBox('kuehlschrankwart', 'Kühlschrankwart', LibValue::id($semester['kuehlschrankwart']));
LibForm::printMembersDropDownBox('musikwart', 'Musikwart', LibValue::id($semester['musikwart']));
LibForm::printMembersDropDownBox('redaktionswart', 'Redaktionswart', LibValue::id($semester['redaktionswart']));
LibForm::printMembersDropDownBox('sportwart', 'Sportwart', LibValue::id($semester['sportwart']));
LibForm::printMembersDropDownBox('stammtischwart', 'Stammtischwart', LibValue::id($semester['stammtischwart']));
LibForm::printMembersDropDownBox('technikwart', 'Technikwart', LibValue::id($semester['technikwart']));
LibForm::printMembersDropDownBox('thekenwart', 'Thekenwart', LibValue::id($semester['thekenwart']));
LibForm::printMembersDropDownBox('wirtschaftskassenwart', 'Wirtschaftskassenwart', LibValue::id($semester['wirtschaftskassenwart']));
LibForm::printMembersDropDownBox('wichswart', 'Wichswart', LibValue::id($semester['wichswart']));

LibForm::printMembersDropDownBox('vop', 'VOP', LibValue::id($semester['vop']));
LibForm::printMembersDropDownBox('vovp', 'VOVP', LibValue::id($semester['vovp']));
LibForm::printMembersDropDownBox('vopxx', 'VOPxx', LibValue::id($semester['vopxx']));
LibForm::printMembersDropDownBox('vopxxx', 'VOPxxx', LibValue::id($semester['vopxxx']));
LibForm::printMembersDropDownBox('vopxxxx', 'VOPxxxx', LibValue::id($semester['vopxxxx']));

echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

echo '</div>';
echo '<div class="col-span-12 sm:col-span-3 flex flex-col gap-4 empty:hidden">';

if ($action != 'blank' && $semester['semester'] != '') {
    echo '<div class="block mx-auto">';
    echo '<div class="img-box">';

    $hasSemesterCover = LibTime::hasSemesterCover(LibValue::text($semester['semester']));

    if ($hasSemesterCover) {
        echo '<span class="delete-icon-box">';
        echo '<form method="post" action="index.php?pid=intranet_admin_semester" class="inline" onsubmit="return confirm(\'Willst Du das Semestercover wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="semesterCoverDelete" />';
        echo '<input type="hidden" name="semester" value="' . LibString::protectXSS($semester['semester']) . '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
        echo '</span>';
    }

    echo LibTime::getSemesterCoverString(LibValue::text($semester['semester']));
    echo '</div>';
    echo '</div>';

    echo '<form method="post" enctype="multipart/form-data" action="index.php?pid=intranet_admin_semester&amp;semester=' . LibString::protectXSS($semester['semester']) . '" class="text-center">';
    echo '<input type="hidden" name="form" value="cover" />';
    LibForm::printFileUpload('semestercover', 'Semestercover hochladen', false, false, [], ['image/jpeg']);
    echo '</form>';
}

echo '</div>';
echo '</div>';
