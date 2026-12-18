<?php
/**
 * Verify an account password and transparently upgrade a legacy plaintext value.
 *
 * Existing hashes use password_verify(). A legacy plaintext value is accepted
 * only once and immediately replaced with password_hash().
 */
function canteen_verify_and_upgrade_password($conn, array &$account, string $plainPassword, string $table = 'users'): bool
{
    $allowedTables = ['users', 'admins', 'admin'];
    if (!in_array($table, $allowedTables, true)) {
        return false;
    }

    $storedPassword = (string)($account['password'] ?? '');
    if ($storedPassword === '') {
        return false;
    }

    if (password_verify($plainPassword, $storedPassword)) {
        return true;
    }

    if (!hash_equals($storedPassword, $plainPassword)) {
        return false;
    }

    $accountId = (int)($account['id'] ?? 0);
    if (!$conn || $accountId <= 0) {
        return false;
    }

    $newHash = password_hash($plainPassword, PASSWORD_DEFAULT);
    if ($newHash === false) {
        return false;
    }

    $stmt = $conn->prepare("UPDATE `{$table}` SET `password` = ? WHERE `id` = ?");
    if (!$stmt) {
        return false;
    }

    $stmt->bind_param('si', $newHash, $accountId);
    $updated = $stmt->execute();
    $stmt->close();

    if (!$updated) {
        return false;
    }

    $account['password'] = $newHash;
    return true;
}
