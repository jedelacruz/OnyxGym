<?php
// ============================================
// ONYX GYM — Wishlist
//   POST action=remove | to_cart (product_id)
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];

if (is_post()) {
    verify_csrf();
    $pid = (int) post('product_id');
    if (post('action') === 'to_cart') {
        try {
            add_to_cart($uid, $pid, 1);
            q('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?', [$uid, $pid]);
            flash('success', 'Moved to your cart.');
        } catch (RuntimeException $ex) {
            flash('error', $ex->getMessage());
        }
    } elseif (post('action') === 'remove') {
        q('DELETE FROM wishlist WHERE user_id = ? AND product_id = ?', [$uid, $pid]);
        flash('success', 'Removed from your wishlist.');
    }
    redirect('wishlist.php');
}

$items = rows('SELECT p.*, w.created_at AS saved_at FROM wishlist w JOIN products p ON p.id = w.product_id WHERE w.user_id = ? ORDER BY w.created_at DESC', [$uid]);

$pageTitle = 'Wishlist — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="shop.php" class="member-back-link">← Continue shopping</a>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2.25rem);margin-bottom:1.5rem">WISHLIST</h1>
          <?= flash_box('member-msg') ?>
<?php if (!$items): ?>
          <div class="empty-state">
            <h3>Nothing saved yet</h3>
            <p>Tap the heart on any product to save it here.</p>
            <a href="shop.php" class="member-btn">Browse the shop</a>
          </div>
<?php else: ?>
          <div class="member-table-wrap">
            <table class="member-table">
              <thead><tr><th>Product</th><th>Price</th><th>Availability</th><th></th></tr></thead>
              <tbody>
<?php foreach ($items as $p): $out = (int) $p['stock'] <= 0 || !(int) $p['is_active']; ?>
                <tr>
                  <td>
                    <a href="shop.php?view=<?= (int) $p['id'] ?>" style="display:flex;align-items:center;gap:0.75rem;color:inherit;text-decoration:none">
                      <img src="<?= e($p['image_url']) ?>" alt="" width="48" height="48" style="object-fit:contain;background:var(--tile-bg);border-radius:6px;padding:4px" />
                      <strong><?= e($p['name']) ?></strong>
                    </a>
                  </td>
                  <td><?= money($p['price'], 0) ?></td>
                  <td><?= $out ? '<span class="chip chip--danger">Out of stock</span>' : ((int) $p['stock'] <= LOW_STOCK_THRESHOLD ? '<span class="chip chip--warn">Only ' . (int) $p['stock'] . ' left</span>' : '<span class="chip chip--ok">In stock</span>') ?></td>
                  <td>
                    <div style="display:flex;gap:0.4rem;justify-content:flex-end">
<?php if (!$out): ?>
                      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="to_cart" /><input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>" /><button type="submit" class="member-btn" style="padding:0.45rem 0.9rem;font-size:0.7rem">Move to cart</button></form>
<?php endif; ?>
                      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="remove" /><input type="hidden" name="product_id" value="<?= (int) $p['id'] ?>" /><button type="submit" class="member-btn member-btn--ghost" style="padding:0.45rem 0.9rem;font-size:0.7rem">Remove</button></form>
                    </div>
                  </td>
                </tr>
<?php endforeach; ?>
              </tbody>
            </table>
          </div>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
