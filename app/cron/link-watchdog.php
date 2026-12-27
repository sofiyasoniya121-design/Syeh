<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../link-watchdog.php';

$connection = null;
$lockAcquired = false;
$exitCode = 0;
try {
    $connection = db();
    $lock = $connection->prepare('SELECT GET_LOCK(?,0)');
    $lock->execute(['alien_enterprise_link_watchdog_auto']);
    $lockAcquired = (int)$lock->fetchColumn() === 1;
    if (!$lockAcquired) {
        fwrite(STDOUT, "Link Watchdog auto-audit skipped; another scan is already running.\n");
    } else {
        $run = link_watchdog_run($connection, 'auto');
        fwrite(STDOUT, sprintf(
            "Link Watchdog auto-audit %d completed: %s, %d pages, %d links, %d findings.\n",
            $run['id'],
            $run['status'],
            $run['pages_scanned'],
            $run['links_checked'],
            count($run['findings'])
        ));
        if ($run['status'] === 'failed') {
            $exitCode = 1;
        }
    }
} catch (Throwable $e) {
    error_log('Link Watchdog cron failed: ' . $e->getMessage());
    fwrite(STDERR, "Link Watchdog auto-audit failed. See the server error log.\n");
    $exitCode = 1;
} finally {
    if ($lockAcquired && $connection instanceof PDO) {
        $release = $connection->prepare('SELECT RELEASE_LOCK(?)');
        $release->execute(['alien_enterprise_link_watchdog_auto']);
    }
}
exit($exitCode);
