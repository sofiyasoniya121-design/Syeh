<?php
declare(strict_types=1);

function delivery_zone_storage_exists(PDO $pdo): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1'
    );
    $stmt->execute(['delivery_zones']);
    return (bool)$stmt->fetchColumn();
}

function delivery_zone_for_pincode(PDO $pdo, string $pincode): ?array
{
    if (!delivery_zone_storage_exists($pdo)) {
        return null;
    }

    $configuredZones = (int)$pdo->query('SELECT COUNT(*) FROM delivery_zones')->fetchColumn();
    if ($configuredZones === 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT id,zone_name,pincode_prefix,delivery_fee,free_delivery_threshold
         FROM delivery_zones
         WHERE is_active=1 AND LEFT(?,CHAR_LENGTH(pincode_prefix))=pincode_prefix
         ORDER BY CHAR_LENGTH(pincode_prefix) DESC,id DESC LIMIT 1'
    );
    $stmt->execute([$pincode]);
    $zone = $stmt->fetch(PDO::FETCH_ASSOC);
    return $zone ?: ['configured' => true, 'serviceable' => false];
}

function delivery_zone_is_match(array $zone): bool
{
    return !isset($zone['configured']) || !empty($zone['serviceable']);
}
