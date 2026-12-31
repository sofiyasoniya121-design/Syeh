<?php
declare(strict_types=1);

function link_watchdog_page_registry(): array
{
    return [
        ['key' => 'home', 'label' => 'Home', 'page' => 'home', 'path' => '/', 'access' => 'public'],
        ['key' => 'shop', 'label' => 'Shop', 'page' => 'shop', 'path' => '/shop', 'access' => 'public'],
        ['key' => 'product', 'label' => 'Product page', 'page' => 'product', 'path' => '/product', 'access' => 'public'],
        ['key' => 'cart', 'label' => 'Cart', 'page' => 'cart', 'path' => '/cart', 'access' => 'customer'],
        ['key' => 'checkout', 'label' => 'Checkout', 'page' => 'checkout', 'path' => '/checkout', 'access' => 'customer'],
        ['key' => 'account', 'label' => 'Account', 'page' => 'account', 'path' => '/account', 'access' => 'customer'],
        ['key' => 'login', 'label' => 'Customer login', 'page' => 'login', 'path' => '/login', 'access' => 'public'],
        ['key' => 'register', 'label' => 'Registration', 'page' => 'register', 'path' => '/register', 'access' => 'public'],
        ['key' => 'otp', 'label' => 'One-time-code login', 'page' => 'otp', 'path' => '/otp', 'access' => 'public'],
        ['key' => 'seller-login', 'label' => 'Seller login', 'page' => 'role-login', 'path' => '/seller/login', 'access' => 'public'],
        ['key' => 'seller-registration', 'label' => 'Seller registration', 'page' => 'vendor-register', 'path' => '/seller', 'access' => 'public'],
        ['key' => 'vendors', 'label' => 'Stores', 'page' => 'vendors', 'path' => '/vendors', 'access' => 'public'],
        ['key' => 'admin-login', 'label' => 'Admin login', 'page' => 'role-login', 'path' => '/admin/login', 'access' => 'public'],
        ['key' => 'admin-dashboard', 'label' => 'Admin dashboard', 'page' => 'admin-dashboard', 'path' => '/admin-dashboard', 'access' => 'admin'],
        ['key' => 'super-admin-dashboard', 'label' => 'Super Admin dashboard', 'page' => 'super-admin-dashboard', 'path' => '/super-admin-dashboard', 'access' => 'super_admin'],
        ['key' => 'link-watchdog', 'label' => 'Link Watchdog', 'page' => 'link-watchdog', 'path' => '/?page=link-watchdog', 'access' => 'admin'],
        ['key' => 'admin-two-factor', 'label' => 'Two-factor sign-in', 'page' => 'admin-two-factor', 'path' => '/?page=admin-two-factor', 'access' => 'admin_pending'],
        ['key' => 'content-manager', 'label' => 'Admin page content', 'page' => 'content-manager', 'path' => '/?page=content-manager', 'access' => 'admin'],
        ['key' => 'seller-dashboard', 'label' => 'Seller dashboard', 'page' => 'seller-dashboard', 'path' => '/seller-dashboard', 'access' => 'seller'],
        ['key' => 'orders', 'label' => 'Orders', 'page' => 'orders', 'path' => '/orders', 'access' => 'customer'],
        ['key' => 'wishlist', 'label' => 'Wishlist', 'page' => 'wishlist', 'path' => '/wishlist', 'access' => 'customer'],
        ['key' => 'support', 'label' => 'Support center', 'page' => 'support', 'path' => '/support', 'access' => 'customer'],
        ['key' => 'about', 'label' => 'About', 'page' => 'about', 'path' => '/about', 'access' => 'public'],
        ['key' => 'contact', 'label' => 'Contact', 'page' => 'contact', 'path' => '/contact', 'access' => 'public'],
        ['key' => 'marketplace', 'label' => 'Marketplace', 'page' => 'marketplace', 'path' => '/marketplace', 'access' => 'public'],
        ['key' => 'privacy-policy', 'label' => 'Privacy policy', 'page' => 'privacy-policy', 'path' => '/privacy-policy', 'access' => 'public'],
        ['key' => 'terms', 'label' => 'Terms', 'page' => 'terms', 'path' => '/terms', 'access' => 'public'],
        ['key' => 'refund-policy', 'label' => 'Refund policy', 'page' => 'refund-policy', 'path' => '/refund-policy', 'access' => 'public'],
        ['key' => 'shipping-policy', 'label' => 'Shipping policy', 'page' => 'shipping-policy', 'path' => '/shipping-policy', 'access' => 'public'],
        ['key' => 'cancellation-policy', 'label' => 'Cancellation policy', 'page' => 'cancellation-policy', 'path' => '/cancellation-policy', 'access' => 'public'],
        ['key' => 'return-policy', 'label' => 'Return policy', 'page' => 'return-policy', 'path' => '/return-policy', 'access' => 'public'],
        ['key' => 'image-credits', 'label' => 'Image credits', 'page' => 'image-credits', 'path' => '/image-credits', 'access' => 'public'],
        ['key' => 'forgot-password', 'label' => 'Forgot password', 'page' => 'forgot-password', 'path' => '/forgot-password', 'access' => 'public'],
        ['key' => 'change-password', 'label' => 'Change password', 'page' => 'change-password', 'path' => '/change-password', 'access' => 'customer'],
        ['key' => 'reset-password', 'label' => 'Password reset', 'page' => 'reset-password', 'path' => '/reset-password', 'access' => 'token'],
        ['key' => 'invoice', 'label' => 'Invoice', 'page' => 'invoice', 'path' => '/invoice', 'access' => 'customer'],
    ];
}

