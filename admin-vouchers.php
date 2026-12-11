<?php
// ============================================
// ONYX GYM — Admin vouchers
//   ?q=&status=  filters     ?modal=add | edit&id=
//   POST action=save | delete
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$formError = '';
$form = null;
if (is_post()) {
    verify_csrf();
    $id = (int) post('voucher_id');
    if (post('action') === 'save') {
        $form = [
            'id' => $id, 'code' => strtoupper(post('code')), 'description' => post('description'), 'discount_type' => post('discount_type') === 'FIXED' ? 'FIXED' : 'PERCENT',
            'value' => post('value'), 'max_discount' => post('max_discount'), 'min_order_amount' => post('min_order_amount'),
            'usage_limit' => post('usage_limit'), 'expires_at' => post('expires_at'), 'is_active' => post('is_active') === '1' ? 1 : 0,
        ];
        if (!preg_match('/^[A-Z0-9_\-]{3,30}$/', $form['code'])) $formError = 'Code must be 3–30 letters, numbers, - or _.';
        elseif (!is_numeric($form['value']) || $form['value'] <= 0) $formError = 'Enter a discount value greater than 0.';
        elseif ($form['discount_type'] === 'PERCENT' && $form['value'] > 100) $formError = 'A percent discount cannot be more than 100%.';
        elseif (val('SELECT id FROM vouchers WHERE UPPER(code) = ? AND id <> ?', [$form['code'], $id])) $formError = 'That code already exists.';
        if (!$formError) {
            $data = [
                'code' => $form['code'], 'description' => $form['description'], 'discount_type' => $form['discount_type'], 'value' => (float) $form['value'],
                'max_discount' => $form['max_discount'] === '' ? null : (float) $form['max_discount'],
                'min_order_amount' => $form['min_order_amount'] === '' ? null : (float) $form['min_order_amount'],
                'usage_limit' => $form['usage_limit'] === '' ? null : max(1, (int) $form['usage_limit']),
                'expires_at' => $form['expires_at'] ? $form['expires_at'] . ' 23:59:59' : null,
                'is_active' => $form['is_active'],
            ];
            $label = $data['discount_type'] === 'PERCENT' ? rtrim(rtrim(number_format($data['value'], 2), '0'), '.') . '% off' : money($data['value']) . ' off';
            if ($id) {
                update('vouchers', $data, 'id = ?', [$id]);
                audit('VOUCHER_UPDATED', "Updated voucher: {$data['code']} ($label)");
                flash('success', "Voucher \"{$data['code']}\" updated.");
            } else {
                insert('vouchers', $data + ['times_used' => 0, 'created_at' => now()]);
                audit('VOUCHER_CREATED', "Created voucher: {$data['code']} ($label)");
                flash('success', "Voucher \"{$data['code']}\" created.");
            }
            redirect('admin-vouchers.php');
        }
    } elseif (post('action') === 'delete' && ($v = row('SELECT * FROM vouchers WHERE id = ?', [$id]))) {
        q('DELETE FROM vouchers WHERE id = ?', [$id]);
        audit('VOUCHER_DELETED', "Deleted voucher: {$v['code']}");
        flash('success', "Voucher \"{$v['code']}\" deleted.");
        redirect('admin-vouchers.php');
    }
}

$all = rows('SELECT * FROM vouchers ORDER BY created_at DESC, id DESC');
$q = get('q');
$statusFilter = get('status');
$filtered = array_values(array_filter($all, function ($v) use ($q, $statusFilter) {
    if ($statusFilter && voucher_status($v) !== $statusFilter) return false;
    if ($q === '') return true;
    $n = mb_strtolower($q);
    return str_contains(mb_strtolower($v['code']), $n) || str_contains(mb_strtolower((string) $v['description']), $n);
}));
$activeCount = count(array_filter($all, fn($v) => voucher_status($v) === 'active'));
$redemptions = array_sum(array_column($all, 'times_used'));
$badges = [
    'active' => ['admin-badge--active', 'Active'], 'inactive' => ['admin-badge--inactive', 'Inactive'],
    'expired' => ['admin-badge--inactive', 'Expired'], 'exhausted' => ['admin-badge--inactive', 'Limit Reached'],
];

