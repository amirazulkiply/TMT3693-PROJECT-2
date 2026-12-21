<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Csrf;
use App\Core\Session;
use App\Models\User;

/** Who is logged in? Keeps only the user id in the session and reloads the row from the database. */
final class Auth
{
    /** Hash of a throw-away password, so a login for an unknown email takes about as long as a real one. */
    public const DUMMY_HASH = '$2y$12$IJUi0pdeGs/2ahRwN3vDxu34cDCTpGD5Uaa/iZUS7Ikr6IuHR4AOG';

    private static ?array $user = null;
    private static bool $loaded = false;

    public static function login(array $user): void
    {
        (new CartService())->onLogin((int) $user['user_id']);
        Session::regenerate();      // new session ID after login (session fixation defence)
        Csrf::rotate();             // new CSRF token as well
        $_SESSION['uid'] = (int) $user['user_id'];
        self::$user   = null;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        Session::destroy();
        self::$user   = null;
        self::$loaded = false;
    }

    /** Current user row, or null for guests and for suspended accounts. */
    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            if (isset($_SESSION['uid'])) {
                $u = User::findById((int) $_SESSION['uid']);
                if ($u && $u['status'] === 'active') {
                    self::$user = $u;
                } else {
                    unset($_SESSION['uid']);   // deleted or suspended since login
                }
            }
        }
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function hasRole(string $role): bool
    {
        $u = self::user();
        return $u !== null && $u['role'] === $role;
    }

    /** Remember the page a guest wanted, so login can send them back (internal paths only). */
    public static function rememberIntended(string $uri): void
    {
        $_SESSION['intended'] = $uri;
    }

    public static function pullIntended(): ?string
    {
        $uri = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        // accept only "/something": blocks //evil.com, /\evil.com, full URLs and header injection
        if (is_string($uri) && str_starts_with($uri, '/') && !str_starts_with($uri, '//')
            && !str_contains($uri, '\\') && !preg_match('/[\x00-\x1f\x7f]/', $uri)) {
            return $uri;
        }
        return null;
    }
}