function link_watchdog_site_base(): string
{
    $configuredUrl = trim(env_value('APP_URL'));
    $parts = parse_url($configuredUrl);
    if (!is_array($parts)
        || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http', 'https'], true)
        || trim((string)($parts['host'] ?? '')) === ''
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['query'])
        || isset($parts['fragment'])) {
        throw new RuntimeException('APP_URL must be a valid HTTP(S) site URL before the Link Watchdog can scan.');
    }

    $base = strtolower((string)$parts['scheme']) . '://' . strtolower((string)$parts['host']);
    if (isset($parts['port'])) {
        $base .= ':' . (int)$parts['port'];
    }
    $path = rtrim((string)($parts['path'] ?? ''), '/');
    return $base . $path;
}

function link_watchdog_absolute_registry_url(string $siteBase, array $entry): string
{
    $path = (string)$entry['path'];
    return rtrim($siteBase, '/') . ($path === '/' ? '/' : $path);
}

function link_watchdog_resolve_internal_url(string $reference, string $sourceUrl, string $siteBase): ?string
{
    $reference = trim(html_entity_decode($reference, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    if ($reference === '' || str_starts_with($reference, '#') || str_contains($reference, '\\')) {
        return null;
    }
    $referenceParts = parse_url($reference);
    $sourceParts = parse_url($sourceUrl);
    $baseParts = parse_url($siteBase);
    if (!is_array($referenceParts) || !is_array($sourceParts) || !is_array($baseParts)) {
        return null;
    }
    if (isset($referenceParts['scheme']) && !in_array(strtolower((string)$referenceParts['scheme']), ['http', 'https'], true)) {
        return null;
    }

    $baseHost = strtolower((string)$baseParts['host']);
    $referenceHost = strtolower((string)($referenceParts['host'] ?? $sourceParts['host'] ?? ''));
    $basePort = (int)($baseParts['port'] ?? (strtolower((string)$baseParts['scheme']) === 'https' ? 443 : 80));
    $referencePort = (int)($referenceParts['port'] ?? $sourceParts['port'] ?? (strtolower((string)($referenceParts['scheme'] ?? $sourceParts['scheme'] ?? 'https')) === 'https' ? 443 : 80));
    if ($referenceHost !== $baseHost || $referencePort !== $basePort) {
        return null;
    }

    $referencePath = (string)($referenceParts['path'] ?? '');
    if ($referencePath === '') {
        $path = (string)($sourceParts['path'] ?? '/');
    } elseif (str_starts_with($referencePath, '/')) {
        $path = $referencePath;
    } else {
        $sourcePath = (string)($sourceParts['path'] ?? '/');
        $sourceDirectory = str_ends_with($sourcePath, '/')
            ? rtrim($sourcePath, '/')
            : dirname($sourcePath);
        $path = rtrim($sourceDirectory, '/') . '/' . $referencePath;
    }
    if (preg_match('/%(?:2e|2f|5c)/i', $path) === 1) {
        return null;
    }

    $segments = [];
    foreach (explode('/', $path) as $segment) {
        if ($segment === '' || $segment === '.') {
            continue;
        }
        if ($segment === '..') {
            array_pop($segments);
            continue;
        }
        $segments[] = $segment;
    }
    $path = '/' . implode('/', $segments);
    $basePath = rtrim((string)($baseParts['path'] ?? ''), '/');
    if ($basePath !== '' && $path !== $basePath && !str_starts_with($path, $basePath . '/')) {
        return null;
    }

    $origin = strtolower((string)$baseParts['scheme']) . '://' . $baseHost;
    if (isset($baseParts['port'])) {
        $origin .= ':' . (int)$baseParts['port'];
    }
    $target = $origin . ($path === '/' ? '/' : $path);
    parse_str((string)($referenceParts['query'] ?? ''), $query);
    $page = is_scalar($query['page'] ?? null) ? (string)$query['page'] : '';
    if (preg_match('/^[a-z0-9-]{1,40}$/iD', $page) === 1) {
        $target .= '?page=' . rawurlencode($page);
    }
    return $target;
}

function link_watchdog_static_scan(): array
{
    $routerSource = file_get_contents(dirname(__DIR__) . '/index.php');
    if (!is_string($routerSource)
        || preg_match('/\$allowedPages\s*=\s*\[(.*?)\];/s', $routerSource, $routeMatch) !== 1) {
        throw new RuntimeException('Unable to read the application route registry from index.php.');
    }
    preg_match_all("/'([^']+)'/", $routeMatch[1], $routeNames);
    $allowedPages = $routeNames[1] ?? [];
    $findings = [];
    foreach (link_watchdog_page_registry() as $entry) {
        $page = (string)$entry['page'];
        $pageFile = __DIR__ . '/pages/' . $page . '.php';
        if (!in_array($page, $allowedPages, true) || !is_file($pageFile)) {
            $findings[] = [
                'source_route' => (string)$entry['key'],
                'target_url' => (string)$entry['path'],
                'finding_type' => 'missing_route',
                'http_status' => null,
                'details' => 'The registered page is not in the application route allowlist or its PHP page file is missing.',
            ];
        }
    }
    return ['findings' => $findings, 'pages_scanned' => count(link_watchdog_page_registry()), 'links_checked' => 0];
}

function link_watchdog_extract_internal_links(string $html, string $sourceUrl, string $siteBase): array
{
    preg_match_all('/\b(?:href|src)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))/i', $html, $matches, PREG_SET_ORDER);
    $links = [];
    foreach ($matches as $match) {
        $reference = (string)($match[1] !== '' ? $match[1] : ($match[2] !== '' ? $match[2] : ($match[3] ?? '')));
        $target = link_watchdog_resolve_internal_url($reference, $sourceUrl, $siteBase);
        if ($target !== null) {
            $links[$target] = true;
        }
    }
    return array_keys($links);
}

function link_watchdog_fetch_many(array $targets): array
{
    if (!function_exists('curl_init')) {
        throw new RuntimeException('The cURL extension is required for a full Link Watchdog scan.');
    }
    $multi = curl_multi_init();
    $handles = [];
    foreach ($targets as $index => $target) {
        $handle = curl_init((string)$target['url']);
        if ($handle === false) {
            foreach ($handles as $entry) {
                curl_multi_remove_handle($multi, $entry['handle']);
                curl_close($entry['handle']);
            }
            curl_multi_close($multi);
            throw new RuntimeException('Unable to initialize a Link Watchdog HTTP request.');
        }
        $state = (object)['body' => '', 'location' => ''];
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT => 5,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_USERAGENT => 'AlienEnterprise-LinkWatchdog/1.0',
            CURLOPT_WRITEFUNCTION => static function ($curlHandle, string $chunk) use ($state): int {
                if (strlen($state->body) < 1048576) {
                    $state->body .= substr($chunk, 0, 1048576 - strlen($state->body));
                }
                return strlen($chunk);
            },
            CURLOPT_HEADERFUNCTION => static function ($curlHandle, string $line) use ($state): int {
                if (stripos($line, 'Location:') === 0) {
                    $state->location = trim(substr($line, 9));
                }
                return strlen($line);
            },
        ]);
        curl_multi_add_handle($multi, $handle);
        $handles[$index] = ['handle' => $handle, 'state' => $state];
    }

    $active = null;
    do {
        do {
            $multiStatus = curl_multi_exec($multi, $active);
        } while ($multiStatus === CURLM_CALL_MULTI_PERFORM);
        if ($multiStatus !== CURLM_OK) {
            break;
        }
        if ($active > 0 && curl_multi_select($multi, 1.0) === -1) {
            usleep(100000);
        }
    } while ($active > 0);

    $responses = [];
    foreach ($handles as $index => $entry) {
        $handle = $entry['handle'];
        $curlError = curl_errno($handle) === 0 ? '' : curl_error($handle);
        $responses[$index] = [
            'status' => (int)curl_getinfo($handle, CURLINFO_RESPONSE_CODE),
            'content_type' => (string)curl_getinfo($handle, CURLINFO_CONTENT_TYPE),
            'body' => $entry['state']->body,
            'location' => $entry['state']->location,
            'error' => $curlError !== '' ? $curlError : ($multiStatus === CURLM_OK ? '' : 'The cURL multi request failed.'),
        ];
        curl_multi_remove_handle($multi, $handle);
        curl_close($handle);
    }
    curl_multi_close($multi);
    return $responses;
}

