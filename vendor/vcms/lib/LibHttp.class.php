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

class LibHttp
{
    public static function get(?string $url, string|false|null $destinationFile = false): mixed
    {
        $response = \Httpful\Request::get($url)
            ->addHeader('Referer', LibGlobal::getSiteUrl())
            ->send();

        if (!$destinationFile) {
            return $response;
        } else {
            file_put_contents($destinationFile, $response);
        }

        return null;
    }
}
