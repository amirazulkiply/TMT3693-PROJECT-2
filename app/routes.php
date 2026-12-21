<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\CheckoutController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Controllers\PlaceholderController;
use App\Controllers\ProfileController;
use App\Controllers\AuditLogController;
use App\Controllers\OrderHistoryController;
use App\Controllers\AdminItemController;
use App\Controllers\AnalyticsController;
use App\Core\Router;
use App\Controllers\CartController;

$router = new Router();

// Public
$router->get('/',          [HomeController::class, 'index']);
$router->get('/products',  [CatalogController::class, 'index']);
$router->get('/product',   [CatalogController::class, 'show']);
$router->get('/cart', [CartController::class, 'index']);
$router->post('/api/cart/update', [CartController::class, 'update']);
$router->get('/register',  [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login',     [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->post('/logout',   [AuthController::class, 'logout']);

// Logged-in members
$router->get('/dashboard',         [DashboardController::class, 'member']);
$router->get('/profile',           [ProfileController::class, 'edit']);
$router->post('/profile',          [ProfileController::class, 'update']);
$router->post('/profile/password', [ProfileController::class, 'changePassword']);

// Member 4 Routes — Atomic Checkout
$router->get('/checkout',  [CheckoutController::class, 'index']);
$router->post('/checkout', [CheckoutController::class, 'store']);

// Member 5 Routes — Admin Product CRUD & Audit Log
$router->get('/admin/products',       [AdminItemController::class, 'index']);
$router->post('/admin/products',      [AdminItemController::class, 'save']);
$router->post('/admin/products/save', [AdminItemController::class, 'save']);

// Member 6 — Live analytics and filtered data
$router->get('/admin/analytics', [AnalyticsController::class, 'index']);
$router->get('/api/analytics', [AnalyticsController::class, 'data']);

// Member 7 Routes — Admin Dashboard & Order Management
$router->get('/admin',                [OrderController::class, 'adminDashboard']);
$router->get('/admin/dashboard',      [OrderController::class, 'adminDashboard']);
$router->get('/admin/orders',         [OrderController::class, 'index']);
$router->post('/admin/orders/status', [OrderController::class, 'updateStatus']);

// Member 7 Routes — Member Order History & Receipt
$router->get('/member/orders',  [OrderHistoryController::class, 'index']);
$router->get('/member/receipt', [OrderHistoryController::class, 'receipt']);

// Member 7 Routes — Admin Audit Trail
$router->get('/admin/audit-logs', [AuditLogController::class, 'index']);

return $router;
