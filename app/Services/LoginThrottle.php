<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/** Blocks guessing: 5 failed logins for the same email + IP within 15 minutes locks that pair out. */
final class LoginThrottle
{
    private const MAX_FAILURES = 5;
    private const WINDOW_MIN   = 15;

    public static function isLocked(string $email, string $ip): bool
    {
        $st = Database::pdo()->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE email = ? AND ip_address = ? AND success = 0
               AND attempted_at > (NOW() - INTERVAL ' . self::WINDOW_MIN . ' MINUTE)'
        );
        $st->execute([$email, $ip]);
        return (int) $st->fetchColumn() >= self::MAX_FAILURES;
    }

    public static function record(string $email, string $ip, bool $success): void
    {
        $st = Database::pdo()->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?, ?, ?)');
        $st->execute([substr($email, 0, 100), $ip, $success ? 1 : 0]);
        if ($success) {
            $del = Database::pdo()->prepare('DELETE FROM login_attempts WHERE email = ? AND ip_address = ? AND success = 0');
            $del->execute([substr($email, 0, 100), $ip]);
        }
    }
}
