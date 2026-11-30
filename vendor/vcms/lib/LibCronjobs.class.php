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

namespace vcms;

class LibCronjobs
{
    private const FILES_TO_DELETE = ['.gitignore', 'composer.json', 'inc.php',
        'installer.php', 'installer2.php', 'installer3.php', 'installer.txt',
        'Installationsanleitung.html', 'INSTALLATIONSANLEITUNG.txt', 'INSTALL.md',
        'LICENSE', 'LICENSE.txt', 'README.md'];

    private const DIRECTORIES_TO_DELETE = ['design', 'js', 'lib', 'styles',
        'modules/base_core', 'modules/base_internet_login',
        'modules/base_internet_vereine', 'modules/base_intranet_administration_dbverwaltung',
        'modules/base_intranet_dbadmin', 'modules/base_intranet_home', 'modules/base_intranet_personen',
        'modules/base_updatemanager', 'modules/mod_intranet_administration_export', 'vendor/chart'];

    private const DIRECTORIES_TO_CREATE = ['temp', 'custom/styles', 'custom/intranet',
        'custom/intranet/downloads', 'custom/intranet/mitgliederfotos',
        'custom/semestercover', 'custom/veranstaltungsfotos'];

    private const DIRECTORIES_WITH_HTACCESS_FILE = ['custom/intranet',
        'custom/veranstaltungsfotos', 'temp', 'vendor/httpful', 'vendor/pear',
        'vendor/phpmailer', 'vendor/vcms/install', 'vendor/vcms/layout', 'vendor/webauthn',
        'vendor/vcms/lib', 'vendor/vcms/modules'];

    /*
    * Columns that previously ran through protectXSS() on write and are therefore
    * stored HTML-encoded in the database. See migrateLegacyHtmlEntities().
    *
    * Deliberately not included:
    * - ipadresse (was never encoded)
    * - Columns that serve as value foreign keys (base_gruppe.bezeichnung,
    *   base_status.bezeichnung, base_person.status, semester columns). They contain
    *   only short, validated identifiers without & < >; decoding them would break
    *   the linkage between the tables.
    */
    private const LEGACY_ENCODED_COLUMNS = [
        'base_status' => ['beschreibung'],
        'base_region' => ['bezeichnung'],
        'base_gruppe' => ['beschreibung'],
        'base_person' => ['anrede', 'titel', 'rang', 'vorname', 'praefix', 'name',
            'suffix', 'geburtsname', 'zusatz1', 'strasse1', 'ort1', 'plz1', 'land1',
            'telefon1', 'zusatz2', 'strasse2', 'ort2', 'plz2', 'land2', 'telefon2',
            'mobiltelefon', 'email', 'skype', 'webseite', 'beruf', 'tod_ort',
            'spitzname', 'vita', 'bemerkung'],
        'base_veranstaltung' => ['titel', 'spruch', 'beschreibung', 'ort'],
        'base_verein' => ['name', 'kuerzel', 'titel', 'rang', 'dachverband', 'zusatz1',
            'strasse1', 'ort1', 'plz1', 'land1', 'telefon1', 'webseite', 'wahlspruch',
            'farbenstrophe', 'farbenstrophe_inoffiziell', 'fuchsenstrophe', 'bundeslied',
            'farbe1', 'farbe2', 'farbe3', 'farbe4', 'beschreibung'],
        'base_vip' => ['praefix', 'name', 'suffix', 'vorname', 'anrede', 'titel', 'rang',
            'zusatz1', 'strasse1', 'plz1', 'ort1', 'land1', 'telefon1', 'status',
            'grund', 'bemerkung'],
        'sys_genericstorage' => ['value'],
        'mod_internethome_nachricht' => ['text'],
        'mod_chargierkalender_veranstaltung' => ['beschreibung'],
        'mod_news_kategorie' => ['bezeichnung'],
        'mod_news_news' => ['text'],
        'mod_reservierung_reservierung' => ['beschreibung'],
    ];

