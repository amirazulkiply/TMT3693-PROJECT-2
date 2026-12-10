<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AuditLogController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\PlaceholderController;
use App\Controllers\ProfileController;
use App\Core\Router;

$router = new Router();

// Public
$router->get('/',          [HomeController::class, 'index']);
$router->get('/register',  [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login',     [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->post('/logout',   [AuthController::class, 'logout']);

// Logged-in members
$router->get('/dashboard',        [DashboardController::class, 'member']);
$router->get('/profile',          [ProfileController::class, 'edit']);
$router->post('/profile',         [ProfileController::class, 'update']);
$router->post('/profile/password', [ProfileController::class, 'changePassword']);

// Placeholders owned by other members (access control already in place)
$router->get('/checkout',        [PlaceholderController::class, 'checkout']);
$router->get('/admin',           [PlaceholderController::class, 'adminHome']);
$router->get('/admin/products',  [PlaceholderController::class, 'adminProducts']);
$router->post('/admin/products', [PlaceholderController::class, 'adminProducts']);
$router->get('/admin/orders',    [PlaceholderController::class, 'adminOrders']);
$router->post('/admin/orders',   [PlaceholderController::class, 'adminOrders']);


// Member 7 Routes (Admin Audit)
$router->get('/admin/audit-logs', [AuditLogController::class, 'index']);
return $router;
