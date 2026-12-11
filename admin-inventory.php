<?php
// ============================================
// ONYX GYM — Admin inventory
//   GET  ?q=&cat=&status=   filters      ?stock=ID  opens "Adjust Stock"
//   POST action=stock | delete
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

if (is_post()) {
    verify_csrf();
    $id = (int) post('product_id');
    $p = row('SELECT * FROM products WHERE id = ?', [$id]);
    $back = 'admin-inventory.php' . (post('back') ? '?' . post('back') : '');
    if (!$p) {
        flash('error', 'Product not found.');
    } elseif (post('action') === 'stock') {
        $amount = max(0, (int) post('amount'));
        $mode = post('mode');
        $new = $mode === 'add' ? $p['stock'] + $amount : ($mode === 'subtract' ? max(0, $p['stock'] - $amount) : $amount);
        update('products', ['stock' => $new], 'id = ?', [$id]);
        audit('PRODUCT_UPDATED', "Updated stock for {$p['name']} (id=$id): {$p['stock']} → $new");
        flash('success', "Stock for \"{$p['name']}\" updated to $new.");
    } elseif (post('action') === 'delete') {
        try {
            q('DELETE FROM products WHERE id = ?', [$id]);
            archive_to_bin('product', $p['name'], $p);
            audit('PRODUCT_DELETED', "Deleted product: {$p['name']} (id=$id)");
            flash('success', "\"{$p['name']}\" moved to Recycle Bin and deleted.");
        } catch (PDOException $ex) {
            flash('error', "Failed to delete product. \"{$p['name']}\" appears in past orders — set it to Inactive instead so order history stays intact.");
        }
    }
    redirect($back);
}

$all = rows('SELECT * FROM products ORDER BY id');
$q = get('q');
$cat = get('cat');
$status = get('status');
$filtered = array_values(array_filter($all, function ($p) use ($q, $cat, $status) {
    if ($cat && $p['category'] !== $cat) return false;
    if ($status === 'active' && !(int) $p['is_active']) return false;
    if ($status === 'inactive' && (int) $p['is_active']) return false;
    if ($status === 'low' && !((int) $p['stock'] > 0 && (int) $p['stock'] <= LOW_STOCK_THRESHOLD)) return false;
    if ($status === 'out' && (int) $p['stock'] !== 0) return false;
    if ($q !== '') {
        $needle = mb_strtolower($q);
        return str_contains(mb_strtolower($p['name']), $needle) || str_contains(mb_strtolower((string) $p['category']), $needle) || str_contains(mb_strtolower((string) $p['description']), $needle);
    }
    return true;
}));

$active = array_filter($all, fn($p) => (int) $p['is_active']);
$units = array_sum(array_column($all, 'stock'));
$value = array_sum(array_map(fn($p) => $p['price'] * $p['stock'], $all));
$outCount = count(array_filter($active, fn($p) => (int) $p['stock'] === 0));
$lowCount = count(array_filter($active, fn($p) => $p['stock'] > 0 && $p['stock'] <= LOW_STOCK_THRESHOLD));
$alerts = [];
if ($outCount) $alerts[] = "$outCount out of stock";
if ($lowCount) $alerts[] = "$lowCount low stock (≤" . LOW_STOCK_THRESHOLD . ' units)';

$cats = [];
foreach ($all as $p) {
    $c = $p['category'] ?: 'Uncategorized';
    $cats[$c] = $cats[$c] ?? ['count' => 0, 'stock' => 0];
    $cats[$c]['count']++;
    $cats[$c]['stock'] += (int) $p['stock'];
}
$maxCount = max(array_merge([1], array_column($cats, 'count')));
$catColors = ['Strength' => '#ccff00', 'Cardio' => '#55aaff', 'Supplements' => '#ff9944'];

$queryString = http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'status' => $status]));
$stockProduct = null;
foreach ($all as $p) if ((int) $p['id'] === (int) get('stock')) $stockProduct = $p;
$closeHref = 'admin-inventory.php' . ($queryString ? "?$queryString" : '');

