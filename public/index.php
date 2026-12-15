<?php
declare(strict_types=1);

ini_set('display_errors', '1');
error_reporting(E_ALL);

// PHP built-in server: let it serve real files (CSS, JS, images) itself.
if (PHP_SAPI === 'cli-server') {
    $path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($path !== '/' && is_file(__DIR__ . $path)) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;

$router = require BASE_PATH . '/app/routes.php';
$method = Request::method();

// CSRF protection for EVERY state-changing request, in one place, before any controller runs.
if (!in_array($method, ['GET', 'HEAD', 'OPTIONS'], true) && !Csrf::verifyRequest()) {
    Response::error(403, 'Your form expired or its security token was missing. Please go back, reload the page and try again.');
}

$router->dispatch($method, Request::path());