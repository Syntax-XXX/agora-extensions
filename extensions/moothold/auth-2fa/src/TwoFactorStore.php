<?php

namespace Moothold\auth_2fa\Extension;

require_once __DIR__ . '/Totp.php';

/** Per-user 2FA state in table user_2fa (user_id, secret, enabled, last_counter, backup_codes JSON of sha256 hashes, created_at). */
final class TwoFactorStore
{
    private static function db(): \Moothold\Core\Database { return \Moothold\Core\Database::getInstance(); }

    public static function row(int $userId): ?array
    {
        $rows = self::db()->select('user_2fa', [], ['user_id' => $userId]);
        return $rows ? $rows[0] : null;
    }

    public static function isEnabled(int $userId): bool
    {
        $row = self::row($userId);
        return $row !== null && (int)($row['enabled'] ?? 0) === 1;
    }

    /** Starts a setup: stores a fresh not-yet-enabled secret and returns it. */
    public static function begin(int $userId): string
    {
        if (self::isEnabled($userId)) { throw new \RuntimeException('2FA already enabled'); }
        $secret = Totp::generateSecret();
        $data = ['secret' => $secret, 'enabled' => 0, 'last_counter' => 0, 'backup_codes' => '[]'];
        if (self::row($userId) !== null) {
            self::db()->update('user_2fa', $data, ['user_id' => $userId]);
        } else {
            self::db()->insert('user_2fa', $data + ['user_id' => $userId, 'created_at' => date('Y-m-d H:i:s')]);
        }
        return $secret;
    }

    public static function secret(int $userId): ?string
    {
        $row = self::row($userId);
        return $row ? (string)$row['secret'] : null;
    }

    /** Confirms the setup with a valid code. Returns the plain backup codes (shown once) or null. */
    public static function enable(int $userId, string $code): ?array
    {
        $row = self::row($userId);
        if (!$row || (int)$row['enabled'] !== 0) { return null; }
        $counter = Totp::verify((string)$row['secret'], $code);
        if ($counter === null) { return null; }
        $plain = []; $hashes = [];
        for ($i = 0; $i < 8; $i++) {
            $h = bin2hex(random_bytes(5));
            $c = substr($h, 0, 5) . '-' . substr($h, 5, 5);
            $plain[] = $c; $hashes[] = hash('sha256', $c);
        }
        self::db()->update('user_2fa', ['enabled' => 1, 'last_counter' => $counter, 'backup_codes' => json_encode($hashes)], ['user_id' => $userId]);
        return $plain;
    }

    public static function disable(int $userId): void
    {
        self::db()->deleteWhere('user_2fa', ['user_id' => $userId]);
    }

    /** A valid TOTP code (each time step usable once) or an unused backup code (consumed). */
    public static function verifyLogin(int $userId, string $code): bool
    {
        $row = self::row($userId);
        if (!$row || (int)$row['enabled'] !== 1) { return false; }
        $code = strtolower(trim($code));
        if (preg_match('/^[0-9 ]{6,7}$/', $code)) {
            $counter = Totp::verify((string)$row['secret'], $code);
            if ($counter !== null && $counter > (int)$row['last_counter']) {
                self::db()->update('user_2fa', ['last_counter' => $counter], ['user_id' => $userId]);
                return true;
            }
            return false;
        }
        if (preg_match('/^[0-9a-f]{5}-[0-9a-f]{5}$/', $code)) {
            $hash = hash('sha256', $code);
            $stored = json_decode((string)$row['backup_codes'], true);
            if (!is_array($stored)) { return false; }
            $keep = []; $found = false;
            foreach ($stored as $h) {
                if (!$found && hash_equals((string)$h, $hash)) { $found = true; continue; }
                $keep[] = $h;
            }
            if ($found) { self::db()->update('user_2fa', ['backup_codes' => json_encode($keep)], ['user_id' => $userId]); }
            return $found;
        }
        return false;
    }
}
