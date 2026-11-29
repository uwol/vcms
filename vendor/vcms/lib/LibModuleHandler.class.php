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

class LibModuleHandler
{
    private const MOD_MODULES_RELATIVE_PATH = 'modules';
    private const BASE_MODULES_RELATIVE_PATH = 'vendor/vcms/modules';

    /** @var array<int|string, \vcms\module\LibModule> */
    private static array $modules = [];
    /** @var array<int|string, \vcms\module\LibPage> */
    private static array $pages = [];
    /** @var array<int|string, \vcms\module\LibInclude> */
    private static array $includes = [];
    /** @var array<int|string, \vcms\module\LibModule> */
    private static array $pidToModulePointer = [];
    /** @var array<int|string, \vcms\module\LibModule> */
    private static array $iidToModulePointer = [];

    private static ?\vcms\menu\LibMenu $menuInternet = null;
    private static ?\vcms\menu\LibMenu $menuIntranet = null;
    private static ?\vcms\menu\LibMenu $menuAdministration = null;

    /**
     * @return list<string>
     */
    public static function getModModuleFiles(): array
    {
        $modModulesAbsolutePath = LibFilesystem::getAbsolutePath(self::MOD_MODULES_RELATIVE_PATH);
        $entries = scandir($modModulesAbsolutePath);

        if ($entries === false) {
            return [];
        }

        $result = array_values(array_diff($entries, ['.', '..']));
        sort($result);
        return $result;
    }

    /**
     * @return list<string>
     */
    public static function getBaseModuleFiles(): array
    {
        $baseModulesAbsolutePath = LibFilesystem::getAbsolutePath(self::BASE_MODULES_RELATIVE_PATH);
        $entries = scandir($baseModulesAbsolutePath);

        if ($entries === false) {
            return [];
        }

        $result = array_values(array_diff($entries, ['.', '..']));
        sort($result);
        return $result;
    }

    public static function initModules(): void
    {
        // Start from scratch, so that the modules can be reloaded after an installation
        self::$modules = [];
        self::$pages = [];
        self::$includes = [];
        self::$pidToModulePointer = [];
        self::$iidToModulePointer = [];
        self::$menuInternet = new \vcms\menu\LibMenu();
        self::$menuIntranet = new \vcms\menu\LibMenu();
        self::$menuAdministration = new \vcms\menu\LibMenu();

        $modModuleFiles = self::getModModuleFiles();
        $baseModuleFiles = self::getBaseModuleFiles();
        $moduleRelativePaths = [];

        foreach ($modModuleFiles as $moduleFile) {
            $moduleRelativePaths[$moduleFile] = self::MOD_MODULES_RELATIVE_PATH. '/' .$moduleFile;
        }

        foreach ($baseModuleFiles as $moduleFile) {
            $moduleRelativePaths[$moduleFile] = self::BASE_MODULES_RELATIVE_PATH. '/' .$moduleFile;
        }

        foreach ($moduleRelativePaths as $moduleFile => $moduleRelativePath) {
            $moduleAbsolutePath = LibFilesystem::getAbsolutePath($moduleRelativePath);

            if (is_dir($moduleAbsolutePath)) {
                self::initModule($moduleFile, $moduleRelativePath);
            }
        }
    }

    public static function initModule(string $moduleDirectory, ?string $moduleRelativePath): void
    {
        $moduleAbsolutePath = LibFilesystem::getAbsolutePath($moduleRelativePath);

        if (file_exists($moduleAbsolutePath. '/meta.json')) {
            $module = LibModuleParser::parseMetaJson($moduleDirectory, $moduleRelativePath);

            // An unreadable meta.json, e.g. from a broken upload, disables only this module; the parser
            // has reported the problem already
            if ($module === null) {
                return;
            }

            self::$modules[$moduleDirectory] = $module;
            $valid = self::validateModule($module);

            if ($valid) {
                self::registerModule($module, $moduleRelativePath);
            }
        }
    }

