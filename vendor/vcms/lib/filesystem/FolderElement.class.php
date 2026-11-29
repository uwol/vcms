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

use vcms\LibValue;

class FolderElement
{
    /** @var ?string */
    public $name;
    /** @var \vcms\filesystem\Folder|string|null */
    public $nestingFolder;
    /** @var ?string */
    public $owningOffice;
    /** @var int|string|null */
    public $type;
    /** @var ?string */
    public $fileSystemFileName;

    public function __construct(\vcms\filesystem\Folder|string|null $nestingFolder, ?string $name, ?string $fileSystemFileName)
    {
        $this->name = $name;
        $this->fileSystemFileName = $fileSystemFileName;
        $this->nestingFolder = $nestingFolder;

        if (is_object($nestingFolder)) {
            $nestingFolder->friend_addFolderElement($this);
        }
    }

    /** @return string */
    public function getFileSystemPath()
    {
        if (is_object($this->nestingFolder)) {
            return $this->nestingFolder->getFileSystemPath(). '/' .$this->fileSystemFileName;
        } else {
            return (string) $this->fileSystemFileName;
        }
    }

    /** @return string */
    public function getHash()
    {
        return sha1($this->getFileSystemPath());
    }

    /** @return array{readgroups: list<string>, name: string} */
    public function getFileMetaInfos(?string $fileSystemFileName)
    {
        $retArray = [];

        $parts = explode('-', (string) $fileSystemFileName);

        //group prefix
        if (count($parts) > 1) {
            $groupPrefix = $parts[0];
        } else {
            $groupPrefix = '';
        }

        $retArray['readgroups'] = [];

        for ($i = 0; $i < strlen($groupPrefix); $i++) {
            $group = $groupPrefix[$i];
            $retArray['readgroups'][] = $group;
        }

        sort($retArray['readgroups']);

        //filename
        $fileNameParts = [];

        for ($i = 1; $i < count($parts); $i++) {
            $fileNameParts[] = $parts[$i];
        }

        $retArray['name'] = implode('-', $fileNameParts);

        return $retArray;
    }

    /**
    * @return string
    * @param array<mixed>|null $groupArray
    */
    public function getMetaFileSystemName(?string $name, ?array $groupArray)
    {
        // Group codes are single letters; anything else could inject path segments
        $validGroups = array_filter(array_map([LibValue::class, 'string'], $groupArray ?? []), function ($group) {
            return preg_match('/^[A-Z]$/', $group) === 1;
        });

        $securityPrefix = implode('', array_unique($validGroups));

        $stringArray = [];
        $stringArray[] = $securityPrefix;
        $stringArray[] = $name;
        return implode('-', $stringArray);
    }
}
