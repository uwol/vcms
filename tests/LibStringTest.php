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
use vcms\LibString;

final class LibStringTest extends TestCase
{
    public function testProtectXssEscapesHtmlAndQuotes(): void
    {
        self::assertSame('&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt; &amp; &#039;', LibString::protectXSS('<script>alert("x")</script> & \''));
        self::assertSame('', LibString::protectXSS(['<b>']));
        self::assertSame('42', LibString::protectXSS(42));
    }

    public function testProtectConfigXssDecodesLegacyEntitiesOnce(): void
    {
        // Older configuration files hold entities, which must not be escaped twice
        self::assertSame('Universität &amp; Co.', LibString::protectConfigXSS('Universit&auml;t &amp; Co.'));
        self::assertSame('&lt;b&gt;Haus&lt;/b&gt; &quot;Alt&quot;', LibString::protectConfigXSS('<b>Haus</b> "Alt"'));
        self::assertSame('', LibString::protectConfigXSS(null));
    }

    public function testProtectXssReplacesInvalidUtf8(): void
    {
        // A byte sequence cut in the middle of a character, as substr() produced in the event dropdown
        self::assertSame('Gro' . "\u{FFFD}", LibString::protectXSS(substr('Groß', 0, 4)));
    }

    public function testXmlentities(): void
    {
        self::assertSame('a&amp;&lt;b&gt;&quot;c&quot;', LibString::xmlentities('a&<b>"c"'));
    }

    /** @return array<string, array{mixed, bool}> */
    public static function digitsProvider(): array
    {
        return [
            'digits' => ['123', true],
            'zero' => ['0', true],
            'int' => [5, true],
            'negative int' => [-5, false],
            'negative string' => ['-5', false],
            'exponent' => ['1e3', false],
            'decimal' => ['1.5', false],
            'trailing newline' => ["12\n", false],
            'empty' => ['', false],
            'null' => [null, false],
            'array' => [['1'], false],
        ];
    }

    #[DataProvider('digitsProvider')]
    public function testIsDigits(mixed $value, bool $expected): void
    {
        self::assertSame($expected, LibString::isDigits($value));
    }

    /** @return array<string, array{mixed, bool}> */
    public static function emailProvider(): array
    {
        return [
            'plain' => ['max.mustermann@example.org', true],
            'subdomain' => ['max@mail.example.co.uk', true],
            'hyphen and underscore' => ['max_m-1@example-verein.de', true],
            'plus addressing' => ['max+vcms@gmail.com', true],
            'long top-level domain' => ['info@verein.museum', true],
            'missing at' => ['max.example.org', false],
            'missing top-level domain' => ['max@example', false],
            'two at signs' => ['max@@example.org', false],
            'space' => ['max @example.org', false],
            'trailing newline' => ["max@example.org\n", false],
            'header injection' => ["max@example.org\nBcc: x@example.org", false],
            'empty' => ['', false],
            'array' => [['max@example.org'], false],
        ];
    }

    #[DataProvider('emailProvider')]
    public function testIsValidEmail(mixed $email, bool $expected): void
    {
        self::assertSame($expected, LibString::isValidEmail($email));
    }

    /** @return array<string, array{mixed, string}> */
    public static function httpSchemeProvider(): array
    {
        return [
            'without scheme' => ['www.example.org', 'https://www.example.org'],
            'https' => ['https://example.org', 'https://example.org'],
            'http' => ['http://example.org', 'http://example.org'],
            'whitespace' => ['  example.org  ', 'https://example.org'],
            'empty' => ['', ''],
            'null' => [null, ''],
            // A javascript: URL cannot become a link to a script
            'javascript' => ['javascript:alert(1)', 'https://javascript:alert(1)'],
        ];
    }

    #[DataProvider('httpSchemeProvider')]
    public function testAssureHttpScheme(mixed $url, string $expected): void
    {
        self::assertSame($expected, LibString::assureHttpScheme($url));
    }

    /** @return array<string, array{mixed, bool}> */
    public static function urlProvider(): array
    {
        return [
            'http' => ['http://www.example.org/path?query', true],
            'https' => ['https://www.example.org', true],
            'long top-level domain' => ['https://verein.museum/', true],
            'without scheme' => ['example.org', false],
            'javascript' => ['javascript:alert(1)', false],
            'ftp' => ['ftp://example.org', false],
            'trailing newline' => ["https://example.org\n", false],
            'array' => [['https://example.org'], false],
        ];
    }

    #[DataProvider('urlProvider')]
    public function testIsValidUrl(mixed $url, bool $expected): void
    {
        self::assertSame($expected, LibString::isValidURL($url));
    }

    /** @return array<string, array{int|float, string}> */
    public static function widthProvider(): array
    {
        return [
            'zero' => [0, 'w-[0%]'],
            'full' => [100, 'w-[100%]'],
            'rounded down' => [44, 'w-[45%]'],
            'rounded up' => [47.5, 'w-[50%]'],
            'below zero' => [-10, 'w-[0%]'],
            'above full' => [150, 'w-[100%]'],
        ];
    }

    #[DataProvider('widthProvider')]
    public function testGetWidthClass(int|float $percent, string $expected): void
    {
        self::assertSame($expected, LibString::getWidthClass($percent));
    }

    public function testWidthClassesAreInTheStylesheet(): void
    {
        // Tailwind emits only classes that occur literally, so every step has to be in vcms.css
        $css = (string) file_get_contents(__DIR__ . '/../vendor/vcms/styles/vcms.css');

        for ($percent = 0; $percent <= 100; $percent += 5) {
            self::assertStringContainsString('.w-\\[' . $percent . '\\%\\]', $css);
        }
    }

    public function testRandomAlphaNumericString(): void
    {
        $string = LibString::randomAlphaNumericString(32);

        self::assertSame(32, strlen($string));
        self::assertMatchesRegularExpression('/^[a-zA-Z0-9]+$/', $string);
        self::assertSame('aaaa', LibString::randomAlphaNumericString(4, 'a'));
    }

    public function testNormalizeStreet(): void
    {
        // The forms of the same street compare equal, as the circular finds the members on the house
        self::assertSame('Hauptstr', LibString::normalizeStreet('Hauptstraße 5'));
        self::assertSame('Hauptstr', LibString::normalizeStreet('Hauptstr. 5'));
        self::assertSame('Am Markt', LibString::normalizeStreet('Am Markt 12'));
    }

    public function testGetShareButtonEscapes(): void
    {
        $button = LibString::getShareButton('https://example.org/?a=1&b=2', 'K.St.V. "Test" <x>');

        self::assertStringContainsString('data-share-url="https://example.org/?a=1&amp;b=2"', $button);
        self::assertStringContainsString('data-share-title="K.St.V. &quot;Test&quot; &lt;x&gt;"', $button);
        self::assertStringNotContainsString('style=', $button);
    }
}
