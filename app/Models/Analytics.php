<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;
use UnexpectedValueException;

final class Analytics
{
    private const LOW_STOCK_THRESHOLD = 5;
    private const SALES_STATUSES = "'Confirmed', 'Processing', 'Completed'";
    // Use the checkout price snapshot. Shared hosts need no extra database views.
    private const SALES_LINES = '(SELECT o.order_id, o.user_id, o.created_at, o.order_status AS status,
                                        c.category_id, c.category_name, oi.line_total_rm AS sales_amount
                                 FROM orders o JOIN order_items oi ON oi.order_id = o.order_id
                                 JOIN products p ON p.product_id = oi.product_id
                                 JOIN categories c ON c.category_id = p.category_id) AS sales_lines';
    private const PERIODS = ['7', '30', '90', 'all'];

    public function __construct(private PDO $db)
    {
    }

    public function getCategories(): array
    {
        return $this->fetchAll('SELECT category_id, category_name FROM categories ORDER BY category_name', []);
    }

    public function getDashboardData(string $period, ?int $categoryId): array
    {
        if (!in_array($period, self::PERIODS, true)) {
            throw new InvalidArgumentException('Choose a valid reporting period.');
        }

        if ($categoryId !== null && $categoryId < 1) {
            throw new InvalidArgumentException('Choose a valid category.');
        }

        $startDate = $this->getStartDate($period);
        $filter = $this->getLineFilter($startDate, $categoryId);
        $parameters = $this->getLineParameters($startDate, $categoryId);

        $summarySql = "
            SELECT
                COALESCE(SUM(order_totals.order_sales), 0) AS total_sales,
                COUNT(*) AS total_orders,
                COALESCE(AVG(order_totals.order_sales), 0) AS average_order_value,
                COUNT(DISTINCT order_totals.user_id) AS customer_count
            FROM (
                SELECT order_id, user_id, SUM(sales_amount) AS order_sales
                FROM " . self::SALES_LINES . "
                WHERE status IN (" . self::SALES_STATUSES . ")
                $filter
                GROUP BY order_id, user_id
            ) AS order_totals
        ";
        $summary = $this->fetchOne($summarySql, $parameters);

        $categoryRows = $this->fetchAll(
            "SELECT category_name, SUM(sales_amount) AS sales
             FROM " . self::SALES_LINES . "
             WHERE status IN (" . self::SALES_STATUSES . ")
             $filter
             GROUP BY category_id, category_name
             ORDER BY sales DESC, category_name",
            $parameters
        );

        $dailyRows = $this->fetchAll(
            "SELECT DATE(created_at) AS sales_date, SUM(sales_amount) AS sales
             FROM " . self::SALES_LINES . "
             WHERE status IN (" . self::SALES_STATUSES . ")
             $filter
             GROUP BY DATE(created_at)
             ORDER BY sales_date",
            $parameters
        );

        $orderFilter = $this->getOrderFilter($startDate, $categoryId);
        $statusParameters = $this->getOrderParameters($startDate, $categoryId);
        $statusRows = $this->fetchAll(
            "SELECT o.order_status AS status, COUNT(DISTINCT o.order_id) AS order_count
             FROM orders o
             WHERE 1 = 1
             $orderFilter
             GROUP BY o.order_status
             ORDER BY o.order_status",
            $statusParameters
        );

        $stockSql = ' FROM products WHERE stock_qty <= :threshold';
        $stockParameters = [':threshold' => self::LOW_STOCK_THRESHOLD];
        if ($categoryId !== null) {
            $stockSql .= ' AND category_id = :stock_category_id';
            $stockParameters[':stock_category_id'] = $categoryId;
        }
        $stockCount = $this->fetchOne('SELECT COUNT(*) AS low_stock_count' . $stockSql, $stockParameters);
        $stockRows = $this->fetchAll(
            'SELECT product_name, stock_qty' . $stockSql
            . ' ORDER BY stock_qty, product_id LIMIT 10',
            $stockParameters
        );

        return [
            'summary' => [
                'sales' => (float) $summary['total_sales'],
                'orders' => (int) $summary['total_orders'],
                'average_order_value' => (float) $summary['average_order_value'],
                'customers' => (int) $summary['customer_count'],
                'low_stock' => (int) $stockCount['low_stock_count'],
            ],
            'charts' => [
                'sales_by_category' => self::serializeChart(
                    $categoryRows,
                    'category_name',
                    'sales',
                    'Sales (RM)',
                    '#0f766e'
                ),
                'sales_over_time' => self::serializeChart(
                    $dailyRows,
                    'sales_date',
                    'sales',
                    'Sales (RM)',
                    '#2563eb'
                ),
                'order_status' => self::serializeChart(
                    $statusRows,
                    'status',
                    'order_count',
                    'Orders',
                    ['#f59e0b', '#0f766e', '#2563eb', '#dc2626', '#64748b', '#7c3aed']
                ),
            ],
            'stock' => $stockRows,
            'low_stock_threshold' => self::LOW_STOCK_THRESHOLD,
        ];
    }

    public static function serializeChart(
        array $rows,
        string $labelColumn,
        string $valueColumn,
        string $seriesLabel,
        string|array $color
    ): array {
        $labels = [];
        $values = [];

        foreach ($rows as $row) {
            if (!array_key_exists($labelColumn, $row) || !array_key_exists($valueColumn, $row)) {
                throw new UnexpectedValueException('Chart row is missing a required field.');
            }

            $labels[] = (string) $row[$labelColumn];
            $values[] = (float) $row[$valueColumn];
        }

        return [
            'labels' => $labels,
            'datasets' => [[
                'label' => $seriesLabel,
                'data' => $values,
                'backgroundColor' => $color,
            ]],
        ];
    }

    private function getStartDate(string $period): ?string
    {
        if ($period === 'all') {
            return null;
        }

        $days = (int) $period - 1;
        return (new DateTimeImmutable('today'))
            ->modify("-$days days")
            ->format('Y-m-d 00:00:00');
    }

    private function getLineFilter(?string $startDate, ?int $categoryId): string
    {
        $filter = '';
        if ($startDate !== null) {
            $filter .= ' AND created_at >= :start_date';
        }
        if ($categoryId !== null) {
            $filter .= ' AND category_id = :category_id';
        }

        return $filter;
    }

    private function getLineParameters(?string $startDate, ?int $categoryId): array
    {
        $parameters = [];
        if ($startDate !== null) {
            $parameters[':start_date'] = $startDate;
        }
        if ($categoryId !== null) {
            $parameters[':category_id'] = $categoryId;
        }

        return $parameters;
    }

    private function getOrderFilter(?string $startDate, ?int $categoryId): string
    {
        $filter = '';
        if ($startDate !== null) {
            $filter .= ' AND o.created_at >= :start_date';
        }
        if ($categoryId !== null) {
            $filter .= ' AND EXISTS (
                SELECT 1
                FROM order_items oi
                INNER JOIN products p ON p.product_id = oi.product_id
                WHERE oi.order_id = o.order_id AND p.category_id = :category_id
            )';
        }

        return $filter;
    }

    private function getOrderParameters(?string $startDate, ?int $categoryId): array
    {
        return $this->getLineParameters($startDate, $categoryId);
    }

    private function fetchOne(string $sql, array $parameters): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);
        $row = $statement->fetch();

        return $row === false ? [] : $row;
    }

    private function fetchAll(string $sql, array $parameters): array
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($parameters);

        return $statement->fetchAll();
    }
}
