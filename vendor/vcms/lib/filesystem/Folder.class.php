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

class Folder extends FolderElement
{
    public bool $isOfficeRootFolder = false;
    public bool $isOpen = false;
    /** @var array<int|string, FolderElement> Keyed by hash */
    public array $nestedFolderElements = [];

    public function __construct(\vcms\filesystem\Folder|string|null $nestingFolder, ?string $name, ?string $fileSystemFileName)
    {
        parent::__construct($nestingFolder, $name, $fileSystemFileName);

        $this->type = 1;

        if (is_object($nestingFolder) && !is_object($nestingFolder->nestingFolder)) {
            $this->isOfficeRootFolder = true;
        }

        if ($this->isOfficeRootFolder) {
            $this->owningOffice = $fileSystemFileName;
        } elseif (is_object($nestingFolder)) {
            $this->owningOffice = $nestingFolder->owningOffice;
        }

        $openFolders = $_SESSION['openFolders'] ?? null;

        if (is_array($openFolders) && ($openFolders[$this->getHash()] ?? null) == 1) {
            $this->isOpen = true;
        }

        $this->scanFileSystem();
    }

    public function friend_addFolderElement(\vcms\filesystem\FolderElement $element): void
    {
        $this->nestedFolderElements[$element->getHash()] = $element;
    }

    public function friend_removeFolderElement(\vcms\filesystem\FolderElement $element): void
    {
        foreach ($this->nestedFolderElements as $key => $value) {
            if ($value == $element) {
                unset($this->nestedFolderElements[$key]);
            }
        }
    }

    /** @return array<int|string, FolderElement> */
    public function getNestedFolderElements(): array
    {
        return $this->nestedFolderElements;
    }

    /** @return array<int|string, FolderElement> */
    public function getNestedFolderElementsRec(): array
    {
        $array = $this->getNestedFolderElements();

        foreach ($this->getNestedFolderElements() as $element) {
            if ($element->type == 1 && $element instanceof Folder) {
                $array = array_merge($array, $element->getNestedFolderElementsRec());
            }
        }

        return $array;
    }

    /**
     * @return list<Folder>
     */
    public function getNestedFolders(): array
    {
        $array = [];

        foreach ($this->getNestedFolderElements() as $element) {
            if ($element->type == 1 && $element instanceof Folder) {
                $array[] = $element;
            }
        }

        return $array;
    }

    /**
     * @return list<Folder>
     */
    public function getNestedFoldersRec(): array
    {
        $array = $this->getNestedFolders();

        foreach ($this->getNestedFolders() as $folder) {
            if ($folder->type == 1) {
                $array = array_merge($array, $folder->getNestedFoldersRec());
            }
        }

        return $array;
    }

    public function getSize(): int|float
    {
        $size = 0;

        foreach ($this->getNestedFolderElements() as $element) {
            if ($element instanceof File || $element instanceof Folder) {
                $size = $size + $element->getSize();
            }
        }

        return $size;
    }

    /**
     * @return array<int|string, FolderElement>
     */
    public function getHashMap(): array
    {
        $array = [];

        foreach ($this->getNestedFolderElementsRec() as $element) {
            $array[$element->getHash()] = $element;
        }

        return $array;
    }

    public function addFolder(?string $name): void
    {
        $name = trim(preg_replace('/[^a-zA-Z0-9äöüÄÖÜß]/', ' ', (string) $name) ?? '');

        if ($name != '') {
            @mkdir($this->getFileSystemPath() . '/' . $name);
            $folder = new Folder($this, $name, $name);
        }
    }

    /** @param array<mixed>|null $groups */
    public function addFile(?string $tmpFileSystemName, ?string $name, ?array $groups): bool
    {
        if ($tmpFileSystemName === null) {
            return false;
        }

        $name = trim(preg_replace("/[^a-zA-Z0-9\s\.äöüÄÖÜß]/", ' ', (string) $name) ?? '');
        $name = preg_replace("/[\s]+/", ' ', $name) ?? '';
        // Trailing dots and spaces would hide the real extension, e.g. x.php.
        $name = rtrim($name, '. ');

        if (strlen($name) > 0) {
            // Block critical file types (e.g. executable web content) from being uploaded.
            // Every dot-separated segment is checked, because web servers may execute
            // multi-extension files such as x.php.jpg.
            $blockedExtensions = [
                'php', 'php3', 'php4', 'php5', 'php6', 'php7', 'php8', 'phps', 'phtml', 'pht', 'phar',
                'htaccess', 'cgi', 'pl', 'py', 'sh', 'asp', 'aspx', 'jsp',
                'exe', 'com', 'bat', 'cmd', 'js', 'mjs', 'html', 'htm', 'xhtml', 'xht',
                'shtml', 'shtm', 'stm', 'svg', 'svgz', 'xml', 'xsl', 'xslt',
            ];

            $segments = explode('.', strtolower($name));
            array_shift($segments);

            foreach ($segments as $segment) {
                if (in_array(trim($segment), $blockedExtensions)) {
                    return false;
                }
            }

            $metaFileSystemName = $this->getMetaFileSystemName($name, $groups);
            $folderPath = $this->getFileSystemPath();
            $targetPath = $folderPath . '/' . $metaFileSystemName;

            // The target must stay inside this folder
            if (basename($targetPath) !== $metaFileSystemName || realpath(dirname($targetPath)) !== realpath($folderPath)) {
                return false;
            }

            return move_uploaded_file($tmpFileSystemName, $targetPath);
        }

        return false;
    }

    public function delete(): void
    {
        if ($this->isDeleteable() && @rmdir($this->getFileSystemPath())) {
            if ($this->nestingFolder instanceof Folder) {
                $this->nestingFolder->friend_removeFolderElement($this);
            }

            $this->nestingFolder = null;
        }
    }

    public function hasNestedFolderElements(): bool
    {
        return count($this->nestedFolderElements) > 0;
    }

    public function isOfficeRootFolder(): bool
    {
        return $this->isOfficeRootFolder;
    }

    public function isDeleteable(): bool
    {
        if ($this->isOfficeRootFolder) {
            return false;
        }

        if ($this->hasNestedFolderElements()) {
            return false;
        }

        return true;
    }

    /*
    * initial helper
    */

    public function scanFileSystem(): void
    {
        $files = @scandir($this->getFileSystemPath());

        if (!is_array($files)) {
            return;
        }

        $files = array_diff($files, ['.', '..']);

        $fileArray = [];

        foreach ($files as $file) {
            $fileArray[] = $file;
        }

        sort($fileArray);

        foreach ($fileArray as $file) {
            $path = $this->getFileSystemPath() . '/' . $file;

            if (is_file($path)) {
                $element = new File($this, $file);
            } elseif (is_dir($path)) {
                $name = $file;
                $element = new Folder($this, $name, $file);
            }
        }
    }
}
