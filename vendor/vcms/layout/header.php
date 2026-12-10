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

// Kept for files that include the layout and use it
$escapeConfigValue = LibString::protectConfigXSS(...);

echo '<!DOCTYPE html>' . PHP_EOL;
echo '<html lang="de">' . PHP_EOL;
echo '  <head prefix="og: http://ogp.me/ns# fb: http://ogp.me/ns/fb# business: http://ogp.me/ns/business#">' . PHP_EOL;
echo '    <meta charset="utf-8" />' . PHP_EOL;
echo '    <meta name="viewport" content="width=device-width,initial-scale=1"/>' . PHP_EOL;
echo '    <title>' . LibString::protectXSS(LibGlobal::getPageTitle()) . '</title>' . PHP_EOL;
echo '    <meta name="description" content="' . $escapeConfigValue(LibSystemConfig::get()->seiteBeschreibung) . '" />' . PHP_EOL;

// The regular weight is needed for the first text; preloading it avoids a late swap of the font
echo '    <link rel="preload" href="vendor/fonts/libre-franklin/fonts/libre-franklin-v2-latin-regular.woff2" as="font" type="font/woff2" crossorigin />' . PHP_EOL;
echo '    <link rel="stylesheet" href="' . LibString::addCacheVersion('vendor/fonts/libre-franklin/css/libre-franklin.css') . '" />' . PHP_EOL;
echo '    <link rel="stylesheet" href="' . LibString::addCacheVersion('vendor/vcms/styles/vcms.css') . '" />' . PHP_EOL;

// The installation styles, imported into the layer components by custom.css
echo '    <link rel="stylesheet" href="' . LibString::addCacheVersion('vendor/vcms/styles/custom.css') . '" />' . PHP_EOL;
echo '    <link rel="canonical" href="' . LibString::protectXSS(LibGlobal::getPageCanonicalUrl()) . '"/>' . PHP_EOL;

// Deferred, so that they do not block rendering; both initialize once the document is parsed
echo '    <script src="' . LibString::addCacheVersion('vendor/vcms/styles/gallery/modal.js') . '" defer></script>' . PHP_EOL;
echo '    <script src="' . LibString::addCacheVersion('vendor/vcms/styles/screen.js') . '" defer></script>' . PHP_EOL;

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

// Type and size of the image as it is, as installations replace it with their own
$ogImageSize = is_file('custom/styles/og_image.jpg') ? getimagesize('custom/styles/og_image.jpg') : false;

if ($ogImageSize !== false) {
    echo '    <meta property="og:image:type" content="' . LibString::protectXSS($ogImageSize['mime']) . '" />' . PHP_EOL;
    echo '    <meta property="og:image:width" content="' . $ogImageSize[0] . '"/>' . PHP_EOL;
    echo '    <meta property="og:image:height" content="' . $ogImageSize[1] . '"/>' . PHP_EOL;
}

echo '    <meta property="og:site_name" content="' . LibString::protectXSS(LibGlobal::getSiteUrlAuthority()) . '"/>' . PHP_EOL;
echo '    <meta property="og:description" content="' . $escapeConfigValue(LibSystemConfig::get()->seiteBeschreibung) . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:street_address" content="' . $escapeConfigValue(LibSystemConfig::get()->verbindungStrasse) . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:locality" content="' . $escapeConfigValue(LibSystemConfig::get()->verbindungOrt) . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:postal_code" content="' . $escapeConfigValue(LibSystemConfig::get()->verbindungPlz) . '"/>' . PHP_EOL;
echo '    <meta property="business:contact_data:country_name" content="' . $escapeConfigValue(LibSystemConfig::get()->verbindungLand) . '"/>' . PHP_EOL;
echo '  </head>' . PHP_EOL;
echo '  <body>' . PHP_EOL;

$isContainerEnabled = LibRequest::getPage()?->isContainerEnabled() ?? true;

// Keyboard users skip the navigation; the link shows up when it has the focus
echo '    <a href="#' . ($isContainerEnabled ? 'content' : 'main') . '" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-2000 ui-btn ui-btn-secondary">Zum Inhalt springen</a>' . PHP_EOL;

$menuRenderer = new \vcms\LibMenuRenderer();
$menuRenderer->printNavbar(LibModuleHandler::getMenuInternet(), LibModuleHandler::getMenuIntranet(), LibModuleHandler::getMenuAdministration(), LibRequest::getPid(), LibAuth::getGroup(), LibAuth::getOffices());

if ($isContainerEnabled) {
    echo '    <main id="content">' . PHP_EOL;
    echo '      <div id="container" class="ui-container flex flex-col gap-8 pt-8">' . PHP_EOL;
} else {
    // Pages without the container lay out their sections themselves, the main landmark has no padding
    echo '    <main id="main" class="p-0">' . PHP_EOL;
}
