<?php
// ============================================
// ONYX GYM — Recycle bin (deleted products / customers / orders)
//   ?filter=product|user|order   ?view=ID (raw data)
//   POST action=restore | purge | empty
// Restoring puts the row back exactly as it was (same id if still free).
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$filter = in_array(get('filter'), ['product', 'user', 'order'], true) ? get('filter') : 'all';
$listHref = 'admin-recycle-bin.php' . ($filter !== 'all' ? '?filter=' . $filter : '');

if (is_post()) {
    verify_csrf();
    $back = 'admin-recycle-bin.php' . (in_array(post('filter'), ['product', 'user', 'order'], true) ? '?filter=' . post('filter') : '');
    $action = post('action');
    if ($action === 'empty') {
        q('DELETE FROM recycle_bin');
        audit('RECYCLE_BIN_EMPTIED', 'Emptied the recycle bin');
        flash('success', 'Recycle bin emptied.');
        redirect($back);
    }
    $item = row('SELECT * FROM recycle_bin WHERE id = ?', [(int) post('bin_id')]);
    if (!$item) {
        flash('error', 'Item not found in bin.');
        redirect($back);
    }
    $data = json_decode($item['data'], true) ?: [];

    if ($action === 'purge') {
        q('DELETE FROM recycle_bin WHERE id = ?', [$item['id']]);
        audit('RECYCLE_BIN_PURGED', "Permanently purged {$item['item_type']}: {$item['label']}");
        flash('success', "\"{$item['label']}\" permanently deleted.");
    } elseif ($action === 'restore') {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            if ($item['item_type'] === 'product') {
                insert_restored('products', $data);
            } elseif ($item['item_type'] === 'user') {
                $u = $data['user'] ?? $data;
                if (email_taken($u['email'])) throw new RuntimeException('another account already uses ' . $u['email']);
                $newId = insert_restored('users', $u);
                if (!empty($data['membership'])) insert('memberships', array_merge($data['membership'], ['user_id' => $newId]));
            } elseif ($item['item_type'] === 'order') {
                if (!val('SELECT id FROM users WHERE id = ?', [$data['user_id']])) throw new RuntimeException('the customer for this order no longer exists');
                $order = array_intersect_key($data, array_flip(['id', 'user_id', 'status', 'subtotal', 'discount_type', 'personal_discount', 'voucher_code',
                    'voucher_discount', 'discount_amount', 'shipping_cost', 'tax_amount', 'total_amount', 'billing_same', 'created_at']));
                $orderId = insert_restored('orders', $order);
                foreach ($data['order_items_raw'] ?? [] as $it) {
                    if (!val('SELECT id FROM products WHERE id = ?', [$it['product_id']])) throw new RuntimeException('product "' . $it['product_name'] . '" no longer exists — restore it first');
                    unset($it['id']);
                    insert('order_items', array_merge($it, ['order_id' => $orderId]));
                }
                foreach (['shipping' => 'shipping_info', 'billing' => 'billing_info', 'payment' => 'payments'] as $key => $table) {
                    if (!empty($data[$key])) {
                        $r = $data[$key];
                        unset($r['id']);
                        insert($table, array_merge($r, ['order_id' => $orderId]));
                    }
                }
            }
            q('DELETE FROM recycle_bin WHERE id = ?', [$item['id']]);
            $pdo->commit();
            audit('RECYCLE_BIN_RESTORED', "Restored {$item['item_type']}: {$item['label']}");
            flash('success', ucfirst($item['item_type'] === 'user' ? 'customer' : $item['item_type']) . " \"{$item['label']}\" restored successfully.");
        } catch (Throwable $ex) {
            $pdo->rollBack();
            flash('error', "Failed to restore \"{$item['label']}\": " . $ex->getMessage());
        }
    }
    redirect($back);
}

$bin = rows('SELECT * FROM recycle_bin' . ($filter !== 'all' ? ' WHERE item_type = ?' : '') . ' ORDER BY deleted_at DESC, id DESC', $filter !== 'all' ? [$filter] : []);
$typeLabel = ['product' => '📦 Product', 'user' => '👤 Customer', 'order' => '🛒 Order'];
$typeColor = ['product' => '#ccff00', 'user' => '#55aaff', 'order' => '#ff9944'];
$viewItem = row('SELECT * FROM recycle_bin WHERE id = ?', [(int) get('view')]);
$hidden = '<input type="hidden" name="filter" value="' . e($filter) . '" />';

