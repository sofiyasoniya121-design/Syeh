<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$source = file_get_contents(__DIR__ . '/../app/pages/admin-dashboard.php');
if ($source === false) {
    throw new RuntimeException('Admin dashboard source could not be read.');
}

if (!str_contains($source, '<details class="admin-menu-section" open>')) {
    throw new RuntimeException('All Admin menu sections must be visible by default.');
}
foreach ([
    '$adminMenuSections',
    'Dashboard',
    'Catalog',
    'Sellers',
    'Orders & Support',
    'Customers & Marketing',
    'Staff & Settings',
    'database-migrations',
    'admin-menu-section',
] as $required) {
    if (!str_contains($source, $required)) {
        throw new RuntimeException('Nested admin menu safeguard is missing: ' . $required);
    }

    $rolePermissions = admin_panel_role_permissions();
    if (($rolePermissions['salesman'] ?? []) !== ['manage_orders']) {
        throw new RuntimeException('Salesman role permissions were changed unexpectedly.');
    }
    if (!in_array('manage_support', $rolePermissions['manager'] ?? [], true)) {
        throw new RuntimeException('Manager support permission is missing from the audit matrix.');
    }
}

fwrite(STDOUT, "Nested admin menu safeguards passed.\n");
