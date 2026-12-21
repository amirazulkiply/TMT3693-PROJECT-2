<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Middleware\AuthMiddleware;

/**
 * Temporary protected pages so Member 1's access control can be tested before the other modules exist.
 * Each owner replaces the body of their action but KEEPS the middleware line at the top:
 *   adminHome / adminProducts -> Member 5, adminOrders -> Member 7, checkout -> Member 4.
 */
final class PlaceholderController
{
    public function adminHome(): void     { $this->admin('Admin area'); }
    public function adminProducts(): void { $this->admin('Admin: products (Member 5 replaces this page)'); }
    public function adminOrders(): void   { $this->admin('Admin: orders (Member 7 replaces this page)'); }

    public function checkout(): void
    {
        $user = AuthMiddleware::requireLogin();   // guests are sent to login and return here afterwards
        View::render('dashboard/placeholder', ['title' => 'Checkout', 'heading' => 'Checkout (Member 4 replaces this page)', 'user' => $user]);
    }

    private function admin(string $heading): void
    {
        $user = AuthMiddleware::requireRole('admin');
        View::render('dashboard/placeholder', ['title' => $heading, 'heading' => $heading, 'user' => $user]);
    }
}