    public static function executeDueJobs(): void
    {
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_log_intranet WHERE aktion = 10 AND DATEDIFF(NOW(), datum) < 1');
        $stmt->execute();
        $count = LibDb::fetchValue($stmt, 'number');

        if ($count == 0) {
            LibDb::query('INSERT INTO sys_log_intranet (aktion, datum) VALUES (10, NOW())');

            self::executeJobs();

            if (date('j') == 1) {
                self::setGalleryPublicityLevels();
            }
        }
    }

    public static function executeJobs(): void
    {
        self::deleteFiles();
        self::deleteDirectories();
        self::createMissingDirectories();
        self::createHtaccessFiles();
        self::cleanSysLogIntranet();
        LibAuth::deleteExpiredTokens();
        LibThrottle::clean();
        self::initConfiguration();
        self::migrateLegacyHtmlEntities();

        if (LibGenericStorage::loadValue('base_core', 'delete_ausgetretene') == 1) {
            self::cleanBasePerson();
        }
    }

    /** @return list<string> */
    public static function getDirectoriesToCreate(): array
    {
        return self::DIRECTORIES_TO_CREATE;
    }

    /** @return list<string> */
    public static function getDirectoriesWithHtaccessFile(): array
    {
        return self::DIRECTORIES_WITH_HTACCESS_FILE;
    }

    public static function deleteFiles(): void
    {
        foreach (self::FILES_TO_DELETE as $file) {
            $absolutePath = LibFilesystem::getAbsolutePath($file);

            if (is_file($absolutePath)) {
                unlink($absolutePath);
            }
        }
    }

    public static function deleteDirectories(): void
    {
        foreach (self::DIRECTORIES_TO_DELETE as $relativePath) {
            $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

            if (is_dir($absolutePath)) {
                LibFilesystem::deleteDirectory($relativePath);
            }
        }
    }

    public static function createMissingDirectories(): void
    {
        foreach (self::DIRECTORIES_TO_CREATE as $relativePath) {
            $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

            if (!is_dir($absolutePath)) {
                @mkdir($absolutePath);
            }
        }
    }

    public static function createHtaccessFiles(): void
    {
        foreach (self::DIRECTORIES_WITH_HTACCESS_FILE as $directory) {
            self::createHtaccessFile($directory);
        }

        $files = array_diff(scandir('modules'), ['.', '..']);

        foreach ($files as $file) {
            if (is_dir('modules/' . $file)) {
                $relativePath = 'modules/' . $file;
                $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

                if (is_dir($absolutePath . '/scripts')) {
                    if (!self::hasHtaccessDenyFile($absolutePath . '/scripts')) {
                        self::generateHtaccessDenyFile($absolutePath . '/scripts');
                    }
                }

                if (is_dir($absolutePath . '/install')) {
                    if (!self::hasHtaccessDenyFile($absolutePath . '/install')) {
                        self::generateHtaccessDenyFile($absolutePath . '/install');
                    }
                }
            }
        }
    }

    public static function createHtaccessFile(?string $relativePath): void
    {
        $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

        if (!self::hasHtaccessDenyFile($absolutePath)) {
            self::generateHtaccessDenyFile($absolutePath);
        }
    }

    public static function cleanSysLogIntranet(): void
    {
        LibDb::query('DELETE FROM sys_log_intranet WHERE datum IS NULL OR DATEDIFF(NOW(), datum) > 90');
    }

