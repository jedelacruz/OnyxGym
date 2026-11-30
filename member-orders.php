<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();

// Member cancels a PENDING / PROCESSING order
if (is_post() && post('action') === 'cancel') {
    verify_csrf();
    $order = row('SELECT * FROM orders WHERE id = ? AND user_id = ?', [(int) post('order_id'), $user['id']]);
    if ($order && in_array($order['status'], ['PENDING', 'PROCESSING'], true)) {
        try {
            change_order_status((int) $order['id'], 'CANCELLED');
            flash('success', 'Order #' . $order['id'] . ' has been cancelled.');
        } catch (RuntimeException $ex) {
            flash('error', 'Failed to cancel order. ' . $ex->getMessage());
        }
    } else {
        flash('error', 'This order can no longer be cancelled.');
    }
    redirect('member-orders.php');
}

$orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$user['id']]);

$pageTitle = 'Order History — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="dashboard.php" class="member-back-link">← Back to Dashboard</a>
          <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem">
            <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin:0">ORDER HISTORY</h1>
            <a href="member-refunds.php" class="member-btn" style="font-size:0.78rem;padding:0.5rem 1rem">↩️ Request a Refund</a>
          </div>
          <?= flash_box('member-msg') ?>

<?php if ($orders): ?>
          <div class="order-table-wrap" id="orders-table-wrap">
            <table class="order-table">
              <thead>
                <tr>
                  <th>ID</th>
                  <th>Date</th>
                  <th>Status</th>
                  <th>Shipping</th>
                  <th>Order</th>
                  <th>Details</th>
                </tr>
              </thead>
              <tbody id="orders-tbody"><?= order_rows_html($orders, true) ?></tbody>
            </table>
          </div>
<?php else: ?>
          <div id="orders-empty" class="shop-empty-state">
            <p>No orders yet.</p>
            <a href="shop.php" class="member-btn" style="margin-top:1rem">Start Shopping</a>
          </div>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
