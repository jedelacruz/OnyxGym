<?php
// ============================================
// ONYX GYM — Member cart
// Tick / untick items for checkout, change quantity, remove.
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];

if (is_post()) {
    verify_csrf();
    $action = post('action');
    $itemId = (int) post('item_id');
    $item = $itemId ? row('SELECT c.*, p.stock, p.name FROM cart_items c JOIN products p ON p.id = c.product_id WHERE c.id = ? AND c.user_id = ?', [$itemId, $uid]) : null;

    if ($action === 'select_all') {
        q('UPDATE cart_items SET selected = ? WHERE user_id = ?', [post('selected') ? 1 : 0, $uid]);
    } elseif ($action === 'toggle' && $item) {
        update('cart_items', ['selected' => post('selected') ? 1 : 0], 'id = ?', [$itemId]);
    } elseif ($action === 'qty' && $item) {
        $qty = (int) post('quantity');
        if ($qty < 1) redirect('member-cart.php?remove=' . $itemId);
        if ((int) $item['stock'] > 0 && $qty > (int) $item['stock']) {
            flash('error', 'Only ' . $item['stock'] . ' available in stock.');
        } else {
            update('cart_items', ['quantity' => $qty], 'id = ?', [$itemId]);
        }
    } elseif ($action === 'remove' && $item) {
        q('DELETE FROM cart_items WHERE id = ?', [$itemId]);
    } elseif ($action === 'checkout') {
        if (!val('SELECT COUNT(*) FROM cart_items WHERE user_id = ? AND selected = 1', [$uid])) {
            flash('error', 'Please select at least one item to checkout.');
        } else {
            unset($_SESSION['checkout']);
            redirect('checkout.php');
        }
    }
    redirect('member-cart.php');
}

$items = cart_items($uid);
$selected = array_values(array_filter($items, fn($i) => (int) $i['selected'] === 1));
$totals = calc_totals(cart_subtotal($selected), $user['discount_type'] ?: 'NONE');
$removeItem = null;
foreach ($items as $i) if ((int) $i['id'] === (int) get('remove')) $removeItem = $i;
$allSelected = $items && count($selected) === count($items);

ob_start();
?>
    <!-- Remove confirmation -->
    <div class="shop-modal-overlay<?= $removeItem ? ' is-open' : '' ?>" id="remove-modal" data-close-href="member-cart.php">
      <div class="shop-confirm-modal">
        <h3>Remove Product</h3>
        <p id="remove-modal-text">Remove "<?= e($removeItem['name'] ?? 'this item') ?>" from your cart?</p>
        <div class="shop-confirm-actions">
          <a href="member-cart.php" class="member-btn member-btn--ghost" id="remove-cancel">Cancel</a>
          <form method="post" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="remove" />
            <input type="hidden" name="item_id" value="<?= (int) ($removeItem['id'] ?? 0) ?>" />
            <button type="submit" class="member-btn" id="remove-confirm" style="background:rgba(255,50,50,0.2);color:#ff5555;border:1px solid rgba(255,50,50,0.4)">Remove</button>
          </form>
        </div>
      </div>
    </div>
<?php
$afterSite = ob_get_clean();

$pageTitle = 'My Cart — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="shop.php" class="member-back-link">← Continue Shopping</a>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin-bottom:1.5rem">MY CART</h1>
          <?= flash_box('member-msg') ?>

<?php if (!$items): ?>
          <div id="cart-empty" class="shop-empty-state">
            <p>Your cart is empty.</p>
            <a href="shop.php" class="member-btn" style="margin-top:1rem">Browse Shop</a>
          </div>
<?php else: ?>
          <div class="shop-page-layout" id="cart-layout" style="display:grid">
            <div class="shop-cart-list" id="cart-list">
              <div class="cart-select-all-row" id="select-all-wrap">
                <form method="post" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="select_all" />
                  <input type="hidden" name="selected" value="0" />
                  <label class="cart-checkbox-label">
                    <input type="checkbox" id="cart-select-all" class="cart-checkbox" name="selected" value="1" data-autosubmit<?= $allSelected ? ' checked' : '' ?> />
                    <span>Select All (<?= count($items) ?> items)</span>
                  </label>
                  <noscript><button type="submit" class="member-btn member-btn--sm">Apply</button></noscript>
                </form>
              </div>
<?php foreach ($items as $item):
    $maxQty = (int) $item['stock'] > 0 ? (int) $item['stock'] : 99;
    $checked = (int) $item['selected'] === 1; ?>
              <div class="shop-cart-item<?= $checked ? '' : ' cart-item--deselected' ?>" data-cart-item-id="<?= (int) $item['id'] ?>">
                <form method="post" class="cart-item-checkbox-wrap" aria-label="Select <?= e($item['name']) ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="toggle" />
                  <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>" />
                  <input type="hidden" name="selected" value="0" />
                  <input type="checkbox" class="cart-checkbox cart-item-checkbox" name="selected" value="1" data-autosubmit<?= $checked ? ' checked' : '' ?> />
                </form>
                <img class="shop-cart-thumb" src="<?= e($item['image_url']) ?>" alt="<?= e($item['name']) ?>" />
                <div>
                  <p class="shop-cart-name"><?= e($item['name']) ?></p>
                  <p class="shop-cart-meta"><?= e($item['category']) ?></p>
                  <div class="shop-qty-control" aria-label="Quantity for <?= e($item['name']) ?>">
<?php foreach (['dec', 'input', 'inc'] as $part): ?>
                    <form method="post" style="display:contents">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="qty" />
                      <input type="hidden" name="item_id" value="<?= (int) $item['id'] ?>" />
<?php if ($part === 'dec'): ?>
                      <button type="submit" class="shop-qty-btn" name="quantity" value="<?= (int) $item['quantity'] - 1 ?>" aria-label="Decrease quantity">−</button>
<?php elseif ($part === 'input'): ?>
                      <input type="number" class="shop-qty-input" name="quantity" value="<?= (int) $item['quantity'] ?>" min="1" max="<?= $maxQty ?>" aria-label="Quantity" data-autosubmit />
<?php else: ?>
                      <button type="submit" class="shop-qty-btn" name="quantity" value="<?= (int) $item['quantity'] + 1 ?>"<?= (int) $item['quantity'] >= $maxQty ? ' disabled' : '' ?> aria-label="Increase quantity">+</button>
<?php endif; ?>
                    </form>
<?php endforeach; ?>
                  </div>
<?php if ((int) $item['stock'] > 0): ?>
                  <p class="shop-cart-stock"><?= (int) $item['stock'] ?> in stock</p>
<?php endif; ?>
                  <p class="shop-cart-price"><?= money((float) $item['price'] * (int) $item['quantity']) ?></p>
                </div>
                <div class="shop-cart-actions">
                  <a href="member-cart.php?remove=<?= (int) $item['id'] ?>" class="shop-remove-btn">Remove</a>
                </div>
              </div>
<?php endforeach; ?>
            </div>
            <aside class="shop-summary-panel">
              <div id="cart-summary"><?= order_summary_html($selected, $totals) ?></div>
              <form method="post" style="margin:0">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="checkout" />
                <button type="submit" class="member-btn" id="checkout-link"<?= $selected ? '' : ' disabled style="opacity:0.4;pointer-events:none" title="Select at least one item to checkout"' ?>>Checkout</button>
              </form>
            </aside>
          </div>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
