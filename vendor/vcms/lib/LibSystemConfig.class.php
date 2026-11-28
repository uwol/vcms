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

namespace vcms;

/*
* The installation's LibConfig from custom/systemconfig.php. That file belongs to the
* installation and survives updates, so LibConfig keeps its instance properties.
*/
final class LibSystemConfig
{
    private static ?\LibConfig $config = null;

    public static function get(): \LibConfig
    {
        return self::$config ??= new \LibConfig();
    }
}
