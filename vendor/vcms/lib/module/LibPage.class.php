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

class LibPage extends LibRestrictableElement
{
    public ?string $directory = null;
    public ?bool $containerEnabled = null;
    public ?string $file = null;
    public ?string $pid = null;
    public ?string $title = null;

    public function __construct(?string $pid, ?string $directory, ?string $file, ?\vcms\module\LibAccessRestriction $accessRestriction, ?string $title, ?bool $containerEnabled)
    {
        parent::__construct($accessRestriction);

        $this->containerEnabled = $containerEnabled;
        $this->directory = $directory;
        $this->file = $file;
        $this->pid = $pid;
        $this->title = $title;
    }

    public function isContainerEnabled(): ?bool
    {
        return $this->containerEnabled;
    }

    public function getDirectory(): ?string
    {
        return $this->directory;
    }

    public function getFile(): ?string
    {
        return $this->file;
    }

    public function getPath(): string
    {
        return $this->directory. '/' .$this->file;
    }

    public function getPid(): ?string
    {
        return $this->pid;
    }

    public function getTitle(): ?string
    {
        return $this->title;
    }

    public function setDirectory(?string $directory): void
    {
        $this->directory = $directory;
    }
}
