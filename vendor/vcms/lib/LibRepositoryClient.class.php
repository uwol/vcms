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

use PDO;

class LibRepositoryClient
{
    private const MODULES_RELATIVE_DIRECTORY_PATH = 'modules';
    private const ENGINE_UPDATE_SCRIPT = 'vendor/vcms/install/update.php';
    private const TEMP_RELATIVE_DIRECTORY_PATH = 'temp';

    // Seconds after which an unfinished update run counts as aborted
    private const UPDATE_RUN_TIMEOUT = 600;
    private const UPDATE_RUN_MAX_ATTEMPTS = 3;

    public static function getRepoHostname(): string
    {
        return 'api.' . LibGlobal::VCMS_HOSTNAME;
    }

    public static function getTempAbsoluteDirectoryPath(): string
    {
        return LibFilesystem::getAbsolutePath(self::TEMP_RELATIVE_DIRECTORY_PATH);
    }

    /** @return array<mixed> */
    public static function getModuleVersions(): array
    {
        $url = 'http://' . self::getRepoHostname() . '/manifest.json?id=' . LibGlobal::getSiteUrlAuthority() . '&version=' . LibGlobal::VERSION;
        $modules = json_decode(LibHttp::get($url) ?? '', true);

        if (!is_array($modules)) {
            $modules = [];
        }

        // The modules are keyed by their id
        foreach (array_keys(LibModuleHandler::getModules()) as $id) {
            $isBaseModule = substr((string) $id, 0, 5) == 'base_';

            if (!$isBaseModule) {
                if (!array_key_exists($id, $modules)) {
                    $modules[$id] = '';
                }
            }
        }

        ksort($modules);

        return $modules;
    }

    /**
     * @return bool[]
     */
    public static function getModuleStates(): array
    {
        $versions = self::getModuleVersions();
        $result = [];

        foreach ($versions as $key => $version) {
            if ($key == 'engine') {
                $result['engine'] = self::isNewerVersion($version, LibGlobal::VERSION);
            } elseif (LibModuleHandler::moduleIsAvailable($key)) {
                $module = LibModuleHandler::getModuleByModuleid($key);
                $result[$key] = self::isNewerVersion($version, $module?->getVersion());
            }
        }

        return $result;
    }

    /*
    * Whether the version in the repository is newer than the installed one. Versions are compared
    * as floats, so 15.5 is newer than 15.42. A module that the repository does not list has the
    * version '' and is never newer.
    */
    public static function isNewerVersion(mixed $available, mixed $installed): bool
    {
        return (float) LibValue::number($available) > (float) LibValue::number($installed);
    }

    /*
    * Extracts a package into the temp directory, where it unpacks into the given directory, e.g.
    * temp/engine. A directory left from an earlier run is deleted first, so that no stale files
    * are copied with the package. The reason of a failure goes to the PHP error log.
    */
    private static function extractPackage(string $tarAbsoluteFilePath, string $tempRelativeDirectoryPath): bool
    {
        if (is_dir(LibFilesystem::getAbsolutePath($tempRelativeDirectoryPath))) {
            LibFilesystem::deleteDirectory($tempRelativeDirectoryPath);
        }

        try {
            LibTar::extract($tarAbsoluteFilePath, LibFilesystem::getAbsolutePath(self::TEMP_RELATIVE_DIRECTORY_PATH));
        } catch (\RuntimeException $e) {
            error_log('VCMS: The package ' . $tarAbsoluteFilePath . ' could not be extracted: ' . $e->getMessage());
            return false;
        }

        return true;
    }

