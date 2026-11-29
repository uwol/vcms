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

use DateTime;
use DateTimeZone;

/**
 * A semester, e.g. WS20262027, as getSemestersInYear() computes it from the semester configuration
 *
 * @phpstan-type Semester array{name: string, prefix: string, overlapping: bool, startdate: string, startyear: string, enddate: string, endyear: string, months: list<int>}
 */
class LibTime
{
    /**
     * The semester prefix of each month by the year from which it applies, from the optional
     * semestersConfig of the installation
     *
     * @return array<int, array<int, string>>
     */
    public static function getSemestersConfig(): array
    {
        //does the config contain a semester config?
        if (isset(LibSystemConfig::get()->semestersConfig) && is_array(LibSystemConfig::get()->semestersConfig)) {
            $lengthOk = true;
            $semestersConfig = [];

            foreach (LibSystemConfig::get()->semestersConfig as $year => $months) {
                if (!is_array($months)) {
                    $lengthOk = false;
                    continue;
                }

                foreach ($months as $monthIndex => $month) {
                    if (strlen(LibValue::string($month)) != 2) {
                        $lengthOk = false;
                    }

                    $semestersConfig[LibValue::int($year)][LibValue::int($monthIndex)] = LibValue::string($month);
                }
            }

            if ($lengthOk) {
                ksort($semestersConfig);

                if (isset($semestersConfig[0])) {
                    return $semestersConfig;
                }
            }
        }

        return [0 => ['WS', 'WS', 'WS', 'SS', 'SS', 'SS', 'SS', 'SS', 'SS', 'WS', 'WS', 'WS']];
    }

    //--------------- prefix operations on years -----------------------------------

    /** @return array<int, string> */
    public static function getSemesterPrefixesOfYear(int|string|null $year): array
    {
        $semesterPrefixesOfYear = [];

        foreach (self::getSemestersConfig() as $key => $value) {
            if ($key <= ((int) $year)) {
                $semesterPrefixesOfYear = $value;
            }
        }

        return $semesterPrefixesOfYear;
    }

    /**
     * @param array<int, string> $semesterPrefixes
     * @return list<array{month: int, prefix: string}>
     */
    public static function findPrefixBlocks(array $semesterPrefixes): array
    {
        $prefixBlocks = [];
        $lastPrefix = '';

        //iterate over prefixes
        for ($i = 0; $i < 12; $i++) {
            //is there a semester defined for the month $i in this year?
            if (isset($semesterPrefixes[$i])) {
                $prefix = $semesterPrefixes[$i];

                if ($prefix != $lastPrefix) {
                    $prefixBlocks[] = ['month' => $i, 'prefix' => $prefix];
                    $lastPrefix = $prefix;
                }
            }
        }

        return $prefixBlocks;
    }

    //------------- semester operations on years -----------------------------------------

