<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <h2 class="fw-bold mb-0">Manage Products & Catalog (Admin)</h2>
            <small class="text-muted">Add, update price/stock, and upload Sarawak craft images</small>
        </div>
        <div class="d-flex gap-2">
            <a href="/admin/audit" class="btn btn-outline-dark btn-sm">View Audit Trail</a>
            <button type="button" class="btn btn-dark btn-sm" onclick="openAddModal()">+ Add Product</button>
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
                                <img src="/assets/uploads/products/<?= htmlspecialchars($p['image_filename'] ?? '') ?>"
                                     style="width:52px;height:52px;object-fit:cover;border-radius:8px;border:1px solid #e5e7eb;"
                                     onerror="this.src='https://placehold.co/80x80?text=Craft'">
                                <div>
                                    <div class="fw-semibold"><?= htmlspecialchars($p['product_name']) ?></div>
                                    <small class="text-muted d-inline-block text-truncate" style="max-width:240px;">
                                        <?= htmlspecialchars($p['description']) ?>
                                    </small>
                                </div>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($p['category_name']) ?></td>
                        <td class="fw-semibold">RM <?= number_format((float)$p['price_rm'], 2) ?></td>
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
                                    onclick='openEditModal(<?= json_encode($p, JSON_HEX_APOS | JSON_HEX_QUOT) ?>)'>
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
                <?php if (class_exists('\App\Core\Csrf') && method_exists('\App\Core\Csrf', 'token')): ?>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\App\Core\Csrf::token()) ?>">
                <?php endif; ?>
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
                    <div class="border border-2 rounded-3 p-3 text-center bg-light" style="border-style:dashed !important;cursor:pointer;"
                         onclick="document.getElementById('product_image').click()">
                        <span class="text-muted small">Click to choose an image</span>
                        <input type="file" id="product_image" name="product_image" accept="image/jpeg,image/png,image/webp" class="d-none" onchange="previewFile(this)">
                        <div>
                            <img id="previewImg" alt="Preview" style="max-height:140px;border-radius:8px;display:none;margin:10px auto 0;">
                        </div>
                    </div>
                </div>

                <div class="col-12" id="reasonBox" style="display:none;">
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

<script>
let productModal;
document.addEventListener('DOMContentLoaded', () => {
    productModal = new bootstrap.Modal(document.getElementById('productModal'));
});

function openAddModal() {
    document.getElementById('modalTitle').textContent = 'Add New Product';
    document.getElementById('product_id').value = '';
    document.getElementById('product_name').value = '';
    document.getElementById('category_id').value = '';
    document.getElementById('price_rm').value = '';
    document.getElementById('stock_qty').value = '';
    document.getElementById('description').value = '';
    document.getElementById('is_available').checked = true;
    document.getElementById('audit_reason').value = '';
    document.getElementById('reasonBox').style.display = 'none';
    document.getElementById('previewImg').style.display = 'none';
    productModal.show();
}

function openEditModal(p) {
    document.getElementById('modalTitle').textContent = 'Edit Product: ' + p.product_name;
    document.getElementById('product_id').value = p.product_id;
    document.getElementById('product_name').value = p.product_name;
    document.getElementById('category_id').value = p.category_id;
    document.getElementById('price_rm').value = p.price_rm;
    document.getElementById('stock_qty').value = p.stock_qty;
    document.getElementById('description').value = p.description;
    document.getElementById('is_available').checked = p.is_available == 1;
    document.getElementById('audit_reason').value = '';
    document.getElementById('reasonBox').style.display = 'block';
    const prev = document.getElementById('previewImg');
    prev.src = '/assets/uploads/products/' + p.image_filename;
    prev.style.display = 'block';
    productModal.show();
}

function previewFile(input) {
    const file = input.files[0];
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) {
        alert('Image size must not exceed 2 MB.');
        input.value = '';
        return;
    }
    const reader = new FileReader();
    reader.onload = e => {
        const prev = document.getElementById('previewImg');
        prev.src = e.target.result;
        prev.style.display = 'block';
    };
    reader.readAsDataURL(file);
}
</script>
