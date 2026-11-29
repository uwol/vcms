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

/*
* Explicit conversions of untyped values: columns of database rows (int, float, string or null),
* request parameters and stored settings (mixed). For scalars and null the result is what PHP's
* implicit conversion into a typed parameter gives, so that the conversions do not change
* behaviour. Arrays and other objects, which a typed parameter would reject with a TypeError, become
* null, '', 0 or [].
*/
final class LibValue
{
    /*
    * A text, or null for null and for values that are neither scalar nor Stringable. Objects with
    * __toString(), such as the response of LibHttp::get(), become their text, as PHP converts them
    * into a string parameter.
    */
    public static function text(mixed $value): ?string
    {
        if (is_string($value) || $value === null) {
            return $value;
        }

        if (is_int($value) || is_float($value) || is_bool($value) || $value instanceof \Stringable) {
            return (string) $value;
        }

        return null;
    }

    /*
    * A text, '' for null and for values that are not scalar
    */
    public static function string(mixed $value): string
    {
        return self::text($value) ?? '';
    }

    /*
    * An id or a number as ids are passed around, int or string, or null for null and for values
    * that are neither scalar nor Stringable
    */
    public static function id(mixed $value): int|string|null
    {
        if (is_int($value) || is_string($value) || $value === null) {
            return $value;
        }

        if (is_float($value)) {
            return floor($value) === $value ? (int) $value : (string) $value;
        }

        if (is_bool($value)) {
            return (int) $value;
        }

        if ($value instanceof \Stringable) {
            return (string) $value;
        }

        return null;
    }

    /*
    * A number for arithmetic, as PHP's arithmetic operators read the value: numeric strings by
    * their value, other strings by their leading number, null and values that are not scalar as 0
    */
    public static function number(mixed $value): int|float
    {
        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_string($value)) {
            if (is_numeric($value)) {
                return $value + 0;
            }

            // A leading number, such as 1990 of 1990-05-01 or 1.5 of 1.5abc, as PHP reads it with a warning
            if (preg_match('/^\s*[+-]?(\d+(\.\d*)?|\.\d+)([eE][+-]?\d+)?/', $value, $matches) === 1 && is_numeric($matches[0])) {
                return $matches[0] + 0;
            }

            return 0;
        }

        if (is_bool($value)) {
            return (int) $value;
        }

        return 0;
    }

    /*
    * An integer, as an (int) cast gives it, 0 for null and for values that are not scalar
    */
    public static function int(mixed $value): int
    {
        if (is_int($value) || is_float($value) || is_string($value) || is_bool($value)) {
            return (int) $value;
        }

        return 0;
    }

    /**
     * An array, or [] for values that are not arrays
     *
     * @return array<mixed>
     */
    public static function array(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
