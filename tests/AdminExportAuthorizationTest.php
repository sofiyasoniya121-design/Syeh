<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

function assertSameValue($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

$admin = ['role' => 'admin'];
$manager = ['role' => 'manager'];
$salesman = ['role' => 'salesman'];
$financer = ['role' => 'financer'];

assertSameValue(true, admin_panel_can($admin, 'export_orders'), 'Admins should be able to export orders.');
assertSameValue(false, admin_panel_can($manager, 'export_orders'), 'Managers must not export order data.');
assertSameValue(false, admin_panel_can($salesman, 'export_orders'), 'Sales staff must not export order data.');
assertSameValue(true, admin_panel_can($financer, 'export_orders'), 'Finance staff should be able to export orders.');
assertSameValue('manage_commissions', admin_panel_action_capability('update_commission'), 'Commission updates must require the commission capability.');
assertSameValue(false, admin_panel_can($manager, (string)admin_panel_action_capability('update_commission')), 'Managers must not change commissions.');
assertSameValue(true, admin_panel_can($financer, (string)admin_panel_action_capability('update_commission')), 'Finance staff should be able to manage commissions.');
assertSameValue('manage_products', admin_panel_action_capability('create_admin_product'), 'Creating store products must require product-management access.');
assertSameValue('manage_products', admin_panel_action_capability('edit_admin_product'), 'Editing store products must require product-management access.');
assertSameValue(true, admin_panel_can($manager, (string)admin_panel_action_capability('edit_admin_product')), 'Product managers should be able to edit store products.');
assertSameValue(false, admin_panel_can($salesman, (string)admin_panel_action_capability('edit_admin_product')), 'Sales staff must not edit store products.');
assertSameValue('delete_accounts', admin_panel_action_capability('permanent_delete_customer'), 'Permanent customer deletion must require the dedicated account-deletion capability.');
assertSameValue('delete_accounts', admin_panel_action_capability('permanent_delete_seller'), 'Permanent seller deletion must require the dedicated account-deletion capability.');
assertSameValue(false, admin_panel_can($manager, 'delete_accounts'), 'Managers must not permanently delete customer or seller accounts.');
assertSameValue(true, admin_panel_can($admin, 'delete_accounts'), 'Admins should be able to permanently delete customer or seller accounts.');

$input = [
    '=1+1',
    '+SUM(A1:A2)',
    '-1',
    '@command',
    "\t=1+1",
    "\n@command",
    'ordinary text',
    125,
];
$expected = [
    "'=1+1",
    "'+SUM(A1:A2)",
    "'-1",
    "'@command",
    "'\t=1+1",
    "'\n@command",
    'ordinary text',
    125,
];
assertSameValue($expected, neutralize_csv_formula_values($input), 'Formula-leading CSV values should be neutralized without changing safe values.');

fwrite(STDOUT, "Admin export authorization and CSV safety checks passed.\n");
