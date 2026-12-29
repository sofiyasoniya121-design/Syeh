<?php
declare(strict_types=1);

final class ShiprocketTracking
{
    private const STAGES = [
        'order_placed' => 0,
        'dispatched' => 1,
        'shipped' => 2,
        'out_for_delivery' => 3,
        'delivered' => 4,
    ];

    public static function normalizeAwb($value): ?string
    {
        if (!is_string($value) && !is_int($value)) {
            return null;
        }
        $awb = strtoupper(trim((string)$value));
        return preg_match('/^[A-Z0-9][A-Z0-9._\/-]{2,99}$/D', $awb) === 1 ? $awb : null;
    }

    public static function eventsFromWebhook(array $payload): array
    {
        $awb = self::normalizeAwb($payload['awb'] ?? null);
        if ($awb === null) {
            return [];
        }

        $courier = self::text($payload['courier_name'] ?? null, 120);
        $scans = is_array($payload['scans'] ?? null) ? array_slice(array_values($payload['scans']), -100) : [];
        $events = [];
        foreach ($scans as $scan) {
            if (!is_array($scan)) {
                continue;
            }
            $label = self::text($scan['sr-status-label'] ?? $scan['status_label'] ?? $scan['status'] ?? null, 120);
            $activity = self::text($scan['activity'] ?? null, 500);
            if ($label === null && $activity === null) {
                continue;
            }
            $label ??= $activity;
            $activity ??= $label;
            $events[] = self::event(
                $awb,
                $courier,
                self::text($scan['sr-status'] ?? $scan['status_code'] ?? null, 60),
                $label,
                $activity,
                self::text($scan['location'] ?? null, 255),
                self::eventTime($scan['date'] ?? $scan['timestamp'] ?? null)
            );
        }

        $currentLabel = self::text($payload['current_status'] ?? $payload['shipment_status'] ?? null, 120);
        $lastScanLabel = $events ? (string)$events[array_key_last($events)]['status_label'] : '';
        if ($currentLabel !== null && (!$events || strcasecmp($lastScanLabel, $currentLabel) !== 0)) {
            $events[] = self::event(
                $awb,
                $courier,
                self::text($payload['current_status_id'] ?? $payload['shipment_status_id'] ?? null, 60),
                $currentLabel,
                $currentLabel,
                null,
                self::eventTime($payload['current_timestamp'] ?? null)
            );
        }

        usort($events, static function (array $left, array $right): int {
            return strcmp((string)($left['event_at'] ?? ''), (string)($right['event_at'] ?? ''));
        });
        return $events;
    }

    public static function internalStatusForEvent(string $statusLabel, string $activity): ?string
    {
        $text = strtoupper(trim($statusLabel . ' ' . $activity));
        $text = preg_replace('/[^A-Z0-9]+/', ' ', $text) ?? '';
        if (preg_match('/\b(RTO|RETURN|UNDELIVERED|CANCEL(?:LED|ED)?|DELIVERY FAILED)\b/', $text) === 1) {
            return null;
        }
        if (str_contains($text, 'OUT FOR DELIVERY')) {
            return 'out_for_delivery';
        }
        if (preg_match('/\bDELIVERED\b/', $text) === 1) {
            return 'delivered';
        }
        if (preg_match('/\b(PICKED UP|PICKUP DONE)\b/', $text) === 1) {
            return 'dispatched';
        }
        if (preg_match('/\b(IN TRANSIT|SHIPPED)\b/', $text) === 1) {
            return 'shipped';
        }
        return null;
    }

    public static function stageRank(string $status): int
    {
        return self::STAGES[$status] ?? -1;
    }

    public static function formatEventTime($value): ?string
    {
        $value = self::text($value, 64);
        if ($value === null) {
            return null;
        }
        try {
            return (new DateTimeImmutable($value, new DateTimeZone('Asia/Kolkata')))->format('d M Y H:i');
        } catch (Throwable) {
            return null;
        }
    }

