<?php
declare(strict_types=1);

use App\Core\Csrf;

$pageTitle = 'Manage Products | KrafBorneo Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('/assets/css/admin-products.css') ?>">
</head>
<body class="bg-light">

<div class="container py-4">
    <a href="/admin">&larr; Back to Dashboard</a>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Product Management</h2>
            <small class="text-muted">Add, edit, and manage KrafBorneo catalog items</small>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal">
            + Add New Product
        </button>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Price (RM)</th>
                        <th>Stock</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No products found. Click "Add New Product" to get started.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $product): ?>
                            <tr>
                                <td>#<?= (int) $product['product_id'] ?></td>
                                <td>
                                    <?php if (!empty($product['image_filename'])): ?>
                                        <img src="<?= productImage($product) ?>"
                                             alt="<?= htmlspecialchars($product['product_name']) ?>"
                                             class="rounded border product-thumb">
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($product['product_name']) ?></strong>
                                    <?php if (!empty($product['description'])): ?>
                                        <div class="small text-muted text-truncate product-summary">
                                            <?= htmlspecialchars($product['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></td>
                                <td><?= number_format((float) $product['price_rm'], 2) ?></td>
                                <td>
                                    <span class="badge <?= (int) $product['stock_qty'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                        <?= (int) $product['stock_qty'] ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#productModal"
                                            data-product="<?= e(json_encode($product, JSON_THROW_ON_ERROR)) ?>">
                                        Edit
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-labelledby="productModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="/admin/products/save" method="POST" enctype="multipart/form-data" class="modal-content">
            <?= Csrf::field() ?>
            <div class="modal-header">
                <h5 class="modal-title" id="productModalLabel">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="product_id">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="product_name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="product_name" name="name" maxlength="100" required>
                    </div>
                    <div class="col-md-4">
                        <label for="product_category" class="form-label">Category</label>
                        <select class="form-select" id="product_category" name="category_id" required>
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['category_id'] ?>">
                                    <?= htmlspecialchars($cat['category_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12">
                        <label for="product_description" class="form-label">Description</label>
                        <textarea class="form-control" id="product_description" name="description" rows="3"></textarea>
                    </div>

                    <div class="col-md-4">
                        <label for="product_price" class="form-label">Price (RM)</label>
                        <input type="number" step="0.01" min="0.01" class="form-control" id="product_price" name="price" required>
                    </div>
                    <div class="col-md-4">
                        <label for="product_stock" class="form-label">Stock Quantity</label>
                        <input type="number" min="0" class="form-control" id="product_stock" name="stock" required>
                    </div>
                    <div class="col-md-4">
                        <label for="product_image" class="form-label">Product Image</label>
                        <input type="file" class="form-control" id="product_image" name="image" accept="image/jpeg,image/png,image/webp">
                        <div class="form-text">Max 2MB (JPG, PNG, WebP)</div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Product</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= asset('/assets/js/admin-products.js') ?>"></script>
</body>
</html>
