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
use Exception;

/*
* WebMCP tools of the modules. A tool is an include whose iid starts with webmcp_. The engine
* script webmcp.js requests it with the parameter definition to register the tool in the browser
* and without it to run the tool with the arguments of the agent as GET parameters.
*/
class LibWebMcp
{
    public const IID_PREFIX = 'webmcp_';

    /**
     * The iids of the tools the current visitor may use
     *
     * @return list<string>
     */
    public static function getIncludeIds(): array
    {
        $ids = [];

        foreach (LibModuleHandler::getIncludes() as $iid => $include) {
            $iid = (string) $iid;

            if (str_starts_with($iid, self::IID_PREFIX) && LibSecurityManager::hasAccess($include)) {
                $ids[] = $iid;
            }
        }

        sort($ids);
        return $ids;
    }

    public static function isDefinitionRequest(): bool
    {
        return isset($_GET['definition']);
    }

    /**
     * Prints the definition of a tool. The schema follows JSON Schema, a tool without
     * parameters passes an empty array.
     *
     * @param array<string, array<string, mixed>> $properties
     * @param list<string> $required
     */
    public static function printDefinition(string $name, string $title, string $description, array $properties = [], array $required = []): void
    {
        $schema = ['type' => 'object', 'properties' => (object) $properties, 'additionalProperties' => false];

        if (count($required) > 0) {
            $schema['required'] = $required;
        }

        self::printJson([
            'name' => $name,
            'title' => $title,
            'description' => $description,
            'inputSchema' => $schema,
            'annotations' => ['readOnlyHint' => true],
        ]);
    }

    /** @param array<string, mixed> $result */
    public static function printResult(array $result): void
    {
        self::printJson($result);
    }

    /**
     * Prints an error the agent can correct, e.g. an invalid parameter, together with the
     * information it needs for the next attempt
     *
     * @param array<string, mixed> $details
     */
    public static function printError(string $message, array $details = []): void
    {
        self::printJson(['error' => $message] + $details);
    }

    /** @param array<string, mixed> $data */
    private static function printJson(array $data): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
    }

    /*
    * ISO 8601 in the timezone of the installation, e.g. 2026-12-04T20:00:00+01:00, or the date
    * alone for an all-day event, '' for no date
    */
    public static function formatDateTime(?string $dateTime): string
    {
        $dateTime = (string) $dateTime;

        if ($dateTime == '' || str_starts_with($dateTime, '0000-00-00')) {
            return '';
        }

        if (self::isAllDay($dateTime)) {
            return substr($dateTime, 0, 10);
        }

        try {
            return (new DateTime($dateTime))->format('c');
        } catch (Exception) {
            return '';
        }
    }

    /*
    * The display name of a semester, e.g. WS 2026/27, with a normal space instead of the
    * non-breaking space of the HTML output
    */
    public static function getSemesterName(?string $semester): string
    {
        return str_replace("\xc2\xa0", ' ', LibTime::getSemesterString($semester));
    }

    public static function isAllDay(?string $dateTime): bool
    {
        return substr((string) $dateTime, 11, 8) == '00:00:00' || strlen((string) $dateTime) == 10;
    }

    /*
    * The text of an HTML fragment with the paragraphs as line breaks
    */
    public static function htmlToText(?string $html): string
    {
        $html = (string) $html;
        $html = preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', '', $html) ?? '';
        $html = preg_replace('#<br\s*/?>|</(p|div|h[1-6]|li|tr|section|article|address)>#i', "\n", $html) ?? '';
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t\x{00A0}]+/u', ' ', $text) ?? '';
        $text = preg_replace('/ *\n[ \n]*/', "\n", $text) ?? '';
        return trim($text);
    }
}
