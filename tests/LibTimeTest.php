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

namespace vcms\tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use vcms\LibSystemConfig;
use vcms\LibTime;

/*
* Semesters with the default configuration of custom/systemconfig.php (summer semester April to
* September, winter semester October to March) and with a configuration that switches to terms,
* plus the conversions of dates between forms, MySQL and HTML
*/
final class LibTimeTest extends TestCase
{
    private ?\LibConfig $originalConfig = null;

    protected function setUp(): void
    {
        $this->originalConfig = LibSystemConfig::get();
    }

    protected function tearDown(): void
    {
        self::setConfig($this->originalConfig);
    }

    private static function setConfig(?\LibConfig $config): void
    {
        $property = new \ReflectionProperty(LibSystemConfig::class, 'config');
        $property->setValue(null, $config);
    }

    /** @return array<string, array{string, string}> */
    public static function semesterAtDateProvider(): array
    {
        return [
            'winter, first year' => ['2026-11-29', 'WS20262027'],
            'winter, second year' => ['2027-01-10', 'WS20262027'],
            'winter, last day' => ['2026-03-31', 'WS20252026'],
            'summer, first day' => ['2026-04-01', 'SS2026'],
            'summer, last day' => ['2026-09-30', 'SS2026'],
            'winter, first day' => ['2026-10-01', 'WS20262027'],
            'winter, last day with time' => ['2026-03-31 19:00:00', 'WS20252026'],
            'summer, last day with time' => ['2026-09-30 23:59:59', 'SS2026'],
            'summer, first day with time' => ['2026-04-01 00:00:00', 'SS2026'],
        ];
    }

    #[DataProvider('semesterAtDateProvider')]
    public function testSemesterNameAtDate(string $date, string $expected): void
    {
        self::assertSame($expected, LibTime::getSemesterNameAtDate($date));
    }

    /** @return array<string, array{mixed, bool}> */
    public static function semesterStringProvider(): array
    {
        return [
            'summer' => ['SS2026', true],
            'winter' => ['WS20262027', true],
            'winter with one year' => ['WS2026', false],
            'unknown prefix' => ['XX2026', false],
            'lower case' => ['ss2026', false],
            'empty' => ['', false],
            'array' => [['SS2026'], false],
            'null' => [null, false],
        ];
    }

    #[DataProvider('semesterStringProvider')]
    public function testIsValidSemesterString(mixed $semester, bool $expected): void
    {
        self::assertSame($expected, LibTime::isValidSemesterString($semester));
    }

    public function testFollowingAndPreviousSemester(): void
    {
        self::assertSame('WS20262027', LibTime::getFollowingSemesterNameOfSemester('SS2026'));
        self::assertSame('SS2027', LibTime::getFollowingSemesterNameOfSemester('WS20262027'));
        self::assertSame('WS20252026', LibTime::getPreviousSemesterNameOfSemester('SS2026'));
        self::assertSame('SS2026', LibTime::getPreviousSemesterNameOfSemester('WS20262027'));
    }

    public function testPeriod(): void
    {
        self::assertSame(['2026-04-01', '2026-09-30'], LibTime::getPeriod('SS2026'));
        self::assertSame(['2026-10-01', '2027-03-31'], LibTime::getPeriod('WS20262027'));
    }

    public function testSemesterString(): void
    {
        self::assertSame("SS\u{00A0}2026", LibTime::getSemesterString('SS2026'));
        self::assertSame("WS\u{00A0}2026/27", LibTime::getSemesterString('WS20262027'));
        self::assertSame('WS2026', LibTime::getShortSemester('WS20262027'));
    }

    public function testConfiguredTermsReplaceSemesters(): void
    {
        self::setConfig(new class extends \LibConfig {
            /** @var array<int, array<int, string>> */
            public $semestersConfig = [
                0 => ['WS', 'WS', 'WS', 'SS', 'SS', 'SS', 'SS', 'SS', 'SS', 'WS', 'WS', 'WS'],
                2008 => ['FT', 'FT', 'FT', 'FT', 'FT', 'FT', 'ST', 'ST', 'ST', 'ST', 'ST', 'ST'],
            ];
        });

        self::assertSame('SS2007', LibTime::getSemesterNameAtDate('2007-05-01'));
        // The winter semester is cut off by the first term of 2008
        self::assertSame('WS2007', LibTime::getSemesterNameAtDate('2007-11-01'));
        self::assertSame('FT2008', LibTime::getSemesterNameAtDate('2008-01-15'));
        self::assertSame('ST2008', LibTime::getSemesterNameAtDate('2008-07-01'));
        self::assertSame('FT2009', LibTime::getSemesterNameAtDate('2009-03-01'));
    }

    public function testInvalidConfigurationFallsBackToSemesters(): void
    {
        self::setConfig(new class extends \LibConfig {
            /** @var array<int, array<int, string>> */
            public $semestersConfig = [2008 => ['FT', 'FT']];
        });

        self::assertSame([0 => ['WS', 'WS', 'WS', 'SS', 'SS', 'SS', 'SS', 'SS', 'SS', 'WS', 'WS', 'WS']], LibTime::getSemestersConfig());
    }

