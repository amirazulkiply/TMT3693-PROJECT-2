<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    /** Render app/Views/<view>.php inside app/Views/layout.php. */
    public static function render(string $view, array $data = [], int $status = 200): void
    {
        http_response_code($status);
        $content = self::capture($view, $data);
        $title   = $data['title'] ?? 'KrafBorneo';
        $flash   = Session::pullFlash();
        require BASE_PATH . '/app/Views/layout.php';
    }

    private static function capture(string $view, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . '/app/Views/' . $view . '.php';
        return (string) ob_get_clean();
    }
}
