<?php
declare(strict_types=1);

function wishlist_share_message(array $items): string
{
    if (!$items) {
        throw new InvalidArgumentException('A wishlist must contain at least one product to share.');
    }

    $lines = ['My saved products:'];
    foreach ($items as $item) {
        $name = trim((string)($item['name'] ?? ''));
        $url = trim((string)($item['url'] ?? ''));
        $urlParts = parse_url($url);
        if ($name === ''
            || $urlParts === false
            || ($urlParts['scheme'] ?? '') !== 'https'
            || empty($urlParts['host'])
            || isset($urlParts['user'])
            || isset($urlParts['pass'])) {
            throw new InvalidArgumentException('Wishlist share items must have a name and a valid HTTPS product URL.');
        }

        $lines[] = '- ' . preg_replace('/\s+/', ' ', $name) . ': ' . $url;
    }

    return implode("\n", $lines);
}