    public static function installModule(?string $module): void
    {
        if (!self::isValidModuleName($module)) {
            LibMessages::addError('Ungültiger Modulname.');
            return;
        }

        $tarRelativeFilePath = self::TEMP_RELATIVE_DIRECTORY_PATH . '/' . $module . '.tar';
        $tarAbsoluteFilePath = LibFilesystem::getAbsolutePath($tarRelativeFilePath);

        $tempModuleRelativeDirectoryPath = self::TEMP_RELATIVE_DIRECTORY_PATH . '/' . $module;
        $tempModuleAbsoluteDirectoryPath = LibFilesystem::getAbsolutePath($tempModuleRelativeDirectoryPath);

        $moduleRelativeDirectoryPath = self::MODULES_RELATIVE_DIRECTORY_PATH . '/' . $module;
        $moduleAbsoluteDirectoryPath = LibFilesystem::getAbsolutePath($moduleRelativeDirectoryPath);

        $isUpdate = is_dir($moduleAbsoluteDirectoryPath);

        LibMessages::addNotification('Lade Modulpaket aus dem Repository.');

        if (!LibHttp::download('http://' . self::getRepoHostname() . '/packages/' . $module . '.tar', $tarAbsoluteFilePath)) {
            LibMessages::addError('Das Modulpaket konnte nicht aus dem Repository geladen werden.');
            return;
        }

        LibMessages::addNotification('Entpacke das Paket in den temp-Ordner.');

        if (self::extractPackage($tarAbsoluteFilePath, $tempModuleRelativeDirectoryPath) && is_dir($tempModuleAbsoluteDirectoryPath)) {
            if (is_file($tempModuleAbsoluteDirectoryPath . '/' . LibModuleHandler::MANIFEST_FILE)) {
                if (!$isUpdate) {
                    LibFilesystem::copyDirectory($tempModuleRelativeDirectoryPath, $moduleRelativeDirectoryPath);
                } else {
                    $filesToDelete = array_diff(scandir($moduleAbsoluteDirectoryPath), ['.', '..', 'custom']);

                    foreach ($filesToDelete as $file) {
                        $fileRelativePath = $moduleRelativeDirectoryPath . '/' . $file;
                        $fileAbsolutePath = LibFilesystem::getAbsolutePath($fileRelativePath);

                        if (is_dir($fileAbsolutePath)) {
                            LibMessages::addNotification('Lösche ' . $fileRelativePath . '.');
                            LibFilesystem::deleteDirectory($fileRelativePath);
                        } elseif (is_file($fileAbsolutePath)) {
                            LibMessages::addNotification('Lösche ' . $fileRelativePath . '.');
                            unlink($fileAbsolutePath);
                        }
                    }

                    LibMessages::addNotification('Kopiere aktualisiertes Modul in den Modulordner ' . $moduleRelativeDirectoryPath . '.');

                    $filesToCopy = array_diff(scandir($tempModuleAbsoluteDirectoryPath), ['.', '..']);

                    foreach ($filesToCopy as $file) {
                        $fileRelativePath = $tempModuleRelativeDirectoryPath . '/' . $file;
                        $fileAbsolutePath = LibFilesystem::getAbsolutePath($fileRelativePath);

                        if ($file == 'custom') {
                            LibFilesystem::mergeDirectory($fileRelativePath, $moduleRelativeDirectoryPath . '/' . $file);
                        } elseif (is_dir($fileAbsolutePath)) {
                            LibFilesystem::copyDirectory($fileRelativePath, $moduleRelativeDirectoryPath . '/' . $file);
                        } elseif (is_file($fileAbsolutePath)) {
                            copy($fileRelativePath, $moduleRelativeDirectoryPath . '/' . $file);
                        }
                    }
                }

                self::refreshModuleHandler();

                $moduleObject = LibModuleHandler::getModuleByModuleid($module);

                // A manifest that does not parse leaves the module unloaded; the parser has reported why
                if ($moduleObject === null) {
                    LibMessages::addError('Das Modul ' . $module . ' wurde kopiert, konnte aber nicht geladen werden. Prüfe seine ' . LibModuleHandler::MANIFEST_FILE . '.');
                } elseif (!$isUpdate && $moduleObject->getInstallScript() != '') {
                    LibMessages::addNotification('Führe Installationsskript des Moduls aus.');
                    $scriptAbsolutePath = LibFilesystem::getAbsolutePath($moduleObject->getPath() . '/' . $moduleObject->getInstallScript());
                    include($scriptAbsolutePath);
                } elseif ($isUpdate && $moduleObject->getUpdateScript() != '') {
                    LibMessages::addNotification('Führe Aktualisierungsskript des Moduls aus.');
                    $scriptAbsolutePath = LibFilesystem::getAbsolutePath($moduleObject->getPath() . '/' . $moduleObject->getUpdateScript());
                    include($scriptAbsolutePath);
                }
            } else {
                LibMessages::addError('Das heruntergeladene Modulpaket enthält keine ' . LibModuleHandler::MANIFEST_FILE);
            }
        } else {
            LibMessages::addError('Das heruntergeladene Modulpaket konnte nicht entpackt werden.');
        }

        LibMessages::addNotification('Lösche temporäres Modulpaket ' . $tarRelativeFilePath . '.');
        @unlink($tarAbsoluteFilePath);

        LibMessages::addNotification('Lösche temporären Modulordner ' . $tempModuleRelativeDirectoryPath . '.');

        if (is_dir($tempModuleAbsoluteDirectoryPath)) {
            LibFilesystem::deleteDirectory($tempModuleRelativeDirectoryPath);
        }
    }