$modal = $formError ? ($form['id'] ? 'edit' : 'add') : get('modal');
$editV = null;
if ($modal === 'edit') foreach ($all as $v) if ((int) $v['id'] === (int) (get('id') ?: $form['id'])) $editV = $v;
if ($modal === 'edit' && !$editV) $modal = '';

ob_start();
if ($modal === 'add' || $modal === 'edit'):
    $fv = $form ?? ($editV ? array_merge($editV, ['expires_at' => $editV['expires_at'] ? substr($editV['expires_at'], 0, 10) : '']) : [
        'id' => 0, 'code' => '', 'description' => '', 'discount_type' => 'PERCENT', 'value' => '', 'max_discount' => '', 'min_order_amount' => '',
        'usage_limit' => '', 'expires_at' => '', 'is_active' => 1,
    ]);
    $num = fn($v) => $v === null || $v === '' ? '' : (float) $v; ?>
    <!-- Voucher Modal -->
    <div class="admin-modal-overlay is-open" id="voucher-modal" data-close-href="admin-vouchers.php">
      <div class="admin-modal" role="dialog" aria-labelledby="voucher-modal-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="voucher-modal-title"><?= $modal === 'edit' ? 'Edit Voucher' : 'Create Voucher' ?></h2>
          <a href="admin-vouchers.php" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <form class="admin-form" id="voucher-form" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="voucher_id" value="<?= (int) $fv['id'] ?>" />
<?php if ($formError): ?>
          <div class="admin-msg error"><?= e($formError) ?></div>
<?php endif; ?>
          <div class="admin-field">
            <label for="voucher-code-input">Code</label>
            <input type="text" id="voucher-code-input" name="code" placeholder="e.g. ONYX20" style="text-transform:uppercase" required value="<?= e($fv['code']) ?>" />
          </div>
          <div class="admin-field">
            <label for="voucher-description">Description</label>
            <textarea id="voucher-description" name="description" rows="3" placeholder="e.g. 20% off for new members"><?= e($fv['description']) ?></textarea>
          </div>
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="voucher-discount-type">Discount Type</label>
              <select id="voucher-discount-type" name="discount_type"><?= select_options(['PERCENT' => 'Percent (%)', 'FIXED' => 'Fixed Amount (₱)'], $fv['discount_type']) ?></select>
            </div>
            <div class="admin-field">
              <label for="voucher-value">Value</label>
              <input type="number" id="voucher-value" name="value" min="0" step="0.01" required value="<?= e($num($fv['value'])) ?>" />
            </div>
          </div>
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="voucher-max-discount">Max Discount (₱, optional)</label>
              <input type="number" id="voucher-max-discount" name="max_discount" min="0" step="0.01" placeholder="No cap" value="<?= e($num($fv['max_discount'])) ?>" />
            </div>
            <div class="admin-field">
              <label for="voucher-min-order">Min. Order Amount (₱, optional)</label>
              <input type="number" id="voucher-min-order" name="min_order_amount" min="0" step="0.01" placeholder="No minimum" value="<?= e($num($fv['min_order_amount'])) ?>" />
            </div>
          </div>
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="voucher-usage-limit">Usage Limit (optional)</label>
              <input type="number" id="voucher-usage-limit" name="usage_limit" min="1" placeholder="Unlimited" value="<?= e($fv['usage_limit']) ?>" />
            </div>
            <div class="admin-field">
              <label for="voucher-expires">Expiry Date (optional)</label>
              <input type="date" id="voucher-expires" name="expires_at" value="<?= e($fv['expires_at']) ?>" />
            </div>
          </div>
          <div class="admin-field">
            <label for="voucher-active">Status</label>
            <select id="voucher-active" name="is_active"><?= select_options(['1' => 'Active', '0' => 'Inactive'], (int) $fv['is_active']) ?></select>
          </div>
          <div class="admin-form-actions">
            <a href="admin-vouchers.php" class="admin-btn admin-btn--ghost">Cancel</a>
            <button type="submit" class="admin-btn">Save Voucher</button>
          </div>
        </form>
      </div>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Vouchers — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Vouchers</span>
              <h1 class="admin-title">DISCOUNT VOUCHERS</h1>
              <p class="admin-desc">Create promo codes members can redeem at checkout for a discount on their order.</p>
            </header>

            <div class="admin-stats" id="voucher-stats" style="display:grid">
              <div class="admin-stat-card"><p class="admin-stat-label">Total Vouchers</p><p class="admin-stat-value accent" id="stat-total"><?= count($all) ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Active</p><p class="admin-stat-value" id="stat-active"><?= $activeCount ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Expired / Inactive</p><p class="admin-stat-value" id="stat-inactive"><?= count($all) - $activeCount ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Total Redemptions</p><p class="admin-stat-value accent" id="stat-redemptions"><?= number_format($redemptions) ?></p></div>
            </div>

            <?= flash_box('admin-msg') ?>

            <form class="admin-toolbar" method="get">
              <input type="search" id="voucher-search" name="q" class="admin-search" placeholder="Search by code or description..." value="<?= e($q) ?>" />
              <select id="voucher-status-filter" name="status" class="admin-status-select" aria-label="Filter vouchers by status" data-autosubmit>
                <?= select_options(['' => 'All Status', 'active' => 'Active', 'inactive' => 'Inactive', 'expired' => 'Expired', 'exhausted' => 'Usage Limit Reached'], $statusFilter) ?>
              </select>
              <a href="admin-vouchers.php?modal=add" class="admin-btn" id="btn-add-voucher">+ Create Voucher</a>
            </form>

            <div class="admin-table-wrap" id="voucher-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr><th>Code</th><th>Discount</th><th>Min. Order</th><th>Usage</th><th>Expires</th><th>Status</th><th>Actions</th></tr>
                </thead>
                <tbody id="voucher-tbody">