    public static function cleanBasePerson(): void
    {
        LibDb::query("UPDATE base_person SET zusatz1=NULL, strasse1=NULL, ort1=NULL, plz1=NULL, land1=NULL, datum_adresse1_stand=NULL, zusatz2=NULL, strasse2=NULL, ort2=NULL, plz2=NULL, land2=NULL, datum_adresse2_stand=NULL, region1=NULL, region2=NULL, telefon1=NULL, telefon2=NULL, mobiltelefon=NULL, email=NULL, skype=NULL, webseite=NULL, datum_geburtstag=NULL, beruf=NULL, heirat_partner=NULL, heirat_datum=NULL, tod_datum=NULL, tod_ort=NULL, status=NULL, spitzname=NULL, vita=NULL, bemerkung=NULL WHERE gruppe='X' AND (datum_gruppe_stand < '1000-01-01' OR datum_gruppe_stand IS NULL OR DATEDIFF(NOW(), datum_gruppe_stand) > 30)");
        LibDb::query("DELETE FROM sys_auth_passkey WHERE person IN (SELECT id FROM base_person WHERE gruppe='X' AND (datum_gruppe_stand < '1000-01-01' OR datum_gruppe_stand IS NULL OR DATEDIFF(NOW(), datum_gruppe_stand) > 30))");
    }

    /**
     * One-time data migration: Until the switch to escaping on output, all values were
     * passed through protectXSS() on write and are therefore stored HTML-encoded in the
     * database. Since output is now escaped as well, they would appear double-encoded
     * ("Müller &amp;amp; Sohn"). This method undoes the old encoding exactly once.
     *
     * It must not run more than once, because a second pass would shorten text a user
     * literally entered like "&amp;amp;" to "&amp;". Hence the switch in the Generic
     * Storage.
     */
    public static function migrateLegacyHtmlEntities(): void
    {
        if (LibGenericStorage::attributeExists('base_core', 'legacy_entities_decoded')) {
            return;
        }

        foreach (self::LEGACY_ENCODED_COLUMNS as $table => $columns) {
            if (!self::tableExists($table)) {
                continue;
            }

            foreach ($columns as $column) {
                self::decodeLegacyHtmlEntitiesInColumn($table, $column);
            }
        }

        LibGenericStorage::saveValue('base_core', 'legacy_entities_decoded', '1');
    }

    /**
     * Reverts htmlspecialchars($value, ENT_NOQUOTES) for a single column. The old
     * encoding only replaced & < >, so only that is reverted here and not e.g.
     * html_entity_decode() used: VCMS never produced entities like &auml;; they are
     * literal user text and must remain untouched.
     *
     * The order matters. &lt; and &gt; are resolved first, &amp; last, so that a
     * literally entered "&lt;" (stored as "&amp;lt;") becomes "&lt;" again and not "<".
     */
    public static function decodeLegacyHtmlEntitiesInColumn(?string $table, ?string $column): void
    {
        $sql = 'UPDATE ' . $table . ' SET ' . $column . ' = '
            . 'REPLACE(REPLACE(REPLACE(' . $column . ", '&lt;', '<'), '&gt;', '>'), '&amp;', '&') "
            . 'WHERE ' . $column . " LIKE '%&lt;%' OR " . $column . " LIKE '%&gt;%' OR " . $column . " LIKE '%&amp;%'";

        LibDb::query($sql);
    }

    public static function tableExists(?string $table): bool
    {
        $stmt = LibDb::prepare('SHOW TABLES LIKE :table');
        $stmt->bindValue(':table', $table);
        $stmt->execute();

        return $stmt->fetch() !== false;
    }

    public static function setGalleryPublicityLevels(): void
    {
        $count = LibGenericStorage::loadValue('base_core', 'event_public_gallery_semesters');

        if ($count > 0) {
            $semester = LibTime::getSemesterName();

            for ($i = 0; $i < $count; $i++) {
                $semester = LibTime::getPreviousSemesterNameOfSemester($semester);
            }

            LibGallery::setPublicityLevelsUntilSemester($semester, 'I');
        }
    }

