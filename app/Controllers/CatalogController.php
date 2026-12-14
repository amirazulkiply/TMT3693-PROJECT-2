<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\SearchService;

final class CatalogController
{
    private SearchService $searchService;

    public function __construct()
    {
        $this->searchService = new SearchService();
    }

    /** GET /products - Browse, search, filter, sort & paginate catalog */
    public function index(): void
    {
        $filters = [
            'q'    => $_GET['q'] ?? '',
            'cat'  => $_GET['cat'] ?? '',
            'min'  => $_GET['min'] ?? '',
            'max'  => $_GET['max'] ?? '',
            'tag'  => $_GET['tag'] ?? '',
            'sort' => $_GET['sort'] ?? 'newest',
        ];

        $page = isset($_GET['page']) && ctype_digit((string)$_GET['page']) && (int)$_GET['page'] > 0
            ? (int)$_GET['page']
            : 1;

        $result     = $this->searchService->searchProducts($filters, $page, 8);
        $categories = $this->searchService->getActiveCategories();
        $tags       = $this->searchService->getAllTags();

        View::render('catalog/index', [
            'title'      => 'Shop Sarawak Crafts | KrafBorneo',
            'products'   => $result['items'],
            'pagination' => $result,
            'categories' => $categories,
            'tags'       => $tags,
            'filters'    => $filters,
        ]);
    }

    /** GET /product?id=1 - Single craft product detail view */
    public function show(): void
    {
        $id      = isset($_GET['id']) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
        $product = $id > 0 ? $this->searchService->getProductById($id) : null;

        if (!$product) {
            View::render('catalog/not_found', [
                'title' => 'Craft Not Found | KrafBorneo',
            ], 404);
            return;
        }

        View::render('catalog/show', [
            'title'   => $product['product_name'] . ' | KrafBorneo',
            'product' => $product,
        ]);
    }
}