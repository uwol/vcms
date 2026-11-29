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
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibMessages;
use vcms\LibModuleHandler;
use vcms\LibRepositoryClient;
use vcms\LibString;
use vcms\LibValue;

if (!defined('VCMS') || !LibAuth::isLoggedin()) {
    exit();
}


echo '<h1>Module</h1>';


if (isset($_POST['action'])) {
    if ($_POST['action'] == 'updateEngine') {
        LibRepositoryClient::updateEngine();
    }

    if (isset($_POST['module']) && $_POST['module'] != '' && $_POST['module'] != 'engine') {
        $module = $_POST['module'];

        if ($_POST['action'] == 'installModule' && $module != '') {
            LibRepositoryClient::installModule(LibValue::text($module));
        } elseif ($_POST['action'] == 'uninstallModule' && $module != '') {
            LibRepositoryClient::uninstallModule(LibValue::text($module));
        }
    }

    echo LibMessages::getErrorBoxText();
    echo LibMessages::getNotificationBoxText();

    echo '<p><a href="index.php?pid=modules" class="ui-btn ui-btn-outline-secondary" role="button">Module zeigen</a></p>';
} else {
    echo '<p>Das VCMS besteht aus einer Engine und mehreren Modulen, die auf dieser Seite aktualisiert werden können. Die folgende Liste zeigt die im System installierten sowie die im Repository verfügbaren Versionen.</p>';
    echo '<p>Auto-Update: <a href="index.php?pid=configuration">';

    if (LibGenericStorage::loadValue('base_core', 'auto_update')) {
        echo 'aktiviert';
    } else {
        echo 'deaktiviert';
    }

    echo '</a></p>';

    echo '<div class="ui-card">';
    echo '<div class="ui-card-body">';

    echo '<table class="ui-table ui-table-sm ui-table-striped ui-table-hover">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>Modulname</th><th>Status</th>';
    echo '<th>Version<br />(installiert)</th>';
    echo '<th>Version<br />(Repository)</th>';
    echo '<th class="tool-column"></th>';
    echo '<th class="tool-column"></th>';
    echo '<th class="tool-column"></th>';
    echo '</tr>';
    echo '</thead>';

    $gitHubRepoUrl = 'https://github.com/uwol/vcms/tree/master';
    $modules = LibRepositoryClient::getModuleVersions();

    $actualEngineVersion = (float) LibGlobal::VERSION;
    $newEngineVersion = (float) LibValue::number($modules['engine'] ?? 0);

    $engineIsOld = false;

    if ($newEngineVersion > $actualEngineVersion) {
        $engineIsOld = true;
    }

    foreach ($modules as $key => $value) {
        echo '<tr>';

        //module id
        echo '<td>';

        if ($value) {
            if ($key != 'engine') {
                $url = $gitHubRepoUrl. '/modules/' .$key;
            } else {
                $url = $gitHubRepoUrl;
            }

            echo '<a href="' .LibString::protectXSS($url). '">';
        }

        echo LibString::protectXSS((string) $key);

        if ($value) {
            echo '</a>';
        }

        echo '</td>';

        //status
        echo '<td>';

        if ($key != 'engine') {
            if (LibModuleHandler::moduleIsAvailable($key)) {
                echo 'installiert';
            } else {
                echo 'nicht installiert';
            }
        } else {
            echo 'installiert';
        }

        echo '</td>';

        //version of installed module
        echo '<td>';

        if ($key != 'engine') {
            if (LibModuleHandler::moduleIsAvailable($key)) {
                $module = LibModuleHandler::getModuleByModuleid($key);
                echo LibString::protectXSS((string) $module?->getVersion());
            }
        } else {
            echo LibGlobal::VERSION;
        }

        echo '</td>';

        //version of module in repo
        echo '<td>';

        if ($value != '') {
            echo LibString::protectXSS(LibValue::string($value));
        } else {
            echo 'nicht im Repository';
        }

        echo '</td>';

        // install action
        echo '<td class="tool-column">';

        if ($key != 'engine') {
            if (!$engineIsOld && !LibModuleHandler::moduleIsAvailable($key)) {
                echo '<form method="post" action="index.php?pid=modules" class="inline" onsubmit="return confirm(\'Willst Du das Modul wirklich installieren?\')">';
                echo '<input type="hidden" name="action" value="installModule" />';
                echo '<input type="hidden" name="module" value="' .LibString::protectXSS((string) $key). '" />';
                echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-plus-circle" aria-hidden="true"></i></button>';
                echo '</form>';
            }
        }

        echo '</td>';

        // update action
        echo '<td class="tool-column">';

        if ($engineIsOld && $key == 'engine') {
            echo '<form method="post" action="index.php?pid=modules" class="inline" onsubmit="return confirm(\'Willst Du die Engine wirklich aktualisieren?\')">';
            echo '<input type="hidden" name="action" value="updateEngine" />';
            echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-cloud-download" aria-hidden="true"></i></button>';
            echo '</form>';
        } else {
            if (LibModuleHandler::moduleIsAvailable($key)) {
                $module = LibModuleHandler::getModuleByModuleid($key);
                $actualVersion = (float) $module?->getVersion();
                $newVersion = (float) LibValue::number($value);

                if (!$engineIsOld && $newVersion > $actualVersion) {
                    echo '<form method="post" action="index.php?pid=modules" class="inline" onsubmit="return confirm(\'Willst Du das Modul wirklich aktualisieren?\')">';
                    echo '<input type="hidden" name="action" value="installModule" />';
                    echo '<input type="hidden" name="module" value="' .LibString::protectXSS((string) $key). '" />';
                    echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-cloud-download" aria-hidden="true"></i></button>';
                    echo '</form>';
                }
            }
        }

        echo '</td>';


        // delete action
        echo '<td class="tool-column">';

        if ($key != 'engine') {
            if (!$engineIsOld && LibModuleHandler::moduleIsAvailable($key)) {
                $module = LibModuleHandler::getModuleByModuleid($key);
                $actualVersion = (float) $module?->getVersion();
                $newVersion = (float) LibValue::number($value);

                echo '<form method="post" action="index.php?pid=modules" class="inline" onsubmit="return confirm(\'Willst Du das Modul wirklich deinstallieren?\')">';
                echo '<input type="hidden" name="action" value="uninstallModule" />';
                echo '<input type="hidden" name="module" value="' .LibString::protectXSS((string) $key). '" />';
                echo '<button type="submit" class="p-0 border-0 bg-transparent align-baseline text-dark cursor-pointer"><i class="fa fa-trash" aria-hidden="true"></i></button>';
                echo '</form>';
            }
        }

        echo '</td>';
        echo '</tr>';
    }

    echo '</table>';
    echo '</div>';
    echo '</div>';

    LibRepositoryClient::resetTempDirectory();
    LibCronjobs::executeJobs();
}
