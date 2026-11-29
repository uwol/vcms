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
use vcms\LibModuleHandler;
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


// The id only ever selects an integer row id. Blank anything else out up front,
// in both superglobals read below, so that no non-numeric value can reach an SQL
// binding, a file path or the HTML output.
if (isset($_REQUEST['id']) && !LibString::isDigits($_REQUEST['id'])) {
    $_REQUEST['id'] = '';
}

if (isset($_POST['id']) && !LibString::isDigits($_POST['id'])) {
    $_POST['id'] = '';
}


$action = '';

if (isset($_REQUEST['action'])) {
    $action = $_REQUEST['action'];
}

$array = [];
$array['id'] = '';
//fields
$fields = ['startdatum', 'verfallsdatum', 'text'];

/*
* actions
*/

//new event, so there is no record to load; the fallback below fills the form
if ($action == 'blank') {
    $array = [];
}
//blank data to be saved
elseif ($action == 'insert') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $values = $_REQUEST;
    $values['startdatum'] = LibTime::assureMysqlDateTime($values['startdatum'] ?? '');

    if (((int) substr($values['startdatum'], 0, 4)) < 1) {
        $values['startdatum'] = date('Y-m-d H:i:s');
    }

    $values['verfallsdatum'] = LibTime::assureMysqlDateTime($values['verfallsdatum'] ?? '');
    $array = LibDb::insertRow($fields, $values, 'mod_internethome_nachricht', ['id' => '']);
    LibMessages::addNotification('Die Ankündigung wurde gespeichert.');
}
//modification
elseif ($action == 'update') {
    if (!isset($_POST['complete']) || !$_POST['complete']) {
        die('Die Eingabemaske war noch nicht komplett dargestellt. Bitte Seite neu laden.');
    }

    $values = $_REQUEST;
    $values['startdatum'] = LibTime::assureMysqlDateTime($values['startdatum'] ?? '');

    if (((int) substr($values['startdatum'], 0, 4)) < 1) {
        $values['startdatum'] = date('Y-m-d H:i:s');
    }

    $values['verfallsdatum'] = LibTime::assureMysqlDateTime($values['verfallsdatum'] ?? '');
    $array = LibDb::updateRow($fields, $values, 'mod_internethome_nachricht', ['id' => $_REQUEST['id'] ?? '']);

    // updateRow returns the reread row, or false if the id matched no row at all.
    if (is_array($array)) {
        LibMessages::addNotification('Die Ankündigung wurde gespeichert.');
    } else {
        LibMessages::addError('Die Ankündigung wurde nicht gespeichert, da die angegebene Id unbekannt ist.');
    }
}
// select
else {
    $stmt = LibDb::prepare('SELECT * FROM mod_internethome_nachricht WHERE id=:id');
    $stmt->bindValue(':id', $_REQUEST['id'] ?? '', PDO::PARAM_INT);
    $stmt->execute();
    $array = $stmt->fetch(PDO::FETCH_ASSOC);
}

// A select without a match and a failed update both leave no row behind. Fall
// back to an empty record so that the form below always finds all its fields.
if (!is_array($array)) {
    $array = [];
}

$array['id'] = $array['id'] ?? '';
$array['startdatum'] = $array['startdatum'] ?? date('Y-m-d H:i:s');
$array['verfallsdatum'] = $array['verfallsdatum'] ?? '';
$array['text'] = $array['text'] ?? '';

//images
if (isset($_POST['form']) && $_POST['form'] == 'image') {
    if ((LibValue::array($_FILES['image'] ?? null)['tmp_name'] ?? '') != '') {
        LibImage::saveHomeImageByFilesArray(LibValue::id($_REQUEST['id'] ?? ''), 'image');
    }
} elseif (isset($_POST['action']) && $_POST['action'] == 'imageDelete') {
    LibImage::deleteHomeImage(LibValue::id($_POST['id'] ?? ''));
}



/*
* output
*/

echo '<h1>Ankündigung</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<p>Hier können die Daten einer Ankündigung für die Startseite bearbeitet werden. Start- und Verfallsdatum müssen so gewählt werden, dass sich der Zeitraum ergibt, in dem die Ankündigung angezeigt werden soll.</p>';


/*
* deletion
*/
if ($array['id'] != '') {
    echo '<form method="post" action="index.php?pid=intranet_admin_announcements" onsubmit="return confirm(\'Willst Du den Datensatz wirklich löschen?\')">';
    echo '<input type="hidden" name="action" value="delete" />';
    echo '<input type="hidden" name="id" value="' .$array['id']. '" />';
    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i> Datensatz löschen</button>';
    echo '</form>';
}


echo '<div class="grid grid-cols-12 gap-6">';
echo '<div class="col-span-12 sm:col-span-9">';


/*
* form
*/
if ($action == 'blank') {
    $extraActionParam = '&amp;action=insert';
} else {
    $extraActionParam = '&amp;action=update';
}

echo '<div class="ui-card">';
echo '<div class="ui-card-body">';
echo '<form action="index.php?pid=intranet_admin_announcement' .$extraActionParam. '" method="post">';
echo '<fieldset>';

echo '<input type="hidden" name="form" value="data" />';
echo '<input type="hidden" name="id" value="' .$array['id']. '" />';

LibForm::printTextInput('id', 'Id', $array['id'], 'text', true);
LibForm::printDateTimeInput('startdatum', 'Anzeigen ab', $array['startdatum']);
LibForm::printDateTimeInput('verfallsdatum', 'Anzeigen bis (optional)', $array['verfallsdatum']);
LibForm::printTextarea('text', 'Beschreibung', $array['text']);

echo '<input type="hidden" name="complete" value="1" />';

LibForm::printSubmitButton('Speichern');

echo '</fieldset>';
echo '</form>';
echo '</div>';
echo '</div>';

echo '</div>';
echo '<div class="col-span-12 sm:col-span-3 flex flex-col gap-4 empty:hidden">';

if ((isset($_REQUEST['id']) && $_REQUEST['id'] != '') || $array['id'] != '') {
    if (isset($_REQUEST['id']) && $_REQUEST['id'] != '') {
        $array['id'] = $_REQUEST['id'];
    }

    $image = LibModuleHandler::getModuleDirectory(). '/custom/img/' .LibValue::string($array['id']). '.jpg';

    if (is_file($image)) {
        echo '<div class="block mx-auto">';
        echo '<div class="img-box">';

        echo '<span class="delete-icon-box">';
        echo '<form method="post" action="index.php?pid=intranet_admin_announcement" class="inline">';
        echo '<input type="hidden" name="action" value="imageDelete" />';
        echo '<input type="hidden" name="id" value="' .LibValue::string($array['id']). '" />';
        echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
        echo '</form>';
        echo '</span>';

        echo '<img src="' .$image. '" class="max-w-full h-auto block mx-auto" alt="Veranstaltungsbild" />';
        echo '</div>';
        echo '</div>';
    }

    //image upload form
    echo '<form action="index.php?pid=intranet_admin_announcement&amp;id=' .LibValue::string($array['id']). '" method="post" enctype="multipart/form-data" class="text-center">';
    echo '<input type="hidden" name="form" value="image" />';
    LibForm::printFileUpload('image', 'Bild hochladen', false, false, [], ['image/jpeg']);
    echo '</form>';
}

echo '</div>';
echo '</div>';