    /** @return array<string, Semester> */
    public static function getSemestersInYear(mixed $year): array
    {
        $semesters = [];

        if (!is_numeric($year)) {
            return $semesters;
        }

        // Remove zero filling: 0001 -> 1
        $year = (int) $year;
        $yearName = self::zeroFill($year, 4);

        $prefixes = self::getSemesterPrefixesOfYear($year);
        $prefixBlocks = self::findPrefixBlocks($prefixes);
        $numberOfPrefixBlocks = count($prefixBlocks);

        //only one semester in this year?
        if ($numberOfPrefixBlocks == 1) {
            $semesters[$prefixes[0].$yearName] = [
                'name' => $prefixes[0].$yearName,
                'prefix' => $prefixes[0],
                'overlapping' => false,
                'startdate' => $yearName.'-01-01',
                'startyear' => $yearName,
                'enddate' => $yearName.'-12-31',
                'endyear' => $yearName,
                'months' => range(0, 11)];
        }
        //multiple semesters in this year
        else {
            $lastYearPrefixBlocks = self::findPrefixBlocks(self::getSemesterPrefixesOfYear($year - 1));
            $nextYearPrefixBlocks = self::findPrefixBlocks(self::getSemesterPrefixesOfYear($year + 1));

            //iterate over prefix blocks / semesters of this year
            for ($i = 0; $i < $numberOfPrefixBlocks; $i++) {
                $prefixBlock = $prefixBlocks[$i];
                $month = $prefixBlock['month'];
                $prefix = $prefixBlock['prefix'];

                //first semester in this year?
                if ($i == 0) {
                    //last year had only one semester?
                    if (count($lastYearPrefixBlocks) == 1) {
                        //-> this is a new non-overlapping semester
                        $startMonth = 0;
                        $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                        $startMonthName = self::zeroFill($startMonth + 1);
                        $endMonthName = self::zeroFill($endMonth + 1);
                        $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($year, $endMonthName);
                        $semesters[$prefix.$yearName] = [
                            'name' => $prefix.$yearName,
                            'prefix' => $prefix,
                            'overlapping' => false,
                            'startdate' => $yearName.'-'.$startMonthName.'-01',
                            'startyear' => $yearName,
                            'enddate' => $yearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                            'endyear' => $yearName,
                            'months' => range($startMonth, $endMonth)];
                    }
                    //last year had multiple semesters
                    else {
                        //-> this prefixblock could be part of an overlapping semester
                        if (count($lastYearPrefixBlocks) > 0) { //last year has at least one semester? not year 1 before christ?
                            $lastYearLastPrefixBlock = $lastYearPrefixBlocks[count($lastYearPrefixBlocks) - 1];

                            //this prefixblock has the same prefix as the last year's last one?
                            if ($lastYearLastPrefixBlock['prefix'] == $prefix) {
                                //-> this prefixblock is part of an overlapping semester
                                $lastYear = $year - 1;
                                $lastYearName = self::zeroFill($lastYear, 4);
                                $startMonth = $lastYearLastPrefixBlock['month'];
                                $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                                $startMonthName = self::zeroFill($startMonth + 1);
                                $endMonthName = self::zeroFill($endMonth + 1);
                                $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($year, $endMonthName);
                                $semesters[$prefix.$lastYearName.$yearName] = [
                                    'name' => $prefix.$lastYearName.$yearName,
                                    'prefix' => $prefix,
                                    'overlapping' => true,
                                    'startdate' => $lastYearName.'-'.$startMonthName.'-01',
                                    'startyear' => $lastYearName,
                                    'enddate' => $yearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                                    'endyear' => $yearName,
                                    'months' => array_merge(range($startMonth, 11), range(0, $endMonth))];
                            }
                            //this prefixblock is a new semester (not a semester overlapping from last year)
                            else {
                                $startMonth = $month;
                                $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                                $startMonthName = self::zeroFill($startMonth + 1);
                                $endMonthName = self::zeroFill($endMonth + 1);
                                $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($year, $endMonthName);
                                $semesters[$prefix.$yearName] = [
                                    'name' => $prefix.$yearName,
                                    'prefix' => $prefix,
                                    'overlapping' => false,
                                    'startdate' => $yearName.'-'.$startMonthName.'-01',
                                    'startyear' => $yearName,
                                    'enddate' => $yearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                                    'endyear' => $yearName,
                                    'months' => range($startMonth, $endMonth)];
                            }
                        }
                    }
                }
                //last semester in this year?
                elseif ($i == ($numberOfPrefixBlocks - 1)) {
                    //next year has only one semester?
                    if (count($nextYearPrefixBlocks) == 1) {
                        //-> this is a non-overlapping semester
                        $startMonth = $month;
                        $endMonth = 11;
                        $startMonthName = self::zeroFill($startMonth + 1);
                        $endMonthName = self::zeroFill($endMonth + 1);
                        $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($year, $endMonthName);
                        $semesters[$prefix.$yearName] = [
                            'name' => $prefix.$yearName,
                            'prefix' => $prefix,
                            'overlapping' => false,
                            'startdate' => $yearName.'-'.$startMonthName.'-01',
                            'startyear' => $yearName,
                            'enddate' => $yearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                            'endyear' => $yearName,
                            'months' => range($startMonth, $endMonth)];
                    }
                    //next year has multiple semesters
                    else {
                        //-> this prefixblock could be part of an overlapping semester
                        $nextYearFirstPrefixBlock = $nextYearPrefixBlocks[0];

                        //this prefixblock has the same prefix as the next year's first one?
                        if ($nextYearFirstPrefixBlock['prefix'] == $prefix) {
                            //-> this prefixblock is part of an overlapping semester
                            $nextYear = $year + 1;
                            $nextYearName = self::zeroFill($nextYear, 4);
                            $startMonth = $month;
                            $endMonth = $nextYearPrefixBlocks[1]['month'] - 1;
                            $startMonthName = self::zeroFill($startMonth + 1);
                            $endMonthName = self::zeroFill($endMonth + 1);
                            $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($nextYear, $endMonthName);
                            $semesters[$prefix.$yearName.$nextYearName] = [
                                'name' => $prefix.$yearName.$nextYearName,
                                'prefix' => $prefix,
                                'overlapping' => true,
                                'startdate' => $yearName.'-'.$startMonthName.'-01',
                                'startyear' => $yearName,
                                'enddate' => $nextYearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                                'endyear' => $nextYearName,
                                'months' => array_merge(range($startMonth, 11), range(0, $endMonth))];
                        }
                        //this prefixblock is not overlapping into next year
                        else {
                            $startMonth = $month;
                            $endMonth = 11;
                            $startMonthName = self::zeroFill($startMonth + 1);
                            $endMonthName = self::zeroFill($endMonth + 1);
                            $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($year, $endMonthName);
                            $semesters[$prefix.$yearName] = [
                                'name' => $prefix.$yearName,
                                'prefix' => $prefix,
                                'overlapping' => false,
                                'startdate' => $yearName.'-'.$startMonthName.'-01',
                                'startyear' => $yearName,
                                'enddate' => $yearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                                'endyear' => $yearName,
                                'months' => range($startMonth, $endMonth)];
                        }
                    }
                }
                //middle semester -> not overlapping
                else {
                    $startMonth = $month;
                    $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                    $startMonthName = self::zeroFill($startMonth + 1);
                    $endMonthName = self::zeroFill($endMonth + 1);
                    $numberOfDaysOfEndMonth = self::getNumberOfDaysInMonth($year, $endMonthName);
                    $semesters[$prefix.$yearName] = [
                        'name' => $prefix.$yearName,
                        'prefix' => $prefix,
                        'overlapping' => false,
                        'startdate' => $yearName.'-'.$startMonthName.'-01',
                        'startyear' => $yearName,
                        'enddate' => $yearName.'-'.$endMonthName.'-'.$numberOfDaysOfEndMonth,
                        'endyear' => $yearName,
                        'months' => range($startMonth, $endMonth)];
                }
            }
        }

        //the first semester ever has to have the start date 0000-00-00
        $yearsInSemestersConfig = array_keys(self::getSemestersConfig());
        $firstYearInSemestersConfig = $yearsInSemestersConfig[0];

        //first year ever?
        $firstSemesterKey = array_key_first($semesters);

        if ($year == ((int) $firstYearInSemestersConfig) && $firstSemesterKey !== null) {
            $firstSemester = $semesters[$firstSemesterKey];
            $firstSemester['startdate'] = '0000-00-00';
            $firstSemester['startyear'] = '0000';
            $semesters[$firstSemesterKey] = $firstSemester;
        }

        return $semesters;
    }

