<?php
// ============================================
// ONYX GYM — Order detail + "Rate your purchase" (delivered orders only)
//   ?id=ORDER&review=PRODUCT  opens the review form
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];
$orderId = (int) get('id');
$order = load_order($orderId, $uid);
if (!$order) {
    if (!$orderId) redirect('member-orders.php');
}

$reviewError = '';
if ($order && is_post() && post('action') === 'review') {
    verify_csrf();
    $productId = (int) post('product_id');
    $rating = (int) post('rating');
    $inOrder = in_array($productId, array_map(fn($i) => (int) $i['product_id'], $order['items']), true);
    if ($order['status'] !== 'DELIVERED' || !$inOrder) {
        $reviewError = 'You can only review items from a delivered order.';
    } elseif ($rating < 1 || $rating > 5) {
        $reviewError = 'Please pick a star rating.';
    } elseif (val('SELECT id FROM reviews WHERE user_id = ? AND product_id = ? AND order_id = ?', [$uid, $productId, $orderId])) {
        $reviewError = 'You have already reviewed this product for this order.';
    } else {
        try {
            $image = upload_image('review_image', 'reviews');
            insert('reviews', [
                'product_id' => $productId, 'user_id' => $uid, 'order_id' => $orderId, 'rating' => $rating,
                'comment' => post('comment'), 'image_url' => $image, 'created_at' => now(),
            ]);
            flash('success', 'Thanks for your review!');
            redirect('order-detail.php?id=' . $orderId);
        } catch (RuntimeException $ex) {
            $reviewError = $ex->getMessage();
        }
    }
    $_GET['review'] = $productId; // keep the form open to show the error
}

$pageTitle = 'Order Details — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'minimal';

if ($order) {
    $status = $order['status'];
    $reviewed = array_map('intval', array_column(rows('SELECT product_id FROM reviews WHERE user_id = ? AND order_id = ?', [$uid, $orderId]), 'product_id'));
    $reviewable = array_values(array_filter($order['items'], fn($i) => !in_array((int) $i['product_id'], $reviewed, true)));
    $reviewProduct = null;
    foreach ($reviewable as $i) if ((int) $i['product_id'] === (int) get('review')) $reviewProduct = $i;

    $discountLabel = discount_label($order['discount_type'] !== 'NONE' ? $order['discount_type'] : null);
    if ($order['voucher_code']) {
        $discountLabel = $order['discount_type'] !== 'NONE'
            ? $discountLabel . ' + Voucher (' . $order['voucher_code'] . ')'
            : 'Voucher (' . $order['voucher_code'] . ')';
    }
    $pay = $order['payment'];
    $billingText = $order['billing_same'] ? address_block($order['shipping']) . "\n(Same as shipping)" : address_block($order['billing']);
}

require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <div class="receipt-actions no-print"><a href="member-orders.php" class="member-back-link">← Back to Orders</a><button type="button" class="member-btn member-btn--ghost" data-print>Print / Save as PDF</button></div>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin-bottom:1.5rem">ORDER DETAILS</h1>

<?php if (!$order): ?>
          <div id="detail-error" class="member-msg error">Order not found.</div>
<?php else: ?>
          <?= flash_box('member-msg') ?>
<?php if ($reviewError && empty($reviewProduct)): ?>
          <div class="member-msg error"><?= e($reviewError) ?></div>
<?php endif; ?>
          <div id="detail-content">
            <div class="order-stepper" id="order-stepper">
<?php foreach (order_steps($status) as $i => $s): ?>
              <div class="order-step<?= $s['done'] ? ' is-done' : '' ?><?= $s['active'] ? ' is-active' : '' ?>">
                <div class="order-step-dot"><?= $s['done'] ? '✓' : $i + 1 ?></div>
                <p class="order-step-label"><?= e($s['label']) ?></p>
              </div>
<?php endforeach; ?>
            </div>

            <div class="order-detail-grid">
              <div class="order-detail-card">
                <h3>Shipping Address</h3>
                <p id="detail-address" class="dash-address-text"><?= e(address_block($order['shipping'])) ?></p>
              </div>
              <div class="order-detail-card">
                <h3>Billing Address</h3>
                <p id="detail-billing" class="dash-address-text"><?= e($billingText) ?></p>
              </div>
              <div class="order-detail-card">
                <h3>Delivery Info</h3>
                <p style="margin:0;font-size:0.85rem"><strong>Order ID:</strong> <span id="detail-order-id">#<?= (int) $order['id'] ?></span></p>
                <p style="margin:0.5rem 0 0;font-size:0.85rem"><strong>Est. Delivery:</strong> <span id="detail-delivery"><?= fmt_long(estimated_delivery($order['created_at'])) ?></span></p>
                <p style="margin:0.5rem 0 0;font-size:0.85rem"><strong>Status:</strong> <span id="detail-status"><span class="order-status-badge status-<?= e($status) ?>"><?= e($status) ?></span></span></p>
              </div>
              <div class="order-detail-card">
                <h3>Payment</h3>
                <p style="margin:0;font-size:0.85rem"><strong>Method:</strong> <span id="detail-payment-method"><?= e(PAYMENT_LABELS[$pay['method'] ?? ''] ?? ($pay['method'] ?? '—')) ?></span></p>
                <p style="margin:0.5rem 0 0;font-size:0.85rem"><strong>Details:</strong> <span id="detail-payment-detail"><?= e($pay['details'] ?? '—') ?></span></p>
              </div>
            </div>

            <p class="member-section-title">Items</p>
            <div class="order-detail-card">
              <div class="order-items-list" id="detail-items">
<?php if (!$order['items']): ?>
                <p style="color:var(--text-muted);margin:0">Item details not available for this order.</p>