    public static function uninstallModule(?string $module): void
    {
        if (!self::isValidModuleName($module)) {
            LibMessages::addError('Ungültiger Modulname.');
            return;
        }

        $moduleRelativeDirectoryPath = self::MODULES_RELATIVE_DIRECTORY_PATH . '/' . $module;
        $moduleObject = LibModuleHandler::getModuleByModuleid($module);

        if (is_object($moduleObject) && $moduleObject->getUninstallScript() != '') {
            LibMessages::addNotification('Führe Deinstallationsskript des Moduls aus.');
            $scriptAbsolutePath = LibFilesystem::getAbsolutePath($moduleObject->getPath() . '/' . $moduleObject->getUninstallScript());
            include($scriptAbsolutePath);
        }

        LibMessages::addNotification('Lösche den Modulordner ' . $moduleRelativeDirectoryPath . '.');
        LibFilesystem::deleteDirectory($moduleRelativeDirectoryPath);

        self::refreshModuleHandler();
    }

    // Module names become directory and file names, so they must not contain path separators or dots
    private static function isValidModuleName(?string $module): bool
    {
        return is_string($module) && preg_match('/^[a-z0-9_]+$/', $module) === 1;
    }

    public static function updateEngine(): void
    {
        $tarRelativeFilePath = self::TEMP_RELATIVE_DIRECTORY_PATH . '/engine.tar';
        $tarAbsoluteFilePath = LibFilesystem::getAbsolutePath($tarRelativeFilePath);

        $tempEngineRelativeDirectoryPath = self::TEMP_RELATIVE_DIRECTORY_PATH . '/engine';
        $tempEngineAbsoluteDirectoryPath = LibFilesystem::getAbsolutePath($tempEngineRelativeDirectoryPath);

        LibMessages::addNotification('Lade Enginepaket aus dem Repository.');

        if (!LibHttp::download('http://' . self::getRepoHostname() . '/packages/engine.tar', $tarAbsoluteFilePath)) {
            LibMessages::addError('Das Enginepaket konnte nicht aus dem Repository geladen werden.');
            return;
        }

        LibMessages::addNotification('Entpacke Enginepaket in den temp-Ordner.');

        if (!self::extractPackage($tarAbsoluteFilePath, $tempEngineRelativeDirectoryPath) || !is_dir($tempEngineAbsoluteDirectoryPath)) {
            LibMessages::addError('Das Enginepaket konnte nicht entpackt werden.');
        } elseif (!is_file($tempEngineAbsoluteDirectoryPath . '/index.php')
            || !is_file($tempEngineAbsoluteDirectoryPath . '/api.php')
            || !is_file($tempEngineAbsoluteDirectoryPath . '/vendor/vcms/initialize.php')) {
            // The old engine is deleted below, so an incomplete package would leave no working site
            LibMessages::addError('Das Enginepaket ist fehlerhaft.');
        } elseif (file_exists($tempEngineAbsoluteDirectoryPath . '/custom')
            || file_exists($tempEngineAbsoluteDirectoryPath . '/modules')) {
            // The package is copied over the installation and would overwrite the configuration,
            // the photos and the modules
            LibMessages::addError('Das Enginepaket enthält die Ordner custom oder modules und wird nicht installiert.');
        } else {
            LibCronjobs::deleteFiles();

            unlink(LibFilesystem::getAbsolutePath('api.php'));
            unlink(LibFilesystem::getAbsolutePath('index.php'));

            LibFilesystem::deleteDirectory('vendor');

            LibMessages::addNotification('Installiere neue Engine.');
            LibFilesystem::copyDirectory($tempEngineRelativeDirectoryPath, '.');

            // The classes of the old engine are still loaded in this request, so the update scripts
            // run on the next request, see runUpdatesAfterEngineChange()
            LibMessages::addNotification('Die Aktualisierungsskripte laufen beim nächsten Seitenaufruf.');
        }
    }

