<?php
declare(strict_types=1);

$name = trim((string)($_GET['name'] ?? 'Grocery'));
$category = trim((string)($_GET['category'] ?? 'Grocery'));
$sku = trim((string)($_GET['sku'] ?? ''));
$name = mb_strlen($name, 'UTF-8') > 48 ? mb_substr($name, 0, 48, 'UTF-8') . '...' : $name;
$category = mb_strlen($category, 'UTF-8') > 32 ? mb_substr($category, 0, 32, 'UTF-8') . '...' : $category;
$nameText = htmlspecialchars($name !== '' ? $name : 'Grocery product', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$categoryText = htmlspecialchars(
    mb_strtoupper($category !== '' ? $category : 'Grocery', 'UTF-8'),
    ENT_QUOTES | ENT_SUBSTITUTE,
    'UTF-8'
);
$skuText = htmlspecialchars($sku !== '' ? $sku : 'Generic illustration', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$seed = crc32($sku !== '' ? $sku : $name . '|' . $category);
$hue = $seed % 360;
$accent = 'hsl(' . $hue . ' 58% 42%)';
$accentLight = 'hsl(' . $hue . ' 55% 94%)';
header('Content-Type: image/svg+xml');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="900" viewBox="0 0 900 900">';
echo '<rect width="900" height="900" fill="' . $accentLight . '"/>';
echo '<circle cx="450" cy="395" r="250" fill="#ffffff"/>';
echo '<circle cx="450" cy="395" r="250" fill="none" stroke="' . $accent . '" stroke-width="18" opacity=".22"/>';
echo '<rect x="340" y="260" width="220" height="270" rx="28" fill="' . $accent . '" opacity=".12"/>';
echo '<rect x="365" y="285" width="170" height="220" rx="20" fill="#ffffff" stroke="' . $accent . '" stroke-width="10"/>';
echo '<text x="450" y="365" text-anchor="middle" font-family="Arial" font-size="34" font-weight="700" fill="#12372a">' . $nameText . '</text>';
echo '<text x="450" y="610" text-anchor="middle" font-family="Arial" font-size="28" letter-spacing="3" fill="' . $accent . '">' . $categoryText . '</text>';
echo '<text x="450" y="675" text-anchor="middle" font-family="Arial" font-size="22" fill="#12372a">' . $skuText . '</text>';
echo '<text x="450" y="800" text-anchor="middle" font-family="Arial" font-size="24" letter-spacing="5" fill="#12372a">GENERIC PRODUCT ILLUSTRATION</text>';
echo '</svg>';
