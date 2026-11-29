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
* State of the current request: selected page or include, its module and the semester
*/
final class LibRequest
{
    private static ?string $semester = null;
    private static ?string $pid = null;
    private static ?\vcms\module\LibPage $page = null;
    private static ?\vcms\module\LibModule $module = null;
    private static ?string $iid = null;
    private static ?\vcms\module\LibInclude $include = null;

    public static function getSemester(): ?string
    {
        return self::$semester;
    }

    /*
    * The setters take the raw request values; an array, which a crafted request may send, is
    * stored as null and thus unknown
    */
    public static function setSemester(mixed $semester): void
    {
        self::$semester = LibValue::text($semester);
    }

    public static function getPid(): ?string
    {
        return self::$pid;
    }

    public static function setPid(mixed $pid): void
    {
        self::$pid = LibValue::text($pid);
    }

    public static function getPage(): ?module\LibPage
    {
        return self::$page;
    }

    public static function setPage(?module\LibPage $page): void
    {
        self::$page = $page;
    }

    public static function getModule(): ?module\LibModule
    {
        return self::$module;
    }

    public static function setModule(?module\LibModule $module): void
    {
        self::$module = $module;
    }

    public static function getIid(): ?string
    {
        return self::$iid;
    }

    public static function setIid(mixed $iid): void
    {
        self::$iid = LibValue::text($iid);
    }

    public static function getInclude(): ?module\LibInclude
    {
        return self::$include;
    }

    public static function setInclude(?module\LibInclude $include): void
    {
        self::$include = $include;
    }
}
