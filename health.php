<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($method, ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    echo json_encode(['status' => 'method_not_allowed'], JSON_THROW_ON_ERROR);
    exit;
}

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/health-check.php';

$result = app_health_check(static function (): void {
    $probe = db()->query('SELECT 1');
    if ($probe === false || (string)$probe->fetchColumn() !== '1') {
        throw new RuntimeException('The database health query returned an unexpected result.');
    }
});

http_response_code($result['http_status']);
echo json_encode($result['body'], JSON_THROW_ON_ERROR);
