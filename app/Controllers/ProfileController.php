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

/** ProfileCtrl: members edit their own details and change their password. */
final class ProfileController
{
    public function edit(): void
    {
        $user = AuthMiddleware::requireLogin();
        View::render('profile/edit', [
            'title' => 'My profile', 'user' => $user,
            'old' => $user, 'errors' => [], 'pwErrors' => [],
        ]);
    }

    public function update(): void
    {
        $user  = AuthMiddleware::requireLogin();
        $input = [];
        foreach (['full_name', 'contact_no', 'address', 'postcode', 'city', 'state'] as $k) {
            $input[$k] = Request::str($k);
        }
        [$clean, $errors] = UserValidator::profile($input);

        if ($errors) {
            View::render('profile/edit', [
                'title' => 'My profile', 'user' => $user, 'old' => $clean, 'errors' => $errors, 'pwErrors' => [],
            ], 422);
            return;
        }
        // The user id comes from the session, never from the form, so nobody can edit another member's row.
        User::updateProfile((int) $user['user_id'], $clean);
        Session::flash('success', 'Your profile has been updated.');
        Response::redirect('/profile');
    }

    public function changePassword(): void
    {
        $user = AuthMiddleware::requireLogin();

        $current = Request::str('current_password');
        $errors  = [];
        if (!password_verify($current, $user['password_hash'])) {
            $errors['current_password'] = 'Your current password is not correct.';
        }
        $errors += UserValidator::password(Request::str('new_password'), Request::str('new_password_confirm'), 'new_password_confirm');
        if (isset($errors['password'])) {   // rename the shared key to this form's field name
            $errors['new_password'] = $errors['password'];
            unset($errors['password']);
        }

        if ($errors) {
            View::render('profile/edit', [
                'title' => 'My profile', 'user' => $user, 'old' => $user, 'errors' => [], 'pwErrors' => $errors,
            ], 422);
            return;
        }
        User::updatePassword((int) $user['user_id'], UserValidator::hash(Request::str('new_password')));
        Auth::login(User::findById((int) $user['user_id']));   // fresh session ID after a credential change
        Session::flash('success', 'Your password has been changed.');
        Response::redirect('/profile');
    }
}