    /** @return array<string, array{mixed, string}> */
    public static function mysqlDateProvider(): array
    {
        return [
            'German' => ['1.2.1950', '1950-02-01'],
            'German with leading zeros' => ['01.02.1950', '1950-02-01'],
            'MySQL' => ['1950-02-01', '1950-02-01'],
            'year only' => ['1950', '1950-00-00'],
            'year and month' => ['1950-02-00', '1950-02-00'],
            'MySQL year only' => ['1950-00-00', '1950-00-00'],
            'German with slashes' => ['1/2/1950', '1950-02-01'],
            'surrounding spaces' => [' 01.02.1950 ', '1950-02-01'],
            'leap day' => ['29.02.2024', '2024-02-29'],
            'no leap day' => ['29.02.2025', ''],
            'day out of month' => ['31.02.2025', ''],
            'month out of year' => ['2025-13-01', ''],
            'day out of range' => ['2025-01-45', ''],
            'day without month' => ['1950-00-05', ''],
            'year with text' => ['ca. 1950', ''],
            'date with text' => ['am 01.02.1950', ''],
            'year with five digits' => ['19500', ''],
            'zero date' => ['00.00.0000', ''],
            'year zero' => ['0000', ''],
            'text' => ['gestern', ''],
            'empty' => ['', ''],
            'array' => [['1950'], ''],
        ];
    }

    #[DataProvider('mysqlDateProvider')]
    public function testAssureMysqlDate(mixed $date, string $expected): void
    {
        self::assertSame($expected, LibTime::assureMysqlDate($date));
    }

    /** @return array<string, array{mixed, string}> */
    public static function mysqlDateTimeProvider(): array
    {
        return [
            'German with seconds' => ['29.11.2026 20:15:30', '2026-11-29 20:15:30'],
            'German without seconds' => ['29.11.2026 20:15', '2026-11-29 20:15:00'],
            'German date' => ['29.11.2026', '2026-11-29 00:00:00'],
            'HTML datetime-local' => ['2026-11-29T20:15', '2026-11-29 20:15:00'],
            'MySQL' => ['2026-11-29 20:15:30', '2026-11-29 20:15:30'],
            'MySQL date' => ['2026-11-29', '2026-11-29 00:00:00'],
            'zero date' => ['0000-00-00 00:00:00', ''],
            'text' => ['morgen', ''],
            'array' => [['2026-11-29'], ''],
        ];
    }

    #[DataProvider('mysqlDateTimeProvider')]
    public function testAssureMysqlDateTime(mixed $dateTime, string $expected): void
    {
        self::assertSame($expected, LibTime::assureMysqlDateTime($dateTime));
    }

    public function testFormatting(): void
    {
        self::assertSame('29.11.2026', LibTime::formatDateString('2026-11-29 20:15:00'));
        self::assertSame(' 20h s.t.', LibTime::formatTimeString('2026-11-29 20:00:00'));
        self::assertSame(' 20h c.t.', LibTime::formatTimeString('2026-11-29 20:15:00'));
        self::assertSame(' 19:30h', LibTime::formatTimeString('2026-11-29 19:30:00'));
        self::assertSame('', LibTime::formatTimeString('2026-11-29 00:00:00'));
        self::assertSame('2026-11-29', LibTime::formatHtmlDateString('2026-11-29 20:15:00'));
        self::assertSame('', LibTime::formatHtmlDateString('1950-00-00'));
        self::assertSame('', LibTime::formatHtmlDateString(null));
    }

    public function testUtcStringConvertsFromTheConfiguredTimezone(): void
    {
        // 20:00 in Berlin in summer is 18:00 UTC; a date without time stays a date
        self::assertSame('2026-07-01T18:00:00Z', LibTime::formatUtcString('2026-07-01 20:00:00'));
        self::assertSame('2026-12-01T19:00:00Z', LibTime::formatUtcString('2026-12-01 20:00:00'));
        self::assertSame('2026-07-01', LibTime::formatUtcString('2026-07-01 00:00:00'));
        self::assertSame('', LibTime::formatUtcString(''));
    }

    public function testCalendarHelpers(): void
    {
        self::assertSame(29, LibTime::getNumberOfDaysInMonth(2024, 2));
        self::assertSame(28, LibTime::getNumberOfDaysInMonth(2026, 2));
        self::assertSame(31, LibTime::getNumberOfDaysInMonth(2026, 12));
        self::assertSame('So.', LibTime::getWeekday('2026-11-29'));
        self::assertSame('März', LibTime::getMonth(3));
        self::assertSame('007', LibTime::zeroFill(7, 3));
    }

    public function testSignificantBirthday(): void
    {
        self::assertSame(70, LibTime::checkSignificantBirthdayYear(1956, 2026));
        self::assertSame(50, LibTime::checkSignificantBirthdayYear(1976, 2026));
        self::assertFalse(LibTime::checkSignificantBirthdayYear(1957, 2026));
    }
}
