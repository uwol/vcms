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
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibTime;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (LibAuth::isLoggedin()) {
    $action = '';
    if (isset($_REQUEST['action'])) {
        $action = $_REQUEST['action'];
    }

    $association = '';
    if (isset($_REQUEST['verein'])) {
        $association = $_REQUEST['verein'];
    }

    $member = '';
    if (isset($_REQUEST['mitglied'])) {
        $member = $_REQUEST['mitglied'];
    }

    $membershipRow = [];
    // Specify the fields of the table -> metadata
    $fields = ['mitglied', 'verein', 'ehrenmitglied', 'semester_reception', 'semester_philistrierung'];

    /**
    *
    * Perform different actions on the database, depending on the context
    * defined by action
    *
    */

    // New member, empty record
    if ($action == 'blank') {
        foreach ($fields as $field) {
            $membershipRow[$field] = '';
        }
    }
    // Data was entered with blank, now being saved
    elseif ($action == 'insert') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $error = false;

        if ($_REQUEST['semester_reception'] != '' && !LibTime::isValidSemesterString($_REQUEST['semester_reception'])) {
            LibMessages::addError('Das Receptionssemester ist falsch formatiert.');
            $error = true;
        }

        if ($_REQUEST['semester_philistrierung'] != '' && !LibTime::isValidSemesterString($_REQUEST['semester_philistrierung'])) {
            LibMessages::addError('Das Philistrierungssemester ist falsch formatiert.');
            $error = true;
        }

        if ($error) {
            $membershipRow = $_REQUEST;
        } else {
            $membershipRow = LibDb::insertRow($fields, $_REQUEST, 'base_verein_mitgliedschaft', ['verein' => $association, 'mitglied' => $member]);
        }
    }
    // Existing data is being modified
    elseif ($action == 'update') {
        if (!isset($_POST['form_complete']) || !$_POST['form_complete']) {
            die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
        }

        $error = false;

        if ($_REQUEST['semester_reception'] != '' && !LibTime::isValidSemesterString($_REQUEST['semester_reception'])) {
            LibMessages::addError('Das Receptionssemester ist falsch formatiert.');
            $error = true;
        }

        if ($_REQUEST['semester_philistrierung'] != '' && !LibTime::isValidSemesterString($_REQUEST['semester_philistrierung'])) {
            LibMessages::addError('Das Philistrierungssemester ist falsch formatiert.');
            $error = true;
        }

        if ($error) {
            $membershipRow = $_REQUEST;
        } else {
            $membershipRow = LibDb::updateRow($fields, $_REQUEST, 'base_verein_mitgliedschaft', ['verein' => $association, 'mitglied' => $member]);
        }
    } else {
        $stmt = LibDb::prepare('SELECT * FROM base_verein_mitgliedschaft WHERE verein=:verein AND mitglied=:mitglied');
        $stmt->bindValue(':verein', $association, PDO::PARAM_INT);
        $stmt->bindValue(':mitglied', $member, PDO::PARAM_INT);
        $stmt->execute();
        $membershipRow = $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
    *
    * Introductory text
    *
    */

    echo '<h1>Vereinsmitgliedschaft</h1>';

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    /**
    *
    * Deletion option
    *
    */
    if ($membershipRow['mitglied'] != '' && $membershipRow['verein'] != '') {
        echo '<form method="post" action="index.php?pid=intranet_admin_memberships" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
        echo '<input type="hidden" name="action" value="delete" />';
        echo '<input type="hidden" name="mitglied" value="' .LibString::protectXSS($membershipRow['mitglied']). '" />';
        echo '<input type="hidden" name="verein" value="' .LibString::protectXSS($membershipRow['verein']). '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i> Datensatz löschen</button>';
        echo '</form>';
    }

    /**
    *
    * Start form output
    *
    */
    if ($action == 'blank') {
        $extraActionParam = '&amp;action=insert';
    } else {
        $extraActionParam = '&amp;action=update';
    }

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_admin_membership' .$extraActionParam. '" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="verein" value="' .LibString::protectXSS($membershipRow['verein']). '" />';
    echo '<input type="hidden" name="mitglied" value="' .LibString::protectXSS($membershipRow['mitglied']). '" />';

    if ($action == 'blank') {
        LibForm::printMembersDropDownBox('mitglied', 'Mitglied', $membershipRow['mitglied'], false, false);
        LibForm::printAssociationsDropDownBox('verein', 'Verein', $membershipRow['verein'], false, false);
    } else {
        LibForm::printMembersDropDownBox('mitglied', 'Mitglied', $membershipRow['mitglied'], false, true);
        LibForm::printAssociationsDropDownBox('verein', 'Verein', $membershipRow['verein'], false, true);
    }

    LibForm::printBoolSelectBox('ehrenmitglied', 'Ehrenmitglied', $membershipRow['ehrenmitglied']);

    LibForm::printTextInput('semester_reception', 'Semester Reception', $membershipRow['semester_reception']);
    LibForm::printTextInput('semester_philistrierung', 'Semester Philistrierung', $membershipRow['semester_philistrierung']);

    echo '<input type="hidden" name="form_complete" value="1" />';

    LibForm::printSubmitButton('Speichern');

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
}
