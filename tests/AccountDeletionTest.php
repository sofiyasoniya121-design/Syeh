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

fwrite(STDOUT, "Account deletion safeguards passed.\n");
