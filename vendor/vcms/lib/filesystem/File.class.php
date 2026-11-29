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

namespace vcms\filesystem;

class File extends FolderElement
{
    public int $size = 0;
    /** @var list<string> */
    public array $readGroups = [];

    public function __construct(\vcms\filesystem\Folder $nestingFolder, ?string $fileSystemFileName)
    {
        $metaInfos = $this->getFileMetaInfos($fileSystemFileName);
        $name = $metaInfos['name'];
        $this->readGroups = $metaInfos['readgroups'];

        parent::__construct($nestingFolder, $name, $fileSystemFileName);

        $this->type = 2;
        $size = filesize($this->getFileSystemPath());
        $this->size = $size === false ? 0 : $size;

        $this->owningOffice = $nestingFolder->owningOffice;
    }

    public function getExtension(): ?string
    {
        $path_parts = pathinfo((string) $this->name);

        if (isset($path_parts['extension'])) {
            return strtolower($path_parts['extension']);
        }

        return null;
    }

    public function getFilename(): string
    {
        return pathinfo((string) $this->name, PATHINFO_FILENAME);
    }

    public function delete(): void
    {
        unlink($this->getFileSystemPath());

        if ($this->nestingFolder instanceof Folder) {
            $this->nestingFolder->friend_removeFolderElement($this);
        }

        $this->nestingFolder = null;
    }

    public function getSize(): int
    {
        return $this->size;
    }
}
