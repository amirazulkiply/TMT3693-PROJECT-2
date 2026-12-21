<?php
declare(strict_types=1);

require_once __DIR__ . '/../../src/admin_guard.php';
require_once __DIR__ . '/../../src/database/connection.php';
require_once __DIR__ . '/../../src/AnalyticsCtrl.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!hasAdminSession()) {
    http_response_code(403);
    echo json_encode(['error' => 'Admin access required.']);
    exit;
}

$period = $_GET['period'] ?? '30';
$rawCategoryId = $_GET['category_id'] ?? '';
$categoryId = null;
if ($rawCategoryId !== '') {
    if (!is_string($rawCategoryId)) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a valid category.']);
        exit;
    }
    $validatedCategoryId = filter_var($rawCategoryId, FILTER_VALIDATE_INT);
    if ($validatedCategoryId === false || $validatedCategoryId < 1) {
        http_response_code(400);
        echo json_encode(['error' => 'Choose a valid category.']);
        exit;
    }
    $categoryId = $validatedCategoryId;
}

if (!is_string($period)) {
    http_response_code(400);
    echo json_encode(['error' => 'Choose a valid reporting period.']);
    exit;
}

try {
    $analytics = new AnalyticsCtrl(databaseConnection());
    echo json_encode([
        'categories' => $analytics->getCategories(),
        'dashboard' => $analytics->getDashboardData($period, $categoryId),
    ], JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $exception) {
    http_response_code(400);
    echo json_encode(['error' => $exception->getMessage()]);
} catch (Throwable $exception) {
    error_log('Analytics endpoint failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Analytics data could not be loaded.']);
}