ob_start();
if ($stockProduct): ?>
    <!-- Quick Adjust Stock Modal -->
    <div class="admin-modal-overlay is-open" id="stock-modal" data-close-href="<?= e($closeHref) ?>">
      <form class="admin-modal" style="max-width:400px" role="dialog" aria-labelledby="stock-modal-title" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="stock" />
        <input type="hidden" name="product_id" value="<?= (int) $stockProduct['id'] ?>" />
        <input type="hidden" name="back" value="<?= e($queryString) ?>" />
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="stock-modal-title">Adjust Stock</h2>
          <a href="<?= e($closeHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-modal-body" style="padding:1.25rem 1.5rem">
          <p id="stock-product-name" style="margin:0 0 1rem;font-weight:700;font-size:0.9rem"><?= e($stockProduct['name']) ?></p>
          <p style="margin:0 0 0.35rem;font-size:0.75rem;color:var(--text-muted)">Current Stock: <strong id="stock-current" style="color:var(--text-main)"><?= (int) $stockProduct['stock'] ?></strong></p>
          <div class="admin-field" style="margin-top:0.75rem">
            <label for="stock-mode">Adjustment Type</label>
            <select id="stock-mode" name="mode">
              <option value="set">Set to exact amount</option>
              <option value="add">Add to current stock</option>
              <option value="subtract">Subtract from current stock</option>
            </select>
          </div>
          <div class="admin-field">
            <label for="stock-amount">Amount</label>
            <input type="number" id="stock-amount" name="amount" min="0" value="0" />
          </div>
          <p style="margin:0.25rem 0 0;font-size:0.75rem;color:var(--text-muted)">New stock will be: <strong id="stock-preview" data-current="<?= (int) $stockProduct['stock'] ?>" style="color:var(--accent)">—</strong></p>
        </div>
        <div class="admin-modal-footer" style="padding:1rem 1.5rem;display:flex;justify-content:flex-end;gap:0.5rem;border-top:1px solid var(--border)">
          <a href="<?= e($closeHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" class="admin-btn" id="btn-confirm-stock">Apply</button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Inventory — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Inventory</span>
              <h1 class="admin-title">PRODUCT INVENTORY</h1>
              <p class="admin-desc">Manage products, monitor stock levels, and track inventory value.</p>
            </header>

            <!-- ── Summary Stats ── -->
            <div class="admin-stats" id="inventory-stats" style="display:grid">
              <div class="admin-stat-card">
                <p class="admin-stat-label">Total Products</p>
                <p class="admin-stat-value accent" id="stat-total"><?= count($all) ?></p>
              </div>
              <div class="admin-stat-card">
                <p class="admin-stat-label">Active Products</p>
                <p class="admin-stat-value" id="stat-active"><?= count($active) ?></p>
              </div>
              <div class="admin-stat-card">
                <p class="admin-stat-label">Total Stock Units</p>
                <p class="admin-stat-value" id="stat-units"><?= number_format($units) ?></p>
              </div>
              <div class="admin-stat-card">
                <p class="admin-stat-label">Inventory Value</p>
                <p class="admin-stat-value accent" id="stat-value" style="font-size:1.1rem"><?= money($value) ?></p>
              </div>
            </div>

<?php if ($alerts): ?>
            <!-- ── Low Stock Alert ── -->
            <div id="low-stock-alert" style="background:rgba(255,160,0,0.08);border:1px solid rgba(255,160,0,0.3);border-radius:var(--radius-sm);padding:0.85rem 1.1rem;margin-bottom:1.25rem">
              <strong style="color:#ffaa00;font-size:0.75rem;letter-spacing:0.08em;text-transform:uppercase">⚠ Low Stock Alert</strong>
              <span id="low-stock-text" style="font-size:0.8rem;color:var(--text-muted);margin-left:0.5rem"><?= e(implode(' · ', $alerts)) ?></span>
            </div>
<?php endif; ?>

            <!-- ── Category Breakdown ── -->
            <div id="category-breakdown" style="margin-bottom:1.5rem">
              <p style="font-size:0.65rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:var(--text-muted);margin:0 0 0.65rem">Category Breakdown</p>
              <div id="category-bars" style="display:flex;flex-direction:column;gap:0.5rem">
<?php foreach ($cats as $c => $info): $pct = round($info['count'] / $maxCount * 100); ?>
                <div style="display:flex;align-items:center;gap:0.75rem">
                  <span style="font-size:0.7rem;font-weight:700;color:var(--text-muted);width:90px;flex-shrink:0"><?= e($c) ?></span>
                  <div style="flex:1;height:6px;background:rgba(255,255,255,0.06);border-radius:999px;overflow:hidden">
                    <div style="height:100%;width:<?= $pct ?>%;background:<?= $catColors[$c] ?? '#888' ?>;border-radius:999px;transition:width 0.4s"></div>
                  </div>
                  <span style="font-size:0.7rem;color:var(--text-muted);width:60px;text-align:right;flex-shrink:0"><?= $info['count'] ?> product<?= $info['count'] !== 1 ? 's' : '' ?></span>
                  <span style="font-size:0.7rem;color:var(--text-muted);width:80px;text-align:right;flex-shrink:0"><?= $info['stock'] ?> units</span>
                </div>
