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
use vcms\LibCronjobs;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibRepositoryClient;
use vcms\LibRequest;
use vcms\LibSecurityManager;
use vcms\LibSystemConfig;

if (is_file('installer.php')) {
    die('Um das VCMS zu nutzen, muss nach der Installation die Datei installer.php entfernt werden.');
}

require_once('custom/systemconfig.php');
require_once('vendor/vcms/initialize.php');

LibRepositoryClient::runUpdatesAfterEngineChange();


LibCronjobs::executeDueJobs();


if (isset($_POST['intranet_login_email']) && isset($_POST['intranet_login_password'])) {
    $isLoggedIn = LibAuth::login($_POST['intranet_login_email'], $_POST['intranet_login_password']);

    if ($isLoggedIn) {
        session_start();
        session_regenerate_id(true);
        $_SESSION['authPersonId'] = LibAuth::getId();
    }
}


if (!isset($_GET['pid']) || $_GET['pid'] == '') {
    $defaultHomeExists = LibModuleHandler::pageExists(LibSystemConfig::get()->defaultHome);

    if ($defaultHomeExists) {
        LibRequest::setPid(LibSystemConfig::get()->defaultHome);
    } else {
        LibRequest::setPid('login');
    }
} else {
    LibRequest::setPid($_GET['pid']);
}


if (!LibModuleHandler::pageExists(LibRequest::getPid())) {
    http_response_code(404);
    die('HTTP-Fehler 404: Seite nicht gefunden.');
} elseif (!LibSecurityManager::hasAccess(LibModuleHandler::getPage(LibRequest::getPid()))) {
    http_response_code(403);
}


LibRequest::setPage(LibModuleHandler::getPage(LibRequest::getPid()));
LibRequest::setModule(LibModuleHandler::getModuleByPageid(LibRequest::getPid()));


require_once('vendor/vcms/layout/header.php');

if (is_object(LibRequest::getPage()) && LibSecurityManager::hasAccess(LibRequest::getPage())) {
    if (is_file(LibRequest::getPage()->getPath())) {
        require_once(LibRequest::getPage()->getPath());
    }
} else {
    echo '<h1>Zugriffsfehler</h1>';
    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();
    echo '<p>Für diese Seite ist eine <a href="index.php?pid=login">Anmeldung im Intranet</a> nötig.</p>';
}

require_once('vendor/vcms/layout/footer.php');
