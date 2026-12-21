<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\Auth;

/**
 * Role-based access control (RBAC). Call one of these at the TOP of every protected controller action,
 * including fetch()/JSON endpoints. Hiding a button or a link is NOT access control.
 */
final class AuthMiddleware
{
    /** Guests are sent to /login (JSON callers get 401). Returns the logged-in user row. */
    public static function requireLogin(): array
    {
        $user = Auth::user();
        if ($user !== null) {
            return $user;
        }
        if (Request::wantsJson()) {
            Response::json(['ok' => false, 'message' => 'Please log in to continue.', 'login_url' => '/login'], 401);
        }
        if (Request::method() === 'GET') {
            Auth::rememberIntended($_SERVER['REQUEST_URI'] ?? '/');
        }
        Session::flash('info', 'Please log in to continue.');
        Response::redirect('/login');
    }

    /** Logged in AND holding the given role ('admin' or 'member'); otherwise HTTP 403. */
    public static function requireRole(string $role): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== $role) {
            Response::error(403, 'You do not have permission to open this page.');
        }
        return $user;
    }

    /** Only guests may open login/register; logged-in users go to their dashboard. */
    public static function guestOnly(): void
    {
        $user = Auth::user();
        if ($user !== null) {
            Response::redirect($user['role'] === 'admin' ? '/admin' : '/dashboard');
        }
    }
}
