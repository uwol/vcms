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

use vcms\LibGenericStorage;
use vcms\LibIcon;
use vcms\LibString;

if (!defined('VCMS')) {
    exit();
}

/*
* A plain link to the Facebook page instead of the page plugin, which loaded an iframe of Facebook
* on every visit and thereby transferred data to Meta without consent
*/
$url = LibString::assureHttpScheme(LibGenericStorage::loadValueInCurrentModule('facebook_url'));
$showFacebookPlugin = LibGenericStorage::loadValueInCurrentModule('show_facebook_plugin');

if ($showFacebookPlugin && $url != '') {
    echo '<section class="facebook-box">';
    echo '<div class="ui-container">';
    echo '<p class="text-center"><a href="' . LibString::protectXSS((string) $url) . '" class="inline-flex items-center gap-2 text-white" rel="noopener">' . LibIcon::get('facebook', 'size-6') . ' Besuche uns auf Facebook</a></p>';
    echo '</div>';
    echo '</section>';
}
