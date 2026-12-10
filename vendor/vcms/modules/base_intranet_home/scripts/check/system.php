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
use vcms\LibCronjobs;
use vcms\LibFilesystem;
use vcms\LibGenericStorage;
use vcms\LibMessages;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}

if (!LibGenericStorage::attributeExistsInCurrentModule('check_file_permissions')) {
    LibGenericStorage::saveValueInCurrentModule('check_file_permissions', 0);
}

if (in_array('internetwart', LibAuth::getOffices())) {
    $checks = [];
    $errors = [];

    $securedFolders = [];
    $unsecuredFolders = [];

    $notReadableFiles = [];

    /*
    * PHP version
    */
    if (version_compare(PHP_VERSION, '8.4') < 0) {
        $errors[] = 'Die PHP-Version ist ' . PHP_VERSION . '.';
    } else {
        $checks[] = 'PHP-Version=' . PHP_VERSION . '.';
    }

    /*
    * Latest failed mail, which is also visible where the hoster does not show the PHP error log
    */
    $mailError = (string) LibGenericStorage::loadValue('base_core', 'mail_error');

    if ($mailError != '') {
        $errors[] = 'Der letzte E-Mail-Versand ist fehlgeschlagen: ' . $mailError . ' Prüfe die SMTP-Einstellungen unter Administration > Konfiguration und sende dort eine Test-E-Mail. Der Hinweis verschwindet mit der nächsten erfolgreich verschickten E-Mail.';
    }

    /*
    * Missing folders
    */
    $directoriesToCreate = LibCronjobs::getDirectoriesToCreate();

    foreach ($directoriesToCreate as $directoryRelativePath) {
        $directoryAbsolutePath = LibFilesystem::getAbsolutePath($directoryRelativePath);

        if (!is_dir($directoryAbsolutePath)) {
            $errors[] = 'Ordner ' . $directoryRelativePath . ' fehlt.';
        } else {
            $checks[] = 'Ordner ' . $directoryRelativePath . ' vorhanden.';
        }
    }

    /*
    * Missing .htaccess deny files
    */
    $directoriesWithHtaccessFile = LibCronjobs::getDirectoriesWithHtaccessFile();

    foreach ($directoriesWithHtaccessFile as $directoryRelativePath) {
        $directoryAbsolutePath = LibFilesystem::getAbsolutePath($directoryRelativePath);

        if (is_dir($directoryAbsolutePath)) {
            if (LibCronjobs::hasHtaccessDenyFile($directoryAbsolutePath)) {
                $securedFolders[] = $directoryRelativePath;
            } else {
                $unsecuredFolders[] = $directoryRelativePath;
            }
        }
    }

    /*
    * Files rewritten from the $lib* globals to the static classes by the engine update
    */
    $legacyBackupRelativePath = 'custom/backup-engine-15.12';
    $legacyMigratedFiles = array_filter(explode("\n", (string) LibGenericStorage::loadValue('base_core', 'legacy_globals_migrated_files')));

    if (count($legacyMigratedFiles) > 0 && is_dir(LibFilesystem::getAbsolutePath($legacyBackupRelativePath))) {
        LibMessages::addNotification('Das Engine-Update hat diese Dateien auf die statischen Klassen umgestellt: ' . implode(', ', $legacyMigratedFiles) . '. Die Originale liegen in ' . $legacyBackupRelativePath . '. Prüfe die betroffenen Seiten und lösche danach den Ordner, dann verschwindet dieser Hinweis.');
    }

    $legacyFailedFiles = array_filter(explode("\n", (string) LibGenericStorage::loadValue('base_core', 'legacy_globals_failed_files')), function ($fileRelativePath): bool {
        $fileAbsolutePath = LibFilesystem::getAbsolutePath($fileRelativePath);
        return is_file($fileAbsolutePath) && preg_match('/\$lib[A-Z]/', (string) file_get_contents($fileAbsolutePath));
    });

    if (count($legacyFailedFiles) > 0) {
        $errors[] = 'Diese Dateien verwenden noch die alten $lib-Variablen und müssen von Hand auf die statischen Klassen umgestellt werden: ' . implode(', ', $legacyFailedFiles) . '.';
    }

    /*
    * Unreadable files
    */
    if (function_exists('posix_access')) {
        if (LibGenericStorage::loadValueInCurrentModule('check_file_permissions') == 1) {
            $notReadableFiles = searchNotReadAbleFiles('.');
        }
    }

    // ----------------------------------------------------------------------------------------------------------------

    /*
    * Report the problems as errors
    */
    if (count($errors) > 0 || count($unsecuredFolders) > 0 || count($notReadableFiles) > 0) {
        foreach ($errors as $error) {
            LibMessages::addError($error);
        }

        if (count($unsecuredFolders) > 0) {
            $unsecuredFoldersText = 'Folgende Ordner sind nicht durch eine htaccess-Datei geschützt: ';
            $unsecuredFoldersText .= implode(', ', $unsecuredFolders);
            LibMessages::addError($unsecuredFoldersText);
        }

        if (count($notReadableFiles) > 0) {
            $notReadableFilesText = 'PHP besitzt für die folgenden Dateien bzw. Ordner keine Zugriffsrechte: ';
            $notReadableFilesText .= implode(', ', $notReadableFiles);
            LibMessages::addError($notReadableFilesText);
        }
    }
}

/**
 * @return list<string>
 */
function searchNotReadAbleFiles(string $dir): array
{
    $notReadableFiles = [];
    $entries = scandir($dir);

    // A directory that cannot be listed is reported by its parent
    if ($entries === false) {
        return $notReadableFiles;
    }

    $files = array_diff($entries, ['.', '..']);
    $folders = [];

    foreach ($files as $file) {
        if (is_dir($dir . '/' . $file)) {
            $folders[] = $file;

            if (!@posix_access($dir . '/' . $file, POSIX_R_OK | POSIX_W_OK)) {
                $notReadableFiles[] = $dir . '/' . $file;
            }

            if ($dir . '/' . $file != 'custom/veranstaltungsfotos') {
                $notReadableFiles = array_merge($notReadableFiles, searchNotReadAbleFiles($dir . '/' . $file));
            }
        }
    }

    return $notReadableFiles;
}
