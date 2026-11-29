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

class LibMenuElement
{
    /** @var int|string|null */
    public $id;
    /** @var ?string */
    public $name;
    /** @var ?string */
    public $pid;
    /** @var int|string|null */
    public $position;
    /** @var int|string|null */
    public $type;
    /** @var ?\vcms\module\LibAccessRestriction */
    public $accessRestriction;

    public function __construct(?string $pid, ?string $name, int|string|null $position, int|string|null $type)
    {
        $this->name = $name;
        $this->position = $position;
        $this->type = $type;
        $this->pid = $pid;
        $this->id = substr(sha1($name.$position.$type.$pid), 0, 8);
    }

    /** @return void */
    public function setAccessRestriction(?\vcms\module\LibAccessRestriction $accessRestriction)
    {
        $this->accessRestriction = $accessRestriction;
    }

    /** @return bool */
    public function hasAccessRestriction()
    {
        if (is_object($this->accessRestriction)) {
            return true;
        } else {
            return false;
        }
    }

    /** @return int|string|null */
    public function getId()
    {
        return $this->id;
    }

    /** @return string|null */
    public function getPid()
    {
        return $this->pid;
    }

    /** @return string|null */
    public function getName()
    {
        return $this->name;
    }

    /** @return int|string|null */
    public function getPosition()
    {
        return $this->position;
    }

    /** @return int|string|null */
    public function getType()
    {
        return $this->type;
    }

    /**
     * A copy of the element; the element classes return a copy of their own type
     *
     * @return LibMenuElement
     */
    public function copy()
    {
        return clone $this;
    }

    /** @return \vcms\module\LibAccessRestriction|null */
    public function getAccessRestriction()
    {
        return $this->accessRestriction;
    }

    /** @return void */
    public function setPosition(int|string|null $position)
    {
        $this->position = $position;
    }
}
