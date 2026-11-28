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


echo 'Erstelle Tabelle mod_chargierkalender_veranstaltung<br />';
$sql = "CREATE TABLE IF NOT EXISTS mod_chargierkalender_veranstaltung (
  id int(11) NOT NULL auto_increment,
  datum datetime,
  beschreibung text,
  verein int(11),
  PRIMARY KEY  (id)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;";
LibDb::query($sql);


echo 'Erstelle Tabelle mod_chargierkalender_teilnahme<br />';
$sql = "CREATE TABLE IF NOT EXISTS mod_chargierkalender_teilnahme (
  chargierveranstaltung int(1) NOT NULL default '0',
  mitglied int(11) NOT NULL default '0',
  PRIMARY KEY  (chargierveranstaltung,mitglied),
  KEY mitglied (mitglied)
) ENGINE=MyISAM DEFAULT CHARSET=utf8;";
LibDb::query($sql);


echo 'Speichere Demo-Datensätze<br />';

$stmt = LibDb::prepare('INSERT IGNORE INTO mod_chargierkalender_veranstaltung (id, datum, beschreibung) VALUES (1, DATE_ADD(NOW(), INTERVAL 5 DAY), :text)');
$stmt->bindValue(':text', 'Große Prozession');
$stmt->execute();

$stmt = LibDb::prepare('INSERT IGNORE INTO mod_chargierkalender_teilnahme (chargierveranstaltung, mitglied) VALUES (1, 1)');
$stmt->execute();
