<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    public static function redirect(string $to, int $code = 302): never
    {
        header('Location: ' . $to, true, $code);
        exit;
    }

    public static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /** Friendly error page (or JSON for fetch calls). Never prints stack traces or file paths. */
    public static function error(int $code, string $message): never
    {
        if (Request::wantsJson()) {
            self::json(['ok' => false, 'message' => $message], $code);
        }
        $titles = [403 => 'Access denied', 404 => 'Page not found', 405 => 'Method not allowed', 500 => 'Something went wrong'];
        View::render('errors/error', ['title' => $titles[$code] ?? 'Error', 'code' => $code, 'message' => $message], $code);
        exit;
    }
}
