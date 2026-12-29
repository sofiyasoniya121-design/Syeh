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

function delete_customer_account(PDO $pdo, int $userId, string $password): void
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
            || strtolower((string)$account['role']) !== 'customer'
            || (string)$account['status'] !== 'active') {
            throw new RuntimeException('Only an active customer account can be deleted here.');
        }
        if (!password_verify($password, (string)$account['password_hash'])) {
            throw new InvalidArgumentException('Current password is incorrect.');
        }

        foreach ([
            'addresses',
            'wishlist',
            'customer_cart_items',
            'user_notification_preferences',
        ] as $tableName) {
            if (account_deletion_table_exists($pdo, $tableName)) {
                $delete = $pdo->prepare("DELETE FROM {$tableName} WHERE user_id=?");
                $delete->execute([$userId]);
            }
        }

        $delete = $pdo->prepare(
            'UPDATE users SET name=?,email=NULL,mobile=NULL,password_hash=?,status=?,auth_version=auth_version+1,email_verified=0,mobile_verified=0 WHERE id=?'
        );
        $delete->execute([
            'Deleted Account',
            password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'blocked',
            $userId,
        ]);

        $pdo->commit();
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $exception;
    }
}
