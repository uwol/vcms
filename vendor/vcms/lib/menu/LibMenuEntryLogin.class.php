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

class LibMenuEntryLogin extends LibMenuElement
{
    public ?string $nameLogout = null;

    public function __construct(?string $pid, ?string $name, ?string $nameLogout, int|string|null $position)
    {
        parent::__construct($pid, $name, $position, 4);

        $this->nameLogout = $nameLogout;
    }

    public function copy(): \vcms\menu\LibMenuEntryLogin
    {
        $entry = new LibMenuEntryLogin($this->pid, $this->name, $this->nameLogout, $this->position);
        $entry->accessRestriction = $this->accessRestriction;
        $entry->type = $this->type;
        $entry->id = $this->id;
        return $entry;
    }

    public function getNameLogout(): ?string
    {
        return $this->nameLogout;
    }
}
