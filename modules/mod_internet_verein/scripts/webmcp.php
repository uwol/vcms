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

use vcms\LibGlobal;
use vcms\LibRequest;
use vcms\LibValue;
use vcms\LibWebMcp;

if (!defined('VCMS')) {
    exit();
}

/*
* WebMCP tool get_association_page with the text of the pages of this module, which the
* installation edits in the directory custom
*/

$pages = [];

foreach (LibRequest::getModule()?->getPages() ?? [] as $pid => $page) {
    if (!$page->hasAccessRestriction()) {
        $pages[(string) $pid] = $page;
    }
}

if (LibWebMcp::isDefinitionRequest()) {
    $titles = [];

    foreach ($pages as $pid => $page) {
        $titles[] = $pid . ' = ' . $page->getTitle();
    }

    LibWebMcp::printDefinition(
        'get_association_page',
        'Seite über die Verbindung',
        'Liefert den Text einer Seite über die Verbindung, etwa zu Geschichte, Haus und Prinzipien.',
        ['page' => [
            'type' => 'string',
            'enum' => array_keys($pages),
            'description' => 'Die Seite: ' . implode(', ', $titles),
        ]],
        ['page'],
    );
    return;
}

$pid = LibValue::string($_GET['page'] ?? '');

if (!isset($pages[$pid])) {
    LibWebMcp::printError('Unbekannte Seite: ' . $pid, ['pages' => array_keys($pages)]);
    return;
}

$path = $pages[$pid]->getPath();
$text = '';

if (is_file($path)) {
    ob_start();
    renderPage($path);
    $text = LibWebMcp::htmlToText(ob_get_clean() ?: '');
}

LibWebMcp::printResult([
    'page' => $pid,
    'title' => (string) $pages[$pid]->getTitle(),
    'url' => LibGlobal::getSiteUrl() . '/index.php?pid=' . $pid,
    'text' => $text,
]);

/*
* Includes the page in a scope of its own, so that it cannot overwrite the variables of this
* script
*/
function renderPage(string $path): void
{
    include $path;
}
