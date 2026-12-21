<?php
$pageTitle = 'Manage Products | KrafBorneo Admin';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-0">Product Management</h2>
            <small class="text-muted">Add, edit, and manage KrafBorneo catalog items</small>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#productModal" onclick="resetProductForm()">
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
                                <td>#<?= (int) $product['id'] ?></td>
                                <td>
                                    <?php if (!empty($product['image_path'])): ?>
                                        <img src="<?= htmlspecialchars($product['image_path']) ?>"
                                             alt="<?= htmlspecialchars($product['name']) ?>"
                                             style="width: 50px; height: 50px; object-fit: cover;"
                                             class="rounded border">
                                    <?php else: ?>
                                        <span class="badge bg-secondary">No Image</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong><?= htmlspecialchars($product['name']) ?></strong>
                                    <?php if (!empty($product['description'])): ?>
                                        <div class="small text-muted text-truncate" style="max-width: 240px;">
                                            <?= htmlspecialchars($product['description']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($product['category_name'] ?? 'Uncategorized') ?></td>
                                <td><?= number_format((float) $product['price'], 2) ?></td>
                                <td>
                                    <span class="badge <?= (int) $product['stock'] > 0 ? 'bg-success' : 'bg-danger' ?>">
                                        <?= (int) $product['stock'] ?>
                                    </span>
                                </td>
                                <td class="text-end">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#productModal"
                                            onclick='editProduct(<?= json_encode($product, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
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
            <div class="modal-header">
                <h5 class="modal-title" id="productModalLabel">Add New Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id" id="product_id">

                <div class="row g-3">
                    <div class="col-md-8">
                        <label for="product_name" class="form-label">Product Name</label>
                        <input type="text" class="form-control" id="product_name" name="name" required>
                    </div>
                    <div class="col-md-4">
                        <label for="product_category" class="form-label">Category</label>
                        <select class="form-select" id="product_category" name="category_id">
                            <option value="">-- Select Category --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>">
                                    <?= htmlspecialchars($cat['name']) ?>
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
<script>
function resetProductForm() {
    document.getElementById('productModalLabel').textContent = 'Add New Product';
    document.getElementById('product_id').value = '';
    document.getElementById('product_name').value = '';
    document.getElementById('product_category').value = '';
    document.getElementById('product_description').value = '';
    document.getElementById('product_price').value = '';
    document.getElementById('product_stock').value = '';
    document.getElementById('product_image').value = '';
}

function editProduct(product) {
    document.getElementById('productModalLabel').textContent = 'Edit Product #' + product.id;
    document.getElementById('product_id').value = product.id;
    document.getElementById('product_name').value = product.name ?? '';
    document.getElementById('product_category').value = product.category_id ?? '';
    document.getElementById('product_description').value = product.description ?? '';
    document.getElementById('product_price').value = product.price ?? '';
    document.getElementById('product_stock').value = product.stock ?? 0;
    document.getElementById('product_image').value = '';
}
</script>
</body>
</html>