    public static function validateModule(\vcms\module\LibModule $module): bool
    {
        $result = true;

        foreach ($module->pages as $page) {
            $accessRestriction = $page->getAccessRestriction();

            // Does the page have a restriction?
            if ($accessRestriction !== null) {
                // Does the page have an office restriction?
                if ($accessRestriction->hasOfficesRestriction()) {
                    $impossibleOffices = array_diff(
                        $accessRestriction->getOffices() ?? [],
                        LibSecurityManager::getPossibleOffices()
                    );

                    if (count($impossibleOffices) > 0) {
                        LibMessages::addError('Seite ' .$page->getPid(). ' in Modul ' .$module->name. ' hat eine Restriktion mit den folgenden nicht vorgesehenen Ämtern: ' .implode(', ', $impossibleOffices));
                        $result = false;
                    }
                }
            }
        }

        foreach ($module->includes as $include) {
            $accessRestriction = $include->getAccessRestriction();

            // Does the include have a restriction?
            if ($accessRestriction !== null) {
                // Does the include have an office restriction?
                if ($accessRestriction->hasOfficesRestriction()) {
                    $impossibleOffices = array_diff(
                        $accessRestriction->getOffices() ?? [],
                        LibSecurityManager::getPossibleOffices()
                    );

                    if (count($impossibleOffices) > 0) {
                        LibMessages::addError('Include ' .$include->getIid(). ' in Modul ' . $module->name. ' hat eine Restriktion mit den folgenden nicht vorgesehenen Ämtern: ' .implode(', ', $impossibleOffices));
                        $result = false;
                    }
                }
            }
        }

        // Colliding pids and iids; the arrays are keyed by them
        foreach (array_keys($module->pages) as $pid) {
            if (array_key_exists($pid, self::$pidToModulePointer)) {
                $result = false;
            }
        }

        foreach (array_keys($module->includes) as $iid) {
            if (array_key_exists($iid, self::$iidToModulePointer)) {
                $result = false;
            }
        }

        foreach ($module->menuElementsInternet as $menuElement) {
            if (!self::menuElementHasValidPid($menuElement, $module->pages)) {
                LibMessages::addError('Die Seiten-Id ' .$menuElement->getPid(). ' in Modul ' .$module->name. ' existiert nicht für eine Seite, ist aber in einem Menüeintrag angegeben.');
                $result = false;
            }
        }

        foreach ($module->menuElementsIntranet as $menuElement) {
            if (!self::menuElementHasValidPid($menuElement, $module->pages)) {
                LibMessages::addError('Die Seiten-Id ' .$menuElement->getPid(). ' in Modul ' .$module->name. ' existiert nicht für eine Seite, ist aber in einem Menüeintrag angegeben.');
                $result = false;
            }
        }

        foreach ($module->menuElementsAdministration as $menuElement) {
            if (!self::menuElementHasValidPid($menuElement, $module->pages)) {
                LibMessages::addError('Die Seiten-Id ' .$menuElement->getPid(). ' in Modul ' .$module->name. ' existiert nicht für eine Seite, ist aber in einem Menüeintrag angegeben.');
                $result = false;
            }
        }

        return $result;
    }

    public static function registerModule(\vcms\module\LibModule $module, ?string $moduleRelativePath): void
    {
        foreach ($module->pages as $page) {
            $page->setDirectory($moduleRelativePath. '/' .$page->getDirectory());
        }

        foreach ($module->includes as $include) {
            $include->setDirectory($moduleRelativePath .'/'. $include->getDirectory());
        }

        foreach ($module->pages as $pid => $page) {
            self::$pages[$pid] = $page;
            self::$pidToModulePointer[$pid] = $module;
        }

        foreach ($module->includes as $iid => $include) {
            self::$includes[$iid] = $include;
            self::$iidToModulePointer[$iid] = $module;
        }

        foreach ($module->menuElementsInternet as $menuElement) {
            self::menuElementAddAccessRestriction($menuElement, $module->pages);
            self::menuInternet()->addMenuElement($menuElement);
        }

        foreach ($module->menuElementsIntranet as $menuElement) {
            self::menuElementAddAccessRestriction($menuElement, $module->pages);
            self::menuIntranet()->addMenuElement($menuElement);
        }

        foreach ($module->menuElementsAdministration as $menuElement) {
            self::menuElementAddAccessRestriction($menuElement, $module->pages);
            self::menuAdministration()->addMenuElement($menuElement);
        }
    }

