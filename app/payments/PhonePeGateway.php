<?php
declare(strict_types=1);

require_once __DIR__ . '/PaymentGateway.php';

final class PhonePeGateway implements PaymentGateway
{
    public function initiate(array $order): array
    {
        $merchantId = env_value('PHONEPE_MERCHANT_ID');
        $saltKey = env_value('PHONEPE_SALT_KEY');
        if ($merchantId === '' || $saltKey === '') {
            return [
                'configured' => false,
                'message' => 'PhonePe credentials are not configured.',
            ];
        }

        return [
            'configured' => true,
            'provider' => 'PhonePe',
            'merchant_id' => $merchantId,
            'order' => $order,
        ];
    }

    public function verify(array $payload): bool
    {
        $saltKey = env_value('PHONEPE_SALT_KEY');
        $saltIndex = env_value('PHONEPE_SALT_INDEX', '1');
        if ($saltKey === '' || empty($payload['response']) || empty($payload['checksum'])) return false;

        $calculated = hash('sha256', $payload['response'] . '###' . $saltKey . $saltIndex);
        return hash_equals($calculated, $payload['checksum']);
    }
}