function link_watchdog_full_scan(): array
{
    $siteBase = link_watchdog_site_base();
    $registry = link_watchdog_page_registry();
    $queue = [];
    $queued = [];
    foreach ($registry as $entry) {
        $url = link_watchdog_absolute_registry_url($siteBase, $entry);
        if (!isset($queued[$url])) {
            $queue[] = ['url' => $url, 'source' => (string)$entry['key']];
            $queued[$url] = true;
        }
    }

    $seen = [];
    $findings = [];
    $pagesScanned = 0;
    $linksChecked = 0;
    $scanLimit = 250;
    $queueTruncated = false;
    while ($queue !== [] && $linksChecked < $scanLimit) {
        $batch = [];
        while ($queue !== [] && count($batch) < 10 && $linksChecked + count($batch) < $scanLimit) {
            $target = array_shift($queue);
            $url = (string)$target['url'];
            unset($queued[$url]);
            if (isset($seen[$url])) {
                continue;
            }
            $seen[$url] = true;
            $batch[] = $target;
        }
        if ($batch === []) {
            continue;
        }
        $responses = link_watchdog_fetch_many($batch);
        foreach ($batch as $batchIndex => $target) {
            $url = (string)$target['url'];
            $response = $responses[$batchIndex] ?? [
                'status' => 0,
                'content_type' => '',
                'body' => '',
                'location' => '',
                'error' => 'No response was returned by the cURL multi request.',
            ];
            $linksChecked++;
            if ($response['error'] !== '' || $response['status'] >= 400 || $response['status'] === 0) {
                $findings[] = [
                    'source_route' => (string)$target['source'],
                    'target_url' => $url,
                    'finding_type' => $response['error'] !== '' ? 'fetch_error' : 'http_error',
                    'http_status' => $response['status'] ?: null,
                    'details' => $response['error'] !== '' ? $response['error'] : 'The internal URL returned an HTTP error.',
                ];
                continue;
            }

            if ($response['status'] >= 300 && $response['status'] < 400 && $response['location'] !== '') {
                $redirectUrl = link_watchdog_resolve_internal_url($response['location'], $url, $siteBase);
                if ($redirectUrl !== null && !isset($seen[$redirectUrl]) && !isset($queued[$redirectUrl])) {
                    if (count($queue) < 1000) {
                        $queue[] = ['url' => $redirectUrl, 'source' => (string)$target['source']];
                        $queued[$redirectUrl] = true;
                    } else {
                        $queueTruncated = true;
                    }
                }
                continue;
            }
            if (stripos($response['content_type'], 'text/html') === false) {
                continue;
            }
            $pagesScanned++;
            foreach (link_watchdog_extract_internal_links($response['body'], $url, $siteBase) as $internalUrl) {
                if (!isset($seen[$internalUrl]) && !isset($queued[$internalUrl])) {
                    if (count($queue) < 1000) {
                        $queue[] = ['url' => $internalUrl, 'source' => (string)$target['source']];
                        $queued[$internalUrl] = true;
                    } else {
                        $queueTruncated = true;
                    }
                }
            }
        }
    }
    if ($queue !== [] || $queueTruncated) {
        $findings[] = [
            'source_route' => 'scan',
            'target_url' => $siteBase,
            'finding_type' => 'scan_limit',
            'http_status' => null,
            'details' => 'The scan reached its 250-URL safety limit. Run another scan to continue checking additional links.',
        ];
    }

    return ['findings' => $findings, 'pages_scanned' => $pagesScanned, 'links_checked' => $linksChecked];
}

