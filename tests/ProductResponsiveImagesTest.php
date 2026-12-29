<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/product-images.php';

$token = bin2hex(random_bytes(16));
$imageUrl = '/assets/uploads/products/' . $token . '.webp';
$basePath = product_image_upload_path($imageUrl);
if ($basePath === null) {
    throw new RuntimeException('The generated test image path was rejected.');
}

$uploadDirectory = dirname($basePath);
$createdDirectory = !is_dir($uploadDirectory);
if ($createdDirectory && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
    throw new RuntimeException('The temporary image directory could not be created.');
}

$temporaryPaths = [$basePath];
foreach ([320, 640, 960] as $width) {
    $variantPath = product_image_upload_variant_path($imageUrl, $width);
    if ($variantPath === null) {
        throw new RuntimeException('A supported responsive image path was rejected.');
    }
    $temporaryPaths[] = $variantPath;
}

try {
    foreach ($temporaryPaths as $path) {
        if (file_put_contents($path, 'test image') === false) {
            throw new RuntimeException('A temporary image candidate could not be written.');
        }
    }

    $srcset = product_image_srcset($imageUrl);
    foreach ([320, 640, 960] as $width) {
        if (!str_contains($srcset, '-' . $width . '.webp ' . $width . 'w')) {
            throw new RuntimeException('Responsive image candidates must include existing generated sizes.');
        }
    }
    if (product_image_srcset('https://example.com/' . $token . '.webp') !== '') {
        throw new RuntimeException('Responsive image candidates must not be generated for external image URLs.');
    }

    $hiddenImage = product_image_details(['image_url' => product_image_hidden_marker()]);
    if (($hiddenImage['srcset'] ?? null) !== '') {
        throw new RuntimeException('Hidden product images must not have responsive image candidates.');
    }
} finally {
    foreach ($temporaryPaths as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
    if ($createdDirectory && is_dir($uploadDirectory)) {
        rmdir($uploadDirectory);
    }
}

fwrite(STDOUT, "Product responsive image checks passed.\n");
