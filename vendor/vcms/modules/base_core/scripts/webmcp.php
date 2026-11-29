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
use vcms\LibModuleHandler;
use vcms\LibSystemConfig;
use vcms\LibWebMcp;

if (!defined('VCMS')) {
    exit();
}

/*
* WebMCP tool get_association with the public data of the installation from LibConfig and the
* public pages of the website
*/

if (LibWebMcp::isDefinitionRequest()) {
    LibWebMcp::printDefinition(
        'get_association',
        'Verbindung',
        'Liefert Name, Dachverband, Beschreibung, Adresse, Telefon und Kontakt-E-Mail der Verbindung '
        . 'sowie die öffentlichen Seiten der Website mit Titel und Link.',
    );
    return;
}

// Pages that only serve a form or need a parameter
$excludedPages = ['login', 'registration', 'password', 'event'];
$pages = [];

foreach (LibModuleHandler::getPages() as $pid => $page) {
    $pid = (string) $pid;

    if (!$page->hasAccessRestriction() && !in_array($pid, $excludedPages, true)) {
        $pages[] = ['title' => (string) $page->getTitle(), 'url' => LibGlobal::getSiteUrl() . '/index.php?pid=' . $pid];
    }
}

$config = LibSystemConfig::get();

$address = array_filter([
    'street' => trim((string) $config->verbindungStrasse),
    'postalCode' => trim((string) $config->verbindungPlz),
    'city' => trim((string) $config->verbindungOrt),
    'country' => trim((string) $config->verbindungLand),
], fn($value) => $value !== '');

$association = array_filter([
    'name' => trim((string) $config->verbindungName),
    'umbrellaOrganisation' => trim((string) $config->verbindungDachverband),
    'addition' => trim((string) $config->verbindungZusatz),
    'description' => trim((string) $config->seiteBeschreibung),
    'address' => $address,
    'phone' => trim((string) $config->verbindungTelefon),
    'email' => trim((string) $config->emailInfo),
    'website' => LibGlobal::getSiteUrl(),
    'pages' => $pages,
], fn($value) => $value !== '' && $value !== []);

LibWebMcp::printResult($association);
