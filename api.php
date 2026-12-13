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

use vcms\LibModuleHandler;
use vcms\LibRepositoryClient;
use vcms\LibRequest;
use vcms\LibSecurityManager;

require_once('custom/systemconfig.php');
require_once('vendor/vcms/initialize.php');

LibRepositoryClient::runUpdatesAfterEngineChange();

if (!isset($_REQUEST['iid'])) {
    http_response_code(404);
    die('HTTP-Fehler 404: Ressource nicht gefunden.');
}

LibRequest::setIid($_REQUEST['iid']);
LibRequest::setInclude(LibModuleHandler::getInclude(LibRequest::getIid()));
LibRequest::setModule(LibModuleHandler::getModuleByIncludeid(LibRequest::getIid()));

$include = LibRequest::getInclude();

if (!is_object($include) || !is_file($include->getPath())) {
    http_response_code(404);
    die('HTTP-Fehler 404: Ressource nicht gefunden.');
} elseif (!LibSecurityManager::hasAccess($include)) {
    http_response_code(403);
    die('HTTP-Fehler 403: Zugriff verweigert.');
}

require_once($include->getPath());