<?php endforeach; ?>
              </div>
            </div>

            <?= flash_box('admin-msg') ?>

            <form class="admin-toolbar" method="get">
              <input type="search" id="inventory-search" name="q" class="admin-search" placeholder="Search by name or category..." value="<?= e($q) ?>" />
              <select id="inventory-category-filter" name="cat" class="admin-status-select" aria-label="Filter by category" data-autosubmit>
                <?= select_options(['' => 'All Categories'] + array_combine(PRODUCT_CATEGORIES, PRODUCT_CATEGORIES), $cat) ?>
              </select>
              <select id="inventory-status-filter" name="status" class="admin-status-select" aria-label="Filter by status" data-autosubmit>
                <?= select_options(['' => 'All Status', 'active' => 'Active', 'inactive' => 'Inactive', 'low' => 'Low Stock (≤5)', 'out' => 'Out of Stock'], $status) ?>
              </select>
              <a href="create-product.php" class="admin-btn" id="btn-add-product">+ Add Product</a>
            </form>

            <div class="admin-table-wrap" id="inventory-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Product</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Stock Value</th>
                    <th>Quick Adjust</th>
                    <th>Status</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="inventory-tbody">
<?php if (!$filtered): ?>
                  <tr><td colspan="8" class="admin-empty">No products match the current filters.</td></tr>
<?php endif; ?>
<?php foreach ($filtered as $p): $stock = (int) $p['stock']; ?>
                  <tr>
                    <td>
                      <div class="admin-product-cell">
<?php if ($p['image_url']): ?>
                        <img src="<?= e($p['image_url']) ?>" alt="" class="admin-product-thumb" style="object-fit:cover;border-radius:4px" />
<?php else: ?>
                        <div style="width:36px;height:36px;background:rgba(255,255,255,0.05);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0">📦</div>
<?php endif; ?>
                        <div>
                          <span class="admin-product-name"><?= e($p['name']) ?></span>
<?php if ($p['description']): ?>
                          <p style="margin:0.15rem 0 0;font-size:0.7rem;color:var(--text-muted);line-height:1.3;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($p['description']) ?></p>
<?php endif; ?>
                        </div>
                      </div>
                    </td>
                    <td><span style="font-size:0.7rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:999px;background:rgba(255,255,255,0.06);color:var(--text-muted)"><?= e($p['category'] ?: '—') ?></span></td>
                    <td><strong><?= money($p['price']) ?></strong><br /><span style="font-size:0.7rem;color:var(--text-muted)" title="Cost price · margin">cost <?= money($p['cost_price'], 0) ?> · <?= (float) $p['price'] > 0 ? round(((float) $p['price'] - (float) $p['cost_price']) / (float) $p['price'] * 100) : 0 ?>%</span></td>
                    <td>
<?php if ($stock === 0): ?>
                      <span style="color:#ff5555;font-weight:700" title="Out of stock">0 <span style="font-size:0.65rem">OUT</span></span>
<?php elseif ($stock <= LOW_STOCK_THRESHOLD): ?>
                      <span style="color:#ffaa00;font-weight:700" title="Low stock">⚠ <?= $stock ?></span>
<?php else: ?>
                      <span style="color:#00cc66;font-weight:600"><?= $stock ?></span>
<?php endif; ?>
                    </td>
                    <td style="font-size:0.8rem;color:var(--text-muted)"><?= money($p['price'] * $stock) ?></td>
                    <td>
                      <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-inventory.php?<?= e(http_build_query(array_filter(['q' => $q, 'cat' => $cat, 'status' => $status, 'stock' => $p['id']]))) ?>" title="Adjust stock">📦 Adjust</a>
                    </td>
                    <td>
                      <span class="admin-badge <?= (int) $p['is_active'] ? 'admin-badge--active' : 'admin-badge--inactive' ?>"><?= (int) $p['is_active'] ? 'Active' : 'Inactive' ?></span>
                    </td>
                    <td>
                      <div class="admin-table-actions">
                        <a class="admin-btn admin-btn--ghost admin-btn--sm" href="create-product.php?id=<?= (int) $p['id'] ?>">Edit</a>
                        <form method="post" class="inline-form" data-confirm="Archive and delete &quot;<?= e($p['name']) ?>&quot;? The item will be moved to the Recycle Bin first.">
                          <?= csrf_field() ?>
                          <input type="hidden" name="action" value="delete" />
                          <input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>" />
                          <input type="hidden" name="back" value="<?= e($queryString) ?>" />
                          <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
<?php if ($filtered): ?>
            <p id="inventory-count" style="font-size:0.75rem;color:var(--text-muted);margin-top:0.75rem">Showing <?= count($filtered) ?> of <?= count($all) ?> product<?= count($all) !== 1 ? 's' : '' ?></p>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
