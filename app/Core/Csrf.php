<?php
declare(strict_types=1);

namespace App\Core;

/** CSRF protection: one random token per session, checked on every POST (form field or X-CSRF-Token header). */
final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['csrf'])) {
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf'];
    }

    /** Hidden input to place inside every <form method="post">. */
    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verifyRequest(): bool
    {
        $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        return is_string($sent) && $sent !== ''
            && isset($_SESSION['csrf'])
            && hash_equals((string) $_SESSION['csrf'], $sent);
    }

    public static function rotate(): void
    {
        unset($_SESSION['csrf']);
    }
}
