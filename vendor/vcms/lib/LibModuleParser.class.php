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

class LibModuleParser
{
    private const DEFAULT_MENU_ENTRY_POSITION = 65535;

    private const DEFAULT_PAGE_CONTAINER_ENABLED = true;

    public static function parseMetaJson(?string $moduleDirectory, ?string $moduleRelativePath): ?\vcms\module\LibModule
    {
        $moduleAbsolutePath = LibFilesystem::getAbsolutePath($moduleRelativePath);
        $jsonAbsolutePath = $moduleAbsolutePath. '/meta.json';

        $jsonFileContents = @file_get_contents($jsonAbsolutePath);

        if ($jsonFileContents === false) {
            LibMessages::addError('Die Datei ' .$jsonAbsolutePath. ' konnte nicht gelesen werden.');
            return null;
        }

        // A meta.json that is valid JSON but no object counts as empty and is reported below
        $json = LibValue::array(json_decode($jsonFileContents, true));

        if (json_last_error()) {
            $errorMessage = json_last_error_msg();
            LibMessages::addError('Fehler in ' .$jsonAbsolutePath. ': ' .$errorMessage);
        } else {
            if (isset($json['version']) && !is_numeric($json['version'])) {
                LibMessages::addError('Versionsangabe nicht numerisch in Modul ' .$moduleRelativePath);
            }

            if (!isset($json['moduleName']) || $json['moduleName'] == '') {
                LibMessages::addError('Kein moduleName in Modul ' .$moduleRelativePath);
            }

            /*
            * determine module parameters
            */
            $version = LibValue::id($json['version'] ?? '');
            $moduleName = LibValue::text($json['moduleName'] ?? '');
            $installScript = LibValue::text($json['installScript'] ?? '');
            $uninstallScript = LibValue::text($json['uninstallScript'] ?? '');
            $updateScript = LibValue::text($json['updateScript'] ?? '');
            $headerStrings = array_map([LibValue::class, 'string'], LibValue::array($json['headerStrings'] ?? null));

            $pages = [];
            $includes = [];
            $menuElementsInternet = [];
            $menuElementsIntranet = [];
            $menuElementsAdministration = [];

            if (isset($json['pages']) && is_array($json['pages'])) {
                foreach ($json['pages'] as $pageJson) {
                    $page = self::parsePageJson(LibValue::array($pageJson));

                    // Errors in meta.json go to the error log, as LibMessages would show them to every visitor
                    if ($page->getPid() === null || $page->getPid() === '') {
                        error_log('VCMS: page without pid in ' .$moduleRelativePath. '/meta.json skipped');
                    } else {
                        $pages[$page->getPid()] = $page;
                    }
                }
            }

            if (isset($json['includes']) && is_array($json['includes'])) {
                foreach ($json['includes'] as $includeJson) {
                    $include = self::parseIncludeJson(LibValue::array($includeJson));

                    if ($include->getIid() === null || $include->getIid() === '') {
                        error_log('VCMS: include without iid in ' .$moduleRelativePath. '/meta.json skipped');
                    } else {
                        $includes[$include->getIid()] = $include;
                    }
                }
            }

            if (isset($json['menuElementsInternet']) && is_array($json['menuElementsInternet'])) {
                foreach ($json['menuElementsInternet'] as $menuElementInternetJson) {
                    $menuElement = self::parseMenuElement(LibValue::array($menuElementInternetJson));

                    if ($menuElement !== null) {
                        $menuElementsInternet[] = $menuElement;
                    }
                }
            }

            if (isset($json['menuElementsIntranet']) && is_array($json['menuElementsIntranet'])) {
                foreach ($json['menuElementsIntranet'] as $menuElementsIntranetJson) {
                    $menuElement = self::parseMenuElement(LibValue::array($menuElementsIntranetJson));

                    if ($menuElement !== null) {
                        $menuElementsIntranet[] = $menuElement;
                    }
                }
            }

            if (isset($json['menuElementsAdministration']) && is_array($json['menuElementsAdministration'])) {
                foreach ($json['menuElementsAdministration'] as $menuElementsAdministrationJson) {
                    $menuElement = self::parseMenuElement(LibValue::array($menuElementsAdministrationJson));

                    if ($menuElement !== null) {
                        $menuElementsAdministration[] = $menuElement;
                    }
                }
            }

            // instantiate new module
            $module = new \vcms\module\LibModule(
                $moduleDirectory,
                $moduleName,
                $version,
                $moduleRelativePath,
                $pages,
                $includes,
                $headerStrings,
                $installScript,
                $uninstallScript,
                $updateScript,
                $menuElementsInternet,
                $menuElementsIntranet,
                $menuElementsAdministration
            );
            return $module;
        }

        return null;
    }

    /** @param array<mixed>|null $pageJson */
    public static function parsePageJson(?array $pageJson): \vcms\module\LibPage
    {
        $pid = isset($pageJson['pid']) ? $pageJson['pid'] : '';
        $file = isset($pageJson['file']) ? $pageJson['file'] : '';
        $directory = isset($pageJson['directory']) ? $pageJson['directory'] : '';
        $accessRestriction = isset($pageJson['accessRestriction']) ? self::parseAccessRestrictionJson(LibValue::array($pageJson['accessRestriction'])) : null;
        $title = isset($pageJson['title']) ? $pageJson['title'] : '';
        $containerEnabled = isset($pageJson['containerEnabled']) ? boolval($pageJson['containerEnabled']) : self::DEFAULT_PAGE_CONTAINER_ENABLED;

        $page = new \vcms\module\LibPage(LibValue::text($pid), LibValue::text($directory), LibValue::text($file), $accessRestriction, LibValue::text($title), $containerEnabled);
        return $page;
    }

