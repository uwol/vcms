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
use PDOException;
use PDOStatement;
use Pdo\Mysql;

class LibDb
{
    private static ?PDO $connection = null;

    /*
    * The connection is opened on first use, so that neither pages nor includes have to connect
    */
    private static function connection(): PDO
    {
        return self::$connection ??= self::createConnection();
    }

    private static function createConnection(): PDO
    {
        $mysqlPort = 3306;

        if (LibSystemConfig::get()->mysqlPort != "") {
            $mysqlPort = LibSystemConfig::get()->mysqlPort;

            if (LibSystemConfig::get()->mysqlServer == 'localhost') {
                // required fix due to http://php.net/manual/de/pdo.connections.php
                LibSystemConfig::get()->mysqlServer = '127.0.0.1';
            }
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8',
            LibSystemConfig::get()->mysqlServer,
            $mysqlPort,
            LibSystemConfig::get()->mysqlDb
        );

        // Failed statements throw a PDOException, which is the default since PHP 8 and stated here
        // so that prepare() and query() can promise a statement
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            Mysql::ATTR_INIT_COMMAND => "SET NAMES utf8"
        ];

        try {
            return new PDO($dsn, LibSystemConfig::get()->mysqlUser, LibSystemConfig::get()->mysqlPass, $options);
        } catch (PDOException $e) {
            die('Error: the connection to the MySQL database could not be established. Probably the MySQL parameters in custom/systemconfig.php are invalid.');
        }
    }

    public static function lastInsertId(): string
    {
        $lastInsertId = self::connection()->lastInsertId();

        // Only drivers without support for insert ids return false, which MySQL is not
        if ($lastInsertId === false) {
            throw new PDOException('The database driver does not support lastInsertId().');
        }

        return $lastInsertId;
    }

    /*
    * Throws a PDOException when the statement is invalid; with emulated prepares, as by default
    * for MySQL, most errors only surface on execute(), which throws as well
    */
    public static function prepare(string $stmt): PDOStatement
    {
        $statement = self::connection()->prepare($stmt);

        // Unreachable in exception mode, which PDO::prepare() does not tell PHPStan
        if ($statement === false) {
            throw new PDOException('The statement could not be prepared: ' .$stmt);
        }

        return $statement;
    }

    /*
    * Throws a PDOException when the statement fails
    */
    public static function query(string $stmt): PDOStatement
    {
        $statement = self::connection()->query($stmt);

        // Unreachable in exception mode, which PDO::query() does not tell PHPStan
        if ($statement === false) {
            throw new PDOException('The statement failed: ' .$stmt);
        }

        return $statement;
    }

    /**
     * @param array<string> $fieldsArray
     * @param array<string, mixed> $idArray
     * @param array<mixed> $valueArray
     * @return array<string, int|float|string|null>|false The row as stored, false for an unknown id
     */
    public static function updateRow(array $fieldsArray, array $valueArray, string $table, array $idArray): array|false
    {
        $setString = '';

        // build string of values to set
        foreach ($fieldsArray as $field) {
            if ($setString != '') {
                $setString .= ',';
            }

            $setString .= $field.' = :'.$field;
        }

        // build string of ids
        $idString = '';

        foreach ($idArray as $key => $value) {
            if ($idString != '') {
                $idString .= ' AND ';
            }

            $idString .= $key.'=:id_'.$key;
        }

        // build update command
        $stmt = self::prepare('UPDATE '.$table.' SET ' .$setString. ' WHERE '.$idString);

        // bind values
        foreach ($fieldsArray as $field) {
            if (!isset($valueArray[$field]) || $valueArray[$field] == '') {
                $value = null;
            } else {
                $value = $valueArray[$field];
            }

            $stmt->bindValue(':'.$field, $value, self::determinePdoType($value));
        }

        // bind ids
        foreach ($idArray as $key => $value) {
            $stmt->bindValue(':id_'.$key, $value, self::determinePdoType($value));
        }

        // execute
        $stmt->execute();

        // fetch new data
        $stmt = self::prepare('SELECT * FROM '.$table.' WHERE '.$idString);

        foreach ($idArray as $key => $value) {
            $stmt->bindValue(':id_'.$key, $value, self::determinePdoType($value));
        }

        $stmt->execute();

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * @param array<string> $fieldsArray
     * @param array<string, mixed> $idArray
     * @param array<mixed> $valueArray
     * @return array<string, int|float|string|null> The inserted row as stored
     */
    public static function insertRow(array $fieldsArray, array $valueArray, string $table, array $idArray): array
    {
        $fieldsString = implode(',', $fieldsArray);

        $valuesString = '';

        // build string of values
        foreach ($fieldsArray as $field) {
            if ($valuesString != '') {
                $valuesString .= ', ';
            }

            $valuesString .= ':'.$field;
        }

        // build insert command
        $stmt = self::prepare('INSERT INTO '.$table.' (' .$fieldsString. ') VALUES ('.$valuesString.')');

        // bind values
        foreach ($fieldsArray as $field) {
            if (!isset($valueArray[$field]) || $valueArray[$field] == '') {
                $value = null;
            } else {
                $value = $valueArray[$field];
            }

            $stmt->bindValue(':'.$field, $value, self::determinePdoType($value));
        }

        // execute
        $stmt->execute();

        /*
        * fetch data
        */

        $valueBased = true;

        //are there values for ids?
        foreach ($idArray as $key => $value) {
            if ($value == '') {
                $valueBased = false;
            }
        }

        if ($valueBased) {
            $idString = '';

            foreach ($idArray as $key => $value) {
                if ($idString != '') {
                    $idString .= ' AND ';
                }

                $idString .= $key.'=:id_'.$key;
            }

            $stmt = self::prepare('SELECT * FROM '.$table.' WHERE '.$idString);

            foreach ($idArray as $key => $value) {
                $stmt->bindValue(':id_'.$key, $value, self::determinePdoType($value));
            }
        } else {
            $keys = array_keys($idArray);
            $lastInsertId = self::lastInsertId();

            $stmt = self::prepare('SELECT * FROM '.$table.' WHERE '.$keys[0].'=:lastinsert');
            $stmt->bindValue(':lastinsert', $lastInsertId, PDO::PARAM_INT);
        }

        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        // A failed insert has already thrown, so the row can only be missing if the ids do not match it
        if (!is_array($row)) {
            throw new PDOException('The inserted row could not be read from ' .$table. '.');
        }

        return $row;
    }

    /*
    * The value of a column of the next row, or null if there is none, as bindColumn() and fetch()
    * give it, but typed
    */
    public static function fetchValue(PDOStatement $stmt, string $column): int|float|string|null
    {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? ($row[$column] ?? null) : null;
    }

    public static function determinePdoType(mixed $value): int
    {
        if (is_null($value)) {
            return PDO::PARAM_NULL;
        } elseif (is_int($value)) {
            return PDO::PARAM_INT;
        } else {
            return PDO::PARAM_STR;
        }
    }
}
