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

use vcms\LibDb;
use vcms\LibFilesystem;
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibPasskey;
use vcms\LibValue;

// An engine before 15.12 includes this script while it still has its old classes loaded and
// without VCMS; the new engine runs it again on its first request
if (!defined('VCMS')) {
    return;
}

if (!function_exists('vcmsRenameModuleManifests')) {
    /**
     * Engine 15.23 renamed the module manifest from meta.json to module.json. Renames it in the
     * modules of the installation, which keep their files across engine updates; the base modules
     * come with the engine. Runs before the database updates, so that a failing statement cannot
     * leave the modules without a manifest. Can be run any number of times.
     */
    function vcmsRenameModuleManifests(): void
    {
        $modulesAbsolutePath = LibFilesystem::getAbsolutePath('modules');
        $entries = is_dir($modulesAbsolutePath) ? scandir($modulesAbsolutePath) : false;

        if ($entries === false) {
            return;
        }

        foreach (array_diff($entries, ['.', '..']) as $entry) {
            $oldFile = $modulesAbsolutePath . '/' . $entry . '/meta.json';
            $newFile = $modulesAbsolutePath . '/' . $entry . '/module.json';

            if (is_file($oldFile) && !file_exists($newFile)) {
                if (@rename($oldFile, $newFile)) {
                    LibMessages::addNotification('Manifest von Modul ' . $entry . ' in module.json umbenannt');
                } else {
                    LibMessages::addError('Das Manifest ' . $oldFile . ' konnte nicht in module.json umbenannt werden. Das Modul ist bis dahin deaktiviert.');
                }
            }
        }
    }
}

/*
* Engine 15.23: module.json instead of meta.json
*/
vcmsRenameModuleManifests();

if (!function_exists('getColumns')) {
    /**
     * @return mixed[]
     */
    function getColumns(?string $table): array
    {
        $stmt = LibDb::prepare('SHOW COLUMNS FROM ' . $table);
        $stmt->execute();

        $result = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $result[] = $row['Field'];
        }

        return $result;
    }

    /**
     * @return mixed[]
     */
    function getIndexes(?string $table): array
    {
        $stmt = LibDb::prepare('SHOW INDEX FROM ' . $table);
        $stmt->execute();

        $result = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $result[] = $row['Key_name'];
        }

        return $result;
    }

    function renameStorageKey(?string $moduleId, ?string $oldArrayName, ?string $newArrayName): void
    {
        $stmt = LibDb::prepare('UPDATE sys_genericstorage SET array_name=:new_array_name WHERE moduleid=:moduleid AND array_name=:old_array_name');
        $stmt->bindValue(':new_array_name', $newArrayName);
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':old_array_name', $oldArrayName);
        $stmt->execute();
    }
}

if (!function_exists('vcmsMakeDateColumnNullable')) {
    /**
     * Makes a date or datetime column nullable without a default and converts
     * existing zero dates to NULL. Can be run any number of times.
     */
    function vcmsMakeDateColumnNullable(?string $table, ?string $column, ?string $type): void
    {
        $definition = vcmsGetColumnDefinition($table, $column);

        if ($definition === null) {
            return;
        }

        // Relax sql_mode so that existing zero dates survive the table copy
        $previousSqlMode = null;
        $stmt = LibDb::query('SELECT @@SESSION.sql_mode AS sql_mode');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($row)) {
            $previousSqlMode = $row['sql_mode'];

            $stmt = LibDb::prepare('SET SESSION sql_mode = :sql_mode');
            $stmt->bindValue(':sql_mode', 'ALLOW_INVALID_DATES');
            $stmt->execute();
        }

        if ($definition['Null'] != 'YES' || $definition['Default'] !== null) {
            LibMessages::addNotification('Aktualisiere Spalte ' . $table . '.' . $column);
            LibDb::query('ALTER TABLE ' . $table . ' MODIFY ' . $column . ' ' . $type . ' NULL DEFAULT NULL');
        }

        // Convert zero dates to NULL; the comparison avoids the zero literal
        LibDb::query('UPDATE ' . $table . ' SET ' . $column . ' = NULL WHERE ' . $column . " < '1000-01-01'");

        if ($previousSqlMode !== null) {
            $stmt = LibDb::prepare('SET SESSION sql_mode = :sql_mode');
            $stmt->bindValue(':sql_mode', $previousSqlMode);
            $stmt->execute();
        }

        // Check the result, as the statements above may succeed without changing the column
        $definition = vcmsGetColumnDefinition($table, $column);

        if ($definition !== null && $definition['Null'] != 'YES') {
            LibMessages::addError('Spalte ' . $table . '.' . $column . ' konnte nicht auf NULL umgestellt werden.');
        }
    }

    /**
     * Returns the definition of a column (Field, Type, Null, Key, Default, Extra)
     * or null if the table or the column does not exist.
     * @return array<mixed>|null
     */
    function vcmsGetColumnDefinition(?string $table, ?string $column): ?array
    {
        // SHOW COLUMNS fails for a table that does not exist
        try {
            $stmt = LibDb::query('SHOW COLUMNS FROM ' . $table);
        } catch (PDOException $e) {
            return null;
        }

        $result = null;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['Field'] == $column) {
                $result = $row;
            }
        }

        return $result;
    }
}

