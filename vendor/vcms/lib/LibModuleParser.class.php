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

    public static function parseMetaJson(?string $directory, ?string $relativePath): ?\vcms\module\LibModule
    {
        $absolutePath = LibFilesystem::getAbsolutePath($relativePath);
        $file = $absolutePath. '/meta.json';

        $contents = @file_get_contents($file);

        if ($contents === false) {
            LibMessages::addError('Die Datei ' .$file. ' konnte nicht gelesen werden.');
            return null;
        }

        // A meta.json that is valid JSON but no object counts as empty and is reported below
        $json = LibValue::array(json_decode($contents, true));

        if (json_last_error()) {
            $message = json_last_error_msg();
            LibMessages::addError('Fehler in ' .$file. ': ' .$message);
        } else {
            if (isset($json['version']) && !is_numeric($json['version'])) {
                LibMessages::addError('Versionsangabe nicht numerisch in Modul ' .$relativePath);
            }

            if (!isset($json['moduleName']) || $json['moduleName'] == '') {
                LibMessages::addError('Kein moduleName in Modul ' .$relativePath);
            }

            /*
            * determine module parameters
            */
            $version = LibValue::id($json['version'] ?? '');
            $name = LibValue::text($json['moduleName'] ?? '');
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
                        error_log('VCMS: page without pid in ' .$relativePath. '/meta.json skipped');
                    } else {
                        $pages[$page->getPid()] = $page;
                    }
                }
            }

            if (isset($json['includes']) && is_array($json['includes'])) {
                foreach ($json['includes'] as $includeJson) {
                    $include = self::parseIncludeJson(LibValue::array($includeJson));

                    if ($include->getIid() === null || $include->getIid() === '') {
                        error_log('VCMS: include without iid in ' .$relativePath. '/meta.json skipped');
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
                $directory,
                $name,
                $version,
                $relativePath,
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

    /** @param array<mixed>|null $json */
    public static function parsePageJson(?array $json): \vcms\module\LibPage
    {
        $pid = isset($json['pid']) ? $json['pid'] : '';
        $file = isset($json['file']) ? $json['file'] : '';
        $directory = isset($json['directory']) ? $json['directory'] : '';
        $restriction = isset($json['accessRestriction']) ? self::parseAccessRestrictionJson(LibValue::array($json['accessRestriction'])) : null;
        $title = isset($json['title']) ? $json['title'] : '';
        $containerEnabled = isset($json['containerEnabled']) ? boolval($json['containerEnabled']) : self::DEFAULT_PAGE_CONTAINER_ENABLED;

        $page = new \vcms\module\LibPage(LibValue::text($pid), LibValue::text($directory), LibValue::text($file), $restriction, LibValue::text($title), $containerEnabled);
        return $page;
    }

    /** @param array<mixed>|null $json */
    public static function parseIncludeJson(?array $json): \vcms\module\LibInclude
    {
        $iid = isset($json['iid']) ? $json['iid'] : '';
        $file = isset($json['file']) ? $json['file'] : '';
        $directory = isset($json['directory']) ? $json['directory'] : '';
        $restriction = isset($json['accessRestriction']) ? self::parseAccessRestrictionJson(LibValue::array($json['accessRestriction'])) : null;

        $include = new \vcms\module\LibInclude(LibValue::text($iid), LibValue::text($directory), LibValue::text($file), $restriction);
        return $include;
    }

    /** @param array<mixed>|null $json */
    public static function parseAccessRestrictionJson(?array $json): \vcms\module\LibAccessRestriction
    {
        $offices = isset($json['aemter']) ? $json['aemter'] : null;
        $groups = isset($json['gruppen']) ? $json['gruppen'] : null;

        // An absent list stays null, as LibAccessRestriction::getGroups() and getOffices() returned it
        $restriction = new \vcms\module\LibAccessRestriction(
            $groups === null ? null : array_map([LibValue::class, 'string'], LibValue::array($groups)),
            $offices === null ? null : array_map([LibValue::class, 'string'], LibValue::array($offices))
        );
        return $restriction;
    }

    /** @param array<mixed>|null $json */
    public static function parseMenuElement(?array $json): \vcms\menu\LibMenuFolder|\vcms\menu\LibMenuEntryExternalLink|\vcms\menu\LibMenuEntryLogin|\vcms\menu\LibMenuEntry|null
    {
        $type = isset($json['type']) ? $json['type'] : '';
        $element = null;

        switch ($type) {
            case 'menu_entry':
                $element = self::parseMenuEntry($json);
                break;
            case 'menu_entry_login':
                $element = self::parseMenuEntryLogin($json);
                break;
            case 'menu_entry_external_link':
                $element = self::parseMenuEntryExternalLink($json);
                break;
            case 'menu_folder':
                $element = self::parseMenuFolder($json);
                break;
            default:
                // Skipped instead of passed on as null, which the menu would reject with a TypeError, and
                // logged, as LibMessages would show the error to every visitor
                error_log('VCMS: menu element of unknown type ' .(is_scalar($type) ? '"' .$type. '"' : ''). ' in meta.json skipped');
        }

        return $element;
    }

    /** @param array<mixed>|null $json */
    public static function parseMenuEntry(?array $json): \vcms\menu\LibMenuEntry
    {
        $pid = isset($json['pid']) ? $json['pid'] : '';
        $name = isset($json['name']) ? $json['name'] : '';
        $position = isset($json['position']) ? $json['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $entry = new \vcms\menu\LibMenuEntry(LibValue::text($pid), LibValue::text($name), LibValue::id($position));
        return $entry;
    }

    /** @param array<mixed>|null $json */
    public static function parseMenuEntryLogin(?array $json): \vcms\menu\LibMenuEntryLogin
    {
        $pid = isset($json['pid']) ? $json['pid'] : '';
        $name = isset($json['name']) ? $json['name'] : '';
        $nameLogout = isset($json['nameLogout']) ? $json['nameLogout'] : '';
        $position = isset($json['position']) ? $json['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $entry = new \vcms\menu\LibMenuEntryLogin(LibValue::text($pid), LibValue::text($name), LibValue::text($nameLogout), LibValue::id($position));
        return $entry;
    }

    /** @param array<mixed>|null $json */
    public static function parseMenuEntryExternalLink(?array $json): \vcms\menu\LibMenuEntryExternalLink
    {
        $pid = isset($json['pid']) ? $json['pid'] : '';
        $name = isset($json['name']) ? $json['name'] : '';
        $position = isset($json['position']) ? $json['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $entry = new \vcms\menu\LibMenuEntryExternalLink(LibValue::text($pid), LibValue::text($name), LibValue::id($position));
        return $entry;
    }

    /** @param array<mixed>|null $json */
    public static function parseMenuFolder(?array $json): \vcms\menu\LibMenuFolder
    {
        $pid = isset($json['pid']) ? $json['pid'] : '';
        $name = isset($json['name']) ? $json['name'] : '';
        $position = isset($json['position']) ? $json['position'] : self::DEFAULT_MENU_ENTRY_POSITION;

        $folder = new \vcms\menu\LibMenuFolder(LibValue::text($pid), LibValue::text($name), LibValue::id($position));

        if (isset($json['elements']) && is_array($json['elements'])) {
            foreach ($json['elements'] as $elementJson) {
                $element = self::parseMenuElement(LibValue::array($elementJson));

                if ($element !== null) {
                    $folder->addElement($element);
                }
            }
        }

        return $folder;
    }
}
