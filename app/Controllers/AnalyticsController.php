<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Response;
use App\Core\View;
use App\Middleware\AuthMiddleware;
use App\Models\Analytics;
use InvalidArgumentException;

final class AnalyticsController
{
    public function index(): void
    {
        AuthMiddleware::requireRole('admin');
        View::render('admin/analytics', ['title' => 'Analytics | KrafBorneo']);
    }

    public function data(): void
    {
        AuthMiddleware::requireRole('admin');
        header('Cache-Control: no-store');
        $period = $_GET['period'] ?? '30';
        $raw = $_GET['category_id'] ?? '';
        $categoryId = $raw === '' ? null : filter_var($raw, FILTER_VALIDATE_INT);
        if (!is_string($period) || $categoryId === false) {
            Response::json(['error' => 'Choose a valid period and category.'], 400);
        }

        try {
            $analytics = new Analytics(Database::pdo());
            Response::json([
                'categories' => $analytics->getCategories(),
                'dashboard' => $analytics->getDashboardData($period, $categoryId),
            ]);
        } catch (InvalidArgumentException $error) {
            Response::json(['error' => $error->getMessage()], 400);
        }
    }
}
