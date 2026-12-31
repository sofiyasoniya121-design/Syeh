<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/link-watchdog.php';

class LinkWatchdogTestStatement extends PDOStatement
{
    public function __construct(private LinkWatchdogTestPDO $connection) {}

    public function execute(?array $params = null): bool
    {
        $this->connection->executedParams[] = $params ?? [];
        return true;
    }

    public function rowCount(): int
    {
        return 3;
    }
}

class LinkWatchdogTestPDO extends PDO
{
    public array $queries = [];
    public array $executedParams = [];

    public function __construct() {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->queries[] = $query;
        return new LinkWatchdogTestStatement($this);
    }
}

function env_value(string $key, string $default = ''): string
{
    $value = getenv($key);
    return $value !== false ? $value : $default;
}

function assertLinkWatchdogSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$registry = link_watchdog_page_registry();
$staticScan = link_watchdog_static_scan();
assertLinkWatchdogSame(count($registry), $staticScan['pages_scanned'], 'The static scan should check every registered page.');
assertLinkWatchdogSame([], $staticScan['findings'], 'Every registered page should exist and be routable.');

putenv('APP_URL=https://example.test/marketplace/');
assertLinkWatchdogSame('https://example.test/marketplace', link_watchdog_site_base(), 'APP_URL should normalize to its configured application base.');
putenv('APP_URL=https://user@example.test');
$invalidBaseRejected = false;
try {
    link_watchdog_site_base();
} catch (RuntimeException) {
    $invalidBaseRejected = true;
}
assertLinkWatchdogSame(true, $invalidBaseRejected, 'APP_URL credentials must be rejected before a scan.');
putenv('APP_URL');

$base = 'https://example.test/marketplace';
assertLinkWatchdogSame(
    'https://example.test/marketplace/shop',
    link_watchdog_resolve_internal_url('/marketplace/shop', 'https://example.test/marketplace/', $base),
    'Absolute same-origin links should resolve inside the configured application path.'
);
assertLinkWatchdogSame(
    'https://example.test/marketplace/terms',
    link_watchdog_resolve_internal_url('../terms', 'https://example.test/marketplace/policies/', $base),
    'Relative links should normalize dot segments.'
);
assertLinkWatchdogSame(
    'https://example.test/marketplace?page=shop',
    link_watchdog_resolve_internal_url('/marketplace/?page=shop&token=private', 'https://example.test/marketplace/', $base),
    'Only the non-sensitive route query should be retained.'
);
assertLinkWatchdogSame(null, link_watchdog_resolve_internal_url('https://other.test/shop', 'https://example.test/marketplace/', $base), 'External links must not be fetched.');
assertLinkWatchdogSame(null, link_watchdog_resolve_internal_url('/outside', 'https://example.test/marketplace/', $base), 'Links outside the configured application path must not be fetched.');
assertLinkWatchdogSame(null, link_watchdog_resolve_internal_url('javascript:alert(1)', 'https://example.test/marketplace/', $base), 'Executable schemes must not be fetched.');

$links = link_watchdog_extract_internal_links(
    '<a href="/marketplace/shop">Shop</a><a href="https://external.test">External</a><img src="/marketplace/assets/logo.svg">',
    'https://example.test/marketplace/',
    $base
);
assertLinkWatchdogSame(
    ['https://example.test/marketplace/shop', 'https://example.test/marketplace/assets/logo.svg'],
    $links,
    'HTML scanning should retain only unique same-site links and assets.'
);

$deleteTestPdo = new LinkWatchdogTestPDO();
assertLinkWatchdogSame(3, link_watchdog_clear_test_errors($deleteTestPdo), 'The cleanup should report how many test entries were removed.');
assertLinkWatchdogSame(
    ["DELETE FROM link_watchdog_errors WHERE error_type='test_capture'"],
    $deleteTestPdo->queries,
    'The cleanup must delete only intentional test_capture rows from the Watchdog error table.'
);

fwrite(STDOUT, "Link Watchdog checks passed.\n");
