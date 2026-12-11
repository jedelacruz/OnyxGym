<?php
// ============================================
// ONYX GYM — Add / edit product   (create-product.php?id=5 = edit)
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$id = (int) (get('id') ?: post('id'));
$product = $id ? row('SELECT * FROM products WHERE id = ?', [$id]) : null;
$notFound = $id && !$product;
$error = '';
$f = $product ?: ['name' => '', 'description' => '', 'price' => '', 'cost_price' => '', 'stock' => '', 'category' => 'Strength', 'is_active' => 1, 'image_url' => ''];

if (is_post() && !$notFound) {
    verify_csrf();
    $f = [
        'name' => post('name'), 'description' => post('description'), 'price' => post('price'), 'cost_price' => post('cost_price'), 'stock' => post('stock'),
        'category' => post('category'), 'is_active' => post('is_active') === '1' ? 1 : 0, 'image_url' => post('image_url'),
    ];
    if ($f['name'] === '') {
        $error = 'Product name is required.';
    } elseif ($f['price'] === '' || !is_numeric($f['price']) || $f['price'] < 0) {
        $error = 'Enter a valid price (0 or higher).';
    } elseif ($f['cost_price'] === '' || !is_numeric($f['cost_price']) || $f['cost_price'] < 0) {
        $error = 'Enter the cost price (what the gym paid per unit, 0 or higher).';
    } elseif ((float) $f['cost_price'] > (float) $f['price']) {
        $error = 'Cost price is higher than the selling price — every sale would lose money.';
    } elseif ($f['stock'] === '' || !ctype_digit((string) $f['stock'])) {
        $error = 'Enter a valid stock quantity (0 or higher).';
    } elseif (!in_array($f['category'], PRODUCT_CATEGORIES, true)) {
        $error = 'Choose a category.';
    } else {
        try {
            $uploaded = upload_image('image_file', 'products');
            if ($uploaded) $f['image_url'] = $uploaded;
            $data = [
                'name' => $f['name'], 'description' => $f['description'], 'price' => round((float) $f['price'], 2),
                'cost_price' => round((float) $f['cost_price'], 2), 'stock' => (int) $f['stock'], 'category' => $f['category'], 'is_active' => $f['is_active'], 'image_url' => $f['image_url'],
            ];
            if ($product) {
                update('products', $data, 'id = ?', [$id]);
                audit('PRODUCT_UPDATED', "Updated product: {$data['name']} (id=$id)");
                flash('success', 'Product updated successfully.');
            } else {
                $data['created_at'] = now();
                $newId = insert('products', $data);
                audit('PRODUCT_CREATED', "Created product: {$data['name']} (id=$newId)");
                flash('success', 'Product created successfully.');
            }
            redirect('admin-inventory.php');
        } catch (RuntimeException $ex) {
            $error = 'Could not upload that image. ' . $ex->getMessage();
        }
    }
}

$editing = (bool) $product;
$pageTitle = ($editing ? 'Edit Product' : 'Add Product') . ' — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main admin-form-page">
            <a href="admin-inventory.php" class="admin-back-link">← Back to Inventory</a>
<?php if ($editing): ?>
            <p class="admin-breadcrumb" id="form-breadcrumb">Admin / Inventory / <span><?= e($product['name']) ?></span> / <span>Edit</span></p>
<?php else: ?>
            <p class="admin-breadcrumb" id="form-breadcrumb">Admin / Inventory / <span>Add Product</span></p>
<?php endif; ?>
            <header class="admin-header">
              <h1 class="admin-title" id="form-title"><?= $editing ? 'EDIT PRODUCT' : 'ADD PRODUCT' ?></h1>
              <p class="admin-desc">Add a new item to the shop catalog.</p>
            </header>

<?php if ($notFound): ?>
            <div id="form-error" class="admin-error">Failed to load product. It may have been deleted.</div>
