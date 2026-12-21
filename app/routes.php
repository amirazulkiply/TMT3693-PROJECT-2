<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\OrderController;
use App\Controllers\PlaceholderController;
use App\Controllers\ProfileController;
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

// Placeholders owned by other members (access control already in place)
$router->get('/checkout',        [PlaceholderController::class, 'checkout']);
$router->get('/admin',           [PlaceholderController::class, 'adminHome']);
$router->get('/admin/products',  [PlaceholderController::class, 'adminProducts']);
$router->post('/admin/products', [PlaceholderController::class, 'adminProducts']);

// Member 7 Routes (Order Management)
$router->get('/admin/orders',         [OrderController::class, 'index']);
$router->post('/admin/orders/status', [OrderController::class, 'updateStatus']);

return $router;