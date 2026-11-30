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

// LibSchema comes with engine 15.43. With an older engine these migrations run after the engine
// update, which runs the update scripts of all modules again
if (class_exists(LibSchema::class)) {
    LibSchema::makeDateColumnNullable('mod_internethome_nachricht', 'startdatum', 'datetime');
    LibSchema::makeDateColumnNullable('mod_internethome_nachricht', 'verfallsdatum', 'datetime');

    // The Facebook event integration has been removed from the engine in version 15.24. An older
    // engine still reads the column, otherwise the update script of the engine drops it.
    if (LibSchema::getColumn('base_veranstaltung', 'fb_eventid') !== null) {
        LibMessages::addNotification('Aktualisiere Tabelle base_veranstaltung');
        LibDb::query('ALTER TABLE base_veranstaltung DROP COLUMN fb_eventid');
    }
}
