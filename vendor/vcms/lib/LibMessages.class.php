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
* Error and notification texts of the current request, rendered at the top of the page output
*/
final class LibMessages
{
    /** @var array<mixed> */
    private static array $errors = [];
    /** @var array<mixed> */
    private static array $notifications = [];

    public static function addError(string $text): void
    {
        self::$errors[] = $text;
    }

    public static function addNotification(string $text): void
    {
        self::$notifications[] = $text;
    }

    /** @return array<mixed> */
    public static function getErrors(): array
    {
        return self::$errors;
    }

    public static function hasErrors(): bool
    {
        return count(self::$errors) > 0;
    }

    /**
    * Runs $callback and returns the errors and notifications it adds instead of showing them
    * @return array{errors: array<string>, notifications: array<string>}
    */
    public static function capture(callable $callback): array
    {
        $errors = self::$errors;
        $notifications = self::$notifications;
        self::$errors = [];
        self::$notifications = [];

        try {
            $callback();
            return ['errors' => self::$errors, 'notifications' => self::$notifications];
        } finally {
            self::$errors = $errors;
            self::$notifications = $notifications;
        }
    }

    public static function getErrorBoxText(): ?string
    {
        if (count(self::$errors) > 0) {
            $errorTexts = array_map([LibString::class, 'protectXSS'], self::$errors);

            return '<div class="ui-alert ui-alert-danger" role="alert">' . implode('<br />', $errorTexts) . '</div>';
        }

        return null;
    }

    public static function getNotificationBoxText(): ?string
    {
        if (count(self::$notifications) > 0) {
            $notificationTexts = array_map([LibString::class, 'protectXSS'], self::$notifications);

            return '<div class="ui-alert ui-alert-success" role="alert">'. implode('<br />', $notificationTexts). '</div>';
        }

        return null;
    }

    /*
    * Error box around markup that the caller has already escaped; for plain texts use
    * addError() and getErrorBoxText(), which escape every entry.
    */
    public static function getErrorBoxHtml(?string $html): string
    {
        return '<div class="ui-alert ui-alert-danger" role="alert">' . $html . '</div>';
    }
}
