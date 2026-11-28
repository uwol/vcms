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

namespace vcms\menu;

class LibMenu
{
    /**
     * @var \vcms\menu\LibMenuFolder
     */
    public ?\vcms\menu\LibMenuFolder $rootMenuFolder = null;

    public function __construct()
    {
        $this->rootMenuFolder = new LibMenuFolder('', '', 0);
    }

    public function addMenuElement(\vcms\menu\LibMenuElement $menuElement): void
    {
        $this->rootMenuFolder->addElement($menuElement);
    }

    public function applyMinAccessRestriction(): void
    {
        $this->rootMenuFolder->applyMinAccessRestriction();
        //public main folder
        $this->rootMenuFolder->setAccessRestriction(null);
    }

    public function copy(): \vcms\menu\LibMenu
    {
        $menu = new LibMenu();
        $menu->setRootMenuFolder($this->rootMenuFolder->copy());
        return $menu;
    }

    public function canonizeElements(): void
    {
        $this->rootMenuFolder->canonizeElements();
    }

    /** @param array<mixed>|null $offices */
    public function reduceByAccessRestriction(?string $group, ?array $offices): void
    {
        $this->rootMenuFolder->reduceByAccessRestriction($group, $offices);
    }

    public function sortElementsByPosition(): void
    {
        $this->rootMenuFolder->sortElementsByPosition();
    }

    public function getRootMenuFolder(): ?\vcms\menu\LibMenuFolder
    {
        return $this->rootMenuFolder;
    }

    public function setRootMenuFolder(?\vcms\menu\LibMenuFolder $rootMenuFolder): void
    {
        $this->rootMenuFolder = $rootMenuFolder;
    }
}
