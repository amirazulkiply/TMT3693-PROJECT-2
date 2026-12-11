<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Services\SearchService;

final class HomeController
{
    public function index(): void
    {
        $search = new SearchService();
        $categories = $search->getActiveCategories();
        $featured   = $search->searchProducts(['sort' => 'newest'], 1, 4)['items'];

        View::render('home', [
            'title'      => 'KrafBorneo | Sarawak Heritage Craft & Souvenir Bazaar',
            'categories' => $categories,
            'featured'   => $featured,
        ]);
    }
}