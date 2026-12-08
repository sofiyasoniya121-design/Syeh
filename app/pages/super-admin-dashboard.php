<?php
require_role(['admin', 'super_admin'], 'admin-login');
$legacyQuery = ($_GET['export'] ?? '') === 'orders' ? ['export' => 'orders'] : [];
header('Location: ' . app_url('admin-dashboard', $legacyQuery), true, 302);
exit;