    /** @return array<string, Semester> */
    public static function getSemestersStartingInYear(int|string|null $year): array
    {
        $semestersStartingInYear = [];

        foreach (self::getSemestersInYear($year) as $name => $semester) {
            if ($semester['startyear'] == $year || ((int) $semester['startyear']) == ((int) $year)) {
                $semestersStartingInYear[$name] = $semester;
            }
        }

        return $semestersStartingInYear;
    }

    /** @return array<string, Semester> */
    public static function getSemestersEndingInYear(int|string|null $year): array
    {
        $semestersEndingInYear = [];

        foreach (self::getSemestersInYear($year) as $name => $semester) {
            if ($semester['endyear'] == $year || ((int) $semester['endyear']) == ((int) $year)) {
                $semestersEndingInYear[$name] = $semester;
            }
        }

        return $semestersEndingInYear;
    }

    //--------------------------- operations on semester string giving semester array --------------------------------------------

    /** @phpstan-assert-if-true string $semesterString */
    public static function isValidSemesterString(mixed $semesterString): bool
    {
        $semesterString = LibValue::string($semesterString);
        $regexp = "/([a-zA-Z]+)([0-9]{4})([0-9]{4})?/";
        $matches = [];

        //can the pattern be found?
        if (preg_match($regexp, $semesterString, $matches)) {
            $year = (int) $matches[2];
            $semesters = self::getSemestersStartingInYear($year);

            if (isset($semesters[$semesterString])) {
                return true;
            }
        }

        return false;
    }

