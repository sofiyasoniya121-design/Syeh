<?php
declare(strict_types=1);

function account_deletion_confirmation_valid(string $confirmation): bool
{
    return trim($confirmation) === 'DELETE';
}

function account_deletion_table_exists(PDO $pdo, string $tableName): bool
{
    $stmt = $pdo->prepare(
        'SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=? LIMIT 1'
    );
    $stmt->execute([$tableName]);
    return (bool)$stmt->fetchColumn();
}

function permanently_anonymize_account(PDO $pdo, int $userId, ?string $role = null): void
{
    $lock = $pdo->prepare('SELECT id,role,status,name,email,mobile FROM users WHERE id=? LIMIT 1 FOR UPDATE');
    $lock->execute([$userId]);
    $account = $lock->fetch(PDO::FETCH_ASSOC);
    if (!$account) {
        throw new RuntimeException('Account was not found.');
    }

    $resolvedRole = strtolower($role ?? (string)$account['role']);
    if (!in_array($resolvedRole, ['customer', 'seller'], true)
        || strtolower((string)$account['role']) !== $resolvedRole) {
        throw new RuntimeException('Only customer or seller accounts can be permanently deleted.');
    }
    if ((string)$account['name'] === 'Deleted Account'
        && $account['email'] === null
        && $account['mobile'] === null) {
        throw new RuntimeException('This account has already been permanently deleted.');
    }

    foreach ([
        'addresses',
        'wishlist',
        'customer_cart_items',
        'user_notification_preferences',
        'admin_two_factor',
        'login_otp_challenges',
        'password_resets',
    ] as $tableName) {
        if (account_deletion_table_exists($pdo, $tableName)) {
            $delete = $pdo->prepare("DELETE FROM {$tableName} WHERE user_id=?");
            $delete->execute([$userId]);
        }
    }

    if ($resolvedRole === 'seller') {
        $vendorLookup = $pdo->prepare('SELECT id FROM vendors WHERE user_id=? LIMIT 1');
        $vendorLookup->execute([$userId]);
        $vendorId = filter_var($vendorLookup->fetchColumn(), FILTER_VALIDATE_INT);
        if ($vendorId !== false && $vendorId > 0) {
            $vendorUpdate = $pdo->prepare(
                "UPDATE vendors SET shop_name='Deleted Seller',shop_description=NULL,gstin=NULL,pan=NULL,phone='Deleted Account',address='Deleted Account',city=NULL,state=NULL,pincode=NULL,store_open=0,status='suspended' WHERE id=?"
            );
            $vendorUpdate->execute([$vendorId]);
            if (account_deletion_table_exists($pdo, 'vendor_bank_accounts')) {
                $deleteBankDetails = $pdo->prepare('DELETE FROM vendor_bank_accounts WHERE vendor_id=?');
                $deleteBankDetails->execute([$vendorId]);
            }
            $deleteListings = $pdo->prepare(
                "UPDATE products SET status='deleted',deleted_at=COALESCE(deleted_at,NOW()) WHERE vendor_id=?"
            );
            $deleteListings->execute([$vendorId]);
        }
    }

    $update = $pdo->prepare(
        'UPDATE users SET name=?,email=NULL,mobile=NULL,password_hash=?,status=?,auth_version=auth_version+1,email_verified=0,mobile_verified=0 WHERE id=?'
    );
    $update->execute([
        'Deleted Account',
        password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
        'blocked',
        $userId,
    ]);
}

function delete_account_with_password(PDO $pdo, int $userId, string $password): void
{
    if ($userId < 1) {
        throw new InvalidArgumentException('A valid account is required.');
    }
    if ($password === '') {
        throw new InvalidArgumentException('Enter your current password.');
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare(
            'SELECT id,role,status,password_hash FROM users WHERE id=? LIMIT 1 FOR UPDATE'
        );
        $lock->execute([$userId]);
        $account = $lock->fetch(PDO::FETCH_ASSOC);
        if (!$account
            || !in_array(strtolower((string)$account['role']), ['customer', 'seller'], true)
            || (string)$account['status'] !== 'active') {
            throw new RuntimeException('Only an active customer or seller account can be permanently deleted here.');
        }
        if (!password_verify($password, (string)$account['password_hash'])) {
            throw new InvalidArgumentException('Current password is incorrect.');
        }

        permanently_anonymize_account($pdo, $userId, (string)$account['role']);
        $pdo->commit();
        audit_log(strtolower((string)$account['role']) . '_account_deleted');
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function delete_customer_account(PDO $pdo, int $userId, string $password): void
{
    delete_account_with_password($pdo, $userId, $password);
}

function permanently_delete_seller_by_admin(PDO $pdo, int $vendorId, int $actorId): void
{
    if ($vendorId < 1) {
        throw new InvalidArgumentException('A valid seller is required.');
    }

    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT user_id FROM vendors WHERE id=? LIMIT 1 FOR UPDATE');
        $lock->execute([$vendorId]);
        $userId = filter_var($lock->fetchColumn(), FILTER_VALIDATE_INT);
        if ($userId === false || $userId < 1) {
            throw new RuntimeException('Seller was not found.');
        }

        permanently_anonymize_account($pdo, $userId, 'seller');
        $pdo->commit();
        audit_log('seller_account_permanently_deleted', ['vendor_id' => $vendorId, 'actor_id' => $actorId]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}

function permanently_delete_customer_by_admin(PDO $pdo, int $userId, int $actorId): void
{
    if ($userId < 1) {
        throw new InvalidArgumentException('A valid customer is required.');
    }

    $pdo->beginTransaction();
    try {
        permanently_anonymize_account($pdo, $userId, 'customer');
        $pdo->commit();
        audit_log('customer_account_permanently_deleted', ['user_id' => $userId, 'actor_id' => $actorId]);
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
