<?php
declare(strict_types=1);

function app_health_check(callable $databaseProbe): array
{
    try {
        $databaseProbe();
        return [
            'http_status' => 200,
            'body' => ['status' => 'ok'],
        ];
    } catch (Throwable $e) {
        error_log('Application health check failed: ' . $e->getMessage());
        return [
            'http_status' => 503,
            'body' => ['status' => 'unavailable'],
        ];
    }
}
