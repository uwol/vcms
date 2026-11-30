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
use vcms\LibMessages;
use vcms\LibSchema;

// An engine before 15.12 includes this script while it still has its old classes loaded and
// without VCMS; the new engine runs it again on its first request
if (!defined('VCMS')) {
    return;
}

LibMessages::addNotification('Speichere Standarddatensätze');
$sql = "INSERT IGNORE INTO mod_news_kategorie (id, bezeichnung) VALUES (17, 'Gratulation');";
LibDb::query($sql);

// LibSchema comes with engine 15.43. With an older engine this migration runs after the engine
// update, which runs the update scripts of all modules again
if (class_exists(LibSchema::class)) {
    LibSchema::makeDateColumnNullable('mod_news_news', 'eingabedatum', 'datetime');
}
