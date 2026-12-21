<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Middleware\AuthMiddleware;

final class DashboardController
{
    public function member(): void
    {
        $user = AuthMiddleware::requireLogin();
        View::render('dashboard/member', ['title' => 'My dashboard', 'user' => $user]);
    }
}