    /** @return Semester|false */
    public static function getSemesterFromSemesterString(mixed $semesterString): array|false
    {
        $semesterString = LibValue::string($semesterString);
        $regexp = "/[a-zA-Z]+([0-9]{4})[0-9]*/";
        $matches = [];

        //find year
        if (preg_match($regexp, $semesterString, $matches)) {
            $year = (int) $matches[1];
            $semesters = self::getSemestersStartingInYear($year);

            if (isset($semesters[$semesterString])) {
                return $semesters[$semesterString];
            }
        }

        return false;
    }

    /** @return list<int> */
    public static function getSemesterMonths(?string $semesterString): array
    {
        if (!self::isValidSemesterString($semesterString)) {
            return [];
        }

        $semester = self::getSemesterFromSemesterString($semesterString);

        if (!is_array($semester)) {
            return [];
        }

        return $semester['months'];
    }

    /** @return array{string, string} The start and the end date, '' for an invalid semester */
    public static function getPeriod(?string $semesterString): array
    {
        if (!self::isValidSemesterString($semesterString)) {
            return ['', ''];
        }

        $semester = self::getSemesterFromSemesterString($semesterString);

        if (!is_array($semester)) {
            return ['', ''];
        }

        return [$semester['startdate'], $semester['enddate']];
    }

    /** @return Semester|null */
    public static function getFollowingSemester(mixed $semester, int|bool|null $previous = 0): ?array
    {
        // Callers check the result with is_array(), so that an empty array read on as a semester
        if (!is_array($semester)) {
            return null;
        }

        $year = LibValue::int($semester['startyear'] ?? null);

        if ($previous == 0) {
            $semesters = array_merge(self::getSemestersInYear($year), self::getSemestersInYear($year + 1));
        } else {
            $semesters = array_reverse(array_merge(self::getSemestersInYear($year - 1), self::getSemestersInYear($year)));
        }

        $nextIsTheOne = false;

        foreach ($semesters as $foundSemester) {
            if ($semester['name'] == $foundSemester['name']) {
                $nextIsTheOne = true;
            } elseif ($nextIsTheOne) {
                return $foundSemester;
            }
        }

        return null;
    }

    /** @return Semester|null */
    public static function getPreviousSemester(mixed $semester): ?array
    {
        return self::getFollowingSemester($semester, 1);
    }

    /** @return Semester|null */
    public static function getSemesterAtDate(?string $date): ?array
    {
        $date = (string) $date;

        if ($date == '') {
            return null;
        }

        $year = (int) substr($date, 0, 4);
        $semesters = self::getSemestersInYear($year);

        foreach ($semesters as $semester) {
            if ($semester['startdate'] <= $date && $semester['enddate'] >= $date) {
                return $semester;
            }
        }

        return null;
    }

    //-------------------------------- operations on semester string giving semester string -------------------------------------------------

