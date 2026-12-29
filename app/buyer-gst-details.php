<?php
declare(strict_types=1);

function normalize_buyer_gst_invoice_details(array $input): array
{
    $values = [];
    foreach (['buyer_gstin', 'buyer_business_name', 'buyer_business_address'] as $field) {
        if (isset($input[$field]) && !is_scalar($input[$field])) {
            throw new InvalidArgumentException('Enter GST invoice details as plain text.');
        }
        $values[$field] = trim((string)($input[$field] ?? ''));
    }

    $gstin = strtoupper((string)preg_replace('/\s+/', '', $values['buyer_gstin']));
    $businessName = $values['buyer_business_name'];
    $businessAddress = $values['buyer_business_address'];
    if ($gstin === '' && $businessName === '' && $businessAddress === '') {
        return [
            'buyer_gstin' => null,
            'buyer_business_name' => null,
            'buyer_business_address' => null,
        ];
    }

    if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $gstin)) {
        throw new InvalidArgumentException('Enter a structurally valid 15-character GSTIN, or leave all business invoice fields empty.');
    }
    if ($businessName === '' || strlen($businessName) > 180
        || $businessAddress === '' || strlen($businessAddress) > 1000
        || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $businessName . $businessAddress)) {
        throw new InvalidArgumentException('Enter a business name and registered address of up to 1,000 characters for the GST invoice.');
    }

    return [
        'buyer_gstin' => $gstin,
        'buyer_business_name' => $businessName,
        'buyer_business_address' => $businessAddress,
    ];
}

function buyer_gst_invoice_columns_missing(PDOException $exception): bool
{
    $sqlState = (string)($exception->errorInfo[0] ?? $exception->getCode());
    $driverCode = (int)($exception->errorInfo[1] ?? 0);
    $message = strtolower($exception->getMessage());
    $referencesBuyerColumn = str_contains($message, 'buyer_gstin')
        || str_contains($message, 'buyer_business_name')
        || str_contains($message, 'buyer_business_address');

    return $referencesBuyerColumn && ($sqlState === '42S22' || $driverCode === 1054);
}
