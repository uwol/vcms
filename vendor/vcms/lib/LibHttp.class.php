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
    * Returns the body of a GET request, or null if the connection failed or the server did not
    * answer with 200, so that an error page is never taken for the requested content. The reason
    * goes to the PHP error log.
    */
    public static function get(string $url): ?string
    {
        try {
            $response = \Httpful\Request::get($url)
                ->addHeader('Referer', LibGlobal::getSiteUrl())
                ->withoutAutoParsing()
                ->send();
        } catch (\Exception $e) {
            error_log('VCMS: The request to ' . $url . ' failed: ' . $e->getMessage());
            return null;
        }

        $code = LibValue::int($response->code);

        if ($code != 200) {
            error_log('VCMS: The request to ' . $url . ' was answered with status ' . $code . '.');
            return null;
        }

        return LibValue::string($response->raw_body);
    }

    /*
    * Saves the body of a GET request to a file and returns whether that succeeded. A failed
    * request writes no file.
    */
    public static function download(string $url, string $file): bool
    {
        $body = self::get($url);

        if ($body === null) {
            return false;
        }

        return file_put_contents($file, $body) !== false;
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
