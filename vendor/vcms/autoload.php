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

/*
* Set up PSR-4-compliant autoloading
*/
spl_autoload_register(function ($class): void {
    $prefix = 'vcms\\';

    $directory = __DIR__ . '/lib/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        // Leave classes of other namespaces to the next registered autoloader
        return;
    }

    $relativeClass = substr($class, $len);

    // Maps vcms\foo\LibBar to lib/foo/LibBar.class.php
    $file = $directory . str_replace('\\', '/', $relativeClass) . '.class.php';

    if (file_exists($file)) {
        require $file;
    }
});
