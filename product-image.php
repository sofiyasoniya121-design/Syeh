<?php
declare(strict_types=1);

$name = htmlspecialchars(substr(trim((string)($_GET['name'] ?? 'Grocery')), 0, 48), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$category = htmlspecialchars(substr(trim((string)($_GET['category'] ?? 'Grocery')), 0, 32), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
header('Content-Type: image/svg+xml');
header('Cache-Control: public, max-age=86400');
echo '<svg xmlns="http://www.w3.org/2000/svg" width="900" height="900" viewBox="0 0 900 900">';
echo '<rect width="900" height="900" fill="#eef5ef"/>';
echo '<circle cx="450" cy="395" r="250" fill="#ffffff"/>';
echo '<circle cx="450" cy="395" r="250" fill="none" stroke="#168b64" stroke-width="18" opacity=".18"/>';
echo '<text x="450" y="370" text-anchor="middle" font-family="Arial" font-size="48" font-weight="700" fill="#12372a">' . $name . '</text>';
echo '<text x="450" y="610" text-anchor="middle" font-family="Arial" font-size="28" letter-spacing="4" fill="#168b64">' . strtoupper($category) . '</text>';
echo '<text x="450" y="800" text-anchor="middle" font-family="Arial" font-size="28" letter-spacing="8" fill="#12372a">ALIEN ENTERPRISE</text>';
echo '</svg>';
