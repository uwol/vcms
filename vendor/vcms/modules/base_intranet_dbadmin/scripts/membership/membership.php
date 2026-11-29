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
use vcms\LibIcon;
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

$association = '';
if (isset($_REQUEST['verein'])) {
    $association = $_REQUEST['verein'];
}

$member = '';
if (isset($_REQUEST['mitglied'])) {
    $member = $_REQUEST['mitglied'];
}

$membership = [];
// The columns edited by the form
$fields = ['mitglied', 'verein', 'ehrenmitglied', 'semester_reception', 'semester_philistrierung'];

// New membership, empty record
if ($action == 'blank') {
    foreach ($fields as $field) {
        $membership[$field] = '';
    }
}
// Save the form opened with blank as a new record
elseif ($action == 'insert') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $error = false;

    if ($_POST['semester_reception'] != '' && !LibTime::isValidSemesterString($_POST['semester_reception'])) {
        LibMessages::addError('Das Receptionssemester ist falsch formatiert.');
        $error = true;
    }

    if ($_POST['semester_philistrierung'] != '' && !LibTime::isValidSemesterString($_POST['semester_philistrierung'])) {
        LibMessages::addError('Das Philistrierungssemester ist falsch formatiert.');
        $error = true;
    }

    // Member and association form the primary key, a second insert would fail in the database
    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM base_verein_mitgliedschaft WHERE verein=:verein AND mitglied=:mitglied');
    $stmt->bindValue(':verein', $association, PDO::PARAM_INT);
    $stmt->bindValue(':mitglied', $member, PDO::PARAM_INT);
    $stmt->execute();

    if (LibDb::fetchValue($stmt, 'number') > 0) {
        LibMessages::addError('Das Mitglied ist bereits in diesem Verein eingetragen.');
        $error = true;
    }

    if ($error) {
        $membership = $_POST;
        // Show the form as a new record again, there is no row to update yet
        $action = 'blank';
    } else {
        $membership = LibDb::insertRow($fields, $_POST, 'base_verein_mitgliedschaft', ['verein' => $association, 'mitglied' => $member]);
    }
}
// Existing data is being modified
elseif ($action == 'update') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $error = false;

    if ($_POST['semester_reception'] != '' && !LibTime::isValidSemesterString($_POST['semester_reception'])) {
        LibMessages::addError('Das Receptionssemester ist falsch formatiert.');
        $error = true;
    }

    if ($_POST['semester_philistrierung'] != '' && !LibTime::isValidSemesterString($_POST['semester_philistrierung'])) {
        LibMessages::addError('Das Philistrierungssemester ist falsch formatiert.');
        $error = true;
    }

    if ($error) {
        $membership = $_POST;
    } else {
        $membership = LibDb::updateRow($fields, $_POST, 'base_verein_mitgliedschaft', ['verein' => $association, 'mitglied' => $member]);
    }
} else {
    $stmt = LibDb::prepare('SELECT ' . implode(', ', $fields) . ' FROM base_verein_mitgliedschaft WHERE verein=:verein AND mitglied=:mitglied');
    $stmt->bindValue(':verein', $association, PDO::PARAM_INT);
    $stmt->bindValue(':mitglied', $member, PDO::PARAM_INT);
    $stmt->execute();
    $membership = $stmt->fetch(PDO::FETCH_ASSOC);
}

// An unknown id
if (!is_array($membership)) {
    echo '<h1>Vereinsmitgliedschaft</h1>';
    echo '<p>Die Mitgliedschaft existiert nicht.</p>';
    return;
}

echo '<h1>Vereinsmitgliedschaft</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

if ($action != 'blank' && $membership['mitglied'] != '' && $membership['verein'] != '') {
    echo '<form method="post" action="index.php?pid=intranet_admin_memberships" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
    echo '<input type="hidden" name="action" value="delete" />';
    echo '<input type="hidden" name="mitglied" value="' . LibString::protectXSS($membership['mitglied']) . '" />';
    echo '<input type="hidden" name="verein" value="' . LibString::protectXSS($membership['verein']) . '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer">' . LibIcon::get('trash-2') . ' Datensatz löschen</button>';
    echo '</form>';
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_admin_membership" method="post">';
echo '<fieldset>';
echo '<input type="hidden" name="action" value="' . ($action == 'blank' ? 'insert' : 'update') . '" />';
echo '<input type="hidden" name="verein" value="' . LibString::protectXSS($membership['verein']) . '" />';
echo '<input type="hidden" name="mitglied" value="' . LibString::protectXSS($membership['mitglied']) . '" />';

if ($action == 'blank') {
    LibForm::printMembersDropDownBox('mitglied', 'Mitglied', LibValue::id($membership['mitglied']), false, false);
    LibForm::printAssociationsDropDownBox('verein', 'Verein', LibValue::id($membership['verein']), false, false);
} else {
    LibForm::printMembersDropDownBox('mitglied', 'Mitglied', LibValue::id($membership['mitglied']), false, true);
    LibForm::printAssociationsDropDownBox('verein', 'Verein', LibValue::id($membership['verein']), false, true);
}

LibForm::printBoolSelectBox('ehrenmitglied', 'Ehrenmitglied', LibValue::id($membership['ehrenmitglied']));

LibForm::printTextInput('semester_reception', 'Semester Reception', $membership['semester_reception']);
LibForm::printTextInput('semester_philistrierung', 'Semester Philistrierung', $membership['semester_philistrierung']);

echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';
