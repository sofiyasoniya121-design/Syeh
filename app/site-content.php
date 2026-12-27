<?php
declare(strict_types=1);

function site_content_supported_pages(): array
{
    return ['about' => 'About us', 'contact' => 'Contact us'];
}

function site_content_blocks_for_page(PDO $pdo, string $pageKey): ?array
{
    if (!isset(site_content_supported_pages()[$pageKey])) {
        throw new InvalidArgumentException('Choose a supported content page.');
    }

    try {
        $stmt = $pdo->prepare(
            'SELECT id,page_key,block_key,block_type,heading,body,image_path,image_alt,sort_order,is_visible
             FROM site_page_content WHERE page_key=? ORDER BY sort_order,id'
        );
        $stmt->execute([$pageKey]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        $sqlState = (string)($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int)($e->errorInfo[1] ?? 0);
        if ($sqlState === '42S02' || $driverCode === 1146) {
            return null;
        }
        throw $e;
    }
}

function site_content_image_path(string $imageUrl): ?string
{
    if (!preg_match('#\A/assets/uploads/site-content/([a-f0-9]{32})\.webp\z#', $imageUrl, $matches)) {
        return null;
    }
    return dirname(__DIR__) . '/assets/uploads/site-content/' . $matches[1] . '.webp';
}

function site_content_store_image_upload(?array $upload): ?string
{
    $productImageUrl = store_product_image_upload($upload);
    if ($productImageUrl === null) {
        return null;
    }

    $source = product_image_upload_path($productImageUrl);
    if ($source === null || !is_file($source)) {
        throw new RuntimeException('The processed content image could not be located.');
    }

    $uploadDirectory = dirname(__DIR__) . '/assets/uploads/site-content';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true) && !is_dir($uploadDirectory)) {
        delete_product_image_upload($productImageUrl);
        throw new RuntimeException('Page image storage could not be created.');
    }

    $filename = basename($source);
    $destination = $uploadDirectory . '/' . $filename;
    if (!rename($source, $destination)) {
        delete_product_image_upload($productImageUrl);
        throw new RuntimeException('The page image could not be saved.');
    }
    return '/assets/uploads/site-content/' . $filename;
}

function site_content_delete_image_if_unused(PDO $pdo, string $imageUrl): void
{
    $path = site_content_image_path($imageUrl);
    if ($path === null || !is_file($path)) {
        return;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM site_page_content WHERE image_path=?');
    $stmt->execute([$imageUrl]);
    if ((int)$stmt->fetchColumn() === 0 && !unlink($path)) {
        error_log('Unable to remove an unreferenced site content image.');
    }
}
