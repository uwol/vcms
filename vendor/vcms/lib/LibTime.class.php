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
        if (isset(LibSystemConfig::get()->semestersConfig) && is_array(LibSystemConfig::get()->semestersConfig)) {
            $valid = true;
            $config = [];

            foreach (LibSystemConfig::get()->semestersConfig as $year => $months) {
                if (!is_array($months)) {
                    $valid = false;
                    continue;
                }

                foreach ($months as $index => $month) {
                    if (strlen(LibValue::string($month)) != 2) {
                        $valid = false;
                    }

                    $config[LibValue::int($year)][LibValue::int($index)] = LibValue::string($month);
                }
            }

            if ($valid) {
                ksort($config);

                if (isset($config[0])) {
                    return $config;
                }
            }
        }

        return [0 => ['WS', 'WS', 'WS', 'SS', 'SS', 'SS', 'SS', 'SS', 'SS', 'WS', 'WS', 'WS']];
    }

    // --------------- Prefix operations on years -----------------------------------

    /** @return array<int, string> */
    public static function getSemesterPrefixesOfYear(int|string|null $year): array
    {
        $prefixes = [];

        foreach (self::getSemestersConfig() as $key => $value) {
            if ($key <= ((int) $year)) {
                $prefixes = $value;
            }
        }

        return $prefixes;
    }

    /**
     * @param array<int, string> $prefixes
     * @return list<array{month: int, prefix: string}>
     */
    public static function findPrefixBlocks(array $prefixes): array
    {
        $blocks = [];
        $lastPrefix = '';

        for ($i = 0; $i < 12; $i++) {
            if (isset($prefixes[$i])) {
                $prefix = $prefixes[$i];

                if ($prefix != $lastPrefix) {
                    $blocks[] = ['month' => $i, 'prefix' => $prefix];
                    $lastPrefix = $prefix;
                }
            }
        }

        return $blocks;
    }

    // ------------- Semester operations on years -----------------------------------------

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
        $count = count($prefixBlocks);

        // Only one semester in this year
        if ($count == 1) {
            $semesters[$prefixes[0] . $yearName] = [
                'name' => $prefixes[0] . $yearName,
                'prefix' => $prefixes[0],
                'overlapping' => false,
                'startdate' => $yearName . '-01-01',
                'startyear' => $yearName,
                'enddate' => $yearName . '-12-31',
                'endyear' => $yearName,
                'months' => range(0, 11)];
        }
        // Several semesters in this year
        else {
            $lastYearPrefixBlocks = self::findPrefixBlocks(self::getSemesterPrefixesOfYear($year - 1));
            $nextYearPrefixBlocks = self::findPrefixBlocks(self::getSemesterPrefixesOfYear($year + 1));

            for ($i = 0; $i < $count; $i++) {
                $block = $prefixBlocks[$i];
                $month = $block['month'];
                $prefix = $block['prefix'];

                // First semester of the year
                if ($i == 0) {
                    // Last year had only one semester, so this one starts in January
                    if (count($lastYearPrefixBlocks) == 1) {
                        $startMonth = 0;
                        $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                        $startMonthName = self::zeroFill($startMonth + 1);
                        $endMonthName = self::zeroFill($endMonth + 1);
                        $days = self::getNumberOfDaysInMonth($year, $endMonthName);
                        $semesters[$prefix . $yearName] = [
                            'name' => $prefix . $yearName,
                            'prefix' => $prefix,
                            'overlapping' => false,
                            'startdate' => $yearName . '-' . $startMonthName . '-01',
                            'startyear' => $yearName,
                            'enddate' => $yearName . '-' . $endMonthName . '-' . $days,
                            'endyear' => $yearName,
                            'months' => range($startMonth, $endMonth)];
                    }
                    // Last year had several semesters, so this block may continue last year's last one
                    else {
                        if (count($lastYearPrefixBlocks) > 0) { // Empty for a year before the first configured one
                            $lastYearLastPrefixBlock = $lastYearPrefixBlocks[count($lastYearPrefixBlocks) - 1];

                            // Same prefix as last year's last block: the semester overlaps from last year
                            if ($lastYearLastPrefixBlock['prefix'] == $prefix) {
                                $lastYear = $year - 1;
                                $lastYearName = self::zeroFill($lastYear, 4);
                                $startMonth = $lastYearLastPrefixBlock['month'];
                                $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                                $startMonthName = self::zeroFill($startMonth + 1);
                                $endMonthName = self::zeroFill($endMonth + 1);
                                $days = self::getNumberOfDaysInMonth($year, $endMonthName);
                                $semesters[$prefix . $lastYearName . $yearName] = [
                                    'name' => $prefix . $lastYearName . $yearName,
                                    'prefix' => $prefix,
                                    'overlapping' => true,
                                    'startdate' => $lastYearName . '-' . $startMonthName . '-01',
                                    'startyear' => $lastYearName,
                                    'enddate' => $yearName . '-' . $endMonthName . '-' . $days,
                                    'endyear' => $yearName,
                                    'months' => array_merge(range($startMonth, 11), range(0, $endMonth))];
                            }
                            // A new semester, not one overlapping from last year
                            else {
                                $startMonth = $month;
                                $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                                $startMonthName = self::zeroFill($startMonth + 1);
                                $endMonthName = self::zeroFill($endMonth + 1);
                                $days = self::getNumberOfDaysInMonth($year, $endMonthName);
                                $semesters[$prefix . $yearName] = [
                                    'name' => $prefix . $yearName,
                                    'prefix' => $prefix,
                                    'overlapping' => false,
                                    'startdate' => $yearName . '-' . $startMonthName . '-01',
                                    'startyear' => $yearName,
                                    'enddate' => $yearName . '-' . $endMonthName . '-' . $days,
                                    'endyear' => $yearName,
                                    'months' => range($startMonth, $endMonth)];
                            }
                        }
                    }
                }
                // Last semester of the year
                elseif ($i == ($count - 1)) {
                    // Next year has only one semester, so this one ends in December
                    if (count($nextYearPrefixBlocks) == 1) {
                        $startMonth = $month;
                        $endMonth = 11;
                        $startMonthName = self::zeroFill($startMonth + 1);
                        $endMonthName = self::zeroFill($endMonth + 1);
                        $days = self::getNumberOfDaysInMonth($year, $endMonthName);
                        $semesters[$prefix . $yearName] = [
                            'name' => $prefix . $yearName,
                            'prefix' => $prefix,
                            'overlapping' => false,
                            'startdate' => $yearName . '-' . $startMonthName . '-01',
                            'startyear' => $yearName,
                            'enddate' => $yearName . '-' . $endMonthName . '-' . $days,
                            'endyear' => $yearName,
                            'months' => range($startMonth, $endMonth)];
                    }
                    // Next year has several semesters, so this block may continue into next year's first one
                    else {
                        $nextYearFirstPrefixBlock = $nextYearPrefixBlocks[0];

                        // Same prefix as next year's first block: the semester overlaps into next year
                        if ($nextYearFirstPrefixBlock['prefix'] == $prefix) {
                            $nextYear = $year + 1;
                            $nextYearName = self::zeroFill($nextYear, 4);
                            $startMonth = $month;
                            $endMonth = $nextYearPrefixBlocks[1]['month'] - 1;
                            $startMonthName = self::zeroFill($startMonth + 1);
                            $endMonthName = self::zeroFill($endMonth + 1);
                            $days = self::getNumberOfDaysInMonth($nextYear, $endMonthName);
                            $semesters[$prefix . $yearName . $nextYearName] = [
                                'name' => $prefix . $yearName . $nextYearName,
                                'prefix' => $prefix,
                                'overlapping' => true,
                                'startdate' => $yearName . '-' . $startMonthName . '-01',
                                'startyear' => $yearName,
                                'enddate' => $nextYearName . '-' . $endMonthName . '-' . $days,
                                'endyear' => $nextYearName,
                                'months' => array_merge(range($startMonth, 11), range(0, $endMonth))];
                        }
                        // The semester does not overlap into next year
                        else {
                            $startMonth = $month;
                            $endMonth = 11;
                            $startMonthName = self::zeroFill($startMonth + 1);
                            $endMonthName = self::zeroFill($endMonth + 1);
                            $days = self::getNumberOfDaysInMonth($year, $endMonthName);
                            $semesters[$prefix . $yearName] = [
                                'name' => $prefix . $yearName,
                                'prefix' => $prefix,
                                'overlapping' => false,
                                'startdate' => $yearName . '-' . $startMonthName . '-01',
                                'startyear' => $yearName,
                                'enddate' => $yearName . '-' . $endMonthName . '-' . $days,
                                'endyear' => $yearName,
                                'months' => range($startMonth, $endMonth)];
                        }
                    }
                }
                // A semester in the middle of the year never overlaps
                else {
                    $startMonth = $month;
                    $endMonth = $prefixBlocks[$i + 1]['month'] - 1;
                    $startMonthName = self::zeroFill($startMonth + 1);
                    $endMonthName = self::zeroFill($endMonth + 1);
                    $days = self::getNumberOfDaysInMonth($year, $endMonthName);
                    $semesters[$prefix . $yearName] = [
                        'name' => $prefix . $yearName,
                        'prefix' => $prefix,
                        'overlapping' => false,
                        'startdate' => $yearName . '-' . $startMonthName . '-01',
                        'startyear' => $yearName,
                        'enddate' => $yearName . '-' . $endMonthName . '-' . $days,
                        'endyear' => $yearName,
                        'months' => range($startMonth, $endMonth)];
                }
            }
        }

        // The first semester ever starts at 0000-00-00
        $years = array_keys(self::getSemestersConfig());
        $firstYear = $years[0];

        $firstSemesterKey = array_key_first($semesters);

        if ($year == ((int) $firstYear) && $firstSemesterKey !== null) {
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
        $semesters = [];

        foreach (self::getSemestersInYear($year) as $name => $semester) {
            if ($semester['startyear'] == $year || ((int) $semester['startyear']) == ((int) $year)) {
                $semesters[$name] = $semester;
            }
        }

        return $semesters;
    }

    /** @return array<string, Semester> */
    public static function getSemestersEndingInYear(int|string|null $year): array
    {
        $semesters = [];

        foreach (self::getSemestersInYear($year) as $name => $semester) {
            if ($semester['endyear'] == $year || ((int) $semester['endyear']) == ((int) $year)) {
                $semesters[$name] = $semester;
            }
        }

        return $semesters;
    }

    // --------------------------- Operations on semester string giving semester array --------------------------------------------

    /** @phpstan-assert-if-true =string $semester */
    public static function isValidSemesterString(mixed $semester): bool
    {
        $semester = LibValue::string($semester);
        $regexp = '/([a-zA-Z]+)([0-9]{4})([0-9]{4})?/';
        $matches = [];

        if (preg_match($regexp, $semester, $matches)) {
            $year = (int) $matches[2];
            $semesters = self::getSemestersStartingInYear($year);

            if (isset($semesters[$semester])) {
                return true;
            }
        }

        return false;
    }

    /** @return Semester|false */
    public static function getSemesterFromSemesterString(mixed $semester): array|false
    {
        $semester = LibValue::string($semester);
        $regexp = '/[a-zA-Z]+([0-9]{4})[0-9]*/';
        $matches = [];

        if (preg_match($regexp, $semester, $matches)) {
            $year = (int) $matches[1];
            $semesters = self::getSemestersStartingInYear($year);

            if (isset($semesters[$semester])) {
                return $semesters[$semester];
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
        // Null rather than [], which would pass the is_array() check of the callers as a semester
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

        // A datetime on the last day of a semester belongs to it, so only the date is compared
        $date = substr($date, 0, 10);
        $year = (int) substr($date, 0, 4);
        $semesters = self::getSemestersInYear($year);

        foreach ($semesters as $semester) {
            if ($semester['startdate'] <= $date && $semester['enddate'] >= $date) {
                return $semester;
            }
        }

        return null;
    }

    // -------------------------------- Operations on semester string giving semester string -------------------------------------------------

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
        $semester = self::getSemesterAtDate(date('Y-m-d'));

        if (!is_array($semester)) {
            return '';
        }

        return $semester['name'];
    }

    public static function getPreviousSemesterName(): string
    {
        $semester = self::getSemesterAtDate(date('Y-m-d'));
        $previous = self::getPreviousSemester($semester);

        if (!is_array($previous)) {
            return '';
        }

        return $previous['name'];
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
        $semester = self::getSemesterAtDate(date('Y-m-d'));
        $following = self::getFollowingSemester($semester);

        if (!is_array($following)) {
            return '';
        }

        return $following['name'];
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

        return $semester['prefix'] . $semester['startyear'];
    }

    public static function getWeekday(?string $date): string
    {
        $timestamp = strtotime((string) $date);

        if ($timestamp === false) {
            return '';
        }

        $weekdays = ['So.', 'Mo.', 'Di.', 'Mi.', 'Do.', 'Fr.', 'Sa.'];
        $weekday = $weekdays[date('w', $timestamp)];
        return $weekday;
    }

    public static function getMonth(int|string|null $i): string
    {
        $months = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli',
            'August', 'September', 'Oktober', 'November', 'Dezember'];
        $index = (int) $i - 1;
        $result = $months[$index] ?? '';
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
        $ages = [30, 40, 50, 60, 70, 75, 80, 85, 90, 91, 92, 93, 94, 95, 96, 97, 98, 99, 100, 101, 102, 103, 104, 105, 106, 107, 108, 109, 110, 111, 112, 113, 114, 115, 116, 117, 118, 119, 120];
        $age = (int) $yearNow - (int) $birthYear;

        $result = false;

        if (in_array($age, $ages)) {
            $result = $age;
        }

        return $result;
    }

    public static function determineSemesterCover(?string $semester): ?string
    {
        if (!self::isValidSemesterString($semester)) {
            return null;
        }

        $file = '';

        if (is_file('custom/semestercover/' . $semester . '.jpg')) {
            $file = $semester . '.jpg';
        } elseif (is_file('custom/semestercover/' . strtolower($semester) . '.jpg')) {
            $file = strtolower($semester) . '.jpg';
        } elseif (is_file('custom/semestercover/' . $semester . '.png')) {
            $file = $semester . '.png';
        } elseif (is_file('custom/semestercover/' . strtolower($semester) . '.png')) {
            $file = strtolower($semester) . '.png';
        } elseif (is_file('custom/semestercover/' . $semester . '.gif')) {
            $file = $semester . '.gif';
        } elseif (is_file('custom/semestercover/' . strtolower($semester) . '.gif')) {
            $file = strtolower($semester) . '.gif';
        }

        return $file;
    }

    public static function hasSemesterCover(?string $semester): ?bool
    {
        if (!self::isValidSemesterString($semester)) {
            return null;
        }

        $file = self::determineSemesterCover($semester);
        $result = $file != '';
        return $result;
    }

    public static function getSemesterCoverString(?string $semester): ?string
    {
        if (!self::isValidSemesterString($semester)) {
            return null;
        }

        $file = self::determineSemesterCover($semester);

        if ($file != '') {
            return '<img loading="lazy" decoding="async" src="custom/semestercover/' . $file . '" class="max-w-full h-auto block mx-auto" alt="Semestercover" />';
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

        $separator  = '/';
        $space = "\xc2\xa0";

        $matches = [];

        // Summer semester
        if (preg_match($ssRegexp, LibValue::string($semester['name']), $matches)) {
            return $ssAbbr . $space . $semester['startyear'];
        }
        // Winter semester
        elseif (preg_match($wsRegexp, LibValue::string($semester['name']), $matches)) {
            return $wsAbbr . $space . $semester['startyear'] . $separator . substr(LibValue::string($semester['endyear']), 2, 2);
        } else {
            if ($semester['overlapping']) {
                return $semester['prefix'] . $space . $semester['startyear'] . $separator . substr(LibValue::string($semester['endyear']), 2, 2);
            } else {
                return $semester['prefix'] . $space . $semester['startyear'];
            }
        }
    }

    /** @param array<mixed> $semesters */
    public static function getSemesterMenu(array $semesters, ?string $globalSemester): string
    {
        $html = '';

        if (count($semesters) > 1 || (count($semesters) == 1 && (reset($semesters) != $globalSemester))) {
            $html .= '<div class="ui-card">';
            $html .= '<div class="ui-card-body">';
            $html .= '<form action="index.php">';
            $html .= '<fieldset class="flex flex-row flex-wrap items-center gap-2">';
            $html .= '<input type="hidden" name="pid" value="' . LibRequest::getPid() . '"/>';
            $html .= '<label for="semester" class="sr-only">Semester</label>';
            $html .= '<select id="semester" name="semester" class="ui-form-select w-auto" data-submit-on-change>';

            foreach ($semesters as $semester) {
                if ($semester != '' && self::isValidSemesterString($semester)) {
                    $html .= '<option value="' . $semester . '"';

                    if ($semester == $globalSemester) {
                        $html .= ' selected="selected"';
                    }

                    $html .= '>';
                    $html .=  self::getSemesterString($semester);
                    $html .= '</option>';
                }
            }

            $html .= '</select> ';
            $html .= '<button type="submit" class="hidden sm:inline-block ui-btn ui-btn-outline-secondary">' . LibIcon::get('calendar') . ' Semester wählen</button>';
            $html .= '</fieldset>';
            $html .= '</form>';
            $html .= '</div>';
            $html .= '</div>';
        }

        return $html;
    }

    // -------------------- Conversions ------------------------------------------

    public static function formatDateString(?string $dateTime): string
    {
        $dateTime = (string) $dateTime;

        return substr($dateTime, 8, 2) . '.' . substr($dateTime, 5, 2) . '.' . substr($dateTime, 0, 4);
    }

    public static function formatTimeString(?string $dateTime): string
    {
        $dateTime = (string) $dateTime;
        $time = substr($dateTime, 11, 5);
        $result = '';

        // Midnight counts as no time
        if ($time == '00:00') {
            $result .= '';
        } elseif (substr($time, 3, 2) == 0o0) {
            $result .= ' ' . substr($time, 0, 2) . 'h s.t.';
        } elseif (substr($time, 3, 2) == 15) {
            $result .= ' ' . substr($time, 0, 2) . 'h c.t.';
        } else {
            $result .= ' ' . $time . 'h';
        }

        return $result;
    }

    public static function formatDateTimeString(?string $dateTime): string
    {
        $date = self::formatDateString($dateTime);
        $time = self::formatTimeString($dateTime);

        return $date . ' ' . $time;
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

        // No date at all
        if ($year == 0 && $month == 0 && $day == 0) {
            return '';
        }

        if ($hour == 0 && $minute == 0 && $second == 0) {
            return str_pad((string) $year, 4, '0', STR_PAD_LEFT) . '-' . str_pad((string) $month, 2, '0', STR_PAD_LEFT) . '-' . str_pad((string) $day, 2, '0', STR_PAD_LEFT);
        } else {
            $dateTimeObject = new DateTime($dateTime);
            $dateTimeObject->setTimezone(new DateTimeZone('UTC'));
            return $dateTimeObject->format('Y-m-d') . 'T' . $dateTimeObject->format('H:i:s') . 'Z';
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

        return self::zeroFill($year, 4) . '-' . self::zeroFill($month) . '-' . self::zeroFill($day);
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

        return $date . 'T' . self::zeroFill($hour) . ':' . self::zeroFill($minute);
    }

    /*
    * A date with time as MySQL expects it, or '' for an input without a date. A date without year
    * is '' as well, so that no zero date reaches the database; '' is stored as NULL.
    */
    public static function assureMysqlDateTime(mixed $dateTime): string
    {
        $result = self::parseMysqlDateTime($dateTime);
        return str_starts_with($result, '0000') ? '' : $result;
    }

    private static function parseMysqlDateTime(mixed $dateTime): string
    {
        $dateTime = trim(LibValue::string($dateTime));

        $datePatternComplete					= '/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4}) ([0-9]{1,2}):([0-9]{1,2}):([0-9]{1,2})/';
        $datePatternWithoutSeconds 				= '/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4}) ([0-9]{1,2}):([0-9]{1,2})/';
        $datePatternWithoutMinutes 				= '/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4}) ([0-9]{1,2})/';
        $datePatternWithoutHour 				= '/([0-9]{1,2}).([0-9]{1,2}).([0-9]{4})/';

        $regexpMysqlDateTimeComplete			= '/([0-9]{4})-([0-9]{2})-([0-9]{2})[ T]([0-9]{2}):([0-9]{2}):([0-9]{2})/';
        $regexpMysqlDateTimeWithoutSeconds		= '/([0-9]{4})-([0-9]{2})-([0-9]{2})[ T]([0-9]{2}):([0-9]{2})/';
        $regexpMysqlDateTimeWithoutMinutes		= '/([0-9]{4})-([0-9]{2})-([0-9]{2})[ T]([0-9]{2})/';
        $regexpMysqlDate 						= '/([0-9]{4})-([0-9]{2})-([0-9]{2})/';

        $matches = [];

        if (preg_match($datePatternComplete, $dateTime, $matches)) {
            return self::zeroFill($matches[3], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[1]) . ' ' . self::zeroFill($matches[4]) . ':' . self::zeroFill($matches[5]) . ':' . self::zeroFill($matches[6]);
        } elseif (preg_match($datePatternWithoutSeconds, $dateTime, $matches)) {
            return self::zeroFill($matches[3], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[1]) . ' ' . self::zeroFill($matches[4]) . ':' . self::zeroFill($matches[5]) . ':00';
        } elseif (preg_match($datePatternWithoutMinutes, $dateTime, $matches)) {
            return self::zeroFill($matches[3], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[1]) . ' ' . self::zeroFill($matches[4]) . ':00:00';
        } elseif (preg_match($datePatternWithoutHour, $dateTime, $matches)) {
            return self::zeroFill($matches[3], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[1]) . ' 00:00:00';
        } elseif (preg_match($regexpMysqlDateTimeComplete, $dateTime, $matches)) {
            return self::zeroFill($matches[1], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[3]) . ' ' . self::zeroFill($matches[4]) . ':' . self::zeroFill($matches[5]) . ':' . self::zeroFill($matches[6]);
        } elseif (preg_match($regexpMysqlDateTimeWithoutSeconds, $dateTime, $matches)) {
            return self::zeroFill($matches[1], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[3]) . ' ' . self::zeroFill($matches[4]) . ':' . self::zeroFill($matches[5]) . ':00';
        } elseif (preg_match($regexpMysqlDateTimeWithoutMinutes, $dateTime, $matches)) {
            return self::zeroFill($matches[1], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[3]) . ' ' . self::zeroFill($matches[4]) . ':00:00';
        } elseif (preg_match($regexpMysqlDate, $dateTime, $matches)) {
            return self::zeroFill($matches[1], 4) . '-' . self::zeroFill($matches[2]) . '-' . self::zeroFill($matches[3]) . ' 00:00:00';
        } else {
            return '';
        }
    }

    /*
    * A date as MySQL expects it, also with an unknown month or day (1950-00-00), or '' for an input
    * without a year, so that no zero date reaches the database
    */
    public static function assureMysqlDate(mixed $date): string
    {
        $result = self::parseMysqlDate($date);
        return str_starts_with($result, '0000') ? '' : $result;
    }

    private static function parseMysqlDate(mixed $date): string
    {
        $date = trim(LibValue::string($date));
        $matches = [];

        if (preg_match('/^([0-9]{1,2})[.\/-]([0-9]{1,2})[.\/-]([0-9]{4})$/', $date, $matches)) {
            [$year, $month, $day] = [(int) $matches[3], (int) $matches[2], (int) $matches[1]];
        } elseif (preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/', $date, $matches)) {
            [$year, $month, $day] = [(int) $matches[1], (int) $matches[2], (int) $matches[3]];
        } elseif (preg_match('/^[0-9]{4}$/', $date)) {
            [$year, $month, $day] = [(int) $date, 0, 0];
        } else {
            return '';
        }

        // Partial dates keep a known year or a known year and month, as older records do
        $isPartial = $day == 0 && $month <= 12;

        if (!$isPartial && !checkdate($month, $day, $year)) {
            return '';
        }

        return self::zeroFill($year, 4) . '-' . self::zeroFill($month) . '-' . self::zeroFill($day);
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
