<?php
declare(strict_types=1);

final class ShiprocketServiceability
{
    private const API_BASE = 'https://apiv2.shiprocket.in/v1/external';

    private Closure $transport;

    public function __construct(
        private string $email,
        private string $password,
        ?Closure $transport = null
    ) {
        $this->transport = $transport ?? Closure::fromCallable([$this, 'request']);
    }

    public static function fromEnvironment(): self
    {
        return new self(env_value('SHIPROCKET_API_EMAIL'), env_value('SHIPROCKET_API_PASSWORD'));
    }

    public function quote(string $pickupPostcode, string $deliveryPostcode, float $weightKg, bool $cod): array
    {
        $pickupPostcode = trim($pickupPostcode);
        $deliveryPostcode = trim($deliveryPostcode);
        if (!preg_match('/^\d{6}$/D', $pickupPostcode)
            || !preg_match('/^\d{6}$/D', $deliveryPostcode)) {
            throw new InvalidArgumentException('Enter valid six-digit pickup and delivery PIN codes.');
        }
        if (!is_finite($weightKg) || $weightKg < 0.01 || $weightKg > 1000) {
            throw new InvalidArgumentException('Package weight must be between 0.01 and 1000 kg.');
        }
        if ($this->email === '' || $this->password === '') {
            throw new RuntimeException('Shiprocket quote service is not configured.');
        }

        $login = ($this->transport)('POST', '/auth/login', null, [
            'email' => $this->email,
            'password' => $this->password,
        ]);
        $token = $login['token'] ?? null;
        if (!is_string($token) || $token === '' || strlen($token) > 8192) {
            throw new RuntimeException('Shiprocket authentication did not return a valid token.');
        }

        $query = http_build_query([
            'pickup_postcode' => $pickupPostcode,
            'delivery_postcode' => $deliveryPostcode,
            'weight' => number_format($weightKg, 3, '.', ''),
            'cod' => $cod ? 1 : 0,
        ], '', '&', PHP_QUERY_RFC3986);
        $response = ($this->transport)('GET', '/courier/serviceability/?' . $query, $token, null);
        $responseData = $response['data'] ?? null;
        $companies = is_array($responseData) ? ($responseData['available_courier_companies'] ?? null) : null;
        if (!is_array($companies)) {
            throw new RuntimeException('Shiprocket returned an invalid courier quote response.');
        }

        $quotes = [];
        foreach ($companies as $company) {
            if (!is_array($company)) {
                continue;
            }
            $id = filter_var($company['courier_company_id'] ?? null, FILTER_VALIDATE_INT);
            $name = $company['courier_name'] ?? null;
            if ($id === false || $id < 1 || !is_string($name) || trim($name) === '') {
                continue;
            }
            $quotes[] = [
                'courier_company_id' => $id,
                'courier_name' => trim($name),
                'rate' => self::money($company['rate'] ?? null),
                'freight_charge' => self::money($company['freight_charge'] ?? null),
                'cod_charges' => self::money($company['cod_charges'] ?? null),
                'estimated_delivery' => self::plainText($company['etd'] ?? null, 80),
            ];
        }
        return $quotes;
    }

    private function request(string $method, string $path, ?string $token, ?array $body): array
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for Shiprocket quotes.');
        }
        $headers = ['Accept: application/json', 'Content-Type: application/json'];
        if ($token !== null) {
            $headers[] = 'Authorization: Bearer ' . $token;
        }
        $handle = curl_init(self::API_BASE . $path);
        if ($handle === false) {
            throw new RuntimeException('Shiprocket request could not be initialized.');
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
        curl_close($handle);

        if ($responseBody === false) {
            error_log('Shiprocket quote request failed at the transport layer.');
            throw new RuntimeException('Shiprocket courier quotes are temporarily unavailable.');
        }
        if ($statusCode < 200 || $statusCode >= 300) {
            error_log('Shiprocket quote request returned HTTP ' . $statusCode . '.');
            throw new RuntimeException('Shiprocket courier quotes are temporarily unavailable.');
        }
        try {
            $decoded = json_decode($responseBody, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new RuntimeException('Shiprocket returned an invalid quote response.', 0, $e);
        }
        if (!is_array($decoded)) {
            throw new RuntimeException('Shiprocket returned an invalid quote response.');
        }
        return $decoded;
    }

    private static function money($value): ?float
    {
        if (!is_numeric($value)) {
            return null;
        }
        $amount = (float)$value;
        return is_finite($amount) && $amount >= 0 ? round($amount, 2) : null;
    }

    private static function plainText($value, int $maxLength): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $text = trim((string)$value);
        if ($text === '' || strlen($text) > $maxLength * 4 || preg_match('//u', $text) !== 1) {
            return null;
        }
        if (function_exists('mb_substr')) {
            return mb_substr($text, 0, $maxLength, 'UTF-8');
        }
        return substr($text, 0, $maxLength);
    }
}
