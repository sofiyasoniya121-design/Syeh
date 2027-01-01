<?php
declare(strict_types=1);

function support_ticket_first_response_sla_state(?string $dueAt, ?string $firstResponseAt, ?int $now = null): string
{
    $dueTimestamp = $dueAt !== null ? strtotime($dueAt) : false;
    if ($dueTimestamp === false) {
        return 'unknown';
    }

    if ($firstResponseAt !== null) {
        $responseTimestamp = strtotime($firstResponseAt);
        if ($responseTimestamp === false) {
            return 'unknown';
        }
        return $responseTimestamp <= $dueTimestamp ? 'met' : 'breached';
    }

    return $dueTimestamp <= ($now ?? time()) ? 'overdue' : 'due';
}

function support_ticket_staff_filter(string $filter): array
{
    if ($filter === 'all') {
        return [
            'where' => '',
            'params' => [],
            'order' => "ORDER BY FIELD(t.status,'open','waiting_customer','resolved','closed'),t.updated_at DESC",
        ];
    }

    if ($filter === 'disputes') {
        return [
            'where' => "WHERE t.order_id IS NOT NULL AND t.category IN ('order','payment','returns') AND t.status IN ('open','waiting_customer')",
            'params' => [],
            'order' => 'ORDER BY t.updated_at ASC',
        ];
    }

    return [
        'where' => 'WHERE t.status=?',
        'params' => [$filter],
        'order' => 'ORDER BY t.updated_at DESC',
    ];
}

function support_ticket_resolve_order_link(PDO $pdo, mixed $orderIdInput, string $userRole, int $userId): ?int
{
    if (!is_scalar($orderIdInput) && $orderIdInput !== null) {
        throw new InvalidArgumentException('Choose a valid order or leave the order field empty.');
    }
    $orderIdInput = trim((string)$orderIdInput);
    if ($orderIdInput === '') {
        return null;
    }
    if ($userRole !== 'customer') {
        throw new InvalidArgumentException('Only customers can link their own order to a support request.');
    }

    $orderId = filter_var($orderIdInput, FILTER_VALIDATE_INT);
    if (!is_int($orderId) || $orderId < 1) {
        throw new InvalidArgumentException('Choose a valid order or leave the order field empty.');
    }

    $ownedOrder = $pdo->prepare('SELECT id FROM orders WHERE id=? AND user_id=? FOR UPDATE');
    $ownedOrder->execute([$orderId, $userId]);
    if (!$ownedOrder->fetchColumn()) {
        throw new InvalidArgumentException('Choose an order from your own account.');
    }

    return $orderId;
}
