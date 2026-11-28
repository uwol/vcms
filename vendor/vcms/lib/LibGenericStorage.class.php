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
    public static function loadValue($moduleId, $attributeName)
    {
        return self::loadArrayValue($moduleId, $attributeName, 0);
    }

    public static function loadValueInCurrentModule($attributeName)
    {
        return self::loadArrayValue(self::getCurrentModuleId(), $attributeName, 0);
    }

    //save
    public static function saveValue($moduleId, $attributeName, $value)
    {
        return self::saveArrayValue($moduleId, $attributeName, 0, $value);
    }

    public static function saveValueInCurrentModule($attributeName, $value)
    {
        return self::saveArrayValue(self::getCurrentModuleId(), $attributeName, 0, $value);
    }

    //delete
    public static function deleteAttribute($moduleId, $attributeName)
    {
        return self::deleteArray($moduleId, $attributeName);
    }

    public static function deleteAttributeInCurrentModule($attributeName)
    {
        return self::deleteArray(self::getCurrentModuleId(), $attributeName);
    }

    /*
    * arrays
    */

    //list
    public static function listAllArrayValues()
    {
        $result = LibDb::query('SELECT moduleid, array_name, value, position FROM sys_genericstorage');

        $array = [];

        foreach ($result as $row) {
            $array[$row['moduleid']][$row['array_name']][$row['position']] = $row['value'];

            ksort($array[$row['moduleid']][$row['array_name']]);
            ksort($array[$row['moduleid']]);
        }

        ksort($array);

        return $array;
    }

    public static function attributeExists($moduleId, $arrayName)
    {
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->execute();
        $stmt->bindColumn('number', $count);
        $stmt->fetch();

        if ($count > 0) {
            return true;
        } else {
            return false;
        }
    }

    public static function attributeExistsInCurrentModule($arrayName)
    {
        return self::attributeExists(self::getCurrentModuleId(), $arrayName);
    }

    //load
    public static function loadArrayValue($moduleId, $arrayName, $position)
    {
        $stmt = LibDb::prepare('SELECT value FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->bindColumn('value', $value);
        $stmt->fetch();

        return $value;
    }

    public static function loadArrayValueInCurrentModule($arrayName, $position)
    {
        return self::loadArrayValue(self::getCurrentModuleId(), $arrayName, $position);
    }

    public static function loadArray($moduleId, $arrayName)
    {
        $stmt = LibDb::prepare('SELECT value, position FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->execute();

        $array = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $array[$row['position']] = $row['value'];
        }

        ksort($array);

        return $array;
    }

    public static function loadArrayInCurrentModule($arrayName)
    {
        return self::loadArray(self::getCurrentModuleId(), $arrayName);
    }

    public static function loadArraysOfModule($moduleId)
    {
        $stmt = LibDb::prepare('SELECT array_name, position, value FROM sys_genericstorage WHERE moduleid=:moduleid');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->execute();

        $moduleArrays = [];

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $moduleArrays[$row['array_name']][$row['position']] = $row['value'];
        }

        ksort($moduleArrays);

        return $moduleArrays;
    }

    public static function loadArraysOfModuleInCurrentModule()
    {
        return self::loadArraysOfModule(self::getCurrentModuleId());
    }

    //save
    public static function saveArrayValue($moduleId, $arrayName, $position, $value)
    {
        $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();
        $stmt->bindColumn('number', $count);
        $stmt->fetch();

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

    public static function saveArrayValueInCurrentModule($arrayName, $position, $value)
    {
        return self::saveArrayValue(self::getCurrentModuleId(), $arrayName, $position, $value);
    }

    //delete
    public static function deleteArrayValue($moduleId, $arrayName, $position)
    {
        $stmt = LibDb::prepare('DELETE FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name AND position=:position');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->bindValue(':position', $position, PDO::PARAM_INT);
        $stmt->execute();
    }

    public static function deleteArrayValueInCurrentModule($arrayName, $position)
    {
        return self::deleteArrayValue(self::getCurrentModuleId(), $arrayName, $position);
    }

    public static function deleteArray($moduleId, $arrayName)
    {
        $stmt = LibDb::prepare('DELETE FROM sys_genericstorage WHERE moduleid=:moduleid AND array_name=:array_name');
        $stmt->bindValue(':moduleid', $moduleId);
        $stmt->bindValue(':array_name', $arrayName);
        $stmt->execute();
    }

    public static function deleteArrayInCurrentModule($arrayName)
    {
        return self::deleteArray(self::getCurrentModuleId(), $arrayName);
    }

    /*
    * helper
    */
    public static function getCurrentModuleId()
    {
        return LibRequest::getModule()->getId();
    }
}
