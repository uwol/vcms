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


if (isset($_REQUEST['iid'])) {
    LibRequest::setIid($_REQUEST['iid']);
    LibRequest::setInclude(LibModuleHandler::getInclude(LibRequest::getIid()));
    LibRequest::setModule(LibModuleHandler::getModuleByIncludeid(LibRequest::getIid()));

    if (is_object(LibRequest::getInclude()) && LibSecurityManager::hasAccess(LibRequest::getInclude())) {
        if (is_file(LibRequest::getInclude()->getPath())) {
            require_once(LibRequest::getInclude()->getPath());
        }
    }
}