    /** @param array<int|string, \vcms\module\LibPage> $pages */
    public static function menuElementHasValidPid(\vcms\menu\LibMenuElement $menuElement, array $pages): bool
    {
        if ($menuElement->getPid() != '' && ($menuElement->getType() == 1 || $menuElement->getType() == 2)) {
            $pidPresent = false;

            foreach ($pages as $page) {
                if ($page->getPid() == $menuElement->getPid()) {
                    $pidPresent = true;
                }
            }
        } else {
            $pidPresent = true;
        }

        return $pidPresent;
    }

    /** @param array<int|string, \vcms\module\LibPage> $pages */
    public static function menuElementAddAccessRestriction(\vcms\menu\LibMenuElement $menuElement, array $pages): void
    {
        //for all menu entries except external links
        if ($menuElement->getType() != 3) {
            if ($menuElement->getPid() != '') {
                $pageFound = false;

                foreach ($pages as $page) {
                    //select the page for the pid
                    if ($page->getPid() == $menuElement->getPid()) {
                        $menuElement->setAccessRestriction($page->getAccessRestriction());
                        $pageFound = true;
                    }
                }

                if (!$pageFound) {
                    LibMessages::addError('Für das Menüelement ' .$menuElement->getPid(). ' existiert keine Seite.');
                }
            }
        }

        //a menu folder?
        if ($menuElement->getType() == 2 && $menuElement instanceof \vcms\menu\LibMenuFolder) {
            $elements = $menuElement->getElements();

            for ($i = 0;$i < count($elements);$i++) {
                $subMenuElement = $elements[$i];
                self::menuElementAddAccessRestriction($subMenuElement, $pages);
            }
        }
    }

    /**
     * Ids come from the request and may be arrays, which array_key_exists() would reject with a
     * TypeError
     *
     * @param array<mixed> $map
     * @phpstan-assert-if-true int|string $id
     */
    private static function isKnownId(mixed $id, array $map): bool
    {
        return (is_string($id) || is_int($id)) && array_key_exists($id, $map);
    }

    private static function idForMessage(mixed $id): string
    {
        return is_scalar($id) ? (string) $id : '(ungültig)';
    }

    public static function getPage(mixed $pid): ?\vcms\module\LibPage
    {
        if (!self::isKnownId($pid, self::$pidToModulePointer)) {
            LibMessages::addError('Angeforderte Page-Id ' .self::idForMessage($pid). ' unbekannt.');
        } else {
            $pages = self::$pidToModulePointer[$pid]->getPages();
            return $pages[$pid];
        }

        return null;
    }

    public static function pageExists(mixed $pid): bool
    {
        return self::isKnownId($pid, self::$pidToModulePointer);
    }

    public static function getInclude(mixed $iid): ?\vcms\module\LibInclude
    {
        if (!self::isKnownId($iid, self::$iidToModulePointer)) {
            LibMessages::addError('Angeforderte Include-Id ' .self::idForMessage($iid). ' unbekannt.');
        } else {
            $includes = self::$iidToModulePointer[$iid]->getIncludes();
            return $includes[$iid];
        }

        return null;
    }

    public static function includeExists(mixed $iid): bool
    {
        return self::isKnownId($iid, self::$iidToModulePointer);
    }

    public static function getModuleByPageid(mixed $pid): ?\vcms\module\LibModule
    {
        if (!self::isKnownId($pid, self::$pidToModulePointer)) {
            LibMessages::addError('Angeforderte Page-Id ' .self::idForMessage($pid). ' unbekannt.');
        } else {
            return self::$pidToModulePointer[$pid];
        }

        return null;
    }

