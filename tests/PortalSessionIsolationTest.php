<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/portal-context.php';
require_once __DIR__ . '/../app/bootstrap.php';

function assertPortalContextSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

assertPortalContextSame(
    'admin',
    auth_portal_from_request('/admin/login', 'role-login', 'admin', ''),
    'The admin sign-in route must select the admin session.'
);
assertPortalContextSame(
    'seller',
    auth_portal_from_request('/seller/login', 'role-login', 'seller', ''),
    'The seller sign-in route must select the seller session.'
);
assertPortalContextSame(
    'admin',
    auth_portal_from_request('/admin-dashboard', 'admin-dashboard', '', ''),
    'Legacy admin dashboard routes must still select the admin session.'
);
assertPortalContextSame(
    'admin',
    auth_portal_from_request('/?page=admin-two-factor&portal=admin&role=manager', 'admin-two-factor', 'manager', 'admin'),
    'Administrative two-factor verification must use the admin session.'
);
assertPortalContextSame(
    'seller',
    auth_portal_from_request('/?page=admin-two-factor&portal=seller&role=seller', 'admin-two-factor', 'seller', 'seller'),
    'Seller two-factor verification must use the seller session.'
);
assertPortalContextSame(
    'customer',
    auth_portal_from_request('/?page=admin-two-factor&role=customer', 'admin-two-factor', 'customer', ''),
    'Customer two-factor verification must use the customer session.'
);
assertPortalContextSame(
    'seller',
    auth_portal_from_request('/account?portal=seller', 'account', '', 'seller'),
    'Shared pages must respect the selected seller portal.'
);
assertPortalContextSame(
    'customer',
    auth_portal_from_request('/seller', 'vendor-register', '', ''),
    'Seller applications remain in the customer portal.'
);
assertPortalContextSame(
    true,
    count(array_unique([
        auth_portal_session_name('customer'),
        auth_portal_session_name('seller'),
        auth_portal_session_name('admin'),
    ])) === 3,
    'Customer, seller, and admin authentication must use distinct session cookies.'
);
assertPortalContextSame(
    (string)(ini_get('session.name') ?: 'PHPSESSID'),
    auth_portal_session_name('customer'),
    'The customer portal must retain the server-configured session cookie name.'
);
assertPortalContextSame(
    ['seller'],
    auth_portal_roles('seller'),
    'Seller account lookup must be restricted to seller roles.'
);
assertPortalContextSame(
    ['customer'],
    auth_portal_roles('customer'),
    'Customer account lookup must be restricted to customer roles.'
);
assertPortalContextSame(
    ['admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer'],
    auth_portal_roles('admin'),
    'Admin account lookup must be restricted to administrative roles.'
);

$customer = [
    'role' => 'customer',
    'status' => 'active',
    'password_hash' => password_hash('customer-secret', PASSWORD_DEFAULT),
];
$seller = [
    'role' => 'seller',
    'status' => 'active',
    'password_hash' => password_hash('seller-secret', PASSWORD_DEFAULT),
];
assertPortalContextSame(
    'seller',
    auth_portal_login_candidate([$customer, $seller], ['seller'], 'seller-secret')['role'] ?? null,
    'A shared identity must authenticate only the account for the selected portal.'
);
assertPortalContextSame(
    null,
    auth_portal_login_candidate([$customer, $seller], ['customer'], 'seller-secret'),
    'A password for another portal must not authenticate when the selected portal account exists.'
);
assertPortalContextSame(
    'seller',
    auth_portal_login_candidate([$seller], ['customer'], 'seller-secret')['role'] ?? null,
    'A correct password on the wrong login page may direct the user to its matching portal.'
);

$sessionDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ae-portal-session-' . bin2hex(random_bytes(8));
if (!mkdir($sessionDirectory)) {
    throw new RuntimeException('Could not create the temporary session-isolation test directory.');
}
$originalSessionName = session_name();
$originalSavePath = session_save_path();
$originalStrictMode = ini_get('session.use_strict_mode');
$sessionIds = [
    'customer' => bin2hex(random_bytes(16)),
    'seller' => bin2hex(random_bytes(16)),
    'admin' => bin2hex(random_bytes(16)),
];
try {
    session_save_path($sessionDirectory);
    ini_set('session.use_strict_mode', '0');
    foreach ($sessionIds as $portal => $sessionId) {
        session_name(auth_portal_session_name($portal));
        session_id($sessionId);
        if (!session_start()) {
            throw new RuntimeException('Could not start a test session for ' . $portal . '.');
        }
        $_SESSION['user_id'] = match ($portal) {
            'customer' => 101,
            'seller' => 202,
            default => 303,
        };
        session_write_close();
    }
    foreach ($sessionIds as $portal => $sessionId) {
        session_name(auth_portal_session_name($portal));
        session_id($sessionId);
        if (!session_start()) {
            throw new RuntimeException('Could not reopen a test session for ' . $portal . '.');
        }
        $expectedUserId = match ($portal) {
            'customer' => 101,
            'seller' => 202,
            default => 303,
        };
        assertPortalContextSame($expectedUserId, $_SESSION['user_id'] ?? null, 'One portal must not overwrite another portal session.');
        session_write_close();
    }
} finally {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_abort();
    }
    session_name($originalSessionName);
    session_save_path($originalSavePath);
    ini_set('session.use_strict_mode', (string)$originalStrictMode);
    foreach (scandir($sessionDirectory) ?: [] as $entry) {
        if ($entry !== '.' && $entry !== '..') {
            unlink($sessionDirectory . DIRECTORY_SEPARATOR . $entry);
        }
    }
    rmdir($sessionDirectory);
}

$activePortal = 'admin';
$_SERVER['SCRIPT_NAME'] = 'index.php';
assertPortalContextSame('/account?portal=admin', app_url('account'), 'Admin links must retain the admin portal context.');
assertPortalContextSame(
    '/account?section=security&portal=admin',
    app_url('account', ['section' => 'security']),
    'Admin two-factor settings must retain the admin session.'
);
assertPortalContextSame('/seller-dashboard?portal=seller', app_url('seller-dashboard'), 'Seller dashboard links must retain the seller portal context.');
assertPortalContextSame('/admin/login?portal=admin', app_url('admin-login'), 'Admin login links must select the admin portal.');
assertPortalContextSame('/login', app_url('login'), 'Customer login links must remain in the customer portal.');
assertPortalContextSame('/?page=admin-two-factor&portal=admin', app_url('', ['page' => 'admin-two-factor']), 'Admin two-factor links must retain the admin session.');
$activePortal = 'seller';
assertPortalContextSame(
    '/account?section=security&portal=seller',
    app_url('account', ['section' => 'security']),
    'Seller two-factor settings must retain the seller session.'
);
assertPortalContextSame(
    '/?page=admin-two-factor&role=seller&portal=seller',
    app_url('', ['page' => 'admin-two-factor', 'role' => 'seller']),
    'Seller two-factor challenges must retain the seller session.'
);
$activePortal = 'customer';
assertPortalContextSame(
    '/account?section=security',
    app_url('account', ['section' => 'security']),
    'Customer two-factor settings must use the customer session.'
);
assertPortalContextSame(
    '/?page=admin-two-factor&role=customer',
    app_url('', ['page' => 'admin-two-factor', 'role' => 'customer']),
    'Customer two-factor challenges must use the customer session.'
);
$activePortal = 'admin';
assertPortalContextSame('/account', app_url('account', [], false), 'Canonical/public URLs must omit portal session parameters.');

fwrite(STDOUT, "Portal session isolation checks passed.\n");
