<?php
declare(strict_types=1);

$manifestPath = dirname(__DIR__) . '/manifest.webmanifest';
$manifest = json_decode((string)file_get_contents($manifestPath), true);
if (!is_array($manifest)
    || ($manifest['display'] ?? '') !== 'standalone'
    || ($manifest['start_url'] ?? '') !== '/'
    || empty($manifest['icons'])) {
    throw new RuntimeException('PWA manifest is missing standalone configuration or icons.');
}

$index = file_get_contents(dirname(__DIR__) . '/index.php');
$appJs = file_get_contents(dirname(__DIR__) . '/assets/js/app.js');
$sw = file_get_contents(dirname(__DIR__) . '/sw.js');
$offlinePage = file_get_contents(dirname(__DIR__) . '/offline.html');
if (!is_string($index) || !str_contains($index, 'manifest.webmanifest')) {
    throw new RuntimeException('The site head must link the PWA manifest.');
}
if (!is_string($appJs) || !str_contains($appJs, "navigator.serviceWorker.register('/sw.js')")) {
    throw new RuntimeException('The app must register the service worker.');
}
if (!is_string($sw)
    || !str_contains($sw, 'CACHE_NAME')
    || !str_contains($sw, 'STATIC_ASSETS')
    || !str_contains($sw, "'/assets/js/qrcode-generator.min.js'")
    || !str_contains($sw, "'/assets/css/support.min.css'")) {
    throw new RuntimeException('The service worker must define static caching.');
}
if (!str_contains($index, 'style.min.css?v=20270101-1')
    || !str_contains($sw, "CACHE_NAME = 'alien-enterprise-static-v10'")) {
    throw new RuntimeException('Stylesheet changes must invalidate browser and service-worker caches.');
}
if (!str_contains($index, 'qrcode-generator.min.js?v=20270101-1')
    || !str_contains($index, "header('Cache-Control: no-store, private')")
    || !str_contains($index, "header('Referrer-Policy: no-referrer')")) {
    throw new RuntimeException('Authenticator setup must use a local QR script on a private, no-store page.');
}
if (!str_contains($index, "'admin-dashboard', 'seller-dashboard', 'orders', 'account'")) {
    throw new RuntimeException('Admin, seller, and account dashboard responses must be marked no-store.');
}
if (!str_contains($sw, "'/offline.html'")
    || !str_contains($sw, "event.request.mode === 'navigate'")
    || !str_contains($sw, "caches.match('/offline.html')")) {
    throw new RuntimeException('Offline navigations must fall back to the cached offline page.');
}
if (!str_contains($sw, 'ignoreSearch: true')) {
    throw new RuntimeException('Versioned static asset URLs must match their cached files offline.');
}
if (!is_string($offlinePage)
    || !str_contains($offlinePage, "account and order pages are not stored for offline use")) {
    throw new RuntimeException('The offline shell must explain that private pages are not cached.');
}

fwrite(STDOUT, "PWA manifest and service worker checks passed.\n");
