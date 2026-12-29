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
if (!is_string($index) || !str_contains($index, 'manifest.webmanifest')) {
    throw new RuntimeException('The site head must link the PWA manifest.');
}
if (!is_string($appJs) || !str_contains($appJs, "navigator.serviceWorker.register('/sw.js')")) {
    throw new RuntimeException('The app must register the service worker.');
}
if (!is_string($sw) || !str_contains($sw, 'CACHE_NAME') || !str_contains($sw, 'STATIC_ASSETS')) {
    throw new RuntimeException('The service worker must define static caching.');
}

fwrite(STDOUT, "PWA manifest and service worker checks passed.\n");
