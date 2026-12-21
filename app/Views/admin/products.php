<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold mb-0">Manage Products & Catalog (Admin)</h2>
            <small class="text-muted">Add, update price/stock, and upload Sarawak craft images</small>
        </div>
        <div class="d-flex gap-2">
            <a href="/admin/audit-logs" class="btn btn-outline-dark btn-sm">View Audit Trail</a>
            <button type="button" class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#productModal">+ Add Product</button>
        </div>
    </div>

    <?php if (!empty($flashSuccess)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($flashSuccess) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($flashError)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <?= htmlspecialchars($flashError) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Product</th>
                        <th>Category</th>
                        <th>Price (RM)</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <img src="<?= productImage($p) ?>" class="product-thumb" alt="<?= e($p['product_name']) ?>">
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <small class="text-muted d-inline-block text-truncate product-summary">
                                        <?= htmlspecialchars($p['description']) ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($p['category_name']) ?></td>
                        <td class="fw-semibold text-nowrap">RM <?= number_format((float)$p['price_rm'], 2) ?></td>
                        <td>
                            <?php if ((int)$p['stock_qty'] <= 5): ?>
                                <span class="badge bg-warning text-dark"><?= (int)$p['stock_qty'] ?> (Low)</span>
                            <?php else: ?>
                                <span class="badge bg-light text-dark border"><?= (int)$p['stock_qty'] ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= !empty($p['is_available'])
                                ? '<span class="badge bg-success-subtle text-success">Active</span>'
                                : '<span class="badge bg-secondary-subtle text-secondary">Inactive</span>' ?>
                        </td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-dark"
                                    data-bs-toggle="modal" data-bs-target="#productModal"
                                    data-product="<?= e(json_encode($p, JSON_THROW_ON_ERROR)) ?>">
                                Edit
                            </button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Product Modal -->
<div class="modal fade" id="productModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form class="modal-content rounded-4 border-0" method="POST" action="/admin/products/save" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="modalTitle">Add Product</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="product_id" id="product_id">

                <div class="col-md-7">
                    <label class="form-label">Product Name (3–100 characters)</label>
                    <input type="text" class="form-control" name="product_name" id="product_name" required minlength="3" maxlength="100">
                </div>
                <div class="col-md-5">
                    <label class="form-label">Category</label>
                    <select class="form-select" name="category_id" id="category_id" required>
                        <option value="">Select category...</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['category_id'] ?>"><?= htmlspecialchars($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label">Price (RM)</label>
                    <input type="number" step="0.01" min="0.01" max="99999.99" class="form-control" name="price_rm" id="price_rm" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Stock (0–9999)</label>
                    <input type="number" min="0" max="9999" class="form-control" name="stock_qty" id="stock_qty" required>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="is_available" id="is_available" checked>
                        <label class="form-check-label" for="is_available">Available for sale</label>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label">Description (20–1000 characters)</label>
                    <textarea class="form-control" name="description" id="description" rows="3" required minlength="20" maxlength="1000"></textarea>
                </div>

                <div class="col-12">
                    <label class="form-label">Product Image (JPG/PNG/WebP, max. 2 MB)</label>
                    <div class="image-upload border border-2 rounded-3 p-3 text-center bg-light">
                        <label for="product_image" class="text-muted small stretched-link">Click to choose an image</label>
                        <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/webp" class="visually-hidden">
                        <div>
                            <img id="previewImg" alt="Preview" hidden>
                        </div>
                    </div>
                </div>

                <div class="col-12" id="reasonBox" hidden>
                    <label class="form-label text-danger fw-semibold">Reason for Change (Required when changing price/stock)</label>
                    <input type="text" class="form-control" name="audit_reason" id="audit_reason" placeholder="e.g., Gawai promotion / Restock from Kapit artisan">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-dark">Save Product</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" defer></script>
<script src="<?= asset('/assets/js/admin-products.js') ?>" defer></script>