    public static function getSemesterNameAtDate(?string $date): string
    {
        $semester = self::getSemesterAtDate($date);

        if (!is_array($semester)) {
            return '';
        }

        return $semester['name'];
    }

    public static function getSemesterName(): string
    {
        $semester = self::getSemesterAtDate(@date('Y-m-d'));

        if (!is_array($semester)) {
            return '';
        }

        return $semester['name'];
    }

    public static function getPreviousSemesterName(): string
    {
        $semester = self::getSemesterAtDate(@date('Y-m-d'));
        $previousSemester = self::getPreviousSemester($semester);

        if (!is_array($previousSemester)) {
            return '';
        }

        return $previousSemester['name'];
    }

    public static function getPreviousSemesterNameOfSemester(?string $semesterString): string
    {
        if (!self::isValidSemesterString($semesterString)) {
            return '';
        }

        $semester = self::getPreviousSemester(self::getSemesterFromSemesterString($semesterString));

        if (!is_array($semester)) {
            return '';
        }

        return $semester['name'];
    }

    public static function getFollowingSemesterName(): string
    {
        $semester = self::getSemesterAtDate(@date('Y-m-d'));
        $followingSemester = self::getFollowingSemester($semester);

        if (!is_array($followingSemester)) {
            return '';
        }

        return $followingSemester['name'];
    }

    public static function getFollowingSemesterNameOfSemester(?string $semesterString): string
    {
        if (!self::isValidSemesterString($semesterString)) {
            return '';
        }

        $semester = self::getFollowingSemester(self::getSemesterFromSemesterString($semesterString));

        if (!is_array($semester)) {
            return '';
        }

        return $semester['name'];
    }

    public static function getShortSemester(?string $semesterString): string
    {
        $semester = self::getSemesterFromSemesterString($semesterString);

        if (!is_array($semester)) {
            return '';
        }

        return $semester['prefix'].$semester['startyear'];
    }

    public static function getWeekday(?string $date): string
    {
        $timestamp = strtotime((string) $date);

        if ($timestamp === false) {
            return '';
        }

        $weekdays = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
        $weekday = $weekdays[@date('w', $timestamp)];
        return $weekday;
    }

    public static function getMonth(int|string|null $i): string
    {
        $months = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli',
                'August', 'September', 'Oktober', 'November', 'Dezember'];
        $monthIndex = (int) $i - 1;
        $result = isset($months[$monthIndex]) ? $months[$monthIndex] : '';
        return $result;
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    public static function getSemestersFromDates(array $data): array
    {
        $semesters = [];

        for ($i = 0; $i < count($data); $i++) {
            $semester = self::getSemesterNameAtDate(LibValue::text($data[$i]));

            if ($semester != '') {
                $semesters[] = $semester;
            }
        }

        $semesters2 = array_unique($semesters);
        $semesters3 = [];

        foreach ($semesters2 as $semester) {
            $semesters3[] = $semester;
        }

        return $semesters3;
    }

    /**
    * Checks a birthday for significance such as the 50th etc., and returns the age at this birthday.
    * The birth year and the current year must be passed in the form ('1930','2000').
    */
    public static function checkSignificantBirthdayYear(int|string|null $birthYear, int|string|null $yearNow): int|false
    {
        $relevantAges = [30, 40, 50, 60, 70, 75, 80, 85, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114, 115, 116, 117, 118, 119, 120];
        $age = (int) $yearNow - (int) $birthYear;

        $result = false;

        if (in_array($age, $relevantAges)) {
            $result = $age;
        }

        return $result;
    }

    public static function determineSemesterCover(?string $semesterString): ?string
    {
        if (!self::isValidSemesterString($semesterString)) {
            return null;
        }

        $file = '';

        if (is_file('custom/semestercover/'.$semesterString. '.jpg')) {
            $file = $semesterString.'.jpg';
        } elseif (is_file('custom/semestercover/'.strtolower($semesterString). '.jpg')) {
            $file = strtolower($semesterString).'.jpg';
        } elseif (is_file('custom/semestercover/'.$semesterString. '.png')) {
            $file = $semesterString.'.png';
        } elseif (is_file('custom/semestercover/'.strtolower($semesterString). '.png')) {
            $file = strtolower($semesterString).'.png';
        } elseif (is_file('custom/semestercover/'.$semesterString. '.gif')) {
            $file = $semesterString.'.gif';
        } elseif (is_file('custom/semestercover/'.strtolower($semesterString). '.gif')) {
            $file = strtolower($semesterString). '.gif';
        }

        return $file;
    }

