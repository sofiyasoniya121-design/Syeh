<?php
declare(strict_types=1);

require_once __DIR__ . '/../app/account-deletion.php';

function assertAccountDeletionSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message);
    }
}

assertAccountDeletionSame(true, account_deletion_confirmation_valid('DELETE'), 'The deletion confirmation must accept DELETE.');
assertAccountDeletionSame(true, account_deletion_confirmation_valid(' DELETE '), 'The deletion confirmation should trim whitespace.');
assertAccountDeletionSame(false, account_deletion_confirmation_valid('delete'), 'The deletion confirmation must be case-sensitive.');
assertAccountDeletionSame(false, account_deletion_confirmation_valid(''), 'The deletion confirmation must not be empty.');

foreach ([
    'delete_account_with_password',
    'permanently_anonymize_account',
    'permanently_delete_seller_by_admin',
    'permanently_delete_customer_by_admin',
] as $functionName) {
    if (!function_exists($functionName)) {
        throw new RuntimeException("Account deletion function {$functionName} must be globally available.");
    }
}

fwrite(STDOUT, "Account deletion safeguards passed.\n");
