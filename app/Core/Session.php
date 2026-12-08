<?php
declare(strict_types=1);

namespace App\Core;

/** Secure session handling: strict mode, HttpOnly + SameSite cookie, idle timeout, regeneration. */
final class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

        ini_set('session.use_strict_mode', '1');   // refuse session IDs the server did not create (anti fixation)
        ini_set('session.use_only_cookies', '1');  // never accept the ID from the URL
        session_name('KBSESSID');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $idle = (int) Config::get('SESSION_IDLE_MINUTES', '30') * 60;
        if (isset($_SESSION['last_activity']) && (time() - (int) $_SESSION['last_activity']) > $idle) {
            $_SESSION = [];
            session_regenerate_id(true);
            self::flash('info', 'Your session expired because you were inactive. Please log in again.');
        }
        $_SESSION['last_activity'] = time();
    }

    /** New session ID, old one deleted. Call after login/registration and password change. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Destroy the current session completely and start a fresh anonymous one. */
    public static function destroy(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
        self::start();
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function pullFlash(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }
}
