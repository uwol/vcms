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

use vcms\LibValue;

class LibGenealogy
{
    /**
     * @var string
     */
    public ?string $retstr = null;

    /** @param array<mixed> $ancestorIds */
    public function __construct(int|string|null $root, int $depth, int|string|null $memberId, array $ancestorIds = [])
    {
        $retstr = '';
        $genealogyRoot = new LibGenealogyElement($root, $memberId);
        $retstr .= $genealogyRoot->getString($depth);
        $leibsoehne = $genealogyRoot->searchLeibSoehne();

        // Do not descend into an ancestor again, because the leibmitglied references may form a cycle
        $ancestorIds[] = $root;

        for ($i = 0; $i < count($leibsoehne); $i++) {
            if (in_array($leibsoehne[$i], $ancestorIds)) {
                continue;
            }

            $genealogy = new LibGenealogy(LibValue::id($leibsoehne[$i]), $depth + 1, $memberId, $ancestorIds);
            $retstr .= $genealogy->getString();
        }

        $this->retstr = $retstr;
    }

    public function getString(): ?string
    {
        return $this->retstr;
    }
}
