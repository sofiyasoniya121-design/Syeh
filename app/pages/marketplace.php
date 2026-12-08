<?php
$requestedRole = strtolower(trim((string)($_GET['role'] ?? 'customer')));

if ($requestedRole === 'customer') {
    $filters = [];
    foreach (['q', 'category', 'sort', 'p'] as $key) {
        if (isset($_GET[$key]) && is_scalar($_GET[$key])) {
            $filters[$key] = (string)$_GET[$key];
        }
    }
    header('Location: ' . app_url('shop', $filters));
    exit;
}

if ($requestedRole === 'seller') {
    require_role(['seller'], 'seller-login');
    header('Location: ' . app_url('seller-dashboard'));
    exit;
}

if ($requestedRole === 'admin') {
    require_role(admin_panel_roles(), 'admin-login');
    header('Location: ' . app_url('admin-dashboard'));
    exit;
}

if (in_array($requestedRole, ['super_admin', 'superadmin', 'super-admin'], true)) {
    require_role(['admin', 'super_admin'], 'admin-login');
    header('Location: ' . app_url('admin-dashboard'));
    exit;
}

http_response_code(404);
echo '<section class="section"><div class="container"><h1>Page not found</h1></div></section>';
