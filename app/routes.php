<?php
declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\ProfileController;
use App\Core\Router;

$router = new Router();

// Public routes (Member 1 - Part 1)
$router->get('/',          [HomeController::class, 'index']);
$router->get('/register',  [AuthController::class, 'showRegister']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login',     [AuthController::class, 'showLogin']);
$router->post('/login',    [AuthController::class, 'login']);
$router->post('/logout',   [AuthController::class, 'logout']);

// Logged-in member routes (Member 1 - Part 1)
$router->get('/dashboard', [DashboardController::class, 'member']);
$router->get('/profile',   [ProfileController::class, 'edit']);

// TODO (Member 1 - Part 2): Add POST /profile, POST /profile/password, and PlaceholderController RBAC routes (/admin/*, /checkout)

return $router;