    public static function ingest(PDO $pdo, array $payload): array
    {
        $events = self::eventsFromWebhook($payload);
        if (!$events) {
            return ['matched' => false, 'events_saved' => 0];
        }
        $awb = $events[0]['awb'];
        $lookup = $pdo->prepare('SELECT id,order_id FROM order_shipments WHERE UPPER(TRIM(tracking_id))=? LIMIT 2');
        $lookup->execute([$awb]);
        $matches = $lookup->fetchAll(PDO::FETCH_ASSOC);
        if (count($matches) !== 1) {
            return ['matched' => false, 'events_saved' => 0];
        }

        $shipmentId = (int)$matches[0]['id'];
        $orderId = (int)$matches[0]['order_id'];
        $pdo->beginTransaction();
        try {
            $orderLock = $pdo->prepare('SELECT id FROM orders WHERE id=? FOR UPDATE');
            $orderLock->execute([$orderId]);
            if (!$orderLock->fetchColumn()) {
                throw new RuntimeException('Shipment order was not found.');
            }
            $shipmentLock = $pdo->prepare('SELECT id,order_id,status,tracking_id FROM order_shipments WHERE id=? AND UPPER(TRIM(tracking_id))=? FOR UPDATE');
            $shipmentLock->execute([$shipmentId, $awb]);
            $shipment = $shipmentLock->fetch(PDO::FETCH_ASSOC);
            if (!$shipment) {
                $pdo->rollBack();
                return ['matched' => false, 'events_saved' => 0];
            }

            $insertTrackingEvent = $pdo->prepare(
                'INSERT IGNORE INTO shiprocket_tracking_events (shipment_id,awb,event_key,courier_name,status_code,status_label,activity,location,event_at) VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $insertShipmentEvent = $pdo->prepare(
                'INSERT INTO order_shipment_events (shipment_id,status,tracking_id,note,changed_by_user_id) VALUES (?,?,?,?,NULL)'
            );
            $currentStatus = (string)$shipment['status'];
            $saved = 0;
            foreach ($events as $event) {
                $insertTrackingEvent->execute([
                    $shipmentId,
                    $awb,
                    $event['event_key'],
                    $event['courier_name'],
                    $event['status_code'],
                    $event['status_label'],
                    $event['activity'],
                    $event['location'],
                    $event['event_at'],
                ]);
                if ($insertTrackingEvent->rowCount() !== 1) {
                    continue;
                }
                $saved++;
                $nextStatus = self::internalStatusForEvent($event['status_label'], $event['activity']);
                if ($nextStatus === null
                    || in_array($currentStatus, ['cancelled', 'returned', 'refunded'], true)
                    || self::stageRank($nextStatus) <= self::stageRank($currentStatus)) {
                    continue;
                }

                $timestampColumn = [
                    'dispatched' => 'dispatched_at',
                    'shipped' => 'shipped_at',
                    'out_for_delivery' => 'out_for_delivery_at',
                    'delivered' => 'delivered_at',
                ][$nextStatus];
                $updateShipment = $pdo->prepare("UPDATE order_shipments SET status=?,{$timestampColumn}=COALESCE({$timestampColumn},COALESCE(?,NOW())) WHERE id=?");
                $updateShipment->execute([$nextStatus, $event['event_at'], $shipmentId]);

                $note = $event['activity'];
                if ($event['location'] !== null) {
                    $note .= ' · ' . $event['location'];
                }
                $note = self::text($note, 1000) ?? $event['status_label'];
                $insertShipmentEvent->execute([$shipmentId, $nextStatus, $awb, $note]);
                $currentStatus = $nextStatus;
            }

            if ($currentStatus === 'delivered') {
                $remaining = $pdo->prepare("SELECT COUNT(*) FROM order_shipments WHERE order_id=? AND status NOT IN ('delivered','cancelled','returned','refunded')");
                $remaining->execute([$orderId]);
                if ((int)$remaining->fetchColumn() === 0) {
                    $completeOrder = $pdo->prepare("UPDATE orders SET order_status='delivered' WHERE id=? AND order_status NOT IN ('cancelled','returned','refunded')");
                    $completeOrder->execute([$orderId]);
                }
            }

            $pdo->commit();
            return ['matched' => true, 'events_saved' => $saved];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    private static function event(
        string $awb,
        ?string $courier,
        ?string $statusCode,
        string $statusLabel,
        string $activity,
        ?string $location,
        ?string $eventAt
    ): array {
        $eventKey = hash('sha256', implode("\n", [
            $awb,
            (string)$eventAt,
            (string)$statusCode,
            $statusLabel,
            $activity,
            (string)$location,
        ]));
        return [
            'awb' => $awb,
            'event_key' => $eventKey,
            'courier_name' => $courier,
            'status_code' => $statusCode,
            'status_label' => $statusLabel,
            'activity' => $activity,
            'location' => $location,
            'event_at' => $eventAt,
        ];
    }

    private static function eventTime($value): ?string
    {
        $value = self::text($value, 64);
        if ($value === null) {
            return null;
        }
        $timezone = new DateTimeZone('Asia/Kolkata');
        foreach (['!d m Y H:i:s', '!Y-m-d H:i:s', '!Y-m-d\TH:i:sP', '!Y-m-d\TH:i:s.uP'] as $format) {
            $date = DateTimeImmutable::createFromFormat($format, $value, $timezone);
            $errors = DateTimeImmutable::getLastErrors();
            if ($date !== false && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $date->setTimezone($timezone)->format('Y-m-d H:i:s');
            }
        }
        try {
            return (new DateTimeImmutable($value, $timezone))->setTimezone($timezone)->format('Y-m-d H:i:s');
        } catch (Throwable) {
            return null;
        }
    }

    private static function text($value, int $maxLength): ?string
    {
        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return null;
        }
        $value = trim((string)$value);
        if ($value === '' || strlen($value) > $maxLength * 4 || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $value) === 1 || preg_match('//u', $value) !== 1) {
            return null;
        }
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $maxLength, 'UTF-8');
        }
        if (strlen($value) > $maxLength) {
            $value = substr($value, 0, $maxLength);
            while ($value !== '' && preg_match('//u', $value) !== 1) {
                $value = substr($value, 0, -1);
            }
        }
        return $value;
    }
}
