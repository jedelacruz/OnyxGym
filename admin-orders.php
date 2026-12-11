<?php
// ============================================
// ONYX GYM — Admin orders
//   ?q=&status=   filters    ?modal=create    ?items=ORDER_ID
//   POST action=create | status | delete
// ============================================
require __DIR__ . '/includes/functions.php';
$admin = require_staff();
$isOwner = $admin['role'] === 'ADMIN';

$back = function (): string {
    $qs = http_build_query(array_filter(['q' => post('q'), 'status' => post('filter')]));
    return 'admin-orders.php' . ($qs ? "?$qs" : '');
};

if (is_post()) {
    verify_csrf();
    $action = post('action');
    $id = (int) post('order_id');
    if (in_array($action, ['create', 'delete'], true) && !$isOwner) {
        flash('error', 'Only the owner can create or delete orders.');
        redirect('admin-orders.php');
    }

    if ($action === 'create') {
        try {
            $status = in_array(post('status'), ORDER_STATUSES, true) ? post('status') : 'PENDING';
            $customer = row("SELECT * FROM users WHERE id = ? AND role = 'CUSTOMER'", [(int) post('user_id')]);
            if (!$customer) throw new RuntimeException('Choose a customer.');
            $newId = create_order((int) $customer['id'], [['product_id' => (int) post('product_id'), 'quantity' => (int) post('quantity')]], ['status' => $status]);
            audit('ORDER_CREATED', "Created order #$newId for {$customer['full_name']}");
            notify_order_status((int) $customer['id'], $newId, $status, $admin['full_name']);
            flash('success', 'Order created successfully.');
        } catch (RuntimeException $ex) {
            flash('error', 'Failed to create order. ' . $ex->getMessage());
        }
    } elseif ($action === 'status') {
        try {
            $status = post('status');
            $order = change_order_status($id, $status);
            audit('ORDER_STATUS_UPDATED', "Order #$id status changed to $status");
            notify_order_status((int) $order['user_id'], $id, $status, $admin['full_name']);
            flash('success', "Order #$id updated to $status.");
        } catch (RuntimeException $ex) {
            flash('error', 'Failed to update order. ' . $ex->getMessage());
        }
    } elseif ($action === 'delete') {
        $order = load_order($id);
        if ($order) {
            $snapshot = $order;
            $snapshot['order_items_raw'] = rows('SELECT * FROM order_items WHERE order_id = ?', [$id]);
            q('DELETE FROM orders WHERE id = ?', [$id]);
            archive_to_bin('order', "Order #$id", $snapshot);
            audit('ORDER_DELETED', "Deleted order #$id ({$order['customer_name']}, " . money($order['total_amount']) . ')');
            flash('success', "Order #$id moved to Recycle Bin and deleted.");
        }
    }
    redirect($back());
}

