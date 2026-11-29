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
            return $this->nestingFolder->getFileSystemPath() . '/' . $this->fileSystemFileName;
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
    public function getFileMetaInfos(?string $filename)
    {
        $result = [];

        $parts = explode('-', (string) $filename);

        // File names have the form <group codes>-<name>, e.g. BP-Protokoll.pdf
        if (count($parts) > 1) {
            $groupPrefix = $parts[0];
        } else {
            $groupPrefix = '';
        }

        $result['readgroups'] = [];

        for ($i = 0; $i < strlen($groupPrefix); $i++) {
            $group = $groupPrefix[$i];
            $result['readgroups'][] = $group;
        }

        sort($result['readgroups']);

        $filenameParts = [];

        for ($i = 1; $i < count($parts); $i++) {
            $filenameParts[] = $parts[$i];
        }

        $result['name'] = implode('-', $filenameParts);

        return $result;
    }

    /**
     * @return string
     * @param array<mixed>|null $groups
     */
    public function getMetaFileSystemName(?string $name, ?array $groups)
    {
        // Group codes are single letters; anything else could inject path segments
        $validGroups = array_filter(array_map([LibValue::class, 'string'], $groups ?? []), function ($group) {
            return preg_match('/^[A-Z]$/', $group) === 1;
        });

        $prefix = implode('', array_unique($validGroups));

        $parts = [];
        $parts[] = $prefix;
        $parts[] = $name;
        return implode('-', $parts);
    }
}