    public static function initConfiguration(): void
    {
        // The installer sets the address of the site; it is not derived from the Host header of a
        // request, as it goes into login links and binds the passkeys
        if (!LibGenericStorage::attributeExists('base_core', 'site_url')) {
            LibGenericStorage::saveValue('base_core', 'site_url', '');
        }

        // Empty: passkeys are bound to the main domain and usable on the host of the site; set: bound to
        // this domain and usable on all its subdomains, see LibPasskey
        if (!LibGenericStorage::attributeExists('base_core', 'passkey_domain')) {
            LibGenericStorage::saveValue('base_core', 'passkey_domain', '');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'smtp_host')) {
            LibGenericStorage::saveValue('base_core', 'smtp_host', '');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'smtp_username')) {
            LibGenericStorage::saveValue('base_core', 'smtp_username', '');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'smtp_password')) {
            LibGenericStorage::saveValue('base_core', 'smtp_password', '');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'smtp_port')) {
            LibGenericStorage::saveValue('base_core', 'smtp_port', 587);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'smtp_debug')) {
            LibGenericStorage::saveValue('base_core', 'smtp_debug', 0);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'facebook_appid')) {
            LibGenericStorage::saveValue('base_core', 'facebook_appid', '');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'image_lib')) {
            LibGenericStorage::saveValue('base_core', 'image_lib', '1');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'brand')) {
            LibGenericStorage::saveValue('base_core', 'brand', LibSystemConfig::get()->verbindungName);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'brand_xs')) {
            LibGenericStorage::saveValue('base_core', 'brand_xs', LibSystemConfig::get()->verbindungName);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'delete_ausgetretene')) {
            LibGenericStorage::saveValue('base_core', 'delete_ausgetretene', 0);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'event_preselect_intern')) {
            LibGenericStorage::saveValue('base_core', 'event_preselect_intern', 0);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'event_banned_titles')) {
            LibGenericStorage::saveValue('base_core', 'event_banned_titles', 'AH-Besuch,Vortrag,Vortragsabend');
        }

        if (!LibGenericStorage::attributeExists('base_core', 'event_public_gallery_semesters')) {
            LibGenericStorage::saveValue('base_core', 'event_public_gallery_semesters', 0);
        }

        // 0: permissive Content Security Policy, 1: report violations of the strict one, 2: enforce
        // the strict one, see LibHttp::sendStrictContentSecurityPolicy()
        if (!LibGenericStorage::attributeExists('base_core', 'strict_csp')) {
            LibGenericStorage::saveValue('base_core', 'strict_csp', 0);
        }

        if (!LibGenericStorage::attributeExists('base_core', 'auto_update')) {
            LibGenericStorage::saveValue('base_core', 'auto_update', '1');
        }
    }

    // ------------------------------------------------------

    public static function generateHtaccessAllowFile(?string $directory): void
    {
        $content = 'allow from all';
        self::generateHtaccessFile($directory, $content);
    }

    public static function generateHtaccessDenyFile(?string $directory): void
    {
        $content = 'deny from all';
        self::generateHtaccessFile($directory, $content);
    }

    public static function generateHtaccessFile(?string $directory, string $content): void
    {
        $path = $directory . '/.htaccess';
        $handle = @fopen($path, 'w');

        if ($handle === false) {
            return;
        }

        @fwrite($handle, $content);
        @fclose($handle);
    }

    public static function hasHtaccessDenyFile(?string $directory): bool
    {
        $path = $directory . '/.htaccess';

        if (!is_file($path)) {
            return false;
        }

        $handle = @fopen($path, 'r');

        if ($handle === false) {
            return false;
        }

        $size = @filesize($path);
        $content = $size > 0 ? @fread($handle, $size) : '';
        @fclose($handle);

        if ($content == 'deny from all') {
            return true;
        } else {
            return false;
        }
    }

    // ------------------------------------------------------

    /*
    * The address of the current request, only as suggestion in the installer, as the Host header
    * comes from the client
    */
    public static function getCurrentSiteUrl(): string
    {
        $result = (@$_SERVER['HTTPS'] == 'on') ? 'https://' : 'http://';
        $result .= LibValue::string($_SERVER['SERVER_NAME'] ?? '');
        $port = LibValue::string($_SERVER['SERVER_PORT'] ?? '');

        if ($port != '80' && $port != '443') {
            $result .= ':' . $port;
        }

        return $result;
    }
}