/*
* Update base_veranstaltung
*/
$eventColumns = getColumns('base_veranstaltung');

if (!in_array('datum_ende', $eventColumns)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_veranstaltung');
    LibDb::query('ALTER TABLE base_veranstaltung ADD datum_ende DATETIME AFTER datum');
}

/*
* The Facebook event integration has been removed. Its column is dropped only once mod_internet_home
* no longer reads it, as from version 4.16; an older version would fail on the home page. Otherwise
* the update script of mod_internet_home drops it.
*/
$homeModule = LibModuleHandler::getModuleByModuleid('mod_internet_home');

if (in_array('fb_eventid', $eventColumns)
        && ($homeModule === null || LibValue::number($homeModule->getVersion()) >= 4.16)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_veranstaltung');
    LibDb::query('ALTER TABLE base_veranstaltung DROP COLUMN fb_eventid');
}

if (!in_array('intern', $eventColumns)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_veranstaltung');
    LibDb::query('ALTER TABLE base_veranstaltung ADD intern tinyint(1) NOT NULL default 0');
}

vcmsMakeDateColumnNullable('base_veranstaltung', 'datum', 'datetime');

/*
* Update sys_log_intranet
*/
vcmsMakeDateColumnNullable('sys_log_intranet', 'datum', 'datetime');

/*
* Engine 15.37: every date and datetime column of the engine and the modules is nullable without a
* default, and zero dates are NULL, so that no code has to recognize 0000-00-00 any longer. Dates
* with an unknown month or day, such as 1950-00-00 for a known year, are kept.
*/
$stmt = LibDb::query("SELECT TABLE_NAME AS name, COLUMN_NAME AS col, DATA_TYPE AS type FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND DATA_TYPE IN ('date', 'datetime') AND (TABLE_NAME LIKE 'base\\_%' OR TABLE_NAME LIKE 'sys\\_%' OR TABLE_NAME LIKE 'mod\\_%')");
$dateColumns = [];

// Collected first, as the ALTER TABLE statements must not run while the result is read
while ($dateColumn = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $dateColumns[] = $dateColumn;
}

foreach ($dateColumns as $dateColumn) {
    vcmsMakeDateColumnNullable(LibValue::text($dateColumn['name']), LibValue::text($dateColumn['col']), LibValue::text($dateColumn['type']));
}

