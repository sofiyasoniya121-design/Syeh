<?php
declare(strict_types=1);

require_once __DIR__ . '/PaymentGateway.php';
require_once __DIR__ . '/CashfreePaymentRecords.php';

final class CashfreeGateway implements PaymentGateway
{
    private const API_BASE = 'https://sandbox.cashfree.com/pg';
    private const API_VERSION = '2026-01-01';

    public function isConfigured(): bool
    {
        return $this->isSandboxApiConfigured()
            && $this->returnBaseUrl() !== null;
    }

    public function isSandboxApiConfigured(): bool
    {
        return env_value('CASHFREE_MODE') === 'sandbox'
            && env_value('CASHFREE_APP_ID') !== ''
            && env_value('CASHFREE_SECRET_KEY') !== ''
            && function_exists('curl_init');
    }

    public function initiate(array $order): array
    {
        if (!$this->isConfigured()) {
            return [
                'configured' => false,
                'message' => 'Cashfree sandbox requires sandbox credentials and a local return URL.',
            ];
        }

        $orderId = (string)($order['order_id'] ?? '');
        $amount = filter_var($order['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        $name = trim((string)($order['customer_name'] ?? ''));
        $email = trim((string)($order['customer_email'] ?? ''));
        $phone = preg_replace('/\D/', '', (string)($order['customer_phone'] ?? ''));
        $expiresAt = (string)($order['expires_at'] ?? '');
        $expiresTimestamp = strtotime($expiresAt);

        if (!preg_match('/^[A-Za-z0-9_-]{3,45}$/D', $orderId)
            || $amount === false
            || $amount <= 0
            || $name === ''
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen((string)$phone) !== 10
            || $expiresTimestamp === false
            || $expiresTimestamp <= time()) {
            throw new InvalidArgumentException('Cashfree order details are invalid.');
        }

        $response = $this->request('POST', '/orders', [
            'order_id' => $orderId,
            'order_amount' => round((float)$amount, 2),
            'order_currency' => 'INR',
            'customer_details' => [
                'customer_id' => $orderId,
                'customer_name' => function_exists('mb_substr') ? mb_substr($name, 0, 100, 'UTF-8') : substr($name, 0, 100),
                'customer_email' => $email,
                'customer_phone' => $phone,
            ],
            'order_meta' => [
                'return_url' => $this->returnUrl($orderId),
            ],
            'order_expiry_time' => date(DATE_ATOM, $expiresTimestamp),
        ], $this->uuidV4());

        $paymentSessionId = trim((string)($response['payment_session_id'] ?? ''));
        if ($paymentSessionId === '' || (string)($response['order_id'] ?? '') !== $orderId) {
            throw new RuntimeException('Cashfree did not return a valid payment session.');
        }

        return [
            'configured' => true,
            'provider' => 'Cashfree',
            'order_id' => $orderId,
            'payment_session_id' => $paymentSessionId,
        ];
    }

    public function verify(array $payload): bool
    {
        $orderId = (string)($payload['order_id'] ?? '');
        $expectedAmount = filter_var($payload['amount'] ?? null, FILTER_VALIDATE_FLOAT);
        if (!preg_match('/^[A-Za-z0-9_-]{3,45}$/D', $orderId) || $expectedAmount === false) {
            return false;
        }

        $order = $this->fetchOrder($orderId);
        $payments = CashfreePaymentRecords::fromProvider($this->fetchPayments($orderId), $orderId);
        return (string)($order['order_id'] ?? '') === $orderId
            && (string)($order['order_status'] ?? '') === 'PAID'
            && strtoupper((string)($order['order_currency'] ?? '')) === 'INR'
            && round((float)($order['order_amount'] ?? -1), 2) === round((float)$expectedAmount, 2)
            && CashfreePaymentRecords::hasVerifiedCapturedPayment($payments, (float)$expectedAmount);
    }

    public function fetchOrder(string $orderId): array
    {
        if (!$this->isSandboxApiConfigured()) {
            throw new RuntimeException('Cashfree sandbox API credentials are not configured.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{3,45}$/D', $orderId)) {
            throw new InvalidArgumentException('Cashfree order ID is invalid.');
        }

        return $this->request('GET', '/orders/' . rawurlencode($orderId));
    }

    public function fetchPayments(string $orderId): array
    {
        if (!$this->isSandboxApiConfigured()) {
            throw new RuntimeException('Cashfree sandbox API credentials are not configured.');
        }
        if (!preg_match('/^[A-Za-z0-9_-]{3,45}$/D', $orderId)) {
            throw new InvalidArgumentException('Cashfree order ID is invalid.');
        }

        $payments = $this->request('GET', '/orders/' . rawurlencode($orderId) . '/payments');
        foreach ($payments as $payment) {
            if (!is_array($payment)) {
                throw new RuntimeException('Cashfree returned an invalid payment list.');
            }
        }

        return array_values($payments);
    }

    public function returnUrl(string $orderId): string
    {
        $baseUrl = $this->returnBaseUrl();
        if ($baseUrl === null) {
            throw new RuntimeException('Cashfree sandbox requires a local return URL.');
        }

        return rtrim($baseUrl, '/') . '/index.php?' . http_build_query([
            'page' => 'checkout',
            'cashfree_order_id' => $orderId,
        ]);
    }

    private function returnBaseUrl(): ?string
    {
        $baseUrl = trim(env_value('CASHFREE_RETURN_BASE_URL'));
        if ($baseUrl === '') {
            return null;
        }

        $parts = parse_url($baseUrl);
        if (!is_array($parts)
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower((string)$parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])) {
            return null;
        }

        $host = strtolower(trim((string)$parts['host'], '[]'));
        $isLoopback = in_array($host, ['localhost', '127.0.0.1', '::1'], true)
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.test');
        $productionHost = 'alienterprise.co.in';
        $isProductionHost = $host === $productionHost || str_ends_with($host, '.' . $productionHost);
        $requestHost = (string)($_SERVER['HTTP_HOST'] ?? '');
        $requestParts = $requestHost !== '' ? parse_url('http://' . $requestHost) : false;
        $requestHostname = is_array($requestParts) ? strtolower(trim((string)($requestParts['host'] ?? ''), '[]')) : '';
        $requestScheme = strtolower((string)($_SERVER['REQUEST_SCHEME'] ?? (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https' : 'http')));
        $returnScheme = strtolower((string)$parts['scheme']);
        $returnPort = (int)($parts['port'] ?? ($returnScheme === 'https' ? 443 : 80));
        $requestPort = is_array($requestParts) ? (int)($requestParts['port'] ?? ($requestScheme === 'https' ? 443 : 80)) : 0;
        if ((!$isLoopback && $returnScheme !== 'https')
            || $isProductionHost
            || $host !== $requestHostname
            || $returnScheme !== $requestScheme
            || $returnPort !== $requestPort) {
            return null;
        }

        return rtrim($baseUrl, '/');
    }

    private function request(string $method, string $path, ?array $body = null, ?string $idempotencyKey = null): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for Cashfree sandbox payments.');
        }

        $headers = [
            'Content-Type: application/json',
            'x-api-version: ' . self::API_VERSION,
            'x-client-id: ' . env_value('CASHFREE_APP_ID'),
            'x-client-secret: ' . env_value('CASHFREE_SECRET_KEY'),
        ];
        if ($idempotencyKey !== null) {
            $headers[] = 'x-idempotency-key: ' . $idempotencyKey;
        }

        $handle = curl_init(self::API_BASE . $path);
        if ($handle === false) {
            throw new RuntimeException('Cashfree request could not be initialized.');
        }

        curl_setopt_array($handle, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, json_encode($body, JSON_THROW_ON_ERROR));
        }

        $responseBody = curl_exec($handle);
        $statusCode = (int)curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        $curlError = curl_error($handle);
        curl_close($handle);

        if ($responseBody === false) {
            error_log('Cashfree API request failed: ' . $curlError);
            throw new RuntimeException('Cashfree sandbox is temporarily unavailable.');
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            error_log('Cashfree API returned HTTP ' . $statusCode . '.');
            throw new RuntimeException('Cashfree sandbox rejected the payment request.');
        }

        try {
            $decoded = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Cashfree returned an invalid response.', 0, $e);
        }
        if (!is_array($decoded)) {
            throw new RuntimeException('Cashfree returned an invalid response.');
        }

        return $decoded;
    }

    private function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex = bin2hex($bytes);

        return substr($hex, 0, 8) . '-' . substr($hex, 8, 4) . '-' . substr($hex, 12, 4) . '-' . substr($hex, 16, 4) . '-' . substr($hex, 20);
    }
}