    /*
    * Runs the update scripts of the engine and of all modules once after the engine version has
    * changed, whether the engine was updated by the module manager, by the auto-update or by
    * hand. The scripts run on the first request of the new engine, because the request that
    * copied the new engine still has the classes of the old engine loaded. They are idempotent.
    */
    public static function runUpdatesAfterEngineChange(): void
    {
        $state = LibGenericStorage::loadValue('base_core', 'engine_version');

        if ($state === LibGlobal::VERSION) {
            return;
        }

        $runningState = self::claimUpdateRun($state);

        if ($runningState === null) {
            return;
        }

        // The run happens in the request of an arbitrary visitor, who must not be able to abort it
        ignore_user_abort(true);
        @set_time_limit(0);

        // The messages of the scripts must not appear on the page of an arbitrary visitor
        $succeeded = true;

        $messages = LibMessages::capture(function () use (&$succeeded): void {
            $succeeded = self::runUpdateScript(self::ENGINE_UPDATE_SCRIPT) && $succeeded;

            // The modules were loaded before the engine update script ran, which may have changed
            // them, e.g. renamed their manifests; reload them so that their update scripts run
            self::refreshModuleHandler();

            foreach (LibModuleHandler::getModules() as $module) {
                if ($module->getUpdateScript() != '') {
                    $succeeded = self::runUpdateScript($module->getPath() . '/' . $module->getUpdateScript()) && $succeeded;
                }
            }
        });

        foreach ($messages['errors'] as $error) {
            error_log('VCMS update to engine ' . LibGlobal::VERSION . ': ' . $error);
        }

        if ($succeeded) {
            // Stored only after the run, so that an aborted run is repeated
            LibGenericStorage::saveValue('base_core', 'engine_version', LibGlobal::VERSION);
        } else {
            // A failed script, e.g. after a lock wait timeout, is repeated with the whole run on the
            // next request: the start timestamp 0 marks the run as aborted and keeps its attempt count
            $attempt = substr($runningState, (int) strrpos($runningState, ':') + 1);
            self::swapUpdateState($runningState, 'running:0:' . $attempt);
        }
    }

    /*
    * The state in base_core/engine_version is the version whose updates are done, or
    * running:<start timestamp>:<attempt> while a run is in progress. A run that has not finished
    * after UPDATE_RUN_TIMEOUT seconds was aborted and is repeated, as is a run with a failed
    * script, which is marked with the start timestamp 0; both at most UPDATE_RUN_MAX_ATTEMPTS
    * times. Of several simultaneous requests only the one that swaps the state runs the updates.
    * Returns the state of the claimed run, or null if this request does not run the updates.
    */
    private static function claimUpdateRun(mixed $state): ?string
    {
        $attempt = 0;

        if (is_string($state) && preg_match('/^running:([0-9]+):([0-9]+)$/', $state, $matches)) {
            if ((int) $matches[1] > time() - self::UPDATE_RUN_TIMEOUT) {
                return null;
            }

            $attempt = (int) $matches[2];

            if ($attempt >= self::UPDATE_RUN_MAX_ATTEMPTS) {
                if (self::swapUpdateState($state, LibGlobal::VERSION)) {
                    error_log('VCMS update to engine ' . LibGlobal::VERSION . ': aborted or failed ' . $attempt . ' times, given up');
                }

                return null;
            }
        }

        $runningState = 'running:' . time() . ':' . ($attempt + 1);

        return self::swapUpdateState(is_string($state) ? $state : null, $runningState) ? $runningState : null;
    }

    /*
    * Compare and swap on the state; true only for the request whose statement changed it
    */
    private static function swapUpdateState(?string $expectedState, string $newState): bool
    {
        if ($expectedState === null) {
            // The primary key lets only one of several simultaneous inserts succeed
            $stmt = LibDb::prepare("INSERT IGNORE INTO sys_genericstorage (moduleid, array_name, position, value) VALUES ('base_core', 'engine_version', 0, :value)");
            $stmt->bindValue(':value', $newState);

            if ($stmt->execute() && $stmt->rowCount() == 1) {
                return true;
            }
        }

        $stmt = LibDb::prepare("UPDATE sys_genericstorage SET value = :value WHERE moduleid = 'base_core' AND array_name = 'engine_version' AND position = 0 AND value <=> :expected");
        $stmt->bindValue(':value', $newState);
        $stmt->bindValue(':expected', $expectedState, $expectedState === null ? PDO::PARAM_NULL : PDO::PARAM_STR);

        return $stmt->execute() && $stmt->rowCount() == 1;
    }

    /*
    * Returns false if a statement of the script failed. That ends the script, but the update
    * scripts of the other modules still run.
    */
    private static function runUpdateScript(string $scriptRelativePath): bool
    {
        $scriptAbsolutePath = LibFilesystem::getAbsolutePath($scriptRelativePath);

        if (!is_file($scriptAbsolutePath)) {
            return true;
        }

        try {
            include($scriptAbsolutePath);
        } catch (\PDOException $e) {
            LibMessages::addError('Fehler in ' . $scriptRelativePath . ': ' . $e->getMessage());
            return false;
        }

        return true;
    }

    public static function refreshModuleHandler(): void
    {
        LibModuleHandler::initModules();
    }

    public static function resetTempDirectory(): void
    {
        LibFilesystem::deleteDirectory(self::TEMP_RELATIVE_DIRECTORY_PATH);
        @mkdir(self::getTempAbsoluteDirectoryPath());
    }
}
