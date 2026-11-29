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
use vcms\LibFilesystem;
use vcms\LibGenericStorage;
use vcms\LibMessages;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


if (!LibGenericStorage::attributeExistsInCurrentModule('preselect_rights')) {
    LibGenericStorage::saveValueInCurrentModule('preselect_rights', 1);
}


if (!isset($_SESSION['openFolders']) || !is_array($_SESSION['openFolders'])) {
    $_SESSION['openFolders'] = [];
}

$rootFolderPathString = 'custom/intranet/downloads';
$rootFolderAbsolutePathString = LibFilesystem::getAbsolutePath($rootFolderPathString);

/*
* pre scan actions
*/
foreach (LibAuth::getOffices() as $office) {
    if (!is_dir($rootFolderAbsolutePathString. '/' .$office)) {
        mkdir($rootFolderAbsolutePathString. '/' .$office);
    }
}

$requestedHash = $_GET['hash'] ?? null;

if (isset($_GET['action']) && is_string($requestedHash)) {
    $openFolders = LibValue::array($_SESSION['openFolders'] ?? null);

    if ($_GET['action'] == 'open') {
        $openFolders[$requestedHash] = 1;
    } elseif ($_GET['action'] == 'close') {
        unset($openFolders[$requestedHash]);
    }

    $_SESSION['openFolders'] = $openFolders;
}


$rootFolderObject = new \vcms\filesystem\Folder('', '/', $rootFolderAbsolutePathString);
$hashes = $rootFolderObject->getHashMap();

// The element that an action refers to, null for an unknown or malformed hash
$element = null;

if (isset($_POST['hash']) && is_string($_POST['hash'])) {
    $element = $hashes[$_POST['hash']] ?? null;
}

/*
* actions
*/

//delete file
if (isset($_POST['action']) && $_POST['action'] == 'delete'
        && ($element instanceof \vcms\filesystem\File || $element instanceof \vcms\filesystem\Folder)) {
    if (in_array($element->owningOffice, LibAuth::getOffices())) {
        $element->delete();
        LibMessages::addNotification('Das Element wurde gelöscht.');
    } else {
        LibMessages::addError('Du hast keine Löschberechtigung.');
    }
}
//upload file
elseif (isset($_POST['action']) && $_POST['action'] == 'upload' && $element instanceof \vcms\filesystem\Folder) {
    $folder = $element;

    if (in_array($folder->owningOffice, LibAuth::getOffices())) {
        // Only accept groups that exist and may be selected in the upload form
        $validGroups = [];
        $stmt = LibDb::prepare("SELECT bezeichnung FROM base_gruppe WHERE bezeichnung NOT IN ('X', 'T', 'V')");
        $stmt->execute();

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $validGroups[] = (string) $row['bezeichnung'];
        }

        $requestedGroups = [];

        if (isset($_POST['gruppen']) && is_array($_POST['gruppen'])) {
            foreach ($_POST['gruppen'] as $requestedGroup) {
                if (is_string($requestedGroup) && in_array($requestedGroup, $validGroups, true)) {
                    $requestedGroups[] = $requestedGroup;
                }
            }
        }

        if (count($requestedGroups) > 0) {
            $uploadedFile = LibValue::array($_FILES['file'] ?? null);

            if (isset($uploadedFile['tmp_name']) && $uploadedFile['tmp_name'] != '') {
                $groupArray = array_merge($requestedGroups, [LibAuth::getGroup()]);
                if ($folder->addFile(LibValue::text($uploadedFile['tmp_name']), LibValue::text($uploadedFile['name'] ?? null), $groupArray)) {
                    LibMessages::addNotification('Die Datei wurde hochgeladen.');
                    $rootFolderObject->scanFileSystem();
                } else {
                    LibMessages::addError('Die Datei konnte nicht hochgeladen werden. Dieser Dateityp ist aus Sicherheitsgründen nicht erlaubt.');
                }
            }
        } else {
            LibMessages::addError('Du hast keine Gruppe mit Leseberechtigung ausgewählt.');
        }
    } else {
        LibMessages::addError('Du darfst die Datei nicht in diesen Ordner hochladen.');
    }
}
// new folder
elseif (isset($_POST['action']) && $_POST['action'] == "newFolder" && $element instanceof \vcms\filesystem\Folder) {
    $folder = $element;

    if (in_array($folder->owningOffice, LibAuth::getOffices())) {
        $folder->addFolder(LibValue::text($_POST['foldername'] ?? ''));
        LibMessages::addNotification('Der Ordner wurde angelegt.');
    } else {
        LibMessages::addError('Du darfst in diesem Ordner keinen Unterordner anlegen.');
    }
}


/*
* output
*/
echo '<h1>Dateien</h1>';

echo LibMessages::getErrorBoxText();
echo LibMessages::getNotificationBoxText();

