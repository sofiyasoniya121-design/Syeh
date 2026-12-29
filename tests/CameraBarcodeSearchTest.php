<?php
declare(strict_types=1);

$shopPage = file_get_contents(__DIR__ . '/../app/pages/shop.php');
$appJs = file_get_contents(__DIR__ . '/../assets/js/app.js');
if (!is_string($shopPage)
    || !str_contains($shopPage, 'data-camera-barcode-search')
    || !str_contains($shopPage, 'data-stop-barcode-scan')
    || !str_contains($shopPage, 'data-barcode-camera')
    || !str_contains($shopPage, 'starts only after permission')) {
    throw new RuntimeException('Camera scanning must be user initiated and provide a stop control.');
}
if (!is_string($appJs)
    || !str_contains($appJs, 'window.BarcodeDetector')
    || !str_contains($appJs, 'navigator.mediaDevices.getUserMedia')
    || !str_contains($appJs, 'track.stop()')
    || !str_contains($appJs, 'Scan added to search. Review it, then apply filters.')
    || !str_contains($appJs, 'Camera barcode scanning is unavailable')) {
    throw new RuntimeException('Camera scanning must gate browser support, stop media tracks, and require manual search.');
}

fwrite(STDOUT, "Camera barcode search checks passed.\n");
