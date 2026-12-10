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

class LibString
{
    public static function xmlentities(mixed $string): string
    {
        $string = LibValue::string($string);

        return str_replace(['&', '"', "'", '<', '>'], ['&amp;' , '&quot;', '&apos;' , '&lt;' , '&gt;'], $string);
    }

    public static function protectXSS(mixed $value): string
    {
        return htmlspecialchars(LibValue::string($value), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /*
    * Escapes a value of LibConfig. The values are plain text; older configuration files may still
    * hold HTML entities, which are decoded first so that they are not escaped twice.
    */
    public static function protectConfigXSS(mixed $value): string
    {
        return self::protectXSS(html_entity_decode(LibValue::string($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function randomAlphaNumericString(int|string|null $len, string $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'): string
    {
        $string = '';

        for ($i = 0; $i < $len; $i++) {
            $pos = random_int(0, strlen($chars) - 1);
            $string .= $chars[$pos];
        }

        return $string;
    }

    /**
     * True for a non-negative integer and for a string of digits only, as ids from requests and
     * picture numbers are. Unlike preg_match('/^[0-9]+$/') it rejects a trailing newline.
     *
     * @phpstan-assert-if-true int<0, max>|numeric-string $value
     */
    public static function isDigits(mixed $value): bool
    {
        if (is_int($value)) {
            return $value >= 0;
        }

        return is_string($value) && preg_match('/^[0-9]+$/D', $value) === 1;
    }

    /*
    * An e-mail address with a local part of letters, digits and . _ - + (plus addressing such as
    * max+vcms@gmail.com) and a domain with a top-level domain of letters. The D modifier makes $
    * reject a trailing newline, which would otherwise pass into the headers of a mail.
    */
    public static function isValidEmail(mixed $email): bool
    {
        $email = LibValue::string($email);

        return preg_match('/^[a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\.[A-Za-z]{2,}$/D', $email) === 1;
    }

    /**
     * Ensures that a stored URL has an http(s) scheme. This way a database value
     * cannot become a javascript: link that escaping would not catch.
     */
    public static function assureHttpScheme(mixed $url): string
    {
        $url = trim(LibValue::string($url));

        if ($url == '') {
            return '';
        }

        if (substr($url, 0, 7) != 'http://' && substr($url, 0, 8) != 'https://') {
            $url = 'https://' . $url;
        }

        return $url;
    }

    /**
     * Appends the engine version to a local asset URL, so that the browser
     * invalidates its cache whenever the engine is updated.
     */
    public static function addCacheVersion(string $src): string
    {
        return $src . '?v=' . LibGlobal::VERSION;
    }

    /*
    * An http or https URL with a host name and a top-level domain of letters, optionally followed by
    * a path; the D modifier makes $ reject a trailing newline
    */
    public static function isValidURL(mixed $string): bool
    {
        $string = LibValue::string($string);

        return preg_match('/^https?:\/\/([0-9a-zA-Z-]+\.)+[a-zA-Z]{2,}(\/.*)?$/D', $string) === 1;
    }

    public static function getLastInsertId(int|string|null $lastInsertId, int|string|null $id): string
    {
        if ($lastInsertId == $id) {
            return ' last-insert-id ';
        }

        return '';
    }

    public static function normalizeStreet(mixed $street): string
    {
        $street = LibValue::string($street);

        $street = str_replace('str.', 'str', $street);
        $street = str_replace('straße', 'str', $street);
        $street = str_replace('Straße', 'str', $street);
        $street = preg_replace('/[^a-zA-ZäöüÄÖÜß\s]/i', '', $street) ?? '';
        $street = trim($street);
        return $street;
    }

    /*
    * The markup of a share button for a URL; hidden until screen.js has found the Web Share API or
    * the clipboard, so that browsers without either show no dead button
    */
    public static function getShareButton(string $url, string $title): string
    {
        return '<button type="button" class="hidden p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer" data-share-url="' . self::protectXSS($url) . '" data-share-title="' . self::protectXSS($title) . '" title="Teilen" aria-label="Teilen">'
            . LibIcon::get('share-2', 'size-[1.25em] hvr-pop') . '</button>';
    }

    /*
    * A width class for a bar of the given percentage, rounded to steps of 5 percent. The Content
    * Security Policy admits no style attributes, and Tailwind emits only classes that occur
    * literally, hence the complete list.
    */
    public static function getWidthClass(int|float $percent): string
    {
        $classes = ['w-[0%]', 'w-[5%]', 'w-[10%]', 'w-[15%]', 'w-[20%]', 'w-[25%]', 'w-[30%]', 'w-[35%]', 'w-[40%]', 'w-[45%]', 'w-[50%]', 'w-[55%]', 'w-[60%]', 'w-[65%]', 'w-[70%]', 'w-[75%]', 'w-[80%]', 'w-[85%]', 'w-[90%]', 'w-[95%]', 'w-[100%]'];
        $index = (int) round(max(0, min(100, $percent)) / 5);

        return $classes[$index];
    }
}
