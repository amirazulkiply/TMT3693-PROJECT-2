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
            'q'    => is_string($_GET['q'] ?? null) ? $_GET['q'] : '',
            'cat'  => is_string($_GET['cat'] ?? null) ? $_GET['cat'] : '',
            'min'  => is_string($_GET['min'] ?? null) ? $_GET['min'] : '',
            'max'  => is_string($_GET['max'] ?? null) ? $_GET['max'] : '',
            'tag'  => is_string($_GET['tag'] ?? null) ? $_GET['tag'] : '',
            'sort' => is_string($_GET['sort'] ?? null) ? $_GET['sort'] : 'newest',
        ];

        $page = is_string($_GET['page'] ?? null) && ctype_digit((string)$_GET['page']) && (int)$_GET['page'] > 0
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
        $id      = is_string($_GET['id'] ?? null) && ctype_digit((string)$_GET['id']) ? (int)$_GET['id'] : 0;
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