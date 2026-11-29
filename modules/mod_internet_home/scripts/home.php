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
use vcms\LibString;
use vcms\LibTime;
use vcms\LibValue;

if (!defined('VCMS')) {
    exit();
}

if (!LibGenericStorage::attributeExistsInCurrentModule('wikipedia_url')) {
    LibGenericStorage::saveValueInCurrentModule('wikipedia_url', '');
}

if (!LibGenericStorage::attributeExistsInCurrentModule('twitter_url')) {
    LibGenericStorage::saveValueInCurrentModule('twitter_url', '');
}

if (!LibGenericStorage::attributeExistsInCurrentModule('instagram_url')) {
    LibGenericStorage::saveValueInCurrentModule('instagram_url', '');
}

if (!LibGenericStorage::attributeExistsInCurrentModule('facebook_url')) {
    LibGenericStorage::saveValueInCurrentModule('facebook_url', '');
}

if (!LibGenericStorage::attributeExistsInCurrentModule('show_facebook_plugin')) {
    LibGenericStorage::saveValueInCurrentModule('show_facebook_plugin', 1);
}

/** @param array<string, int|float|string|null> $row */
function printEventTitle(array $row): void
{
    echo LibString::protectXSS($row['titel']);
}

/** @param array<string, int|float|string|null> $row */
function printEventDateTime(array $row): void
{
    echo '<time datetime="' . LibTime::formatUtcString(LibValue::text($row['datum'])) . '">';
    echo LibTime::formatDateTimeString(LibValue::text($row['datum']));
    echo '</time>';
}

require_once('elements/header.php');
require_once('elements/announcements.php');
require_once('elements/pastevents.php');
require_once('elements/nextevents.php');
require_once('elements/contact.php');
require_once('elements/facebook.php');
