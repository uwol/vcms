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

use vcms\LibAuth;
use vcms\LibModuleHandler;
use vcms\LibRequest;
use vcms\LibSystemConfig;
use vcms\LibTime;

require_once(__DIR__ . '/autoload.php');
require_once(__DIR__ . '/../phpmailer/autoload.php');
require_once(__DIR__ . '/../pear/autoload.php');
require_once(__DIR__ . '/../httpful/bootstrap.php');
require_once(__DIR__ . '/../webauthn/autoload.php');

/*
* Append the parameter PHPSESSID to URLs with &amp; instead of & for XHTML compatibility
*/
ini_set('arg_separator.output', '&amp;');

/*
* Security headers for every page and include. The Content Security Policy admits scripts, styles,
* images, fonts, frames and requests only from the site itself, no inline scripts, styles or event
* handler attributes, forms only to the site, and requires Trusted Types for the DOM sinks that
* parse HTML or load scripts. Pages in the custom directories of modules and third-party modules
* therefore load their scripts and styles from files and keep to the site's own resources.
*/
if (!headers_sent()) {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; "
        . "img-src 'self' data:; font-src 'self'; connect-src 'self'; media-src 'self'; frame-src 'self'; "
        . "worker-src 'self'; manifest-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; "
        . "frame-ancestors 'self'; require-trusted-types-for 'script'");
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');

    // Pages opened from other sites get no handle on this window, and other sites cannot embed
    // the responses of this one, e.g. member photos, as images or scripts
    header('Cross-Origin-Opener-Policy: same-origin');
    header('Cross-Origin-Resource-Policy: same-origin');

    /*
    * Browsers that reached the site over HTTPS use only HTTPS for a year. Only on HTTPS responses,
    * as browsers ignore the header otherwise, and without includeSubDomains, as other subdomains
    * of the domain, e.g. of the umbrella association, may still serve HTTP.
    */
    if (($_SERVER['HTTPS'] ?? '') !== '' && ($_SERVER['HTTPS'] ?? '') !== 'off') {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

/*
* Set up the session; it is only started for a client that already sends a session cookie
*/
session_set_cookie_params([
    'samesite' => 'Strict',
    'httponly' => true,
    'secure' => true,
]);

if (isset($_COOKIE[session_name()])) {
    session_start();
}

if ((isset($_POST['logout']) && $_POST['logout'] == 1)
        || (isset($_SESSION) && isset($_SESSION['session_timeout_timestamp'])
        && ($_SESSION['session_timeout_timestamp'] == '' || $_SESSION['session_timeout_timestamp'] < time()))) {
    $_SESSION = [];
    session_destroy();
    $sessionName = session_name();

    if ($sessionName !== false) {
        setcookie($sessionName, '', time() - 86400);
    }
}

if (isset($_COOKIE[session_name()])) {
    $_SESSION['session_timeout_timestamp'] = time() + (3 * 24 * 60 * 60);
}

/*
* Mark the engine as initialized; module scripts exit without it, see their guard clause
*/
define('VCMS', true);

LibModuleHandler::initModules();

if (isset(LibSystemConfig::get()->timezone) && LibSystemConfig::get()->timezone != '') {
    date_default_timezone_set(LibSystemConfig::get()->timezone);
} else {
    date_default_timezone_set('Europe/Berlin');
}

if (isset($_REQUEST['semester']) && LibTime::isValidSemesterString($_REQUEST['semester'])) {
    LibRequest::setSemester($_REQUEST['semester']);
} else {
    LibRequest::setSemester(LibTime::getSemesterName());
}

if (isset($_SESSION) && isset($_SESSION['authPersonId'])) {
    if (!LibAuth::restore($_SESSION['authPersonId'])) {
        unset($_SESSION['authPersonId']);
    }
}
