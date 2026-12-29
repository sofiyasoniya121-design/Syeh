<?php
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/shipping/ShiprocketTracking.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function respond(int $status, array $body): never
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    respond(405, ['error' => 'Method not allowed.']);
}

$webhookToken = env_value('SHIPROCKET_WEBHOOK_TOKEN');
if (strlen($webhookToken) < 32) {
    respond(503, ['error' => 'Tracking webhook is not configured.']);
}
$providedToken = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? ''));
if ($providedToken === '' || !hash_equals($webhookToken, $providedToken)) {
    respond(401, ['error' => 'Unauthorized.']);
}

$contentType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
if ($contentType !== 'application/json') {
    respond(415, ['error' => 'JSON is required.']);
}
$input = fopen('php://input', 'rb');
if ($input === false) {
    respond(400, ['error' => 'Request body is unavailable.']);
}
$body = stream_get_contents($input, 262145);
fclose($input);
if (!is_string($body) || strlen($body) > 262144) {
    respond(413, ['error' => 'Request is too large.']);
}
try {
    $payload = json_decode($body, true, 64, JSON_THROW_ON_ERROR);
} catch (JsonException) {
    respond(400, ['error' => 'Invalid JSON.']);
}
if (!is_array($payload)) {
    respond(400, ['error' => 'Invalid webhook payload.']);
}
if (!ShiprocketTracking::eventsFromWebhook($payload)) {
    respond(422, ['error' => 'An AWB and at least one carrier status are required.']);
}

try {
    ShiprocketTracking::ingest(db(), $payload);
    respond(200, ['received' => true]);
} catch (Throwable $e) {
    error_log('Delivery tracking webhook failed: ' . get_class($e));
    respond(500, ['error' => 'Tracking update could not be processed.']);
}
