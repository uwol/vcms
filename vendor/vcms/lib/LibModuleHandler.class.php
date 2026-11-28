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

    private static $modules = [];
    private static $pages = [];
    private static $includes = [];
    private static $pidToModulePointer = [];
    private static $iidToModulePointer = [];

    private static ?\vcms\menu\LibMenu $menuInternet = null;
    private static ?\vcms\menu\LibMenu $menuIntranet = null;
    private static ?\vcms\menu\LibMenu $menuAdministration = null;

    /**
     * @return mixed[]
     */
    public static function getModModuleFiles(): array
    {
        $modModulesAbsolutePath = LibFilesystem::getAbsolutePath(self::MOD_MODULES_RELATIVE_PATH);
        $result = array_diff(scandir($modModulesAbsolutePath), ['.', '..']);
        sort($result);
        return $result;
    }

    /**
     * @return mixed[]
     */
    public static function getBaseModuleFiles(): array
    {
        $baseModulesAbsolutePath = LibFilesystem::getAbsolutePath(self::BASE_MODULES_RELATIVE_PATH);
        $result = array_diff(scandir($baseModulesAbsolutePath), ['.', '..']);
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

    public static function initModule($moduleDirectory, $moduleRelativePath): void
    {
        $moduleAbsolutePath = LibFilesystem::getAbsolutePath($moduleRelativePath);

        if (file_exists($moduleAbsolutePath. '/meta.json')) {
            $module = LibModuleParser::parseMetaJson($moduleDirectory, $moduleRelativePath);

            self::$modules[$moduleDirectory] = $module;
            $valid = self::validateModule($module);

            if ($valid) {
                self::registerModule($module, $moduleRelativePath);
            }
        }
    }

    public static function validateModule($module): bool
    {
        $result = true;

        foreach ($module->pages as $page) {
            // does the page have a restriction?
            if ($page->hasAccessRestriction()) {
                $accessRestriction = $page->getAccessRestriction();

                //does the page have a function restriction?
                if ($accessRestriction->hasOfficesRestriction()) {
                    $impossibleOffices = array_diff(
                        $accessRestriction->getOffices(),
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
            //does the include have a restriction?
            if ($include->hasAccessRestriction()) {
                $accessRestriction = $include->getAccessRestriction();

                // does the include haven a function restriction?
                if ($accessRestriction->hasOfficesRestriction()) {
                    $impossibleOffices = array_diff(
                        $accessRestriction->getOffices(),
                        LibSecurityManager::getPossibleOffices()
                    );

                    if (count($impossibleOffices) > 0) {
                        LibMessages::addError('Include ' .$include->getIid(). ' in Modul ' . $module->name. ' hat eine Restriktion mit den folgenden nicht vorgesehenen Ämtern: ' .implode(', ', $impossibleOffices));
                        $result = false;
                    }
                }
            }
        }

        foreach ($module->pages as $page) {
            //check for colliding pid
            if (array_key_exists($page->getPid(), self::$pidToModulePointer)) {
                $result = false;
            }
        }

        foreach ($module->includes as $include) {
            //check for colliding iid
            if (array_key_exists($include->getIid(), self::$iidToModulePointer)) {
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

    public static function registerModule($module, $moduleRelativePath): void
    {
        foreach ($module->pages as $page) {
            $page->setDirectory($moduleRelativePath. '/' .$page->getDirectory());
        }

        foreach ($module->includes as $include) {
            $include->setDirectory($moduleRelativePath .'/'. $include->getDirectory());
        }

        foreach ($module->pages as $page) {
            self::$pages[$page->getPid()] = $page;
        }

        foreach ($module->includes as $include) {
            self::$includes[$include->getIid()] = $include;
        }

        foreach ($module->pages as $page) {
            self::$pidToModulePointer[$page->getPid()] = $module;
        }

        foreach ($module->includes as $include) {
            self::$iidToModulePointer[$include->getIid()] = $module;
        }

        foreach ($module->menuElementsInternet as $menuElement) {
            self::menuElementAddAccessRestriction($menuElement, $module->pages);
            self::$menuInternet->addMenuElement($menuElement);
        }

        foreach ($module->menuElementsIntranet as $menuElement) {
            self::menuElementAddAccessRestriction($menuElement, $module->pages);
            self::$menuIntranet->addMenuElement($menuElement);
        }

        foreach ($module->menuElementsAdministration as $menuElement) {
            self::menuElementAddAccessRestriction($menuElement, $module->pages);
            self::$menuAdministration->addMenuElement($menuElement);
        }
    }

    public static function menuElementHasValidPid($menuElement, $pages)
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

    public static function menuElementAddAccessRestriction($menuElement, $pages): void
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
        if ($menuElement->getType() == 2) {
            $elements = $menuElement->getElements();

            for ($i = 0;$i < count($elements);$i++) {
                $subMenuElement = $elements[$i];
                self::menuElementAddAccessRestriction($subMenuElement, $pages);
            }
        }
    }

    public static function getPage($pid)
    {
        if (!array_key_exists($pid, self::$pidToModulePointer)) {
            LibMessages::addError('Angeforderte Page-Id ' .$pid. ' unbekannt.');
        } else {
            $pages = self::$pidToModulePointer[$pid]->getPages();
            return $pages[$pid];
        }
    }

    public static function pageExists($pid): bool
    {
        return array_key_exists($pid, self::$pidToModulePointer);
    }

    public static function getInclude($iid)
    {
        if (!array_key_exists($iid, self::$iidToModulePointer)) {
            LibMessages::addError('Angeforderte Include-Id ' .$iid. ' unbekannt.');
        } else {
            $includes = self::$iidToModulePointer[$iid]->getIncludes();
            return $includes[$iid];
        }
    }

    public static function includeExists($iid): bool
    {
        return array_key_exists($iid, self::$iidToModulePointer);
    }

    public static function getModuleByPageid($pid)
    {
        if (!array_key_exists($pid, self::$pidToModulePointer)) {
            LibMessages::addError('Angeforderte Page-Id ' .$pid. ' unbekannt.');
        } else {
            return self::$pidToModulePointer[$pid];
        }
    }

    public static function getModuleByIncludeid($iid)
    {
        if (!array_key_exists($iid, self::$iidToModulePointer)) {
            LibMessages::addError('Angeforderte Include-Id ' .$iid. ' unbekannt.');
        } else {
            return self::$iidToModulePointer[$iid];
        }
    }

    public static function getModuleByModuleid($moduleid)
    {
        if (!array_key_exists($moduleid, self::$modules)) {
            LibMessages::addError('Angeforderte Modul-Id ' .$moduleid. ' unbekannt.');
        } else {
            return self::$modules[$moduleid];
        }
    }

    public static function getModule()
    {
        if (LibRequest::getPid() != '') {
            return self::getModuleByPageid(LibRequest::getPid());
        } elseif (LibRequest::getIid() != '') {
            return self::getModuleByIncludeid(LibRequest::getIid());
        } else {
            LibMessages::addError('Weder LibRequest::getPid() noch LibRequest::getIid() sind mit einem Wert belegt');
        }
    }

    public static function getModuleDirectoryByPageid($pid)
    {
        $module = self::getModuleByPageid($pid);
        return $module->getPath();
    }

    public static function getModuleDirectoryByIncludeid($iid)
    {
        $module = self::getModuleByIncludeid($iid);
        return $module->getPath();
    }

    public static function getModuleDirectoryByModuleid($moduleid)
    {
        $module = self::getModuleByModuleid($moduleid);
        return $module->getPath();
    }

    public static function getModuleDirectory()
    {
        if (LibRequest::getPid() != '') {
            return self::getModuleDirectoryByPageid(LibRequest::getPid());
        } elseif (LibRequest::getIid() != '') {
            return self::getModuleDirectoryByIncludeid(LibRequest::getIid());
        } else {
            LibMessages::addError('Weder LibRequest::getPid() noch LibRequest::getIid() sind mit einem Wert belegt');
        }
    }

    public static function moduleIsAvailable($moduleId): bool
    {
        return array_key_exists($moduleId, self::$modules);
    }

    public static function getModules()
    {
        return self::$modules;
    }

    public static function getPages()
    {
        return self::$pages;
    }

    public static function getIncludes()
    {
        return self::$includes;
    }

    public static function getMenuInternet()
    {
        $menu = self::$menuInternet;

        $menu->canonizeElements();
        $menu->sortElementsByPosition();
        $menu->applyMinAccessRestriction();

        return $menu;
    }

    public static function getMenuIntranet()
    {
        $menu = self::$menuIntranet;

        $menu->canonizeElements();
        $menu->sortElementsByPosition();
        $menu->applyMinAccessRestriction();

        return $menu;
    }

    public static function getMenuAdministration()
    {
        $menu = self::$menuAdministration;

        $menu->canonizeElements();
        $menu->sortElementsByPosition();
        $menu->applyMinAccessRestriction();

        return $menu;
    }
}
