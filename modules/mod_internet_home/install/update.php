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
use vcms\LibGlobal;
use vcms\LibMessages;
use vcms\LibValue;

// An engine before 15.12 includes this script while it still has its old classes loaded and
// without VCMS; the new engine runs it again on its first request
if (!defined('VCMS')) {
    return;
}

if (!function_exists('vcmsMakeDateColumnNullable')) {
    /**
     * Makes a date or datetime column nullable without a default and converts
     * existing zero dates to NULL. Can be run any number of times.
     */
    function vcmsMakeDateColumnNullable(?string $table, ?string $column, ?string $type): void
    {
        $definition = vcmsGetColumnDefinition($table, $column);

        if ($definition === null) {
            return;
        }

        // Relax sql_mode so that existing zero dates survive the table copy
        $previousSqlMode = null;
        $stmt = LibDb::query('SELECT @@SESSION.sql_mode AS sql_mode');
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (is_array($row)) {
            $previousSqlMode = $row['sql_mode'];

            $stmt = LibDb::prepare('SET SESSION sql_mode = :sql_mode');
            $stmt->bindValue(':sql_mode', 'ALLOW_INVALID_DATES');
            $stmt->execute();
        }

        if ($definition['Null'] != 'YES' || $definition['Default'] !== null) {
            LibMessages::addNotification('Aktualisiere Spalte ' . $table . '.' . $column);
            LibDb::query('ALTER TABLE ' . $table . ' MODIFY ' . $column . ' ' . $type . ' NULL DEFAULT NULL');
        }

        // Convert zero dates to NULL; the comparison avoids the zero literal
        LibDb::query('UPDATE ' . $table . ' SET ' . $column . ' = NULL WHERE ' . $column . " < '1000-01-01'");

        if ($previousSqlMode !== null) {
            $stmt = LibDb::prepare('SET SESSION sql_mode = :sql_mode');
            $stmt->bindValue(':sql_mode', $previousSqlMode);
            $stmt->execute();
        }

        // Check the result, as the statements above may succeed without changing the column
        $definition = vcmsGetColumnDefinition($table, $column);

        if ($definition !== null && $definition['Null'] != 'YES') {
            LibMessages::addError('Spalte ' . $table . '.' . $column . ' konnte nicht auf NULL umgestellt werden.');
        }
    }

    /**
     * Returns the definition of a column (Field, Type, Null, Key, Default, Extra)
     * or null if the table or the column does not exist.
     * @return array<mixed>|null
     */
    function vcmsGetColumnDefinition(?string $table, ?string $column): ?array
    {
        // SHOW COLUMNS fails for a table that does not exist
        try {
            $stmt = LibDb::query('SHOW COLUMNS FROM ' . $table);
        } catch (PDOException $e) {
            return null;
        }

        $result = null;

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            if ($row['Field'] == $column) {
                $result = $row;
            }
        }

        return $result;
    }
}

vcmsMakeDateColumnNullable('mod_internethome_nachricht', 'startdatum', 'datetime');
vcmsMakeDateColumnNullable('mod_internethome_nachricht', 'verfallsdatum', 'datetime');

/*
* The Facebook event integration has been removed from the engine in version 15.24. An older engine
* still reads the column, otherwise the update script of the engine drops it. The version is read at
* runtime, as this script also runs with older engines than the one it is analysed with.
*/
$engineVersion = LibValue::number(constant(LibGlobal::class . '::VERSION'));

if ($engineVersion >= 15.24 && vcmsGetColumnDefinition('base_veranstaltung', 'fb_eventid') !== null) {
    LibMessages::addNotification('Aktualisiere Tabelle base_veranstaltung');
    LibDb::query('ALTER TABLE base_veranstaltung DROP COLUMN fb_eventid');
}
