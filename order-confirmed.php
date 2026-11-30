<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();

$order = load_order((int) get('id'), (int) $user['id']);
if (!$order) redirect('member-orders.php');
$pay = $order['payment'];

$pageTitle = 'Order Confirmed — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <div class="order-confirmed-box">
            <h2>ORDER CONFIRMED</h2>
            <p style="color:var(--text-muted);margin:0">Thank you for your purchase. Your order is being processed.</p>
          </div>

          <div id="confirmed-content">
            <div class="order-detail-grid">
              <div class="order-detail-card">
                <h3>Order Details</h3>
                <p style="margin:0;font-size:0.85rem"><strong>Order ID:</strong> <span id="conf-order-id">#<?= (int) $order['id'] ?></span></p>
                <p style="margin:0.5rem 0 0;font-size:0.85rem"><strong>Total:</strong> <span id="conf-total" style="color:var(--accent)"><?= money($order['total_amount']) ?></span></p>
                <p style="margin:0.5rem 0 0;font-size:0.85rem"><strong>Status:</strong> <span id="conf-status"><span class="order-status-badge status-<?= e($order['status']) ?>"><?= e($order['status']) ?></span></span></p>
              </div>
              <div class="order-detail-card">
                <h3>Delivery</h3>
                <p id="conf-address" class="dash-address-text"><?= e(address_block($order['shipping'])) ?></p>
                <p style="margin:0.75rem 0 0;font-size:0.85rem"><strong>Est. Delivery:</strong> <span id="conf-delivery"><?= fmt_long(estimated_delivery($order['created_at'])) ?></span></p>
              </div>
              <div class="order-detail-card">
                <h3>Payment</h3>
                <p style="margin:0;font-size:0.85rem"><strong>Method:</strong> <span id="conf-payment-method"><?= e(PAYMENT_LABELS[$pay['method'] ?? ''] ?? ($pay['method'] ?? '—')) ?></span></p>
                <p style="margin:0.5rem 0 0;font-size:0.85rem"><strong>Details:</strong> <span id="conf-payment-detail"><?= e($pay['details'] ?? '—') ?></span></p>
              </div>
            </div>
            <div class="member-form-actions">
              <a href="order-detail.php?id=<?= (int) $order['id'] ?>" id="conf-details-link" class="member-btn">View Order Details</a>
              <a href="shop.php" class="member-btn member-btn--ghost">Continue Shopping</a>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