<?php else: ?>
            <div id="form-msg" class="admin-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>

            <form class="admin-form" id="product-form" method="post" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= $editing ? (int) $product['id'] : '' ?>" />
              <div class="admin-field">
                <label for="product-name">Name</label>
                <input type="text" id="product-name" name="name" required placeholder="e.g. Adjustable Dumbbell Set" value="<?= e($f['name']) ?>" />
              </div>
              <div class="admin-field">
                <label for="product-description">Description</label>
                <textarea id="product-description" name="description" rows="3" placeholder="Short product description"><?= e($f['description']) ?></textarea>
              </div>
              <div class="admin-field-row">
                <div class="admin-field">
                  <label for="product-price">Price (₱)</label>
                  <input type="number" id="product-price" name="price" min="0" step="0.01" required placeholder="0.00" value="<?= e($f['price']) ?>" />
                </div>
                <div class="admin-field">
                  <label for="product-cost">Cost price (₱)</label>
                  <input type="number" id="product-cost" name="cost_price" min="0" step="0.01" required placeholder="0.00" value="<?= e($f['cost_price']) ?>" />
                  <small class="field-hint">What the gym pays per unit — used for real profit in Analytics.</small>
                </div>
                <div class="admin-field">
                  <label for="product-stock">Stock</label>
                  <input type="number" id="product-stock" name="stock" min="0" required placeholder="0" value="<?= e($f['stock']) ?>" />
                </div>
              </div>
              <div class="admin-field-row">
                <div class="admin-field">
                  <label for="product-category">Category</label>
                  <select id="product-category" name="category" required><?= select_options(array_combine(PRODUCT_CATEGORIES, PRODUCT_CATEGORIES), $f['category']) ?></select>
                </div>
                <div class="admin-field">
                  <label for="product-active">Status</label>
                  <select id="product-active" name="is_active"><?= select_options(['1' => 'Active', '0' => 'Inactive'], (int) $f['is_active']) ?></select>
                </div>
              </div>

              <div class="admin-field">
                <label>Product Image</label>
                <label id="product-image-upload-wrap" for="product-image-file" style="display:block;border:2px dashed var(--border);border-radius:var(--radius-sm);padding:1rem;text-align:center;cursor:pointer;transition:border-color 0.2s;position:relative">
                  <input type="file" id="product-image-file" name="image_file" accept="image/*" data-preview="product-image-preview-img" data-preview-wrap="product-upload-preview" data-preview-name="product-upload-filename" style="position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0" />
                  <div id="product-upload-placeholder">
                    <div style="font-size:1.5rem;margin-bottom:0.35rem">📁</div>
                    <p style="margin:0;font-size:0.78rem;color:var(--text-muted)">Click to upload an image</p>
                    <p style="margin:0.2rem 0 0;font-size:0.68rem;color:var(--text-muted);opacity:0.6">JPG, PNG, WEBP — max 5MB</p>
                  </div>
                  <div id="product-upload-preview" style="display:none">
                    <img id="product-image-preview-img" alt="Preview of the new product image" style="max-height:140px;border-radius:4px;object-fit:contain" />
                    <p id="product-upload-filename" style="margin:0.4rem 0 0;font-size:0.7rem;color:var(--text-muted)"></p>
                  </div>
                </label>
                <div style="display:flex;align-items:center;gap:0.6rem;margin:0.65rem 0">
                  <div style="flex:1;height:1px;background:var(--border)"></div>
                  <span style="font-size:0.65rem;font-weight:700;letter-spacing:0.08em;color:var(--text-muted);text-transform:uppercase">or use URL</span>
                  <div style="flex:1;height:1px;background:var(--border)"></div>
                </div>
                <input type="text" id="product-image" name="image_url" placeholder="https://... or assets/images/shop/..." autocomplete="off" value="<?= e($f['image_url']) ?>" />
<?php if ($f['image_url']): ?>
                <div id="product-image-preview" style="margin-top:0.65rem">
                  <p style="margin:0 0 0.35rem;font-size:0.65rem;font-weight:700;letter-spacing:0.08em;color:var(--text-muted);text-transform:uppercase">Preview</p>
                  <img src="<?= e($f['image_url']) ?>" alt="Preview" style="max-height:140px;border-radius:4px;object-fit:contain" />
                </div>
<?php endif; ?>
                <p style="margin:0.4rem 0 0;font-size:0.68rem;color:var(--text-muted)">An uploaded file replaces the URL.</p>
              </div>

              <div class="admin-form-actions">
                <a href="admin-inventory.php" class="admin-btn admin-btn--ghost">Cancel</a>
                <button type="submit" class="admin-btn" id="product-submit-btn">Save Product</button>
              </div>
            </form>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