$q = get('q');
$filter = in_array(get('status'), ORDER_STATUSES, true) ? get('status') : '';
$orders = rows('SELECT o.*, u.full_name AS customer_name, (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.id) AS item_count
                FROM orders o JOIN users u ON u.id = o.user_id ORDER BY o.created_at DESC, o.id DESC');
$filtered = array_values(array_filter($orders, function ($o) use ($q, $filter) {
    if ($filter && $o['status'] !== $filter) return false;
    if ($q === '') return true;
    $n = mb_strtolower(ltrim($q, '#'));
    return str_contains((string) $o['id'], $n) || str_contains(mb_strtolower($o['customer_name']), $n) || str_contains(mb_strtolower($o['status']), $n);
}));
$qs = http_build_query(array_filter(['q' => $q, 'status' => $filter]));
$closeHref = 'admin-orders.php' . ($qs ? "?$qs" : '');

$hidden = '<input type="hidden" name="q" value="' . e($q) . '" /><input type="hidden" name="filter" value="' . e($filter) . '" />';

ob_start();
if (get('modal') === 'create' && $isOwner):
    $customers = rows("SELECT id, full_name, email FROM users WHERE role = 'CUSTOMER' ORDER BY full_name");
    $products = rows('SELECT id, name, price, stock FROM products WHERE is_active = 1 ORDER BY name'); ?>
    <!-- Create Order Modal -->
    <div class="admin-modal-overlay is-open" id="order-modal" data-close-href="<?= e($closeHref) ?>">
      <div class="admin-modal" role="dialog" aria-labelledby="order-modal-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="order-modal-title">Create Order</h2>
          <a href="<?= e($closeHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
<?php if (!$customers || !$products): ?>
        <p class="admin-msg error" style="display:block"><?= !$customers ? 'Add a customer before creating an order.' : 'No active products available.' ?></p>
<?php else: ?>
        <form class="admin-form" id="order-form" method="post">
          <?= csrf_field() ?><?= $hidden ?>
          <input type="hidden" name="action" value="create" />
          <div class="admin-field">
            <label for="order-customer">Customer</label>
            <select id="order-customer" name="user_id" required>
<?php foreach ($customers as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['full_name']) ?> (<?= e($c['email']) ?>)</option>
<?php endforeach; ?>
            </select>
          </div>
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="order-product">Product</label>
              <select id="order-product" name="product_id" required>
<?php foreach ($products as $p): ?>
                <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> — <?= money($p['price']) ?> (stock: <?= (int) $p['stock'] ?>)</option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="admin-field">
              <label for="order-quantity">Quantity</label>
              <input type="number" id="order-quantity" name="quantity" min="1" value="1" required />
            </div>
          </div>
          <div class="admin-field">
            <label for="order-status">Status</label>
            <select id="order-status" name="status"><?= select_options(array_combine(ORDER_STATUSES, array_map('ucfirst', array_map('strtolower', ORDER_STATUSES))), 'PENDING') ?></select>
          </div>
          <div class="admin-form-actions">
            <a href="<?= e($closeHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
            <button type="submit" class="admin-btn">Create Order</button>
          </div>
        </form>
<?php endif; ?>
      </div>
    </div>
<?php elseif (get('items') && ($io = load_order((int) get('items')))): ?>
    <!-- Order Items Modal -->
    <div class="admin-modal-overlay is-open" id="order-items-modal" data-close-href="<?= e($closeHref) ?>">
      <div class="admin-modal" style="max-width:680px" role="dialog" aria-labelledby="order-items-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="order-items-title">Order #<?= (int) $io['id'] ?> — Items</h2>
          <a href="<?= e($closeHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-modal-body" style="padding:1.25rem 1.5rem">
          <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:0.75rem;margin-bottom:1.25rem">
<?php foreach (['Customer' => e($io['customer_name']), 'Date' => fmt_datetime($io['created_at']), 'Total' => money($io['total_amount']), 'Status' => e($io['status'])] as $label => $value): ?>
            <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-sm);padding:0.75rem">
              <p style="margin:0 0 0.2rem;font-size:0.6rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:var(--text-muted)"><?= $label ?></p>
              <p style="margin:0;font-size:0.8rem;font-weight:<?= $label === 'Total' ? '700;color:var(--accent)' : '600' ?>"><?= $value ?></p>
            </div>
<?php endforeach; ?>
          </div>
          <div class="admin-table-wrap" style="max-height:320px;overflow-y:auto">
            <table class="admin-table">
              <thead>
                <tr><th>Product</th><th>Category</th><th style="text-align:center">Qty</th><th style="text-align:right">Price</th></tr>
              </thead>
              <tbody id="order-items-tbody">
<?php foreach ($io['items'] as $it): ?>
                <tr>
                  <td>
<?php if ($it['image_url']): ?>
                    <img src="<?= e($it['image_url']) ?>" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:4px;margin-right:0.5rem;vertical-align:middle" />
<?php endif; ?>
                    <strong><?= e($it['product_name']) ?></strong>
                  </td>
                  <td style="color:var(--text-muted);font-size:0.8rem"><?= e($it['category'] ?: '—') ?></td>
                  <td style="text-align:center"><?= (int) $it['quantity'] ?></td>
                  <td style="text-align:right"><?= money($it['price']) ?> <span style="color:var(--text-muted);font-size:0.75rem">× <?= (int) $it['quantity'] ?> = <?= money($it['price'] * $it['quantity']) ?></span></td>
                </tr>