function link_watchdog_record_error(PDO $pdo, string $type, string $message, ?int $runId = null): int
{
    $stmt = $pdo->prepare('INSERT INTO link_watchdog_errors (run_id,error_type,message) VALUES (?,?,?)');
    $stmt->execute([$runId, substr($type, 0, 40), substr($message, 0, 4000)]);
    return (int)$pdo->lastInsertId();
}

function link_watchdog_clear_test_errors(PDO $pdo): int
{
    $stmt = $pdo->prepare("DELETE FROM link_watchdog_errors WHERE error_type='test_capture'");
    $stmt->execute();
    return $stmt->rowCount();
}

function link_watchdog_run(PDO $pdo, string $type, ?int $actorId = null): array
{
    if (!in_array($type, ['full', 'static', 'auto'], true)) {
        throw new InvalidArgumentException('Choose a valid Link Watchdog scan type.');
    }
    $insertRun = $pdo->prepare('INSERT INTO link_watchdog_runs (run_type,status,started_by_user_id) VALUES (?,\'running\',?)');
    $insertRun->execute([$type, $actorId ?: null]);
    $runId = (int)$pdo->lastInsertId();

    try {
        $result = $type === 'static' ? link_watchdog_static_scan() : link_watchdog_full_scan();
        $pdo->beginTransaction();
        try {
            $insertFinding = $pdo->prepare(
                'INSERT INTO link_watchdog_findings (run_id,source_route,target_url,finding_type,http_status,details)
                 VALUES (?,?,?,?,?,?)'
            );
            foreach (array_slice($result['findings'], 0, 500) as $finding) {
                $insertFinding->execute([
                    $runId,
                    substr((string)$finding['source_route'], 0, 120),
                    substr((string)$finding['target_url'], 0, 1000),
                    substr((string)$finding['finding_type'], 0, 40),
                    $finding['http_status'],
                    substr((string)$finding['details'], 0, 2000),
                ]);
            }
            $status = $result['findings'] === [] ? 'passed' : 'issues';
            $updateRun = $pdo->prepare(
                'UPDATE link_watchdog_runs
                 SET status=?,completed_at=NOW(),pages_scanned=?,links_checked=?,findings_count=?
                 WHERE id=?'
            );
            $updateRun->execute([
                $status,
                (int)$result['pages_scanned'],
                (int)$result['links_checked'],
                count($result['findings']),
                $runId,
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
        return ['id' => $runId, 'status' => $status] + $result;
    } catch (Throwable $e) {
        $message = substr($e->getMessage(), 0, 2000);
        $failedRun = $pdo->prepare('UPDATE link_watchdog_runs SET status=\'failed\',completed_at=NOW(),error_message=? WHERE id=?');
        $failedRun->execute([$message, $runId]);
        link_watchdog_record_error($pdo, 'scan_failed', $message, $runId);
        error_log('Link Watchdog scan failed (' . $type . '): ' . $message);
        throw $e;
    }
}

function link_watchdog_run_error_capture_test(PDO $pdo): int
{
    $message = 'Intentional test: Link Watchdog error capture is working.';
    $errorId = link_watchdog_record_error($pdo, 'test_capture', $message);
    error_log('Link Watchdog test error capture: ' . $message);
    return $errorId;
}