    public static function getModuleByIncludeid(mixed $iid): ?\vcms\module\LibModule
    {
        if (!self::isKnownId($iid, self::$iidToModulePointer)) {
            LibMessages::addError('Angeforderte Include-Id ' .self::idForMessage($iid). ' unbekannt.');
        } else {
            return self::$iidToModulePointer[$iid];
        }

        return null;
    }

    public static function getModuleByModuleid(?string $moduleid): ?\vcms\module\LibModule
    {
        if (!self::isKnownId($moduleid, self::$modules)) {
            LibMessages::addError('Angeforderte Modul-Id ' .$moduleid. ' unbekannt.');
        } else {
            return self::$modules[$moduleid];
        }

        return null;
    }

    public static function getModule(): ?\vcms\module\LibModule
    {
        if (LibRequest::getPid() != '') {
            return self::getModuleByPageid(LibRequest::getPid());
        } elseif (LibRequest::getIid() != '') {
            return self::getModuleByIncludeid(LibRequest::getIid());
        } else {
            LibMessages::addError('Weder LibRequest::getPid() noch LibRequest::getIid() sind mit einem Wert belegt');
        }

        return null;
    }

    public static function getModuleDirectoryByPageid(mixed $pid): ?string
    {
        return self::getModuleByPageid($pid)?->getPath();
    }

    public static function getModuleDirectoryByIncludeid(mixed $iid): ?string
    {
        return self::getModuleByIncludeid($iid)?->getPath();
    }

    public static function getModuleDirectoryByModuleid(?string $moduleid): ?string
    {
        return self::getModuleByModuleid($moduleid)?->getPath();
    }

    public static function getModuleDirectory(): ?string
    {
        if (LibRequest::getPid() != '') {
            return self::getModuleDirectoryByPageid(LibRequest::getPid());
        } elseif (LibRequest::getIid() != '') {
            return self::getModuleDirectoryByIncludeid(LibRequest::getIid());
        } else {
            LibMessages::addError('Weder LibRequest::getPid() noch LibRequest::getIid() sind mit einem Wert belegt');
        }

        return null;
    }

    public static function moduleIsAvailable(?string $moduleId): bool
    {
        return self::isKnownId($moduleId, self::$modules);
    }

    /** @return array<int|string, \vcms\module\LibModule> */
    public static function getModules(): array
    {
        return self::$modules;
    }

    /** @return array<int|string, \vcms\module\LibPage> */
    public static function getPages(): array
    {
        return self::$pages;
    }

    /** @return array<int|string, \vcms\module\LibInclude> */
    public static function getIncludes(): array
    {
        return self::$includes;
    }

    /*
    * The menus are created by initModules(); the accessors also serve requests before it ran
    */
    private static function menuInternet(): \vcms\menu\LibMenu
    {
        return self::$menuInternet ??= new \vcms\menu\LibMenu();
    }

    private static function menuIntranet(): \vcms\menu\LibMenu
    {
        return self::$menuIntranet ??= new \vcms\menu\LibMenu();
    }

    private static function menuAdministration(): \vcms\menu\LibMenu
    {
        return self::$menuAdministration ??= new \vcms\menu\LibMenu();
    }

    public static function getMenuInternet(): \vcms\menu\LibMenu
    {
        $menu = self::menuInternet();

        $menu->canonizeElements();
        $menu->sortElementsByPosition();
        $menu->applyMinAccessRestriction();

        return $menu;
    }

    public static function getMenuIntranet(): \vcms\menu\LibMenu
    {
        $menu = self::menuIntranet();

        $menu->canonizeElements();
        $menu->sortElementsByPosition();
        $menu->applyMinAccessRestriction();

        return $menu;
    }

    public static function getMenuAdministration(): \vcms\menu\LibMenu
    {
        $menu = self::menuAdministration();

        $menu->canonizeElements();
        $menu->sortElementsByPosition();
        $menu->applyMinAccessRestriction();

        return $menu;
    }
}
