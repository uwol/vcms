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

use vcms\LibCronjobs;
use vcms\LibDb;
use vcms\LibGenericStorage;
use vcms\LibRepositoryClient;

if (!defined('VCMS')) {
    exit();
}



if (LibGenericStorage::loadValue('base_core', 'auto_update')) {
    $stmt = LibDb::prepare('SELECT COUNT(*) AS number FROM sys_log_intranet WHERE aktion = 20 AND DATEDIFF(NOW(), datum) < 1');
    $stmt->execute();
    $stmt->bindColumn('number', $numberOfAutoUpdateExecutionsToday);
    $stmt->fetch();

    if ($numberOfAutoUpdateExecutionsToday == 0) {
        LibDb::query('INSERT INTO sys_log_intranet (aktion, datum) VALUES (20, NOW())');

        ignore_user_abort(true);

        $moduleStates = LibRepositoryClient::getModuleStates();
        $autoUpdated = false;

        if (isset($moduleStates['engine']) && $moduleStates['engine']) {
            LibRepositoryClient::updateEngine();
            $autoUpdated = true;
        }

        foreach ($moduleStates as $key => $value) {
            if ($key !== 'engine' && $value) {
                LibRepositoryClient::installModule($key);
                $autoUpdated = true;
            }
        }

        if ($autoUpdated) {
            LibDb::query('INSERT INTO sys_log_intranet (aktion, datum) VALUES (21, NOW())');

            LibRepositoryClient::resetTempDirectory();
            LibCronjobs::executeJobs();
        }
    }
}
