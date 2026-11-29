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

/*
* register autoloaders
*/
require_once(__DIR__ . '/autoload.php');
require_once(__DIR__ . '/../phpmailer/autoload.php');
require_once(__DIR__ . '/../phpass/autoload.php');
require_once(__DIR__ . '/../pear/autoload.php');
require_once(__DIR__ . '/../httpful/bootstrap.php');


/*
* append parameter PHPSESSID to the URL by &amp; instead of & for XHTML compatibility
*/
ini_set('arg_separator.output', '&amp;');


/*
* set up session
*/
session_set_cookie_params([
    'samesite' => 'Strict',
    'httponly' => true,
    'secure' => true
]);

if (isset($_COOKIE[session_name()])) {
    session_start();
}

if ((isset($_POST['logout']) && $_POST['logout'] == 1) ||
        (isset($_SESSION) && isset($_SESSION['session_timeout_timestamp']) &&
        ($_SESSION['session_timeout_timestamp'] == '' || $_SESSION['session_timeout_timestamp'] < time()))) {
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


/*
* init modules
*/
LibModuleHandler::initModules();


/*
* set timezone
*/
if (isset(LibSystemConfig::get()->timezone) && LibSystemConfig::get()->timezone != '') {
    date_default_timezone_set(LibSystemConfig::get()->timezone);
} else {
    date_default_timezone_set('Europe/Berlin');
}


/*
* set the current semester
*/
if (isset($_REQUEST['semester']) && LibTime::isValidSemesterString($_REQUEST['semester'])) {
    LibRequest::setSemester($_REQUEST['semester']);
} else {
    LibRequest::setSemester(LibTime::getSemesterName());
}


/*
* restore authentication context
*/
if (isset($_SESSION) && isset($_SESSION['authPersonId'])) {
    if (!LibAuth::restore($_SESSION['authPersonId'])) {
        unset($_SESSION['authPersonId']);
    }
}
