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
use vcms\LibGlobal;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibSystemConfig;

echo PHP_EOL;

if (LibRequest::getPage()?->isContainerEnabled() ?? true) {
    echo '      </div>' . PHP_EOL;
    echo '    </main>' . PHP_EOL;
}

$facebookUrl = LibString::assureHttpScheme(LibGenericStorage::loadValue('mod_internet_home', 'facebook_url'));
$instagramUrl = LibString::assureHttpScheme(LibGenericStorage::loadValue('mod_internet_home', 'instagram_url'));
$twitterUrl = LibString::assureHttpScheme(LibGenericStorage::loadValue('mod_internet_home', 'twitter_url'));
$wikipediaUrl = LibString::assureHttpScheme(LibGenericStorage::loadValue('mod_internet_home', 'wikipedia_url'));

echo '    <footer class="pb-12 pt-12">' . PHP_EOL;
echo '      <div class="ui-container">' . PHP_EOL;
echo '        <div class="grid grid-cols-12 gap-x-6">' . PHP_EOL;
echo '          <div class="col-span-12">' . PHP_EOL;
echo '            <div class="social-buttons text-end">' . PHP_EOL;
echo '              <small class="text-muted"><a href="index.php?pid=privacy">Datenschutz</a></small>' . PHP_EOL;

if ($facebookUrl != '') {
    echo '              <a href="' . LibString::protectXSS((string) $facebookUrl) . '" rel="nofollow"><i class="fa fa-facebook-official fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;
} else {
    echo '              <a href="http://www.facebook.com/sharer/sharer.php?u=' . rawurlencode(LibGlobal::getSiteUrl()) . '"><i class="fa fa-facebook-official fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;
}

if ($instagramUrl != '') {
    echo '              <a href="' . LibString::protectXSS((string) $instagramUrl) . '" rel="nofollow"><i class="fa fa-instagram fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;
}

if ($twitterUrl != '') {
    echo '              <a href="' . LibString::protectXSS((string) $twitterUrl) . '" rel="nofollow"><i class="fa fa-twitter-square fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;
} else {
    echo '              <a href="http://twitter.com/share?url=' . rawurlencode(LibGlobal::getSiteUrl()) . '&amp;text=' . rawurlencode(LibSystemConfig::get()->verbindungName) . '" rel="nofollow"><i class="fa fa-twitter-square fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;
}

echo '              <a href="whatsapp://send?text=' . rawurlencode(LibSystemConfig::get()->verbindungName . ' ' . LibGlobal::getSiteUrl()) . '"><i class="fa fa-whatsapp fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;

if ($wikipediaUrl != '') {
    echo '              <a href="' . LibString::protectXSS((string) $wikipediaUrl) . '" rel="nofollow"><i class="fa fa-wikipedia-w fa-lg hvr-pop" aria-hidden="true"></i></a>' . PHP_EOL;
}

if (LibGenericStorage::loadValue('base_core', 'auto_update')) {
    echo '              <img src="api.php?iid=auto_update" alt="auto-update" class="auto-update-img" />' . PHP_EOL;
}

echo '            </div>' . PHP_EOL;
echo '          </div>' . PHP_EOL;
echo '        </div>' . PHP_EOL;
echo '      </div>' . PHP_EOL;
echo '    </footer>' . PHP_EOL;
echo '  </body>' . PHP_EOL;
echo '</html>' . PHP_EOL;