    /** @param array<mixed>|null $includeJson */
    public static function parseIncludeJson(?array $includeJson): \vcms\module\LibInclude
    {
        $iid = isset($includeJson['iid']) ? $includeJson['iid'] : '';
        $file = isset($includeJson['file']) ? $includeJson['file'] : '';
        $directory = isset($includeJson['directory']) ? $includeJson['directory'] : '';
        $accessRestriction = isset($includeJson['accessRestriction']) ? self::parseAccessRestrictionJson(LibValue::array($includeJson['accessRestriction'])) : null;

        $include = new \vcms\module\LibInclude(LibValue::text($iid), LibValue::text($directory), LibValue::text($file), $accessRestriction);
        return $include;
    }

    /** @param array<mixed>|null $accessRestrictionJson */
    public static function parseAccessRestrictionJson(?array $accessRestrictionJson): \vcms\module\LibAccessRestriction
    {
        $offices = isset($accessRestrictionJson['aemter']) ? $accessRestrictionJson['aemter'] : null;
        $groups = isset($accessRestrictionJson['gruppen']) ? $accessRestrictionJson['gruppen'] : null;

        // An absent list stays null, as LibAccessRestriction::getGroups() and getOffices() returned it
        $accessRestriction = new \vcms\module\LibAccessRestriction(
            $groups === null ? null : array_map([LibValue::class, 'string'], LibValue::array($groups)),
            $offices === null ? null : array_map([LibValue::class, 'string'], LibValue::array($offices))
        );
        return $accessRestriction;
    }

    /** @param array<mixed>|null $menuElementJson */
    public static function parseMenuElement(?array $menuElementJson): \vcms\menu\LibMenuFolder|\vcms\menu\LibMenuEntryExternalLink|\vcms\menu\LibMenuEntryLogin|\vcms\menu\LibMenuEntry|null
    {
        $type = isset($menuElementJson['type']) ? $menuElementJson['type'] : '';
        $menuElement = null;

        switch ($type) {
            case 'menu_entry':
                $menuElement = self::parseMenuEntry($menuElementJson);
                break;
            case 'menu_entry_login':
                $menuElement = self::parseMenuEntryLogin($menuElementJson);
                break;
            case 'menu_entry_external_link':
                $menuElement = self::parseMenuEntryExternalLink($menuElementJson);
                break;
            case 'menu_folder':
                $menuElement = self::parseMenuFolder($menuElementJson);
                break;
            default:
                // Skipped instead of passed on as null, which the menu would reject with a TypeError, and
                // logged, as LibMessages would show the error to every visitor
                error_log('VCMS: menu element of unknown type ' .(is_scalar($type) ? '"' .$type. '"' : ''). ' in meta.json skipped');
        }

        return $menuElement;
    }

    /** @param array<mixed>|null $menuElementJson */
    public static function parseMenuEntry(?array $menuElementJson): \vcms\menu\LibMenuEntry
    {
        $pid = isset($menuElementJson['pid']) ? $menuElementJson['pid'] : '';
        $name = isset($menuElementJson['name']) ? $menuElementJson['name'] : '';
        $position = isset($menuElementJson['position']) ? $menuElementJson['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $menuEntry = new \vcms\menu\LibMenuEntry(LibValue::text($pid), LibValue::text($name), LibValue::id($position));
        return $menuEntry;
    }

    /** @param array<mixed>|null $menuElementJson */
    public static function parseMenuEntryLogin(?array $menuElementJson): \vcms\menu\LibMenuEntryLogin
    {
        $pid = isset($menuElementJson['pid']) ? $menuElementJson['pid'] : '';
        $name = isset($menuElementJson['name']) ? $menuElementJson['name'] : '';
        $nameLogout = isset($menuElementJson['nameLogout']) ? $menuElementJson['nameLogout'] : '';
        $position = isset($menuElementJson['position']) ? $menuElementJson['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $menuEntry = new \vcms\menu\LibMenuEntryLogin(LibValue::text($pid), LibValue::text($name), LibValue::text($nameLogout), LibValue::id($position));
        return $menuEntry;
    }

    /** @param array<mixed>|null $menuElementJson */
    public static function parseMenuEntryExternalLink(?array $menuElementJson): \vcms\menu\LibMenuEntryExternalLink
    {
        $pid = isset($menuElementJson['pid']) ? $menuElementJson['pid'] : '';
        $name = isset($menuElementJson['name']) ? $menuElementJson['name'] : '';
        $position = isset($menuElementJson['position']) ? $menuElementJson['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $menuEntry = new \vcms\menu\LibMenuEntryExternalLink(LibValue::text($pid), LibValue::text($name), LibValue::id($position));
        return $menuEntry;
    }

    /** @param array<mixed>|null $menuFolderJson */
    public static function parseMenuFolder(?array $menuFolderJson): \vcms\menu\LibMenuFolder
    {
        $pid = isset($menuFolderJson['pid']) ? $menuFolderJson['pid'] : '';
        $name = isset($menuFolderJson['name']) ? $menuFolderJson['name'] : '';
        $position = isset($menuFolderJson['position']) ? $menuFolderJson['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $menuFolder = new \vcms\menu\LibMenuFolder(LibValue::text($pid), LibValue::text($name), LibValue::id($position));

        if (isset($menuFolderJson['elements']) && is_array($menuFolderJson['elements'])) {
            foreach ($menuFolderJson['elements'] as $menuElementJson) {
                $menuElement = self::parseMenuElement(LibValue::array($menuElementJson));

                if ($menuElement !== null) {
                    $menuFolder->addElement($menuElement);
                }
            }
        }

        return $menuFolder;
    }
}