/*
* Engine 15.29: login links and passkeys replace the passwords. Single-use tokens of the login
* links, requests of login links for their delay, passkeys of the members
*/
LibDb::query('CREATE TABLE IF NOT EXISTS sys_auth_token (
  hash char(64) NOT NULL,
  person int(11) NOT NULL,
  purpose varchar(32) NOT NULL,
  expires datetime,
  PRIMARY KEY (hash),
  KEY person (person)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;');

LibDb::query('CREATE TABLE IF NOT EXISTS sys_auth_attempt (
  id int(11) NOT NULL auto_increment,
  purpose varchar(32) NOT NULL,
  email_hash char(64),
  ip varchar(255),
  created datetime,
  PRIMARY KEY (id),
  KEY purpose_created (purpose, created),
  KEY email_hash (email_hash),
  KEY ip (ip)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;');

LibDb::query('CREATE TABLE IF NOT EXISTS sys_auth_passkey (
  id int(11) NOT NULL auto_increment,
  person int(11) NOT NULL,
  credential_hash char(64) NOT NULL,
  credential_id text NOT NULL,
  public_key text NOT NULL,
  sign_count int(11) unsigned NOT NULL default 0,
  name varchar(255),
  created datetime,
  last_used datetime,
  rp_id varchar(255),
  PRIMARY KEY (id),
  UNIQUE KEY credential_hash (credential_hash),
  KEY person (person)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;');

/*
* Engine 15.30: the relying party of the passkeys is the main domain of the site instead of its
* host, as with LoyJoy, so that the passkeys also work on subdomains and survive adding or
* removing www. Passkeys created before stored no relying party; they were bound to the host of
* the site. They are kept where host and main domain are the same and deleted otherwise, as they
* could no longer be used and would lock their owners out instead of letting them fall back to the
* login link. Passkeys of other relying parties are ignored, see LibPasskey.
*/
if (!in_array('rp_id', getColumns('sys_auth_passkey'))) {
    LibMessages::addNotification('Aktualisiere Tabelle sys_auth_passkey');
    LibDb::query('ALTER TABLE sys_auth_passkey ADD rp_id varchar(255)');
}

$siteHost = strtolower((string) LibGlobal::getSiteUrlHost());

if ($siteHost != '' && $siteHost === LibPasskey::getRelyingPartyId()) {
    $stmt = LibDb::prepare('UPDATE sys_auth_passkey SET rp_id = :rp_id WHERE rp_id IS NULL');
    $stmt->bindValue(':rp_id', $siteHost);
    $stmt->execute();
} else {
    LibDb::query('DELETE FROM sys_auth_passkey WHERE rp_id IS NULL');
}

/*
* Update base_person
*/
$columnsBasePerson = getColumns('base_person');
$indexesBasePerson = getIndexes('base_person');

if (in_array('username', $indexesBasePerson)) {
    LibMessages::addNotification('Aktualisiere Index auf Tabelle base_person');
    LibDb::query('DROP INDEX username ON base_person');
}

if (!in_array('geburtsname', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person ADD geburtsname varchar(255)');
}

if (in_array('austritt_grund', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP austritt_grund');
}

if (in_array('password_salt', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP password_salt');
}

/*
* Engine 15.37: the password hashes and the validation keys of the former registration are dropped,
* as there is no login with password since engine 15.29 and no code reads them; keeping them would
* only retain secrets without purpose
*/
if (in_array('password_hash', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP password_hash');
}

if (in_array('validationkey', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP validationkey');
}

if (in_array('icq', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP icq');
}

if (in_array('msn', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP msn');
}

if (in_array('jabber', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP jabber');
}

if (in_array('vita_letzterautor', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP vita_letzterautor');
}

if (in_array('username', $columnsBasePerson)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_person');
    LibDb::query('ALTER TABLE base_person DROP username');
}

if (!in_array('email', $indexesBasePerson)) {
    LibMessages::addNotification('Aktualisiere Index auf Tabelle base_person');
    LibDb::query('ALTER TABLE base_person ADD UNIQUE email (email)');
}

/*
* Update base_semester
*/
$columnsBaseSemester = getColumns('base_semester');

if (!in_array('vop', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester ADD vop int(11)');
}

// Engine 15.22 corrected the column vvop to vovp
if (in_array('vvop', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester CHANGE vvop vovp int(11)');
} elseif (!in_array('vovp', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester ADD vovp int(11)');
}

if (!in_array('vopxx', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester ADD vopxx int(11)');
}

if (!in_array('vopxxx', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester ADD vopxxx int(11)');
}

if (!in_array('vopxxxx', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester ADD vopxxxx int(11)');
}

if (!in_array('datenpflegewart', $columnsBaseSemester)) {
    LibMessages::addNotification('Aktualisiere Tabelle base_semester');
    LibDb::query('ALTER TABLE base_semester ADD datenpflegewart int(11)');
}

/*
* Update sys_genericstorage
*/
LibMessages::addNotification('Aktualisiere Tabelle sys_genericstorage');

renameStorageKey('base_core', 'brandXs', 'brand_xs');
renameStorageKey('base_core', 'deleteAusgetretene', 'delete_ausgetretene');
renameStorageKey('base_core', 'eventBannedTitles', 'event_banned_titles');
renameStorageKey('base_core', 'eventGalleryMaxPublicSemesters', 'event_public_gallery_semesters');
renameStorageKey('base_core', 'eventPreselectIntern', 'event_preselect_intern');
renameStorageKey('base_core', 'fbAppId', 'facebook_appid');
renameStorageKey('base_core', 'fbSecretKey', 'facebook_secret_key');
renameStorageKey('base_core', 'imagemanipulator', 'image_lib');
renameStorageKey('base_core', 'siteUrl', 'site_url');
renameStorageKey('base_core', 'smtpHost', 'smtp_host');
renameStorageKey('base_core', 'smtpPassword', 'smtp_password');
renameStorageKey('base_core', 'smtpUsername', 'smtp_username');

// Engine 15.28 removed the SSL proxy for the login and registration forms
LibGenericStorage::deleteAttribute('base_internet_login', 'sslProxyUrl');
LibGenericStorage::deleteAttribute('base_internet_login', 'ssl_proxy_url');

renameStorageKey('base_intranet_home', 'checkFilePermissions', 'check_file_permissions');
renameStorageKey('base_intranet_home', 'passwordICalendar', 'icalendar_password');
renameStorageKey('base_intranet_home', 'userNameICalendar', 'icalendar_username');
renameStorageKey('base_intranet_home', 'showReservations', 'show_reservations');

renameStorageKey('base_intranet_personen', 'showGroupY', 'show_group_y');

renameStorageKey('mod_internet_home', 'fb_url', 'facebook_url');
renameStorageKey('mod_internet_home', 'wp_url', 'wikipedia_url');
renameStorageKey('mod_internet_home', 'showFbPagePlugin', 'show_facebook_plugin');

renameStorageKey('mod_internet_kontakt', 'showHaftungshinweis', 'show_haftungshinweis');
renameStorageKey('mod_internet_kontakt', 'showSenior', 'show_senior');
renameStorageKey('mod_internet_kontakt', 'showJubelsenior', 'show_jubelsenior');
renameStorageKey('mod_internet_kontakt', 'showConsenior', 'show_consenior');
renameStorageKey('mod_internet_kontakt', 'showFuchsmajor', 'show_fuchsmajor');
renameStorageKey('mod_internet_kontakt', 'showFuchsmajor2', 'show_fuchsmajor2');

// The Facebook event integration has been removed; its app secret is no longer needed
LibGenericStorage::deleteAttribute('base_core', 'facebook_secret_key');
renameStorageKey('mod_internet_kontakt', 'showQuaestor', 'show_quaestor');
renameStorageKey('mod_internet_kontakt', 'showScriptor', 'show_scriptor');

renameStorageKey('mod_intranet_download', 'rightsPreselection', 'preselect_rights');

renameStorageKey('mod_intranet_rundbrief', 'preselectInteressierteAHAH', 'preselect_int_ahah');

if (!function_exists('vcmsMigrateLegacyLibraryGlobals')) {
    /**
     * Engine 15.12 replaced the $lib* globals by static classes. Rewrites code in the modules and
     * in custom/ that still uses the globals, above all the pages in the custom/ directory of a
     * module, which survive module updates, and modules that are not part of the repository.
     * Every changed file is backed up first and only written if the result parses. Can be run
     * any number of times.
     * @return non-falsy-string[]
     */
    function vcmsMigrateLegacyLibraryGlobals(): array
    {
        $backupRelativePath = 'custom/backup-engine-15.12';
        $migratedFiles = [];
        $failedFiles = [];

        foreach (['modules', 'custom'] as $directoryRelativePath) {
            $directoryAbsolutePath = LibFilesystem::getAbsolutePath($directoryRelativePath);

            if (!is_dir($directoryAbsolutePath)) {
                continue;
            }

            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directoryAbsolutePath, FilesystemIterator::SKIP_DOTS));

            foreach ($iterator as $file) {
                if (!$file instanceof SplFileInfo) {
                    continue;
                }

                $fileRelativePath = $directoryRelativePath . '/' . substr($file->getPathname(), strlen($directoryAbsolutePath) + 1);

                if (!$file->isFile() || !in_array(strtolower($file->getExtension()), ['php', 'html', 'htm'])
                        || str_starts_with($fileRelativePath, $backupRelativePath . '/')) {
                    continue;
                }

                $code = file_get_contents($file->getPathname());

                if ($code === false || !preg_match('/\$lib[A-Z]/', $code)) {
                    continue;
                }

                $migratedCode = vcmsRewriteLegacyLibraryGlobals($code);

                if ($migratedCode === $code) {
                    continue;
                }

                if ($migratedCode === null || !vcmsIsParsablePhp($migratedCode)) {
                    LibMessages::addError('Die Datei ' . $fileRelativePath . ' konnte nicht auf die statischen Klassen umgestellt werden und muss von Hand angepasst werden.');
                    $failedFiles[] = $fileRelativePath;
                    continue;
                }

                $backupAbsolutePath = LibFilesystem::getAbsolutePath($backupRelativePath . '/' . $fileRelativePath);
                @mkdir(dirname($backupAbsolutePath), 0o777, true);
                file_put_contents(LibFilesystem::getAbsolutePath($backupRelativePath . '/.htaccess'), 'deny from all');

                // An existing backup comes from an earlier, aborted run and holds the original
                $isBackedUp = is_file($backupAbsolutePath) || copy($file->getPathname(), $backupAbsolutePath);

                if (!$isBackedUp || file_put_contents($file->getPathname(), $migratedCode) === false) {
                    LibMessages::addError('Die Datei ' . $fileRelativePath . ' konnte nicht geschrieben werden.');
                    $failedFiles[] = $fileRelativePath;
                    continue;
                }

                $migratedFiles[] = $fileRelativePath;
            }
        }

        if (count($migratedFiles) > 0) {
            LibMessages::addNotification('Auf die statischen Klassen umgestellt, Sicherung in ' . $backupRelativePath . ': ' . implode(', ', $migratedFiles));
        }

        // Kept for the system check on the intranet home, which shows them to the Internetwart; the
        // list of migrated files grows over runs, the list of failed files reflects the last run
        $previouslyMigratedFiles = array_filter(explode("\n", (string) LibGenericStorage::loadValue('base_core', 'legacy_globals_migrated_files')));
        LibGenericStorage::saveValue('base_core', 'legacy_globals_migrated_files', implode("\n", array_unique(array_merge($previouslyMigratedFiles, $migratedFiles))));
        LibGenericStorage::saveValue('base_core', 'legacy_globals_failed_files', implode("\n", $failedFiles));

        return $migratedFiles;
    }

    /*
    * Mechanical rewrite of the $lib* globals; code that the rules do not cover keeps referring to
    * the globals and fails at runtime with an undefined variable
    */
    function vcmsRewriteLegacyLibraryGlobals(string $code): ?string
    {
        $classes = ['Association' => 'LibAssociation', 'Auth' => 'LibAuth', 'Cronjobs' => 'LibCronjobs',
            'Db' => 'LibDb', 'Event' => 'LibEvent', 'Filesystem' => 'LibFilesystem', 'Form' => 'LibForm',
            'Gallery' => 'LibGallery', 'GenericStorage' => 'LibGenericStorage', 'Global' => 'LibGlobal',
            'Http' => 'LibHttp', 'Image' => 'LibImage', 'Mail' => 'LibMail', 'ModuleHandler' => 'LibModuleHandler',
            'ModuleParser' => 'LibModuleParser', 'Person' => 'LibPerson', 'RepositoryClient' => 'LibRepositoryClient',
            'SecurityManager' => 'LibSecurityManager', 'String' => 'LibString', 'Time' => 'LibTime'];
        $properties = ['semester' => 'Semester', 'pid' => 'Pid', 'page' => 'Page', 'module' => 'Module',
            'iid' => 'Iid', 'libInclude' => 'Include'];
        $boundary = '(?![A-Za-z0-9_])';
        // Only the variables of the engine libraries, not other variables whose name starts with lib
        $libraryVariable = '\\$lib(Config|' . implode('|', array_keys($classes)) . ')' . $boundary;

        // Guard clauses
        $code = vcmsReplacePattern('/!is_object\(\$libGlobal\)\s*\|\|\s*!\$libAuth->isLoggedin\(\)/i', "!defined('VCMS') || !\\vcms\\LibAuth::isLoggedin()", $code);
        $code = vcmsReplacePattern('/!is_object\(\$libGlobal\)\s*\|\|\s*!is_object\(\$libAuth\)/', "!defined('VCMS')", $code);
        $code = vcmsReplacePattern('/!is_object\(\$libGlobal\)/', "!defined('VCMS')", $code);

        // Global statements and explicit connects
        $code = vcmsReplacePatternCallback('/^([ \t]*)global\s+([^;]*);[ \t]*\r?\n/m', function ($match) use ($libraryVariable): string {
            $variables = array_filter(array_map('trim', explode(',', LibValue::string($match[2]))), function ($variable) use ($libraryVariable): bool {
                return !preg_match('/^' . $libraryVariable . '$/', $variable);
            });

            return count($variables) > 0 ? $match[1] . 'global ' . implode(', ', $variables) . ";\n" : '';
        }, $code);
        $code = vcmsReplacePattern('/^[ \t]*\$libDb->connect\(\);[ \t]*\r?\n/m', '', $code);

        // Messages and request state of the former LibGlobal
        $code = vcmsReplacePattern('/\$libGlobal->errorTexts\[\]\s*=\s*(.*);/', '\\vcms\\LibMessages::addError($1);', $code);
        $code = vcmsReplacePattern('/\$libGlobal->notificationTexts\[\]\s*=\s*(.*);/', '\\vcms\\LibMessages::addNotification($1);', $code);
        $code = vcmsReplacePattern('/count\(\$libGlobal->errorTexts\)\s*>\s*0/', '\\vcms\\LibMessages::hasErrors()', $code);
        $code = vcmsReplaceString('$libGlobal->errorTexts', '\\vcms\\LibMessages::getErrors()', $code);
        $code = vcmsReplacePatternCallback('/\$libGlobal->(semester|pid|page|module|iid|libInclude)\s*=\s*(.*);/', function ($match) use ($properties): string {
            return '\\vcms\\LibRequest::set' . $properties[$match[1]] . '(' . $match[2] . ');';
        }, $code);
        $code = vcmsReplacePatternCallback('/\$libGlobal->(semester|pid|page|module|iid|libInclude)' . $boundary . '(?!\s*\()/', function ($match) use ($properties): string {
            return '\\vcms\\LibRequest::get' . $properties[$match[1]] . '()';
        }, $code);
        $code = vcmsReplaceString(
            ['$libGlobal->version', '$libGlobal->vcmsHostname', '$libGlobal->mkHostname'],
            ['\\vcms\\LibGlobal::VERSION', '\\vcms\\LibGlobal::VCMS_HOSTNAME', '\\vcms\\LibGlobal::MK_HOSTNAME'],
            $code,
        );
        $code = vcmsReplacePattern('/\$libString->(getErrorBoxText|getNotificationBoxText|getErrorBoxHtml)\(/', '\\vcms\\LibMessages::$1(', $code);

        // Libraries passed as values
        $code = vcmsReplacePattern('/,\s*\$libAuth\s*\)/', ')', $code);
        $code = vcmsReplacePattern('/LibTable\(\s*\$libDb\s*\)/', 'LibTable()', $code);
        $code = vcmsReplacePattern('/\[\s*\$lib(' . implode('|', array_keys($classes)) . ')' . $boundary . '\s*,/', '[\\vcms\\Lib$1::class,', $code);

        // Configuration and the remaining method calls
        $code = vcmsReplacePattern('/\$libConfig' . $boundary . '/', '\\vcms\\LibSystemConfig::get()', $code);
        $code = vcmsReplacePatternCallback('/\$lib(' . implode('|', array_keys($classes)) . ')' . $boundary . '\s*->\s*([A-Za-z_][A-Za-z0-9_]*)\s*\(/', function ($match) use ($classes): string {
            return '\\vcms\\' . $classes[$match[1]] . '::' . $match[2] . '(';
        }, $code);

        return $code;
    }

    /*
    * Like preg_replace(), preg_replace_callback() and str_replace(), but they pass a null subject on,
    * so that a step that fails, e.g. on the PCRE backtrack limit, fails the whole rewrite instead of
    * emptying the file
    */
    function vcmsReplacePattern(string $pattern, string $replacement, ?string $subject): ?string
    {
        return $subject === null ? null : preg_replace($pattern, $replacement, $subject);
    }

    /** @param callable(array<int|string, string>): string $callback */
    function vcmsReplacePatternCallback(string $pattern, callable $callback, ?string $subject): ?string
    {
        return $subject === null ? null : preg_replace_callback($pattern, $callback, $subject);
    }

    /**
     * @param string|array<string> $search
     * @param string|array<string> $replace
     */
    function vcmsReplaceString(string|array $search, string|array $replace, ?string $subject): ?string
    {
        return $subject === null ? null : str_replace($search, $replace, $subject);
    }

    function vcmsIsParsablePhp(string $code): bool
    {
        try {
            // Throws a ParseError for code that does not parse
            \PhpToken::tokenize($code, TOKEN_PARSE);
            return true;
        } catch (ParseError $e) {
            return false;
        }
    }
}

/*
* Engine 15.12: static classes instead of the $lib* globals
*/
vcmsMigrateLegacyLibraryGlobals();
