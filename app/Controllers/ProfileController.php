<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Middleware\AuthMiddleware;

/** ProfileCtrl: member profile view (Member 1 - Part 1 WIP). */
final class ProfileController
{
    public function edit(): void
    {
        $user = AuthMiddleware::requireLogin();
        View::render('profile/edit', [
            'title'  => 'My profile (WIP)',
            'user'   => $user,
            'old'    => $user,
            'errors' => [],
        ]);
    }

    // TODO (Member 1 - Part 2): Implement update() profile POST handler and changePassword() with session regeneration
}
