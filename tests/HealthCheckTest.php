<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/health-check.php';

function assertHealthCheckSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$healthy = app_health_check(static function (): void {});
assertHealthCheckSame(200, $healthy['http_status'], 'A successful dependency probe should report healthy.');
assertHealthCheckSame(['status' => 'ok'], $healthy['body'], 'The healthy response should contain only a generic status.');

$unhealthy = app_health_check(static function (): void {
    throw new RuntimeException('private database connection detail');
});
assertHealthCheckSame(503, $unhealthy['http_status'], 'A failed dependency probe should report unavailable.');
assertHealthCheckSame(['status' => 'unavailable'], $unhealthy['body'], 'The failed response must not expose dependency details.');

fwrite(STDOUT, "Application health check checks passed.\n");
