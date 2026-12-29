<?php
declare(strict_types=1);

function auth_portal_from_request(
    string $requestUri,
    string $page,
    string $role,
    string $explicitPortal
): string {
    $path = strtolower((string)(parse_url($requestUri, PHP_URL_PATH) ?? ''));
    if (preg_match('~(?:^|/)admin/login/?$~', $path) === 1) {
        return 'admin';
    }
    if (preg_match('~(?:^|/)seller/login/?$~', $path) === 1) {
        return 'seller';
    }

    $page = strtolower(trim($page));
    $role = strtolower(trim($role));
    if ($page === 'admin-two-factor') {
        if (in_array($explicitPortal, ['customer', 'seller', 'admin'], true)) {
            return $explicitPortal;
        }
        return match ($role) {
            'customer' => 'customer',
            'seller' => 'seller',
            default => 'admin',
        };
    }
    if (in_array($page, ['admin-dashboard', 'super-admin-dashboard', 'link-watchdog', 'content-manager'], true)) {
        return 'admin';
    }
    if ($page === 'seller-dashboard') {
        return 'seller';
    }
    if ($page === 'role-login' && in_array($role, ['admin', 'seller'], true)) {
        return $role;
    }
    if ($page === 'otp' && in_array($role, ['admin', 'seller'], true)) {
        return $role;
    }
    if (in_array($explicitPortal, ['customer', 'seller', 'admin'], true)) {
        return $explicitPortal;
    }

    return 'customer';
}

function auth_portal_session_name(string $portal): string
{
    return match ($portal) {
        'seller' => 'AE_SELLER_SESSION',
        'admin' => 'AE_ADMIN_SESSION',
        default => (string)(ini_get('session.name') ?: 'PHPSESSID'),
    };
}

function auth_portal_roles(string $portal): array
{
    return match ($portal) {
        'seller' => ['seller'],
        'admin' => ['admin', 'super_admin', 'manager', 'salesman', 'developer', 'financer'],
        default => ['customer'],
    };
}

function auth_portal_login_candidate(array $candidates, array $expectedRoles, string $password): ?array
{
    $expectedCandidateExists = false;
    $alternateCandidate = null;
    foreach ($candidates as $candidate) {
        $role = strtolower(trim((string)($candidate['role'] ?? '')));
        if (in_array($role, $expectedRoles, true)) {
            $expectedCandidateExists = true;
            if (($candidate['status'] ?? '') === 'active'
                && password_verify($password, (string)($candidate['password_hash'] ?? ''))) {
                return $candidate;
            }
        } elseif ($alternateCandidate === null
            && ($candidate['status'] ?? '') === 'active'
            && password_verify($password, (string)($candidate['password_hash'] ?? ''))) {
            $alternateCandidate = $candidate;
        }
    }

    return $expectedCandidateExists ? null : $alternateCandidate;
}