echo '<div class="grid grid-cols-12 gap-6 empty:hidden">';

listFolderContentRec($rootFolderObject, true);

echo '</div>';


if (!empty(LibAuth::getOffices())) {
    /*
    * upload form
    */
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Datei hochladen</h2>';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_directories" method="post" enctype="multipart/form-data">';
    echo '<fieldset>';
    echo '<input type="hidden" name="action" value="upload" />';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<label for="hash" class="ui-col-form-label col-span-12 sm:col-span-3">in den Ordner</label>';
    echo '<div class="col-span-12 sm:col-span-3"><select name="hash" class="ui-form-select">';

    foreach ($rootFolderObject->getNestedFoldersRec() as $folderElement) {
        if (in_array($folderElement->owningOffice, LibAuth::getOffices())) {
            echo '<option value="' .$folderElement->getHash(). '">' .LibString::protectXSS(LibValue::string($folderElement->name)). '</option>';
        }
    }

    echo '</select></div>';
    echo '</div>';


    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<label class="ui-col-form-label col-span-12 sm:col-span-3">mit Leserecht für</label>';
    echo '<div class="col-span-12 sm:col-span-9 flex flex-col gap-0.5">';

    $stmt = LibDb::prepare("SELECT * FROM base_gruppe ORDER BY bezeichnung");
    $stmt->execute();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['bezeichnung'] != "X" && $row['bezeichnung'] != "T" && $row['bezeichnung'] != "V") {
            echo '<div class="ui-form-check"><input class="ui-form-check-input" type="checkbox" name="gruppen[]" value="' .LibString::protectXSS($row['bezeichnung']). '"';

            if (LibGenericStorage::loadValueInCurrentModule('preselect_rights') == 1) {
                echo ' checked="checked"';
            }

            echo '/><label class="ui-form-check-label">';
            echo LibString::protectXSS($row['bezeichnung']). ' - ' .LibString::protectXSS((string) $row['beschreibung']);
            echo '</label></div>';
        }
    }

    echo '</div></div>';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<div class="col-span-12 sm:col-start-4 sm:col-span-3">';
    echo '<label class="ui-btn ui-btn-outline-secondary"><i class="fa fa-upload" aria-hidden="true"></i> Datei hochladen';
    echo '<input type="file" name="file" onchange="this.form.submit()" style="display:none">';
    echo '</label>';
    echo '</div>';
    echo '</div>';

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    echo '</section>';


    /*
    * new folder form
    */
    echo '<section class="flex flex-col gap-4">';
    echo '<h2>Ordner anlegen</h2>';
    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';
    echo '<form action="index.php?pid=intranet_directories" method="post">';
    echo '<fieldset>';
    echo '<input type="hidden" name="action" value="newFolder" />';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<label for="foldername" class="ui-col-form-label col-span-12 sm:col-span-3">Neuen Ordner</label>';
    echo '<div class="col-span-12 sm:col-span-3"><input type="text" id="foldername" name="foldername" class="ui-form-control" /></div>';
    echo '</div>';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<label for="hash" class="ui-col-form-label col-span-12 sm:col-span-3">in Ordner</label>';
    echo '<div class="col-span-12 sm:col-span-3"><select name="hash" class="ui-form-select">';

    foreach ($rootFolderObject->getNestedFoldersRec() as $folderElement) {
        if (in_array($folderElement->owningOffice, LibAuth::getOffices())) {
            echo '<option value="' .$folderElement->getHash(). '">' .LibString::protectXSS(LibValue::string($folderElement->name)). '</option>';
        }
    }

    echo '</select></div>';
    echo '</div>';

    echo '<div class="grid grid-cols-12 gap-x-6">';
    echo '<div class="col-span-12 sm:col-start-4 sm:col-span-3">';
    echo '<button type="submit" class="ui-btn ui-btn-outline-secondary"><i class="fa fa-plus" aria-hidden="true"></i> anlegen</button>';
    echo '</div>';
    echo '</div>';

    echo '</fieldset>';
    echo '</form>';
    echo '</div>';
    echo '</div>';
    echo '</section>';
}



