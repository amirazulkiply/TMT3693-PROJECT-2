<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;

final class SearchService
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::pdo();
    }

    /** Fetch all active craft categories with available product counts */
    public function getActiveCategories(): array
    {
        $sql = "SELECT c.category_id, c.category_name, c.slug, c.description,
                       COUNT(p.product_id) AS product_count
                FROM categories c
                LEFT JOIN products p ON c.category_id = p.category_id AND p.is_available = 1
                WHERE c.is_active = 1
                GROUP BY c.category_id, c.category_name, c.slug, c.description
                ORDER BY c.category_id ASC";
        return $this->pdo->query($sql)->fetchAll();
    }

    /** Fetch all cultural and material tags */
    public function getAllTags(): array
    {
        return $this->pdo->query("SELECT tag_id, tag_name FROM tags ORDER BY tag_name ASC")->fetchAll();
    }

    /** Dynamic parameterized search, multi-filter, sorting, and pagination */
    public function searchProducts(array $filters, int $page = 1, int $perPage = 8): array
    {
        $where   = ["p.is_available = 1", "c.is_active = 1"];
        $params  = [];
        $joinTag = "";

        // 1. Keyword search (unique placeholders required because EMULATE_PREPARES = false)
        $keyword = trim((string)($filters['q'] ?? ''));
        if ($keyword !== '') {
            $where[]            = "(p.product_name LIKE :kw_name OR p.description LIKE :kw_desc)";
            $params[':kw_name'] = '%' . $keyword . '%';
            $params[':kw_desc'] = '%' . $keyword . '%';
        }

        // 2. Category filter
        if (!empty($filters['cat']) && ctype_digit((string)$filters['cat'])) {
            $where[]        = "p.category_id = :cat";
            $params[':cat'] = (int)$filters['cat'];
        }

        // 3. Min & Max RM price filter
        if (isset($filters['min']) && $filters['min'] !== '' && is_numeric($filters['min']) && (float)$filters['min'] >= 0) {
            $where[]              = "p.price_rm >= :min_price";
            $params[':min_price'] = (float)$filters['min'];
        }
        if (isset($filters['max']) && $filters['max'] !== '' && is_numeric($filters['max']) && (float)$filters['max'] > 0) {
            $where[]              = "p.price_rm <= :max_price";
            $params[':max_price'] = (float)$filters['max'];
        }

        // 4. Tag filter (M:N join via product_tags)
        if (!empty($filters['tag']) && ctype_digit((string)$filters['tag'])) {
            $joinTag           = "INNER JOIN product_tags pt ON p.product_id = pt.product_id";
            $where[]           = "pt.tag_id = :tag_id";
            $params[':tag_id'] = (int)$filters['tag'];
        }

        // 5. Whitelisted ORDER BY (prevents SQL injection in sort clause)
        $sortMap = [
            'newest'     => 'p.product_id DESC',
            'price_asc'  => 'p.price_rm ASC',
            'price_desc' => 'p.price_rm DESC',
            'name_asc'   => 'p.product_name ASC',
        ];
        $sortKey = (string)($filters['sort'] ?? 'newest');
        $orderBy = $sortMap[$sortKey] ?? 'p.product_id DESC';

        $whereSql = implode(' AND ', $where);

        // Count total matching products
        $countSql = "SELECT COUNT(DISTINCT p.product_id)
                     FROM products p
                     INNER JOIN categories c ON p.category_id = c.category_id
                     $joinTag
                     WHERE $whereSql";
        $countStmt = $this->pdo->prepare($countSql);
        foreach ($params as $key => $val) {
            $countStmt->bindValue($key, $val);
        }
        $countStmt->execute();
        $totalItems = (int)$countStmt->fetchColumn();

        $totalPages  = max(1, (int)ceil($totalItems / $perPage));
        $currentPage = max(1, min($page, $totalPages));
        $offset      = ($currentPage - 1) * $perPage;

        // Fetch paginated products
        $sql = "SELECT DISTINCT p.*, c.category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                $joinTag
                WHERE $whereSql
                ORDER BY $orderBy
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'items'       => $stmt->fetchAll(),
            'totalItems'  => $totalItems,
            'totalPages'  => $totalPages,
            'currentPage' => $currentPage,
            'perPage'     => $perPage,
        ];
    }

    /** Fetch single product details and its associated tags */
    public function getProductById(int $productId): ?array
    {
        $sql = "SELECT p.*, c.category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON p.category_id = c.category_id
                WHERE p.product_id = :id AND p.is_available = 1 AND c.is_active = 1
                LIMIT 1";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $product = $stmt->fetch();

        if (!$product) {
            return null;
        }

        $tagSql = "SELECT t.tag_id, t.tag_name
                   FROM tags t
                   INNER JOIN product_tags pt ON t.tag_id = pt.tag_id
                   WHERE pt.product_id = :pid
                   ORDER BY t.tag_name ASC";
        $tagStmt = $this->pdo->prepare($tagSql);
        $tagStmt->bindValue(':pid', $productId, PDO::PARAM_INT);
        $tagStmt->execute();
        $product['tags'] = $tagStmt->fetchAll();

        return $product;
    }
}