ob_start();
if ($viewItem): ?>
    <div class="admin-modal-overlay is-open" id="bin-view-modal" data-close-href="<?= e($listHref) ?>">
      <div class="admin-modal" style="max-width:640px">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title">Archived Data — <?= e($viewItem['label']) ?></h2>
          <a href="<?= e($listHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-modal-body">
          <pre style="max-height:60vh;overflow:auto;font-size:0.72rem;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-sm);padding:0.85rem;white-space:pre-wrap;word-break:break-word"><?= e(json_encode(json_decode($viewItem['data']), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost">Close</a>
        </div>
      </div>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Recycle Bin — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Recycle Bin</span>
              <h1 class="admin-title">RECYCLE BIN</h1>
              <p class="admin-desc">Items archived before deletion. Permanently purge or restore them here.</p>
            </header>

            <form class="admin-toolbar" style="justify-content:flex-end" method="post" data-confirm="Permanently delete everything in the recycle bin? This cannot be undone.">
              <?= csrf_field() ?><?= $hidden ?><input type="hidden" name="action" value="empty" />
              <button type="submit" class="admin-btn admin-btn--danger" id="btn-empty-bin">🗑 Empty Recycle Bin</button>
            </form>

            <?= flash_box('admin-msg') ?>

            <div style="display:flex;gap:0.5rem;margin-bottom:1.25rem;flex-wrap:wrap">
<?php foreach (['all' => 'All', 'product' => 'Products', 'user' => 'Customers', 'order' => 'Orders'] as $k => $label): ?>
              <a class="admin-btn bin-filter-btn<?= $filter === $k ? ' is-active' : '' ?>" href="admin-recycle-bin.php<?= $k !== 'all' ? '?filter=' . $k : '' ?>"><?= $label ?></a>
<?php endforeach; ?>
            </div>

<?php if (!$bin): ?>
            <div id="bin-empty" style="text-align:center;padding:3rem 1rem;color:var(--text-muted)">
              <p style="font-size:2rem;margin:0 0 0.5rem">🗑️</p>
              <p style="margin:0">The recycle bin is empty.</p>
            </div>
<?php endif; ?>
            <div id="bin-list" style="display:flex;flex-direction:column;gap:0.75rem">
<?php foreach ($bin as $item):
    $d = json_decode($item['data'], true) ?: [];
    if ($item['item_type'] === 'product') $summary = 'Price: ' . money($d['price'] ?? 0) . ' · Stock: ' . ($d['stock'] ?? '—') . ' · Category: ' . ($d['category'] ?? '—');
    elseif ($item['item_type'] === 'user') $summary = 'Email: ' . ($d['user']['email'] ?? '—') . ' · Phone: ' . (($d['user']['phone'] ?? '') ?: '—');
    else $summary = 'Status: ' . ($d['status'] ?? '—') . ' · Total: ' . money($d['total_amount'] ?? 0) . ' · Customer: ' . ($d['customer_name'] ?? '—'); ?>
              <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1rem 1.25rem;display:flex;gap:1rem;align-items:flex-start;flex-wrap:wrap">
                <div style="flex:1;min-width:200px">
                  <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.25rem">
                    <span style="font-size:0.7rem;background:rgba(255,255,255,0.07);padding:0.15rem 0.5rem;border-radius:999px;color:<?= $typeColor[$item['item_type']] ?? '#ccc' ?>"><?= $typeLabel[$item['item_type']] ?? e($item['item_type']) ?></span>
                    <strong style="font-size:0.875rem"><?= e($item['label']) ?></strong>
                  </div>
                  <p style="margin:0;font-size:0.75rem;color:var(--text-muted)"><?= e($summary) ?></p>
                  <p style="margin:0.35rem 0 0;font-size:0.7rem;color:var(--text-muted)">Archived: <?= fmt_datetime($item['deleted_at']) ?></p>
                </div>
                <div style="display:flex;gap:0.5rem;align-items:center;flex-shrink:0;flex-wrap:wrap">
                  <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-recycle-bin.php?<?= e(http_build_query(array_filter(['filter' => $filter !== 'all' ? $filter : null, 'view' => $item['id']]))) ?>">View Data</a>
                  <form method="post" class="inline-form" data-confirm="Restore &quot;<?= e($item['label']) ?>&quot;? This will re-create it in the system.">
                    <?= csrf_field() ?><?= $hidden ?><input type="hidden" name="action" value="restore" /><input type="hidden" name="bin_id" value="<?= (int) $item['id'] ?>" />
                    <button type="submit" class="admin-btn admin-btn--sm" style="background:rgba(0,200,100,0.15);color:#00cc66;border-color:rgba(0,200,100,0.3)">↩ Restore</button>
                  </form>
                  <form method="post" class="inline-form" data-confirm="Permanently delete &quot;<?= e($item['label']) ?>&quot;? This cannot be undone.">
                    <?= csrf_field() ?><?= $hidden ?><input type="hidden" name="action" value="purge" /><input type="hidden" name="bin_id" value="<?= (int) $item['id'] ?>" />
                    <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Purge</button>
                  </form>
                </div>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