/*
* functions
*/
function listFolderContentRec(\vcms\filesystem\Folder &$rootFolderObject, ?bool $firstLevel): void
{
    // Nested levels are indented by one step. The top level is not, so that its cards
    // stay direct children of the grid row.
    if (!$firstLevel) {
        echo '<div class="ps-6">';
    }

    foreach ($rootFolderObject->nestedFolderElements as $folderElement) {
        //folder?
        if ($folderElement->type == 1 && $folderElement instanceof \vcms\filesystem\Folder) {
            if (!$folderElement->isOfficeRootFolder() || $folderElement->hasNestedFolderElements()) {
                if ($firstLevel) {
                    echo '<div class="col-span-12 md:col-span-6">';
                    echo '<div class="ui-card">';
                    echo '<div class="ui-card-body">';
                    // The tree is inline content with line breaks, a flex item of its own
                    echo '<div>';
                }

                if ($folderElement->isOpen) {
                    echo '<i class="fa fa-lg fa-fw fa-folder-open-o" aria-hidden="true"></i> ';
                    echo '<a href="index.php?pid=intranet_directories&amp;action=close&amp;hash=' .$folderElement->getHash(). '">';
                } else {
                    echo '<i class="fa fa-lg fa-fw fa-folder-o" aria-hidden="true"></i> ';
                    echo '<a href="index.php?pid=intranet_directories&amp;action=open&amp;hash=' .$folderElement->getHash(). '">';
                }

                echo LibString::protectXSS(LibValue::string($folderElement->name));
                echo '</a>';

                $size = $folderElement->getSize();

                if ($size > 0) {
                    echo ' <span class="text-muted"><small>' .getSizeString($folderElement->getSize()). '</small></span>';
                }

                if ($folderElement->isDeleteable() && in_array($folderElement->owningOffice, LibAuth::getOffices())) {
                    echo ' <form method="post" action="index.php?pid=intranet_directories" class="inline" onsubmit="return confirm(\'Willst Du den Ordner wirklich löschen?\')">';
                    echo '<input type="hidden" name="action" value="delete" />';
                    echo '<input type="hidden" name="hash" value="' .$folderElement->getHash(). '" />';
                    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
                    echo '</form>';
                }

                echo '<br />';

                if ($folderElement->isOpen) {
                    listFolderContentRec($folderElement, false);
                }

                if ($firstLevel) {
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                    echo '</div>';
                }
            }
        }
        //file & readable?
        elseif ($folderElement->type == 2 && $folderElement instanceof \vcms\filesystem\File && in_array(LibAuth::getGroup(), $folderElement->readGroups)) {
            $extension = $folderElement->getExtension();

            switch ($extension) {
                case 'doc':
                case 'docx':
                    echo '<i class="fa fa-lg fa-fw fa-file-word-o" aria-hidden="true"></i>';
                    break;
                case 'xls':
                case 'xlsx':
                    echo '<i class="fa fa-lg fa-fw fa-file-excel-o" aria-hidden="true"></i>';
                    break;
                case 'ppt':
                case 'pptx':
                    echo '<i class="fa fa-lg fa-fw fa-file-powerpoint-o" aria-hidden="true"></i>';
                    break;
                case 'pdf':
                    echo '<i class="fa fa-lg fa-fw fa-file-pdf-o" aria-hidden="true"></i>';
                    break;
                case 'cdr':
                case 'jpg':
                case 'jpeg':
                case 'gif':
                case 'png':
                case 'svg':
                    echo '<i class="fa fa-lg fa-fw fa-file-image-o" aria-hidden="true"></i>';
                    break;
                case 'txt':
                    echo '<i class="fa fa-lg fa-fw fa-file-text-o" aria-hidden="true"></i>';
                    break;
                case 'aac':
                case 'mp3':
                case 'wav':
                    echo '<i class="fa fa-lg fa-fw fa-file-audio-o" aria-hidden="true"></i>';
                    break;
                case 'mp4':
                case 'xvid':
                    echo '<i class="fa fa-lg fa-fw fa-file-video-o" aria-hidden="true"></i>';
                    break;
                case 'html':
                case 'htm':
                case 'css':
                    echo '<i class="fa fa-lg fa-fw fa-file-code-o" aria-hidden="true"></i>';
                    break;
                default:
                    echo '<i class="fa fa-lg fa-fw fa-file-o" aria-hidden="true"></i>';
            }

            $fileName = $folderElement->getFilename();

            echo ' <a href="api.php?iid=intranet_download&amp;hash=' .$folderElement->getHash(). '">' .LibString::protectXSS(LibValue::string($fileName)). '</a>';
            echo ' <span class="text-muted"><small>' .implode('', array_map([LibString::class, 'protectXSS'], (array) $folderElement->readGroups)). '</small></span>';
            echo ' <span class="text-muted"><small>' .getSizeString($folderElement->getSize()). '</small></span>';

            if (in_array($folderElement->owningOffice, LibAuth::getOffices())) {
                echo ' <form method="post" action="index.php?pid=intranet_directories" class="inline" onsubmit="return confirm(\'Willst Du die Datei wirklich löschen?\')">';
                echo '<input type="hidden" name="action" value="delete" />';
                echo '<input type="hidden" name="hash" value="' .$folderElement->getHash(). '" />';
                echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
                echo '</form>';
            }

            echo '<br />';
        }
    }

    if (!$firstLevel) {
        echo '</div>';
    }
}

function getSizeString(int|float $size): string
{
    if ($size > 1000000) {
        return round($size / 1000000, 1). ' MB';
    } else {
        return round($size / 1000, 0). ' KB';
    }
}
