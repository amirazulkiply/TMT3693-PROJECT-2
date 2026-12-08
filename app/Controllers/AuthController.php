<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\User;
use App\Services\Auth;
use App\Services\UserValidator;
use PDOException;

/** AuthCtrl: registration, login and logout (Member 1 - Part 1 WIP). */
final class AuthController
{
    public function showRegister(): void
    {
        AuthMiddleware::guestOnly();
        View::render('auth/register', ['title' => 'Create your account', 'old' => [], 'errors' => []]);
    }

    public function register(): void
    {
        AuthMiddleware::guestOnly();

        $input = [];
        foreach (['full_name', 'email', 'contact_no', 'address', 'postcode', 'city', 'state', 'password', 'password_confirm'] as $k) {
            $input[$k] = Request::str($k);
        }

        [$clean, $errors] = UserValidator::registration($input);   // 1. server-side rules

        if (!isset($errors['email']) && User::emailExists($clean['email'])) {   // 2. unique email
            $errors['email'] = 'This email address is already registered.';
        }

        if ($errors) {
            $this->failRegister($clean, $errors);
        }

        try {
            $userId = User::create($clean, UserValidator::hash($input['password']));   // 3. hash + prepared INSERT
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {   // two people registered the same email at the same moment
                $this->failRegister($clean, ['email' => 'This email address is already registered.']);
            }
            throw $e;
        }

        Auth::login(User::findById($userId));   // 4. new session ID
        Session::flash('success', 'Welcome to KrafBorneo! Your account has been created.');
        if (Request::wantsJson()) {
            Response::json(['ok' => true, 'redirect' => '/dashboard'], 201);
        }
        Response::redirect('/dashboard');
    }

    private function failRegister(array $old, array $errors): never
    {
        unset($old['password'], $old['password_confirm']);
        if (Request::wantsJson()) {
            Response::json(['ok' => false, 'message' => 'Please correct the highlighted fields.', 'errors' => $errors], 422);
        }
        View::render('auth/register', ['title' => 'Create your account', 'old' => $old, 'errors' => $errors], 422);
        exit;
    }

    public function showLogin(): void
    {
        AuthMiddleware::guestOnly();
        View::render('auth/login', ['title' => 'Log in', 'old' => [], 'errors' => []]);
    }

    public function login(): void
    {
        AuthMiddleware::guestOnly();

        $email    = strtolower(trim(Request::str('email')));
        $password = Request::str('password');

        // TODO (Member 1 - Part 2): Wire LoginThrottle::isLocked() and LoginThrottle::record() (5 failed attempts -> 15-min HTTP 429 lockout)

        $user = ($email !== '' && strlen($email) <= 100) ? User::findByEmail($email) : null;

        // Always run password_verify, even for unknown emails, so timing does not reveal which emails exist.
        $hash  = $user['password_hash'] ?? Auth::DUMMY_HASH;
        $valid = password_verify($password, $hash) && $user !== null;

        if (!$valid) {
            // TODO (Member 1 - Part 2): Record failed attempt in login_attempts via LoginThrottle::record($email, $ip, false)
            $this->failLogin('Invalid email or password.', $email, 401);   // one generic message for every failure
        }
        if ($user['status'] !== 'active') {
            // TODO (Member 1 - Part 2): Record failed attempt for inactive account via LoginThrottle::record($email, $ip, false)
            $this->failLogin('This account is not active. Please contact the shop administrator.', $email, 403);
        }

        // Upgrade the hash silently if the cost setting has been raised since it was created.
        if (password_needs_rehash($user['password_hash'], PASSWORD_BCRYPT, ['cost' => (int) \App\Core\Config::get('BCRYPT_COST', '12')])) {
            User::updatePassword((int) $user['user_id'], UserValidator::hash($password));
        }

        // TODO (Member 1 - Part 2): Record successful login and reset failure counter via LoginThrottle::record($email, $ip, true)
        User::touchLogin((int) $user['user_id']);
        Auth::login($user);   // regenerates session ID and CSRF token

        $default = '/dashboard';   // TODO (Member 1 - Part 2): Redirect admin role to /admin once PlaceholderController is added
        $to      = Auth::pullIntended() ?? $default;
        if (Request::wantsJson()) {
            Response::json(['ok' => true, 'redirect' => $to]);
        }
        Response::redirect($to);
    }

    private function failLogin(string $message, string $email, int $status): never
    {
        if (Request::wantsJson()) {
            Response::json(['ok' => false, 'message' => $message], $status);
        }
        View::render('auth/login', [
            'title'  => 'Log in',
            'old'    => ['email' => $email],
            'errors' => ['form' => $message],
        ], $status);
        exit;
    }

    public function logout(): void
    {
        Auth::logout();   // destroys the session; CSRF was already verified by index.php
        Session::flash('success', 'You have been logged out.');
        Response::redirect('/');
    }
}