<?php endif; ?>
<?php foreach ($order['items'] as $item): ?>
                <div class="order-line-item">
<?php if ($item['image_url']): ?>
                  <img class="order-line-thumb" src="<?= e($item['image_url']) ?>" alt="<?= e($item['product_name']) ?>" onerror="this.style.display='none'" />
<?php else: ?>
                  <div class="order-line-thumb order-line-thumb--placeholder" aria-hidden="true">📦</div>
<?php endif; ?>
                  <div style="flex:1">
                    <p style="margin:0;font-weight:700;font-size:0.85rem"><?= e($item['product_name']) ?></p>
                    <p style="margin:0.2rem 0 0;font-size:0.75rem;color:var(--text-muted)">Qty: <?= (int) $item['quantity'] ?></p>
                  </div>
                  <p style="margin:0;color:var(--accent);font-weight:700"><?= money((float) $item['price'] * (int) $item['quantity']) ?></p>
                </div>
<?php endforeach; ?>
              </div>
            </div>

<?php if ($status === 'DELIVERED' && $order['items']): ?>
            <div id="review-section" class="review-section">
<?php if (!$reviewable): ?>
              <p class="member-section-title">Your Reviews</p>
              <div class="review-all-done">
                <span class="review-all-done-icon">⭐</span>
                <p>You've reviewed all items from this order. Thank you!</p>
              </div>
<?php else: ?>
              <p class="member-section-title">Rate Your Purchase</p>
              <p style="font-size:0.8rem;color:var(--text-muted);margin-bottom:1.5rem">Share your experience to help other shoppers.</p>
              <div class="review-items-list" id="review-items-list">
<?php foreach ($reviewable as $item): ?>
                <div class="review-item-row">
<?php if ($item['image_url']): ?>
                  <img class="review-item-thumb" src="<?= e($item['image_url']) ?>" alt="" />
<?php else: ?>
                  <div class="review-item-thumb review-item-thumb--placeholder">📦</div>
<?php endif; ?>
                  <div style="flex:1">
                    <p class="review-item-name"><?= e($item['product_name']) ?></p>
                  </div>
                  <a href="order-detail.php?id=<?= (int) $order['id'] ?>&amp;review=<?= (int) $item['product_id'] ?>" class="review-open-btn" style="text-decoration:none">Write Review</a>
                </div>
<?php endforeach; ?>
              </div>

<?php if ($reviewProduct): $closeHref = 'order-detail.php?id=' . (int) $order['id']; ?>
              <div class="review-modal-overlay is-open" id="review-modal-overlay" data-close-href="<?= e($closeHref) ?>">
                <form class="review-modal glass" method="post" enctype="multipart/form-data" action="order-detail.php?id=<?= (int) $order['id'] ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="review" />
                  <input type="hidden" name="product_id" value="<?= (int) $reviewProduct['product_id'] ?>" />
                  <a href="<?= e($closeHref) ?>" class="review-modal-close" id="review-modal-close" style="text-decoration:none">×</a>
                  <h3 class="review-modal-title" id="review-modal-product-name"><?= e($reviewProduct['product_name']) ?></h3>
                  <div class="review-star-picker php-stars" id="review-star-picker">
<?php foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Terrible'] as $n => $label): ?>
                    <input type="radio" name="rating" id="star-<?= $n ?>" value="<?= $n ?>"<?= (int) post('rating') === $n ? ' checked' : '' ?> />
                    <label for="star-<?= $n ?>" title="<?= $label ?>" aria-label="<?= $n ?> star<?= $n > 1 ? 's' : '' ?> — <?= $label ?>">
                      <svg width="28" height="28" viewBox="0 0 24 24"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26" stroke="none" class="star-fill"/></svg>
                    </label>
<?php endforeach; ?>
                  </div>
                  <p class="review-star-label" id="review-star-label">Tap to rate</p>
                  <textarea class="review-comment" id="review-comment" name="comment" placeholder="Tell others about your experience (optional)..." rows="4"><?= e(post('comment')) ?></textarea>
                  <div class="review-image-upload">
                    <label class="review-image-label" for="review-image-input">
                      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                      Add Photo
                    </label>
                    <input type="file" id="review-image-input" name="review_image" accept="image/*" style="display:none" data-preview="review-image-preview" data-preview-name="review-image-name" />
                    <span class="review-image-name" id="review-image-name"></span>
                  </div>
                  <img class="review-image-preview" id="review-image-preview" style="display:none" alt="Preview" />
<?php if ($reviewError): ?>
                  <div id="review-submit-error" class="member-msg error" style="display:block;margin-top:0.75rem"><?= e($reviewError) ?></div>
<?php endif; ?>
                  <button type="submit" class="review-submit-btn" id="review-submit-btn">Submit Review</button>
                </form>
              </div>
<?php endif; ?>
<?php endif; ?>
            </div>
<?php endif; ?>

            <aside class="shop-summary-panel" style="position:static;margin-top:1.5rem;max-width:400px">
              <div id="detail-summary">
                <p class="shop-summary-title">Price Breakdown</p>
                <div class="shop-summary-row"><span>Subtotal</span><span><?= money($order['subtotal']) ?></span></div>
<?php if ((float) $order['discount_amount'] > 0): ?>
                <div class="shop-summary-row shop-summary-discount"><span><?= e($discountLabel) ?></span><span>-<?= money($order['discount_amount']) ?></span></div>
<?php endif; ?>
                <div class="shop-summary-row"><span>Shipping</span><span><?= money($order['shipping_cost']) ?></span></div>
                <div class="shop-summary-row"><span>Tax</span><span><?= money($order['tax_amount']) ?></span></div>
                <div class="shop-summary-row shop-summary-total"><span>Total</span><span><?= money($order['total_amount']) ?></span></div>
              </div>
            </aside>
          </div>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
