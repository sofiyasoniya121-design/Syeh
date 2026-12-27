<?php
declare(strict_types=1);

function site_content_supported_pages(): array
{
    return [
        'home' => 'Home page',
        'forgot-password' => 'Password recovery',
        'login' => 'Customer sign in',
        'register' => 'Customer registration',
        'vendor-register' => 'Seller registration',
        'about' => 'About us',
        'contact' => 'Contact us',
        'terms' => 'Terms & Conditions',
        'privacy-policy' => 'Privacy Policy',
        'cancellation-policy' => 'Cancellation Policy',
        'return-policy' => 'Return Policy',
        'refund-policy' => 'Refund Policy',
        'shipping-policy' => 'Shipping Policy',
    ];
}

function site_content_public_blocks(?PDO $pdo, string $pageKey): ?array
{
    if (!$pdo instanceof PDO) {
        return null;
    }
    try {
        return site_content_blocks_for_page($pdo, $pageKey);
    } catch (Throwable $e) {
        error_log('Public page content could not be loaded for ' . $pageKey . ': ' . $e->getMessage());
        return null;
    }
}

function site_content_text_html(string $text): string
{
    $parts = preg_split('/(\[link:[a-z0-9-]+\|[^\]\r\n]+\])/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (!is_array($parts)) {
        return nl2br(esc($text));
    }
    $html = '';
    foreach ($parts as $part) {
        if (preg_match('/^\[link:([a-z0-9-]+)\|([^\]\r\n]+)\]$/D', $part, $matches) === 1
            && isset(site_content_supported_pages()[$matches[1]])) {
            $html .= '<a href="' . esc(app_url($matches[1])) . '">' . esc($matches[2]) . '</a>';
        } else {
            $html .= esc($part);
        }
    }
    return nl2br($html);
}

function site_content_blocks_html(array $blocks): string
{
    $html = '';
    foreach ($blocks as $block) {
        if ((int)($block['is_visible'] ?? 0) !== 1) {
            continue;
        }
        if (($block['block_type'] ?? '') === 'image') {
            $imageUrl = (string)($block['image_path'] ?? '');
            $imagePath = site_content_image_path($imageUrl);
            if ($imagePath !== null && is_file($imagePath)) {
                $html .= '<figure><img src="' . esc(rtrim(app_base(), '/') . $imageUrl) . '" alt="'
                    . esc((string)($block['image_alt'] ?? '')) . '" loading="lazy">';
                if ((string)($block['heading'] ?? '') !== '') {
                    $html .= '<figcaption>' . esc((string)$block['heading']) . '</figcaption>';
                }
                $html .= '</figure>';
            }
            continue;
        }
        if ((string)($block['heading'] ?? '') !== '') {
            $html .= '<h2>' . esc((string)$block['heading']) . '</h2>';
        }
        if ((string)($block['body'] ?? '') !== '') {
            $html .= '<p>' . site_content_text_html((string)$block['body']) . '</p>';
        }
    }
    return $html;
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