    public static function hasSemesterCover(?string $semesterString): ?bool
    {
        if (!self::isValidSemesterString($semesterString)) {
            return null;
        }

        $file = self::determineSemesterCover($semesterString);
        $result = $file != '';
        return $result;
    }

    public static function getSemesterCoverString(?string $semesterString): ?string
    {
        if (!self::isValidSemesterString($semesterString)) {
            return null;
        }

        $file = self::determineSemesterCover($semesterString);

        if ($file != '') {
            return '<img src="custom/semestercover/' .$file. '" class="max-w-full h-auto block mx-auto" alt="Semestercover" />';
        }

        return null;
    }

    /*
    * Returns the display name of a semester, e.g. WS 2026/27, or '' for an invalid semester string
    */
    public static function getSemesterString(?string $semesterString): string
    {
        $semester = self::getSemesterFromSemesterString($semesterString);

        if (!is_array($semester)) {
            return '';
        }

        $ssAbbr = 'SS';
        $wsAbbr = 'WS';

        $ssRegexp = '/SS[0-9]{4}/';
        $wsRegexp = '/WS[0-9]{8}/';

        $yearSeparator  = '/';
        $space = "\xc2\xa0";

        $matches = [];

        //summer semester?
        if (preg_match($ssRegexp, LibValue::string($semester['name']), $matches)) {
            return $ssAbbr.$space.$semester['startyear'];
        }
        //winter semester?
        elseif (preg_match($wsRegexp, LibValue::string($semester['name']), $matches)) {
            return $wsAbbr.$space.$semester['startyear'].$yearSeparator.substr(LibValue::string($semester['endyear']), 2, 2);
        } else {
            if ($semester['overlapping']) {
                return $semester['prefix'].$space.$semester['startyear'].$yearSeparator.substr(LibValue::string($semester['endyear']), 2, 2);
            } else {
                return $semester['prefix'].$space.$semester['startyear'];
            }
        }
    }

    /** @param array<mixed> $semesters */
    public static function getSemesterMenu(array $semesters, ?string $globalSemester): string
    {
        $retstr = '';

        if (count($semesters) > 1 || (count($semesters) == 1 && (reset($semesters) != $globalSemester))) {
            $retstr .= '<div class="ui-card">';
            $retstr .= '<div class="ui-card-body">';
            $retstr .= '<form action="index.php">';
            $retstr .= '<fieldset class="flex flex-row flex-wrap items-center gap-2">';
            $retstr .= '<input type="hidden" name="pid" value="' . LibRequest::getPid() . '"/>';
            $retstr .= '<label for="semester" class="sr-only">Semester</label>';
            $retstr .= '<select id="semester" name="semester" class="ui-form-select w-auto" onchange=\'this.form.submit()\'>';

            foreach ($semesters as $semester) {
                if ($semester != '' && self::isValidSemesterString($semester)) {
                    $retstr .= '<option value="' .$semester. '"';

                    if ($semester == $globalSemester) {
                        $retstr .= ' selected="selected"';
                    }

                    $retstr .= '>';
                    $retstr .=  self::getSemesterString($semester);
                    $retstr .= '</option>';
                }
            }

            $retstr .= '</select> ';
            $retstr .= '<button type="submit" class="hidden sm:inline-block ui-btn ui-btn-outline-secondary"><i class="fa fa-calendar-o" aria-hidden="true"></i> Semester wählen</button>';
            $retstr .= '</fieldset>';
            $retstr .= '</form>';
            $retstr .= '</div>';
            $retstr .= '</div>';
        }

        return $retstr;
    }

