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

use PDO;

class LibGenericStorage
{
    /*
    * scalar attributes/values
    */

    //load
    public static function loadValue(?string $moduleId, ?string $attributeName): int|float|string|null
    {
        return self::loadArrayValue($moduleId, $attributeName, 0);
    }

    public static function loadValueInCurrentModule(?string $attributeName): int|float|string|null
    {
        return self::loadArrayValue(self::getCurrentModuleId(), $attributeName, 0);
    }

    //save
    public static function saveValue(?string $moduleId, ?string $attributeName, mixed $value): void
    {
        self::saveArrayValue($moduleId, $attributeName, 0, $value);
    }

    public static function saveValueInCurrentModule(?string $attributeName, mixed $value): void
    {
        self::saveArrayValue(self::getCurrentModuleId(), $attributeName, 0, $value);
    }

    //delete
    public static function deleteAttribute(?string $moduleId, ?string $attributeName): void
    {
        self::deleteArray($moduleId, $attributeName);
    }

    public static function deleteAttributeInCurrentModule(?string $attributeName): void
    {
        self::deleteArray(self::getCurrentModuleId(), $attributeName);
    }

    /*
     * arrays
     */
    //list
    /**
     * @return array<string, array<string, array<int, int|float|string|null>>>
     */
    public static function listAllArrayValues(): array
    {
        $result = LibDb::query('SELECT moduleid, array_name, value, position FROM sys_genericstorage');

        $array = [];

        while ($row = $result->fetch(PDO::FETCH_ASSOC)) {
            $moduleId = LibValue::string($row['moduleid']);
            $arrayName = LibValue::string($row['array_name']);
            $array[$moduleId][$arrayName][LibValue::int($row['position'])] = $row['value'];

            ksort($array[$moduleId][$arrayName]);
            ksort($array[$moduleId]);
        }

        ksort($array);

        return $array;
    }

    public static function attributeExists(?string $moduleId, ?string $arrayName): bool
    {
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->execute();
        $count = LibDb::fetchValue($stmt, 'number');

        if ($count > 0) {
            return true;
        } else {
            return false;
        }
    }

    public static function attributeExistsInCurrentModule(?string $arrayName): bool
    {
        return self::attributeExists(self::getCurrentModuleId(), $arrayName);
    }

    //load
    public static function loadArrayValue(?string $moduleId, ?string $arrayName, int|string|null $position): int|float|string|null
    {
        $stmt = LibDb::prepare('SELECT value FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();
        $value = LibDb::fetchValue($stmt, 'value');

        return $value;
    }

    public static function loadArrayValueInCurrentModule(?string $arrayName, int|string|null $position): int|float|string|null
    {
        return self::loadArrayValue(self::getCurrentModuleId(), $arrayName, $position);
    }

    /**
     * @return array<int, int|float|string|null>
     */
    public static function loadArray(?string $moduleId, ?string $arrayName): array
    {
        $stmt = LibDb::prepare('SELECT value, position FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->execute();

        $array = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $array[LibValue::int($row['position'])] = $row['value'];
        }

        ksort($array);

        return $array;
    }

    /** @return array<int, int|float|string|null> */
    public static function loadArrayInCurrentModule(?string $arrayName): array
    {
        return self::loadArray(self::getCurrentModuleId(), $arrayName);
    }

    /**
     * @return array<string, array<int, int|float|string|null>>
     */
    public static function loadArraysOfModule(?string $moduleId): array
    {
        $stmt = LibDb::prepare('SELECT array_name, position, value FROM sys_genericstorage WHERE moduleid=:moduleid');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->execute();

        $moduleArrays = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $moduleArrays[LibValue::string($row['array_name'])][LibValue::int($row['position'])] = $row['value'];
        }

        ksort($moduleArrays);

        return $moduleArrays;
    }

    /** @return array<string, array<int, int|float|string|null>> */
    public static function loadArraysOfModuleInCurrentModule(): array
    {
        return self::loadArraysOfModule(self::getCurrentModuleId());
    }

    //save
    public static function saveArrayValue(?string $moduleId, ?string $arrayName, int|string|null $position, mixed $value): void
    {
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();
        $count = LibDb::fetchValue($stmt, 'number');

        if ($count > 0) {
            $stmt = LibDb::prepare('UPDATE sys_genericstorage SET value = :value WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
            $stmt->bindValue(':value', $value);
            $stmt->bindValue(':moduleid', $moduleId);
            $stmt->bindValue(':array_name', $arrayName);
            $stmt->bindValue(':position', $position, PDO::PARAM_INT);
            $stmt->execute();
        } else {
            $stmt = LibDb::prepare('INSERT INTO sys_genericstorage (moduleid, array_name, position, value) VALUES (:moduleid, :array_name, :position, :value)');
            $stmt->bindValue(':value', $value);
            $stmt->bindValue(':moduleid', $moduleId);
            $stmt->bindValue(':array_name', $arrayName);
            $stmt->bindValue(':position', $position, PDO::PARAM_INT);
            $stmt->execute();
        }
    }

    public static function saveArrayValueInCurrentModule(?string $arrayName, int|string|null $position, mixed $value): void
    {
        self::saveArrayValue(self::getCurrentModuleId(), $arrayName, $position, $value);
    }

    //delete
    public static function deleteArrayValue(?string $moduleId, ?string $arrayName, int|string|null $position): void
    {
        $stmt = LibDb::prepare('DELETE FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function deleteArrayValueInCurrentModule(?string $arrayName, int|string|null $position): void
    {
        self::deleteArrayValue(self::getCurrentModuleId(), $arrayName, $position);
    }

    public static function deleteArray(?string $moduleId, ?string $arrayName): void
    {
        $stmt = LibDb::prepare('DELETE FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->execute();
    }

    public static function deleteArrayInCurrentModule(?string $arrayName): void
    {
        self::deleteArray(self::getCurrentModuleId(), $arrayName);
    }

    /*
    * helper
    */
    public static function getCurrentModuleId(): ?string
    {
        return LibRequest::getModule()?->getId();
    }
}
