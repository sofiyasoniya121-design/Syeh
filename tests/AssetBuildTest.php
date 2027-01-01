<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$assets = [
    ['assets/css/style.css', 'assets/css/style.min.css'],
    ['assets/css/form-feedback.css', 'assets/css/form-feedback.min.css'],
    ['assets/css/support.css', 'assets/css/support.min.css'],
    ['assets/js/app.js', 'assets/js/app.min.js'],
    ['assets/js/qrcode-generator.js', 'assets/js/qrcode-generator.min.js'],
];

foreach ($assets as [$source, $minified]) {
    $sourcePath = $root . '/' . $source;
    $minifiedPath = $root . '/' . $minified;
    if (!is_file($minifiedPath) || filesize($minifiedPath) >= filesize($sourcePath)) {
        throw new RuntimeException('Minified asset is missing or not smaller: ' . $minified);
    }
}

$index = file_get_contents($root . '/index.php');
$appSource = file_get_contents($root . '/assets/js/app.js');
$serviceWorker = file_get_contents($root . '/sw.js');
$qrMinified = file_get_contents($root . '/assets/js/qrcode-generator.min.js');
if (!is_string($index)
    || !str_contains($index, 'style.min.css?v=20270101-1')
    || !str_contains($index, 'form-feedback.min.css?v=20270101-1')
    || !str_contains($index, 'support.min.css?v=20270101-1')
    || !str_contains($index, 'app.min.js?v=20270101-1')
    || !str_contains($index, 'qrcode-generator.min.js?v=20270101-1')) {
    throw new RuntimeException('The page must serve versioned minified assets.');
}
if (!is_string($serviceWorker)
    || !str_contains($serviceWorker, "'/assets/css/style.min.css'")
    || !str_contains($serviceWorker, "'/assets/js/app.min.js'")
    || !str_contains($serviceWorker, "alien-enterprise-static-v10")) {
    throw new RuntimeException('The service worker must cache the minified assets with a fresh cache version.');
}
if (!is_string($appSource)
    || !str_contains($appSource, 'script[src*="/assets/js/app.min.js"]')
    || !str_contains($appSource, 'app(?:\\.min)?\\.js')) {
    throw new RuntimeException('Image fallbacks must resolve their asset base from the served minified script.');
}
if (!is_string($qrMinified)
    || !str_contains($qrMinified, 'MIT License')
    || !str_contains($qrMinified, 'Copyright (c) 2009 Kazuhiko Arase')) {
    throw new RuntimeException('The minified QR library must retain its license notice.');
}

fwrite(STDOUT, "Minified asset checks passed.\n");