    //-------------------- conversions ------------------------------------------

    public static function formatDateString(?string $dateTime): string
    {
        $dateTime = (string) $dateTime;

        return substr($dateTime, 8, 2) .'.'. substr($dateTime, 5, 2) .'.'. substr($dateTime, 0, 4);
    }

    public static function formatTimeString(?string $dateTime): string
    {
        $dateTime = (string) $dateTime;
        $time = substr($dateTime, 11, 5);
        $result = '';

        // no time
        if ($time == '00:00') {
            $result .= '';
        } elseif (substr($time, 3, 2) == 00) {
            $result .= ' ' .substr($time, 0, 2). 'h s.t.';
        } elseif (substr($time, 3, 2) == 15) {
            $result .= ' ' .substr($time, 0, 2). 'h c.t.';
        } else {
            $result .= ' ' .$time. 'h';
        }

        return $result;
    }

    public static function formatDateTimeString(?string $dateTime): string
    {
        $dateString = self::formatDateString($dateTime);
        $timeString = self::formatTimeString($dateTime);

        return $dateString. ' ' .$timeString;
    }

    public static function formatYearString(?string $dateTime): int
    {
        $dateTime = (string) $dateTime;

        return (int) substr($dateTime, 0, 4);
    }

    public static function formatMonthString(?string $dateTime): int
    {
        $dateTime = (string) $dateTime;

        return (int) substr($dateTime, 5, 2);
    }

    public static function formatDayString(?string $dateTime): int
    {
        $dateTime = (string) $dateTime;

        return (int) substr($dateTime, 8, 2);
    }

    public static function formatUtcString(?string $dateTime): string
    {
        $dateTime = (string) $dateTime;
        $year = (int) substr($dateTime, 0, 4);
        $month = (int) substr($dateTime, 5, 2);
        $day = (int) substr($dateTime, 8, 2);
        $hour = (int) substr($dateTime, 11, 2);
        $minute = (int) substr($dateTime, 14, 2);
        $second = (int) substr($dateTime, 17, 2);

        //no date at all
        if ($year == 0 && $month == 0 && $day == 0) {
            return '';
        }

        if ($hour == 0 && $minute == 0 && $second == 0) {
            return str_pad((string) $year, 4, '0', STR_PAD_LEFT). '-' .str_pad((string) $month, 2, '0', STR_PAD_LEFT). '-' .str_pad((string) $day, 2, '0', STR_PAD_LEFT);
        } else {
            $dateTimeObject = new DateTime($dateTime);
            $dateTimeObject->setTimezone(new DateTimeZone('UTC'));
            return $dateTimeObject->format('Y-m-d').'T'.$dateTimeObject->format('H:i:s').'Z';
        }
    }

    /**
    * Value for an HTML5 field <input type="date">, i.e. YYYY-MM-DD.
    * Empty string if no complete date is available.
    */
    public static function formatHtmlDateString(?string $date): string
    {
        $date = (string) $date;

        $year = (int) substr($date, 0, 4);
        $month = (int) substr($date, 5, 2);
        $day = (int) substr($date, 8, 2);

        if ($year == 0 || $month == 0 || $day == 0) {
            return '';
        }

        return self::zeroFill($year, 4). '-' .self::zeroFill($month). '-' .self::zeroFill($day);
    }

    /**
    * Value for an HTML5 field <input type="datetime-local">, i.e. YYYY-MM-DDTHH:MM.
    * Empty string if no complete date is available.
    */
    public static function formatHtmlDateTimeString(?string $dateTime): string
    {
        $date = self::formatHtmlDateString($dateTime);

        if ($date == '') {
            return '';
        }

        $dateTime = (string) $dateTime;

        $hour = (int) substr($dateTime, 11, 2);
        $minute = (int) substr($dateTime, 14, 2);

        return $date. 'T' .self::zeroFill($hour). ':' .self::zeroFill($minute);
    }

