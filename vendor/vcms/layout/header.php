<?php

use vcms\LibAssociation;
use vcms\LibAuth;
use vcms\LibGenericStorage;
use vcms\LibGlobal;
use vcms\LibModuleHandler;
use vcms\LibRequest;
use vcms\LibString;
use vcms\LibSystemConfig;
use vcms\LibWebMcp;

echo '<!DOCTYPE html>' . PHP_EOL;
echo '<html lang="de">' . PHP_EOL;
echo '  <head prefix="og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# business: http://ogp.me/ns/business#">' . PHP_EOL;
echo '    <meta charset="utf-8" />' . PHP_EOL;
echo '    <meta http-equiv="X-UA-Compatible" content="IE=edge" />' . PHP_EOL;
echo '    <meta name="viewport" content="width=device-width,initial-scale=1,shrink-to-fit=no"/>' . PHP_EOL;
echo '    <title>' . LibString::protectXSS(LibGlobal::getPageTitle()) . '</title>' . PHP_EOL;
echo '    <meta name="description" content="' . LibSystemConfig::get()->seiteBeschreibung . '" />' . PHP_EOL;
echo '    <meta name="keywords" content="' . LibSystemConfig::get()->seiteKeywords . '" />' . PHP_EOL;
echo '    <link rel="stylesheet" href="' . LibString::addCacheVersion('vendor/fonts/libre-franklin/css/libre-franklin.css') . '" />' . PHP_EOL;
echo '    <link rel="stylesheet" href="' . LibString::addCacheVersion('vendor/vcms/styles/vcms.css') . '" />' . PHP_EOL;

/*
* Unlayered styles would win over all layers of vcms.css. The installation styles are therefore
* imported into the layer components, so that they override the components but not the
* utilities.
*/
echo '    <style>' . PHP_EOL;
echo '      @import url("' . LibString::addCacheVersion('custom/styles/screen.css') . '") layer(components);' . PHP_EOL;
echo '    </style>' . PHP_EOL;
echo '    <link rel="canonical" href="' . LibString::protectXSS(LibGlobal::getPageCanonicalUrl()) . '"/>' . PHP_EOL;
echo '    <script src="' . LibString::addCacheVersion('vendor/vcms/styles/gallery/modal.js') . '"></script>' . PHP_EOL;
echo '    <script src="' . LibString::addCacheVersion('vendor/vcms/styles/screen.js') . '"></script>' . PHP_EOL;

// The WebMCP tools are only requested by browsers that provide a model context
$webMcpIncludeIds = LibWebMcp::getIncludeIds();

if (count($webMcpIncludeIds) > 0) {
    echo '    <script id="webmcp-tools" type="application/json">' . json_encode($webMcpIncludeIds, JSON_HEX_TAG | JSON_THROW_ON_ERROR) . '</script>' . PHP_EOL;
    echo '    <script src="' . LibString::addCacheVersion('vendor/vcms/styles/webmcp.js') . '" defer></script>' . PHP_EOL;
}

foreach (LibRequest::getModule()?->getHeaderStrings() ?? [] as $headerString) {
    echo '    ' . $headerString . PHP_EOL;
}

// Without a page the request is treated as internal
if (LibRequest::getPage()?->hasAccessRestriction() ?? true) {
    echo '    <meta name="robots" content="noindex, nofollow, noarchive" />' . PHP_EOL;
} else {
    echo '    <meta name="robots" content="index, follow, noarchive" />' . PHP_EOL;
    // Public pages describe the association, so that pages such as events can reference it by its id
    echo '    <script type="application/ld+json">' . json_encode(LibAssociation::getAssociationSchema(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR) . '</script>' . PHP_EOL;
}

if (LibGenericStorage::loadValue('base_core', 'facebook_appid')) {
    echo '    <meta property="fb:app_id" content="' . LibString::protectXSS((string) LibGenericStorage::loadValue('base_core', 'facebook_appid')) . '"/>' . PHP_EOL;
}

echo '    <meta property="og:type" content="business.business"/>' . PHP_EOL;
echo '    <meta property="og:url" content="' . LibString::protectXSS(LibGlobal::getPageOgUrl()) . '"/>' . PHP_EOL;
echo '    <meta property="og:title" content="' . LibString::protectXSS(LibGlobal::getPageTitle()) . '"/>' . PHP_EOL;
echo '    <meta property="og:image" content="' . LibString::protectXSS(LibGlobal::getPageOgImageUrl()) . '"/>' . PHP_EOL;
echo '    <meta property="og:image:type" content="image/jpeg" />' . PHP_EOL;
echo '    <meta property="og:image:height" content="265"/>' . PHP_EOL;
echo '    <meta property="og:image:width" content="265"/>' . PHP_EOL;
echo '    <meta property="og:site_name" content="' . LibString::protectXSS(LibGlobal::getSiteUrlAuthority()) . '"/>' . PHP_EOL;
echo '    <meta property="og:description" content="' . LibSystemConfig::get()->seiteBeschreibung . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:street_address" content="' . LibSystemConfig::get()->verbindungStrasse . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:locality" content="' . LibSystemConfig::get()->verbindungOrt . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:postal_code" content="' . LibSystemConfig::get()->verbindungPlz . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:country_name" content="' . LibSystemConfig::get()->verbindungLand . '"/>' . PHP_EOL;
echo '  </head>' . PHP_EOL;
echo '  <body>' . PHP_EOL;

$menuRenderer = new \vcms\LibMenuRenderer();
$menuRenderer->printNavbar(LibModuleHandler::getMenuInternet(), LibModuleHandler::getMenuIntranet(), LibModuleHandler::getMenuAdministration(), LibRequest::getPid(), LibAuth::getGroup(), LibAuth::getOffices());

if (LibRequest::getPage()?->isContainerEnabled() ?? true) {
    echo '    <main id="content">' . PHP_EOL;
    echo '      <div id="container" class="ui-container flex flex-col gap-8 pt-8">' . PHP_EOL;
}
