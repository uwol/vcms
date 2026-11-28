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

class LibInclude extends LibRestrictableElement
{
    public ?string $iid = null;
    public ?string $file = null;
    public ?string $directory = null;

    public function __construct(?string $iid, ?string $directory, ?string $file, ?\vcms\module\LibAccessRestriction $accessRestriction)
    {
        parent::__construct($accessRestriction);

        $this->iid = $iid;
        $this->directory = $directory;
        $this->file = $file;
    }

    public function setDirectory(?string $directory): void
    {
        $this->directory = $directory;
    }

    public function getIid(): ?string
    {
        return $this->iid;
    }

    public function getFile(): ?string
    {
        return $this->file;
    }

    public function getPath(): string
    {
        return $this->directory. '/' .$this->file;
    }

    public function getDirectory(): ?string
    {
        return $this->directory;
    }
}
