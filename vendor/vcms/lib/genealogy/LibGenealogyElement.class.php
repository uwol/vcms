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

namespace vcms\genealogy;

use PDO;
use vcms\LibDb;
use vcms\LibString;
use vcms\LibValue;

class LibGenealogyElement
{
    public int|string|null $leibvater = null;
    public int|string|null $id = null;
    public int|string|null $memberId = null;
    public ?string $title = null;
    public ?string $firstName = null;
    public ?string $prefix = null;
    public ?string $lastName = null;
    public ?string $suffix = null;
    public ?string $group = null;

    public function __construct(int|string|null $id, int|string|null $memberId)
    {
        $this->id = $id;
        $this->memberId = $memberId;

        $stmt = LibDb::prepare('SELECT leibmitglied, titel, vorname, praefix, name, suffix, gruppe FROM base_person WHERE id=:id');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return;
        }

        $this->leibvater = LibValue::id($row['leibmitglied']);
        $this->title = LibValue::text($row['titel']);
        $this->firstName = LibValue::text($row['vorname']);
        $this->prefix = LibValue::text($row['praefix']);
        $this->lastName = LibValue::text($row['name']);
        $this->suffix = LibValue::text($row['suffix']);
        $this->group = LibValue::text($row['gruppe']);
    }

    public function searchFirstLeibvater(): int|string|null
    {
        // Track visited ids, because the leibmitglied references may form a cycle
        $visitedIds = [$this->id];
        $element = $this;

        while ($element->leibvater != '' && !in_array($element->leibvater, $visitedIds)) {
            $visitedIds[] = $element->leibvater;
            $element = new LibGenealogyElement($element->leibvater, '');
        }

        return $element->id;
    }

    /**
     * @return mixed[]
     */
    public function searchLeibSoehne(): array
    {
        $stmt = LibDb::prepare('SELECT id FROM base_person WHERE leibmitglied=:leibmitglied');
        $stmt->bindValue(':leibmitglied', $this->id, PDO::PARAM_INT);
        $stmt->execute();

        $leibsoehne = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $leibsoehne[] = $row['id'];
        }

        return $leibsoehne;
    }

    public function getString(int $depth): string
    {
        $retstr = '';

        for ($i = 0; $i < $depth - 1; $i++) {
            $retstr .= '&#124;&nbsp;&nbsp;';
        }

        if ($depth > 0) {
            $retstr .= '&#124;-';
        }

        $retstr .= '<a href="index.php?pid=intranet_person&amp;id=' .$this->id. '">';
        $retstr .= '<span style="';

        if ($this->id == $this->memberId) {
            $retstr .= 'background-color:red;';
        }

        if ($this->group == 'B' || $this->group == 'F') {
            $retstr .= 'color:#0000FF';
        } elseif ($this->group == 'P') {
            $retstr .= 'color:#000000';
        } elseif ($this->group == 'T') {
            $retstr .= 'color:#660000';
        } elseif ($this->group == 'X') {
            $retstr .= 'color:#C0C0C0';
        } else {
            $retstr .= 'color:#669933';
        }

        $retstr .= '">';

        if ($this->title != '') {
            $retstr .= LibString::protectXSS((string) $this->title). ' ';
        }

        $retstr .= LibString::protectXSS((string) $this->firstName). ' '
            .LibString::protectXSS((string) $this->prefix). ' '
            .LibString::protectXSS((string) $this->lastName). ' '
            .LibString::protectXSS((string) $this->suffix);

        $retstr .= '</span>';
        $retstr .= '</a>';
        $retstr .= '<br />';

        return $retstr;
    }
}
