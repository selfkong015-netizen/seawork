<?php
/**
 * Verifies current password hashes and safely upgrades a verified legacy
 * plaintext value using compare-and-swap. The raw value is never returned or
 * logged. Authentication is denied if the upgrade cannot be persisted.
 */
function seawork_verify_and_upgrade_password(mysqli $conn, string $table, int $userId, string $storedPassword, string $providedPassword): bool
{
    $allowedTables = ['iuesrs', 'iadmins'];
    if (!in_array($table, $allowedTables, true) || $userId <= 0 || $storedPassword === '' || $providedPassword === '') {
        return false;
    }

    if (password_verify($providedPassword, $storedPassword)) {
        return true;
    }

    // Only permit the one-time compatibility path for values that PHP does not
    // recognize as a password hash, and require an exact constant-time match.
    $hashInfo = password_get_info($storedPassword);
    if (($hashInfo['algo'] ?? null) !== null && ($hashInfo['algo'] ?? 0) !== 0) {
        return false;
    }
    // Unknown dollar-prefixed encodings may be hashes from another runtime;
    // fail closed rather than treating their encoded form as a raw password.
    if (str_starts_with($storedPassword, '$')) {
        return false;
    }
    if (!hash_equals($storedPassword, $providedPassword)) {
        return false;
    }

    $newHash = password_hash($providedPassword, PASSWORD_DEFAULT);
    if ($newHash === false) {
        return false;
    }

    $idColumn = $table === 'iadmins' ? 'admin_id' : 'user_id';
    $stmt = $conn->prepare("UPDATE `$table` SET password = ? WHERE `$idColumn` = ? AND BINARY password = BINARY ? LIMIT 1");
    if (!$stmt) {
        error_log('SEAWORK legacy password upgrade could not be prepared.');
        return false;
    }
    $stmt->bind_param('sis', $newHash, $userId, $storedPassword);
    $executed = $stmt->execute();
    $upgraded = $executed && $stmt->affected_rows === 1;
    $stmt->close();
    if ($upgraded) {
        return true;
    }

    // Another concurrent login may have already upgraded the same credential.
    $check = $conn->prepare("SELECT password FROM `$table` WHERE `$idColumn` = ? LIMIT 1");
    if (!$check) {
        return false;
    }
    $check->bind_param('i', $userId);
    if (!$check->execute()) {
        $check->close();
        return false;
    }
    $check->bind_result($currentHash);
    $found = $check->fetch();
    $check->close();
    return $found && is_string($currentHash) && password_verify($providedPassword, $currentHash);
}