<?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:0.75rem;margin-top:1rem;font-size:0.78rem;color:var(--text-muted)">
            <div><strong style="color:var(--text-main)">Ship to</strong><br /><span style="white-space:pre-line"><?= e(address_block($io['shipping'])) ?></span></div>
            <div><strong style="color:var(--text-main)">Payment</strong><br /><?= e(PAYMENT_LABELS[$io['payment']['method'] ?? ''] ?? '—') ?> · <?= e($io['payment']['status'] ?? '') ?><br /><?= e($io['payment']['details'] ?? '') ?></div>
          </div>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($closeHref) ?>" class="admin-btn admin-btn--ghost">Close</a>
        </div>
      </div>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Orders — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Orders</span>
              <h1 class="admin-title">ORDER MANAGEMENT</h1>
              <p class="admin-desc">Create, review, update, and remove orders.</p>
            </header>

            <?= flash_box('admin-msg') ?>

            <form class="admin-toolbar" method="get">
              <input type="search" id="orders-search" name="q" class="admin-search" placeholder="Search by order ID, customer, or status..." value="<?= e($q) ?>" />
              <select id="orders-filter" name="status" class="admin-status-select" aria-label="Filter orders by status" data-autosubmit>
                <?= select_options(['' => 'All Statuses', 'PENDING' => 'Pending', 'PROCESSING' => 'Processing', 'SHIPPED' => 'Shipped', 'DELIVERED' => 'Delivered', 'CANCELLED' => 'Cancelled'], $filter) ?>
              </select>
<?php if ($isOwner): ?>
              <a href="admin-orders.php?<?= e(http_build_query(array_filter(['q' => $q, 'status' => $filter, 'modal' => 'create']))) ?>" class="admin-btn" id="btn-add-order">+ Create Order</a>
<?php endif; ?>
            </form>

            <div class="admin-table-wrap" id="orders-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Order #</th>
                    <th>Customer</th>
                    <th>Date</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Items</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="orders-tbody">
<?php if (!$filtered): ?>
                  <tr><td colspan="7" class="admin-empty">No orders found.</td></tr>
<?php endif; ?>
<?php foreach ($filtered as $o): $n = (int) $o['item_count']; ?>
                  <tr>
                    <td><strong>#<?= (int) $o['id'] ?></strong></td>
                    <td><?= e($o['customer_name']) ?></td>
                    <td><?= fmt_date($o['created_at']) ?></td>
                    <td><?= money($o['total_amount']) ?></td>
                    <td><span class="order-status status-<?= e($o['status']) ?>"><?= e($o['status']) ?></span></td>
                    <td>
<?php if ($n): ?>
                      <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-orders.php?<?= e(http_build_query(array_filter(['q' => $q, 'status' => $filter, 'items' => $o['id']]))) ?>" title="View <?= $n ?> item(s)">📦 <?= $n ?> item<?= $n !== 1 ? 's' : '' ?></a>
<?php else: ?>
                      <span style="font-size:0.75rem;color:var(--text-muted)">No items</span>
<?php endif; ?>
                    </td>
                    <td>
                      <div class="admin-table-actions">
                        <form method="post" class="inline-form" style="display:inline-flex;gap:0.4rem;align-items:center">
                          <?= csrf_field() ?><?= $hidden ?>
                          <input type="hidden" name="action" value="status" />
                          <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>" />
                          <select class="admin-status-select" name="status" id="status-<?= (int) $o['id'] ?>" aria-label="Status for order <?= (int) $o['id'] ?>">
                            <?= select_options(array_combine(ORDER_STATUSES, ORDER_STATUSES), $o['status']) ?>
                          </select>
                          <button type="submit" class="admin-btn admin-btn--sm">Update</button>
                        </form>
<?php if ($isOwner): ?>
                        <form method="post" class="inline-form" data-confirm="Archive and delete order #<?= (int) $o['id'] ?>? It will be moved to the Recycle Bin first.">
                          <?= csrf_field() ?><?= $hidden ?>
                          <input type="hidden" name="action" value="delete" />
                          <input type="hidden" name="order_id" value="<?= (int) $o['id'] ?>" />
                          <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                        </form>
<?php endif; ?>
                      </div>
                    </td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