<?php if (!$filtered): ?>
                  <tr><td colspan="7" class="admin-empty">No vouchers match the current filters.</td></tr>
<?php endif; ?>
<?php foreach ($filtered as $v): [$cls, $label] = $badges[voucher_status($v)]; ?>
                  <tr>
                    <td>
                      <strong style="letter-spacing:0.05em"><?= e($v['code']) ?></strong>
<?php if ($v['description']): ?>
                      <p style="margin:0.15rem 0 0;font-size:0.7rem;color:var(--text-muted);max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($v['description']) ?></p>
<?php endif; ?>
                    </td>
                    <td><strong><?= e(voucher_discount_label($v)) ?></strong><?= $v['max_discount'] ? '<p style="margin:0.15rem 0 0;font-size:0.7rem;color:var(--text-muted)">Cap: ' . money($v['max_discount']) . '</p>' : '' ?></td>
                    <td style="font-size:0.8rem;color:var(--text-muted)"><?= $v['min_order_amount'] ? money($v['min_order_amount']) : '—' ?></td>
                    <td style="font-size:0.8rem"><?= $v['usage_limit'] !== null ? (int) $v['times_used'] . ' / ' . (int) $v['usage_limit'] : (int) $v['times_used'] . ' (unlimited)' ?></td>
                    <td style="font-size:0.8rem;color:var(--text-muted)"><?= $v['expires_at'] ? fmt_date($v['expires_at']) : 'No expiry' ?></td>
                    <td><span class="admin-badge <?= $cls ?>"><?= $label ?></span></td>
                    <td>
                      <div class="admin-table-actions">
                        <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-vouchers.php?modal=edit&amp;id=<?= (int) $v['id'] ?>">Edit</a>
                        <form method="post" class="inline-form" data-confirm="Delete voucher &quot;<?= e($v['code']) ?>&quot;? This cannot be undone.">
                          <?= csrf_field() ?><input type="hidden" name="action" value="delete" /><input type="hidden" name="voucher_id" value="<?= (int) $v['id'] ?>" />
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
            <p id="voucher-count" style="font-size:0.75rem;color:var(--text-muted);margin-top:0.75rem">Showing <?= count($filtered) ?> of <?= count($all) ?> voucher<?= count($all) !== 1 ? 's' : '' ?></p>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
