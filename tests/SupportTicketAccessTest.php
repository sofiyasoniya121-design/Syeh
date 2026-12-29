<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertSupportAccess($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

assertSupportAccess(true, support_ticket_staff_can_manage(['role' => 'admin']), 'Admins must be able to manage support tickets.');
assertSupportAccess(true, support_ticket_staff_can_manage(['role' => 'super_admin']), 'Super admins must be able to manage support tickets.');
assertSupportAccess(true, support_ticket_staff_can_manage(['role' => 'manager']), 'Managers must be able to manage support tickets.');
assertSupportAccess(false, support_ticket_staff_can_manage(['role' => 'salesman']), 'Sales staff must not be able to access customer support tickets.');
assertSupportAccess(false, support_ticket_staff_can_manage(['role' => 'developer']), 'Developers must not be able to access customer support tickets.');
assertSupportAccess(false, support_ticket_staff_can_manage(['role' => 'financer']), 'Finance staff must not be able to access customer support tickets.');
assertSupportAccess(false, support_ticket_staff_can_manage(['role' => 'customer']), 'Customers must not access the staff inbox.');
assertSupportAccess(false, support_ticket_staff_can_manage(['role' => 'seller']), 'Sellers must not access the staff inbox.');
assertSupportAccess('manage_support', admin_panel_action_capability('reply_support_ticket'), 'Support replies must require the support capability.');
assertSupportAccess('manage_support', admin_panel_action_capability('update_support_ticket'), 'Support status changes must require the support capability.');
assertSupportAccess('manage_support', admin_panel_action_capability('assign_support_ticket'), 'Support assignments must require the support capability.');

fwrite(STDOUT, "Support ticket authorization checks passed.\n");
