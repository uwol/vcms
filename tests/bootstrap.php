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
* Loads the engine classes as initialize.php does, without session, database or modules: the
* tests cover functions that need none of them. custom/systemconfig.php is the example
* configuration of the repository.
*/
require_once __DIR__ . '/../custom/systemconfig.php';
require_once __DIR__ . '/../vendor/vcms/autoload.php';

date_default_timezone_set('Europe/Berlin');
