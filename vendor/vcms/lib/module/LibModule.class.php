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

namespace vcms\module;

use vcms\LibMessages;

class LibModule
{
    public int|string|null $id = null;
    public int|float|string|null $version = null;
    public ?string $name = null;
    public ?string $path = null;
    /** @var array<mixed>|null */
    public ?array $pages = null;
    /** @var array<mixed>|null */
    public ?array $includes = null;
    /** @var array<mixed>|null */
    public ?array $headerStrings = null;
    public ?string $installScript = null;
    public ?string $uninstallScript = null;
    public ?string $updateScript = null;
    /** @var array<mixed>|null */
    public ?array $menuElementsInternet = null;
    /** @var array<mixed>|null */
    public ?array $menuElementsIntranet = null;
    /** @var array<mixed>|null */
    public ?array $menuElementsAdministration = null;

    /**
     * @param array<mixed>|null $headerStrings
     * @param array<mixed>|null $includes
     * @param array<mixed>|null $menuElementsAdministration
     * @param array<mixed>|null $menuElementsInternet
     * @param array<mixed>|null $menuElementsIntranet
     * @param array<mixed>|null $pages
     */
    public function __construct(
        int|string|null $id,
        ?string $name,
        int|float|string|null $version,
        ?string $path,
        ?array $pages,
        ?array $includes,
        ?array $headerStrings,
        ?string $installScript,
        ?string $uninstallScript,
        ?string $updateScript,
        ?array $menuElementsInternet,
        ?array $menuElementsIntranet,
        ?array $menuElementsAdministration
    ) {
        if ($id == '') {
            LibMessages::addError('Fehlende Module-Id');
        }

        if ($version != '' && !is_numeric($version)) {
            LibMessages::addError('Versionsangabe nicht numerisch');
        }

        if ($name == '') {
            LibMessages::addError('Fehlende Namensangabe');
        }

        if ($path == '') {
            LibMessages::addError('Fehlender Modulpfad');
        }

        if (!is_array($pages)) {
            LibMessages::addError('Fehlendes Array pages');
        }

        if (!is_array($includes)) {
            LibMessages::addError('Fehlendes Array includes');
        }

        $this->id = $id;
        $this->version = $version;
        $this->name = $name;
        $this->path = $path;
        $this->pages = $pages;
        $this->includes = $includes;

        $this->installScript = $installScript;
        $this->uninstallScript = $uninstallScript;
        $this->updateScript = $updateScript;

        $this->menuElementsInternet = $menuElementsInternet;
        $this->menuElementsIntranet = $menuElementsIntranet;
        $this->menuElementsAdministration = $menuElementsAdministration;

        $this->headerStrings = $headerStrings;
    }

    public function getId(): int|string|null
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getVersion(): int|float|string|null
    {
        return $this->version;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    /** @return array<mixed>|null */
    public function getPages(): ?array
    {
        return $this->pages;
    }

    /** @return array<mixed>|null */
    public function getIncludes(): ?array
    {
        return $this->includes;
    }

    public function getInstallScript(): ?string
    {
        return $this->installScript;
    }

    public function getUninstallScript(): ?string
    {
        return $this->uninstallScript;
    }

    public function getUpdateScript(): ?string
    {
        return $this->updateScript;
    }

    /** @return array<mixed>|null */
    public function getMenuElementsInternet(): ?array
    {
        return $this->menuElementsInternet;
    }

    /** @return array<mixed>|null */
    public function getMenuElementsIntranet(): ?array
    {
        return $this->menuElementsIntranet;
    }

    /** @return array<mixed>|null */
    public function getMenuElementsAdministration(): ?array
    {
        return $this->menuElementsAdministration;
    }

    /** @return array<mixed>|null */
    public function getHeaderStrings(): ?array
    {
        return $this->headerStrings;
    }
}
