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

use vcms\LibDb;

// Return instead of exit, so that an including engine before 15.12, which does not define VCMS,
// continues with its remaining work
if (!defined('VCMS')) {
    return;
}


echo 'Erstelle Tabelle mod_rundbrief_empfaenger<br />';

$sql = "CREATE TABLE IF NOT EXISTS mod_rundbrief_empfaenger (
	id int(11) NOT NULL default '0',
	empfaenger tinyint(1) NOT NULL default '1',
	interessiert tinyint(1) NOT NULL default '0',
	PRIMARY KEY id (id)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;";

LibDb::query($sql);
