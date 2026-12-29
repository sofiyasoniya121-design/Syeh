<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/shipping/ShiprocketTracking.php';

function assertTrackingSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$payload = [
    'awb' => '19041424751540',
    'courier_name' => 'Delhivery Surface',
    'current_status' => 'IN TRANSIT',
    'current_timestamp' => '23 05 2023 11:43:52',
    'scans' => [
        [
            'date' => '23 05 2023 09:48:27',
            'activity' => 'In Transit - Shipment picked up',
            'location' => 'Roorkee Hub',
            'sr-status' => '42',
            'sr-status-label' => 'PICKED UP',
        ],
        [
            'date' => '23 05 2023 11:43:52',
            'activity' => 'In Transit - Shipment received at facility',
            'location' => 'Haridwar Hub',
            'sr-status' => '18',
            'sr-status-label' => 'IN TRANSIT',
        ],
    ],
];

$events = ShiprocketTracking::eventsFromWebhook($payload);
assertTrackingSame(2, count($events), 'Shiprocket scan events should be normalized.');
assertTrackingSame('19041424751540', $events[0]['awb'], 'The AWB should be retained for shipment matching.');
assertTrackingSame('2023-05-23 09:48:27', $events[0]['event_at'], 'Shiprocket local timestamps should be parsed.');
assertTrackingSame('23 May 2023 09:48', ShiprocketTracking::formatEventTime($events[0]['event_at']), 'Carrier scan times should display in India time.');
assertTrackingSame('dispatched', ShiprocketTracking::internalStatusForEvent($events[0]['status_label'], $events[0]['activity']), 'Pickup should advance the shipment to dispatched.');
assertTrackingSame('shipped', ShiprocketTracking::internalStatusForEvent($events[1]['status_label'], $events[1]['activity']), 'In-transit scans should advance the shipment to shipped.');
assertTrackingSame('out_for_delivery', ShiprocketTracking::internalStatusForEvent('OUT FOR DELIVERY', ''), 'Out-for-delivery scans should map to the matching stage.');
assertTrackingSame('delivered', ShiprocketTracking::internalStatusForEvent('DELIVERED', ''), 'Delivered scans should map to the final stage.');
assertTrackingSame(null, ShiprocketTracking::internalStatusForEvent('RTO DELIVERED', ''), 'Return-to-origin scans must not mark the customer delivery as complete.');
assertTrackingSame(null, ShiprocketTracking::internalStatusForEvent('UNDELIVERED', ''), 'Undelivered scans must not mark the customer delivery as complete.');
assertTrackingSame(null, ShiprocketTracking::normalizeAwb('bad awb'), 'Invalid AWBs must be rejected.');
assertTrackingSame([], ShiprocketTracking::eventsFromWebhook(['awb' => '19041424751540']), 'Webhooks without status scans should be rejected.');
assertTrackingSame($events[0]['event_key'], ShiprocketTracking::eventsFromWebhook($payload)[0]['event_key'], 'Duplicate webhook events must receive stable de-duplication keys.');

fwrite(STDOUT, "Shiprocket tracking checks passed.\n");
