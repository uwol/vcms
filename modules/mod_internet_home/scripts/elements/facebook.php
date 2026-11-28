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

if (!defined('VCMS')) {
    exit();
}


$facebookUrl = (string) LibGenericStorage::loadValueInCurrentModule('facebook_url');
$showFacebookPlugin = LibGenericStorage::loadValueInCurrentModule('show_facebook_plugin');
$fbPagePluginEnabled = $showFacebookPlugin && $facebookUrl != '';

if ($fbPagePluginEnabled) {
    echo '<section class="facebook-box">';
    echo '<div class="ui-container">';
    echo '<div class="grid grid-cols-12 gap-x-6">';

    echo '<div style="max-width:500px" class="col-span-12 w-full mx-auto">';
    echo '<iframe src="https://www.facebook.com/plugins/page.php?href=' .rawurlencode($facebookUrl). '&tabs&width=340&height=154&small_header=true&adapt_container_width=true&hide_cover=true&show_facepile=true&appId" width="100%" height="154" class="facebookPagePlugin" style="border:none;overflow:hidden" scrolling="no" frameborder="0" allowTransparency="true"></iframe>';
    echo '</div>';

    echo '</div>';
    echo '</div>';
    echo '</section>';
}