    public static function assureMysqlDateTime(mixed $dateTime): string
    {
        $dateTime = trim(LibValue::string($dateTime));

        $datePatternComplete					= "/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4}) ([0-9]{1,2}):([0-9]{1,2}):([0-9]{1,2})/";
        $datePatternWithoutSeconds 				= "/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4}) ([0-9]{1,2}):([0-9]{1,2})/";
        $datePatternWithoutMinutes 				= "/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4}) ([0-9]{1,2})/";
        $datePatternWithoutHour 				= "/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4})/";

        $regexpMysqlDateTimeComplete			= "/([0-9]{4})-([0-9]{2})-([0-9]{2})[ T]([0-9]{2}):([0-9]{2}):([0-9]{2})/";
        $regexpMysqlDateTimeWithoutSeconds		= "/([0-9]{4})-([0-9]{2})-([0-9]{2})[ T]([0-9]{2}):([0-9]{2})/";
        $regexpMysqlDateTimeWithoutMinutes		= "/([0-9]{4})-([0-9]{2})-([0-9]{2})[ T]([0-9]{2})/";
        $regexpMysqlDate 						= "/([0-9]{4})-([0-9]{2})-([0-9]{2})/";

        $dateMatches = [];

        if (preg_match($datePatternComplete, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[3], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[1]).' '.self::zeroFill($dateMatches[4]).':'.self::zeroFill($dateMatches[5]).':'.self::zeroFill($dateMatches[6]);
        } elseif (preg_match($datePatternWithoutSeconds, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[3], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[1]).' '.self::zeroFill($dateMatches[4]).':'.self::zeroFill($dateMatches[5]).':00';
        } elseif (preg_match($datePatternWithoutMinutes, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[3], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[1]).' '.self::zeroFill($dateMatches[4]).':00:00';
        } elseif (preg_match($datePatternWithoutHour, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[3], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[1]).' 00:00:00';
        } elseif (preg_match($regexpMysqlDateTimeComplete, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[1], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[3]).' '.self::zeroFill($dateMatches[4]).':'.self::zeroFill($dateMatches[5]).':'.self::zeroFill($dateMatches[6]);
        } elseif (preg_match($regexpMysqlDateTimeWithoutSeconds, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[1], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[3]).' '.self::zeroFill($dateMatches[4]).':'.self::zeroFill($dateMatches[5]).':00';
        } elseif (preg_match($regexpMysqlDateTimeWithoutMinutes, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[1], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[3]).' '.self::zeroFill($dateMatches[4]).':00:00';
        } elseif (preg_match($regexpMysqlDate, $dateTime, $dateMatches)) {
            return self::zeroFill($dateMatches[1], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[3]).' 00:00:00';
        } else {
            return '';
        }
    }

    public static function assureMysqlDate(mixed $date): string
    {
        $date = trim(LibValue::string($date));
        $datePattern = "/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4})/";
        $regexpMysqlDate = "/([0-9]{4})-([0-9]{2})-([0-9]{2})/";
        $yearPattern = "/([0-9]{4})/";

        $dateMatches = [];

        if (preg_match($datePattern, $date, $dateMatches)) {
            return self::zeroFill($dateMatches[3], 4).'-'.self::zeroFill($dateMatches[2]).'-'.self::zeroFill($dateMatches[1]);
        } elseif (preg_match($regexpMysqlDate, $date)) {
            return $date;
        } elseif (preg_match($yearPattern, $date)) {
            return $date.'-00-00';
        } else {
            return '';
        }
    }

    public static function zeroFill(int|string|null $number, int $digits = 2): string
    {
        return str_pad((string) (int) $number, $digits, '0', STR_PAD_LEFT);
    }

    public static function getNumberOfDaysInMonth(int|string|null $year, int|string|null $month): int
    {
        $year = (int) $year;
        $month = (int) $month;
        return 31 - ((($month - (($month < 8) ? 1 : 0)) % 2) + (($month == 2) ? ((!($year % ((!($year % 100)) ? 400 : 4))) ? 1 : 2) : 0));
    }
}
