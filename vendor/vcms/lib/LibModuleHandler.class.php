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
        $path = LibFilesystem::getAbsolutePath(self::MOD_MODULES_RELATIVE_PATH);
        $entries = scandir($path);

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
        $path = LibFilesystem::getAbsolutePath(self::BASE_MODULES_RELATIVE_PATH);
        $entries = scandir($path);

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
        $relativePaths = [];

        foreach ($modModuleFiles as $file) {
            $relativePaths[$file] = self::MOD_MODULES_RELATIVE_PATH . '/' . $file;
        }

        foreach ($baseModuleFiles as $file) {
            $relativePaths[$file] = self::BASE_MODULES_RELATIVE_PATH . '/' . $file;
        }

        foreach ($relativePaths as $file => $relativePath) {
            $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

            if (is_dir($absolutePath)) {
                self::initModule($file, $relativePath);
            }
        }
    }

    public static function initModule(string $directory, ?string $relativePath): void
    {
        $absolutePath = LibFilesystem::getAbsolutePath($relativePath);

        if (file_exists($absolutePath . '/meta.json')) {
            $module = LibModuleParser::parseMetaJson($directory, $relativePath);

            // An unreadable meta.json, e.g. from a broken upload, disables only this module; the parser
            // has reported the problem already
            if ($module === null) {
                return;
            }

            self::$modules[$directory] = $module;
            $valid = self::validateModule($module);

            if ($valid) {
                self::registerModule($module, $relativePath);
            }
        }
    }

    public static function validateModule(\vcms\module\LibModule $module): bool
    {
        $result = true;

        foreach ($module->pages as $page) {
            $restriction = $page->getAccessRestriction();

            // Does the page have a restriction?
            if ($restriction !== null) {
                // Does the page have an office restriction?
                if ($restriction->hasOfficesRestriction()) {
                    $impossibleOffices = array_diff(
                        $restriction->getOffices() ?? [],
                        LibSecurityManager::getPossibleOffices(),
                    );

                    if (count($impossibleOffices) > 0) {
                        LibMessages::addError('Seite ' . $page->getPid() . ' in Modul ' . $module->name . ' hat eine Restriktion mit den folgenden nicht vorgesehenen Ämtern: ' . implode(', ', $impossibleOffices));
                        $result = false;
                    }
                }
            }
        }

        foreach ($module->includes as $include) {
            $restriction = $include->getAccessRestriction();

            // Does the include have a restriction?
            if ($restriction !== null) {
                // Does the include have an office restriction?
                if ($restriction->hasOfficesRestriction()) {
                    $impossibleOffices = array_diff(
                        $restriction->getOffices() ?? [],
                        LibSecurityManager::getPossibleOffices(),
                    );

                    if (count($impossibleOffices) > 0) {
                        LibMessages::addError('Include ' . $include->getIid() . ' in Modul ' . $module->name . ' hat eine Restriktion mit den folgenden nicht vorgesehenen Ämtern: ' . implode(', ', $impossibleOffices));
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

        foreach ($module->menuElementsInternet as $element) {
            if (!self::menuElementHasValidPid($element, $module->pages)) {
                LibMessages::addError('Die Seiten-Id ' . $element->getPid() . ' in Modul ' . $module->name . ' existiert nicht für eine Seite, ist aber in einem Menüeintrag angegeben.');
                $result = false;
            }
        }

        foreach ($module->menuElementsIntranet as $element) {
            if (!self::menuElementHasValidPid($element, $module->pages)) {
                LibMessages::addError('Die Seiten-Id ' . $element->getPid() . ' in Modul ' . $module->name . ' existiert nicht für eine Seite, ist aber in einem Menüeintrag angegeben.');
                $result = false;
            }
        }

        foreach ($module->menuElementsAdministration as $element) {
            if (!self::menuElementHasValidPid($element, $module->pages)) {
                LibMessages::addError('Die Seiten-Id ' . $element->getPid() . ' in Modul ' . $module->name . ' existiert nicht für eine Seite, ist aber in einem Menüeintrag angegeben.');
                $result = false;
            }
        }

        return $result;
    }

    public static function registerModule(\vcms\module\LibModule $module, ?string $path): void
    {
        foreach ($module->pages as $page) {
            $page->setDirectory($path . '/' . $page->getDirectory());
        }

        foreach ($module->includes as $include) {
            $include->setDirectory($path . '/' . $include->getDirectory());
        }

        foreach ($module->pages as $pid => $page) {
            self::$pages[$pid] = $page;
            self::$pidToModulePointer[$pid] = $module;
        }

        foreach ($module->includes as $iid => $include) {
            self::$includes[$iid] = $include;
            self::$iidToModulePointer[$iid] = $module;
        }

        foreach ($module->menuElementsInternet as $element) {
            self::menuElementAddAccessRestriction($element, $module->pages);
            self::menuInternet()->addMenuElement($element);
        }

        foreach ($module->menuElementsIntranet as $element) {
            self::menuElementAddAccessRestriction($element, $module->pages);
            self::menuIntranet()->addMenuElement($element);
        }

        foreach ($module->menuElementsAdministration as $element) {
            self::menuElementAddAccessRestriction($element, $module->pages);
            self::menuAdministration()->addMenuElement($element);
        }
    }

    /** @param array<int|string, \vcms\module\LibPage> $pages */
    public static function menuElementHasValidPid(\vcms\menu\LibMenuElement $element, array $pages): bool
    {
        if ($element->getPid() != '' && ($element->getType() == 1 || $element->getType() == 2)) {
            $present = false;

            foreach ($pages as $page) {
                if ($page->getPid() == $element->getPid()) {
                    $present = true;
                }
            }
        } else {
            $present = true;
        }

        return $present;
    }

    /** @param array<int|string, \vcms\module\LibPage> $pages */
    public static function menuElementAddAccessRestriction(\vcms\menu\LibMenuElement $element, array $pages): void
    {
        // for all menu entries except external links
        if ($element->getType() != 3) {
            if ($element->getPid() != '') {
                $found = false;

                foreach ($pages as $page) {
                    // select the page for the pid
                    if ($page->getPid() == $element->getPid()) {
                        $element->setAccessRestriction($page->getAccessRestriction());
                        $found = true;
                    }
                }

                if (!$found) {
                    LibMessages::addError('Für das Menüelement ' . $element->getPid() . ' existiert keine Seite.');
                }
            }
        }

        // a menu folder?
        if ($element->getType() == 2 && $element instanceof \vcms\menu\LibMenuFolder) {
            $elements = $element->getElements();

            for ($i = 0;$i < count($elements);$i++) {
                $child = $elements[$i];
                self::menuElementAddAccessRestriction($child, $pages);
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
            LibMessages::addError('Angeforderte Page-Id ' . self::idForMessage($pid) . ' unbekannt.');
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
            LibMessages::addError('Angeforderte Include-Id ' . self::idForMessage($iid) . ' unbekannt.');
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
            LibMessages::addError('Angeforderte Page-Id ' . self::idForMessage($pid) . ' unbekannt.');
        } else {
            return self::$pidToModulePointer[$pid];
        }

        return null;
    }

    public static function getModuleByIncludeid(mixed $iid): ?\vcms\module\LibModule
    {
        if (!self::isKnownId($iid, self::$iidToModulePointer)) {
            LibMessages::addError('Angeforderte Include-Id ' . self::idForMessage($iid) . ' unbekannt.');
        } else {
            return self::$iidToModulePointer[$iid];
        }

        return null;
    }

    public static function getModuleByModuleid(?string $id): ?\vcms\module\LibModule
    {
        if (!self::isKnownId($id, self::$modules)) {
            LibMessages::addError('Angeforderte Modul-Id ' . $id . ' unbekannt.');
        } else {
            return self::$modules[$id];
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

    public static function getModuleDirectoryByModuleid(?string $id): ?string
    {
        return self::getModuleByModuleid($id)?->getPath();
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

    public static function moduleIsAvailable(?string $id): bool
    {
        return self::isKnownId($id, self::$modules);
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
