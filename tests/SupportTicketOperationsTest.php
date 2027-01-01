<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/support-ticket-operations.php';

class SupportOrderLinkTestStatement extends PDOStatement
{
    public function __construct(private bool $orderBelongsToCustomer) {}

    public function execute(?array $params = null): bool
    {
        return is_array($params) && count($params) === 2;
    }

    public function fetchColumn(int $column = 0): mixed
    {
        return $this->orderBelongsToCustomer ? 1 : false;
    }
}

class SupportOrderLinkTestPDO extends PDO
{
    public int $prepareCalls = 0;

    public function __construct(private bool $orderBelongsToCustomer) {}

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $this->prepareCalls++;
        if (!str_contains($query, 'WHERE id=? AND user_id=? FOR UPDATE')) {
            throw new RuntimeException('Order link lookup must restrict both order and customer.');
        }
        return new SupportOrderLinkTestStatement($this->orderBelongsToCustomer);
    }
}

$now = 1767000000;
if (support_ticket_first_response_sla_state(date('Y-m-d H:i:s', $now + 60), null, $now) !== 'due') {
    throw new RuntimeException('An unexpired first-response SLA should be due, not overdue.');
}
if (support_ticket_first_response_sla_state(date('Y-m-d H:i:s', $now - 60), null, $now) !== 'overdue') {
    throw new RuntimeException('An unanswered expired SLA should be overdue.');
}
if (support_ticket_first_response_sla_state(date('Y-m-d H:i:s', $now + 60), date('Y-m-d H:i:s', $now), $now) !== 'met') {
    throw new RuntimeException('A staff response before the deadline should meet the SLA.');
}
if (support_ticket_first_response_sla_state(date('Y-m-d H:i:s', $now - 60), date('Y-m-d H:i:s', $now), $now) !== 'breached') {
    throw new RuntimeException('A staff response after the deadline should retain its breach status.');
}
if (support_ticket_first_response_sla_state(null, null, $now) !== 'unknown') {
    throw new RuntimeException('Missing SLA deadlines should be identified as unknown.');
}

$disputeFilter = support_ticket_staff_filter('disputes');
if (!str_contains($disputeFilter['where'], 't.order_id IS NOT NULL')
    || !str_contains($disputeFilter['where'], "t.category IN ('order','payment','returns')")
    || !str_contains($disputeFilter['where'], "t.status IN ('open','waiting_customer')")
    || $disputeFilter['params'] !== []
    || $disputeFilter['order'] !== 'ORDER BY t.updated_at ASC') {
    throw new RuntimeException('The dispute inbox must show only unresolved order-linked cases, oldest first.');
}

$openFilter = support_ticket_staff_filter('open');
if ($openFilter['where'] !== 'WHERE t.status=?'
    || $openFilter['params'] !== ['open']
    || $openFilter['order'] !== 'ORDER BY t.updated_at DESC') {
    throw new RuntimeException('Regular support status filters must preserve their existing behavior.');
}

$allFilter = support_ticket_staff_filter('all');
if ($allFilter['where'] !== ''
    || $allFilter['params'] !== []
    || !str_contains($allFilter['order'], "FIELD(t.status,'open','waiting_customer','resolved','closed')")) {
    throw new RuntimeException('The all-tickets filter must preserve status priority ordering.');
}

$orderPdo = new SupportOrderLinkTestPDO(true);
if (support_ticket_resolve_order_link($orderPdo, '', 'customer', 7) !== null || $orderPdo->prepareCalls !== 0) {
    throw new RuntimeException('Order links must remain optional.');
}
if (support_ticket_resolve_order_link($orderPdo, '42', 'customer', 7) !== 42) {
    throw new RuntimeException('A customer may link an order that belongs to their account.');
}
foreach ([
    [new SupportOrderLinkTestPDO(true), 'not-an-id', 'customer'],
    [new SupportOrderLinkTestPDO(true), '42', 'seller'],
    [new SupportOrderLinkTestPDO(false), '42', 'customer'],
] as [$pdoForInvalidLink, $orderInput, $role]) {
    try {
        support_ticket_resolve_order_link($pdoForInvalidLink, $orderInput, $role, 7);
        throw new RuntimeException('Invalid, non-customer, or foreign order links must be rejected.');
    } catch (InvalidArgumentException) {
    }
}

$migration = file_get_contents(__DIR__ . '/../bug-fix/migrations/030-support-ticket-operations.sql');
if (!is_string($migration)
    || !str_contains($migration, 'assigned_staff_user_id')
    || !str_contains($migration, 'first_response_due_at')
    || !str_contains($migration, 'INTERVAL 24 HOUR')) {
    throw new RuntimeException('The support operations migration must define assignment and the 24-hour SLA.');
}

$orderLinkMigration = file_get_contents(__DIR__ . '/../bug-fix/migrations/032-support-ticket-order-link.sql');
if (!is_string($orderLinkMigration)
    || !str_contains($orderLinkMigration, 'ADD COLUMN order_id INT UNSIGNED NULL')
    || !str_contains($orderLinkMigration, 'FOREIGN KEY (order_id) REFERENCES orders(id)')) {
    throw new RuntimeException('The support ticket order-link migration must add a nullable order reference.');
}

fwrite(STDOUT, "Support ticket operations checks passed.\n");
