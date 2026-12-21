<?php
declare(strict_types=1);

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;

define('BASE_PATH', dirname(__DIR__));

require BASE_PATH . '/app/helpers.php';

// Class autoloader: App\Core\Router  ->  app/Core/Router.php
spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

Config::load(BASE_PATH . '/.env');
date_default_timezone_set('Asia/Kuching');

// Errors are LOGGED, never shown to visitors (no stack traces, paths or SQL in the browser).
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
$logDir = BASE_PATH . '/storage/logs';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('error_log', $logDir . '/app.log');
}

set_exception_handler(static function (Throwable $e): void {
    error_log(sprintf('[%s] %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, 'Error: ' . $e->getMessage() . " (details in storage/logs/app.log)\n");
        exit(1);
    }
    if (!headers_sent()) {
        try {
            Response::error(500, 'Something went wrong on our side. Please try again in a moment.');
        } catch (Throwable) {
            http_response_code(500);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'Something went wrong. Please try again later.';
        }
    }
    exit;
});
set_error_handler(static function (int $no, string $str, string $file, int $line): bool {
    if (!(error_reporting() & $no)) {
        return false;
    }
    // Deprecation notices (for example after the host upgrades PHP) are only logged, so they can never take the site down.
    if ($no === E_DEPRECATED || $no === E_USER_DEPRECATED) {
        error_log(sprintf('[Deprecated] %s in %s:%d', $str, $file, $line));
        return true;
    }
    throw new ErrorException($str, 0, $no, $file, $line);   // treat warnings as errors so they are logged and handled
});

Session::start();

// Security headers for every response
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; style-src 'self' https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css; img-src 'self' data:; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");
header_remove('X-Powered-By');
if ($https) {
    header('Strict-Transport-Security: max-age=31536000');
}
