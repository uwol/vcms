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
use vcms\LibValue;

/*
* LibValue converts untyped values like PHP's implicit conversion into a typed parameter, and
* turns arrays from crafted requests into null, '', 0 or [] instead of a TypeError
*/
final class LibValueTest extends TestCase
{
    /** @return array<string, array{mixed, ?string}> */
    public static function textProvider(): array
    {
        return [
            'string' => ['abc', 'abc'],
            'null' => [null, null],
            'int' => [42, '42'],
            'float' => [1.5, '1.5'],
            'true' => [true, '1'],
            'false' => [false, ''],
            'array' => [['x'], null],
            'stringable' => [new class implements \Stringable {
                public function __toString(): string
                {
                    return 'text';
                }
            }, 'text'],
            'object' => [new \stdClass(), null],
        ];
    }

    #[DataProvider('textProvider')]
    public function testText(mixed $value, ?string $expected): void
    {
        self::assertSame($expected, LibValue::text($value));
        self::assertSame($expected ?? '', LibValue::string($value));
    }

    /** @return array<string, array{mixed, int|string|null}> */
    public static function idProvider(): array
    {
        return [
            'int' => [7, 7],
            'numeric string' => ['7', '7'],
            'null' => [null, null],
            'whole float' => [7.0, 7],
            'fraction' => [7.5, '7.5'],
            'true' => [true, 1],
            'array' => [['7'], null],
        ];
    }

    #[DataProvider('idProvider')]
    public function testId(mixed $value, int|string|null $expected): void
    {
        self::assertSame($expected, LibValue::id($value));
    }

    /** @return array<string, array{mixed, int|float}> */
    public static function numberProvider(): array
    {
        return [
            'int' => [3, 3],
            'float' => [2.5, 2.5],
            'numeric string' => ['12', 12],
            'decimal string' => ['1.5', 1.5],
            'leading number' => ['1990-05-01', 1990],
            'leading decimal' => ['1.5abc', 1.5],
            'text' => ['abc', 0],
            'null' => [null, 0],
            'true' => [true, 1],
            'array' => [[1], 0],
        ];
    }

    #[DataProvider('numberProvider')]
    public function testNumber(mixed $value, int|float $expected): void
    {
        self::assertSame($expected, LibValue::number($value));
    }

    /** @return array<string, array{mixed, int}> */
    public static function intProvider(): array
    {
        return [
            'int' => [5, 5],
            'float' => [5.9, 5],
            'string' => ['12abc', 12],
            'null' => [null, 0],
            'array' => [[5], 0],
        ];
    }

    #[DataProvider('intProvider')]
    public function testInt(mixed $value, int $expected): void
    {
        self::assertSame($expected, LibValue::int($value));
    }

    public function testArray(): void
    {
        self::assertSame(['a' => 1], LibValue::array(['a' => 1]));
        self::assertSame([], LibValue::array('a'));
        self::assertSame([], LibValue::array(null));
    }
}
