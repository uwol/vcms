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

class LibHttp
{
    /*
    * The strict Content Security Policy of HTML pages: scripts, styles, images, fonts and requests
    * only from the site itself, no inline scripts, no event handler attributes, and Trusted Types
    * for the DOM sinks that parse HTML. Inline styles stay allowed, as style attributes are part of
    * the markup of modules. Pages in custom directories and third-party modules that embed inline
    * scripts, external maps or videos break under it, so administrators switch it on.
    */
    private const STRICT_CONTENT_SECURITY_POLICY = "default-src 'self'; script-src 'self'; "
        . "style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'self'; "
        . "media-src 'self'; frame-src 'self'; worker-src 'self'; manifest-src 'self'; object-src 'none'; "
        . "base-uri 'self'; form-action 'self'; frame-ancestors 'self'; require-trusted-types-for 'script'";

    /*
    * Sends the strict Content Security Policy for an HTML page according to the setting
    * base_core/strict_csp: 0 keeps the permissive policy of initialize.php, 1 reports violations of
    * the strict policy in the console of the browser without blocking anything, 2 enforces it.
    */
    public static function sendStrictContentSecurityPolicy(): void
    {
        if (headers_sent()) {
            return;
        }

        $mode = LibValue::int(LibGenericStorage::loadValue('base_core', 'strict_csp'));

        if ($mode == 1) {
            header('Content-Security-Policy-Report-Only: ' . self::STRICT_CONTENT_SECURITY_POLICY);
        } elseif ($mode == 2) {
            // Replaces the permissive policy; insecure subresources are upgraded instead of blocked
            header('Content-Security-Policy: ' . self::STRICT_CONTENT_SECURITY_POLICY . '; upgrade-insecure-requests');
        }
    }

    public static function get(string $url, string|false|null $file = false): mixed
    {
        $response = \Httpful\Request::get($url)
            ->addHeader('Referer', LibGlobal::getSiteUrl())
            ->send();

        if (!$file) {
            return $response;
        } else {
            file_put_contents($file, $response);
        }

        return null;
    }

    /*
    * Sends a file with Last-Modified and answers a conditional request for an unchanged file with
    * 304 and no body. If-Modified-Since carries the Last-Modified value sent before, so a file
    * whose modification time is not later than it is unchanged.
    *
    * The session is closed first: PHP locks it for the whole request, so that the pictures of a
    * gallery would otherwise be sent one after another instead of in parallel. $_SESSION stays
    * readable, but changes after this call are not stored.
    */
    public static function sendFile(string $path, string $contentType, string $cacheControl): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $lastModified = filemtime($path);
        $modifiedSince = strtotime(LibValue::string($_SERVER['HTTP_IF_MODIFIED_SINCE'] ?? ''));

        header('Content-Type: ' . $contentType);
        header('Cache-Control: ' . $cacheControl);

        if ($lastModified !== false) {
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $lastModified) . ' GMT');
        }

        if ($lastModified !== false && $modifiedSince !== false && $lastModified <= $modifiedSince) {
            http_response_code(304);
            return;
        }

        $size = filesize($path);

        if ($size !== false) {
            header('Content-Length: ' . $size);
        }

        readfile($path);
    }
}
