<?php
// ============================================
// ONYX GYM — Membership & service payments ledger (staff view, owner can refund)
//   ?purpose=&method=&from=&to=&q=   filters · POST action=refund (payment_id)
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_staff();
$isOwner = $me['role'] === 'ADMIN';

if (is_post() && post('action') === 'refund') {
    verify_csrf();
    if (!$isOwner) { flash('error', 'Only the owner can refund payments.'); redirect('admin-payments.php'); }
    $p = row("SELECT * FROM membership_payments WHERE id = ? AND status = 'PAID'", [(int) post('payment_id')]);
    if ($p) {
        update('membership_payments', ['status' => 'REFUNDED'], 'id = ?', [$p['id']]);
        if ($p['purpose'] === 'DAY_PASS') q("UPDATE day_passes SET status = 'EXPIRED' WHERE payment_id = ? AND status = 'ACTIVE'", [$p['id']]);
        if ($p['purpose'] === 'PT_SESSION') q("UPDATE pt_sessions SET status = 'CANCELLED' WHERE payment_id = ? AND status IN ('REQUESTED','CONFIRMED')", [$p['id']]);
        notify((int) $p['user_id'], 'REFUND', 'Payment refunded', money($p['amount']) . ' for ' . strtolower(INTENT_PURPOSE_LABELS[$p['purpose']] ?? $p['purpose']) . ' was refunded.', 'membership.php');
        audit('PAYMENT_REFUNDED', "Refunded payment OR-{$p['id']} (" . money($p['amount']) . ')');
        flash('success', 'Payment OR-' . str_pad((string) $p['id'], 6, '0', STR_PAD_LEFT) . ' marked refunded.');
    }
    redirect('admin-payments.php');
}

$purpose = isset(INTENT_PURPOSE_LABELS[get('purpose')]) ? get('purpose') : '';
$method = isset(PAY_METHOD_LABELS[get('method')]) ? get('method') : '';
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('from')) ? get('from') : date('Y-m-01');
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('to')) ? get('to') : date('Y-m-d');
$q = get('q');
$where = ['p.created_at >= ?', 'p.created_at < ?'];
$args = ["$from 00:00:00", date('Y-m-d 00:00:00', strtotime("$to +1 day"))];
if ($purpose) { $where[] = 'p.purpose = ?'; $args[] = $purpose; }
if ($method) { $where[] = 'p.method = ?'; $args[] = $method; }
if ($q !== '') { $where[] = '(u.full_name LIKE ? OR u.email LIKE ? OR p.reference LIKE ?)'; array_push($args, "%$q%", "%$q%", "%$q%"); }
$list = rows('SELECT p.*, u.full_name, u.email FROM membership_payments p JOIN users u ON u.id = p.user_id WHERE ' . implode(' AND ', $where) . ' ORDER BY p.created_at DESC, p.id DESC LIMIT 300', $args);
$paid = array_filter($list, fn($p) => $p['status'] === 'PAID');
$byPurpose = [];
foreach ($paid as $p) $byPurpose[$p['purpose']] = ($byPurpose[$p['purpose']] ?? 0) + (float) $p['amount'];

$pageTitle = 'Payments — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Members / Payments</span>
              <h1 class="admin-title">PAYMENTS</h1>
              <p class="admin-desc">Every membership, day-pass and personal-training payment, with receipts. Shop payments are under Orders.</p>
            </header>
            <?= flash_box('admin-msg') ?>

            <div class="ov-grid">
              <div class="ov-kpi ov-kpi--accent"><p class="k">Collected</p><p class="v"><?= money(array_sum($byPurpose), 0) ?></p><p class="s"><?= count($paid) ?> payment<?= count($paid) === 1 ? '' : 's' ?> · <?= e(fmt_date($from)) ?> – <?= e(fmt_date($to)) ?></p></div>
<?php foreach ($byPurpose as $k => $v): ?>
              <div class="ov-kpi"><p class="k"><?= e(INTENT_PURPOSE_LABELS[$k] ?? $k) ?></p><p class="v"><?= money($v, 0) ?></p></div>
<?php endforeach; ?>
            </div>

            <form method="get" class="admin-toolbar" style="flex-wrap:wrap;gap:0.5rem">
              <input type="search" name="q" class="admin-search" placeholder="Name, email or reference" value="<?= e($q) ?>" />
              <select name="purpose" class="admin-status-select" aria-label="Purpose"><?= select_options(['' => 'All purposes'] + INTENT_PURPOSE_LABELS, $purpose) ?></select>
              <select name="method" class="admin-status-select" aria-label="Method"><?= select_options(['' => 'All methods', 'CREDIT_CARD' => 'Card', 'GCASH' => 'GCash', 'FRONT_DESK' => 'Front desk'], $method) ?></select>
              <input type="date" name="from" value="<?= e($from) ?>" aria-label="From" class="admin-status-select" />
              <input type="date" name="to" value="<?= e($to) ?>" aria-label="To" class="admin-status-select" />
              <button type="submit" class="admin-btn admin-btn--sm">Filter</button>
<?php if ($isOwner): ?>
              <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-exports.php?type=payments&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>&amp;download=1">Export CSV</a>
<?php endif; ?>
            </form>

            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Receipt</th><th>Date</th><th>Member</th><th>For</th><th>Amount</th><th>Method</th><th>Status</th><th></th></tr></thead>
                <tbody>
<?php if (!$list): ?>
                  <tr><td colspan="8" class="admin-empty">No payments match these filters.</td></tr>
<?php endif; ?>
<?php foreach ($list as $p): ?>
                  <tr>
                    <td><a href="receipt.php?id=<?= (int) $p['id'] ?>">OR-<?= str_pad((string) $p['id'], 6, '0', STR_PAD_LEFT) ?></a></td>
                    <td><?= fmt_datetime($p['created_at']) ?></td>
                    <td><?= e($p['full_name']) ?><br /><span style="font-size:0.7rem;color:var(--text-muted)"><?= e($p['email']) ?></span></td>
                    <td><?= e(INTENT_PURPOSE_LABELS[$p['purpose']] ?? $p['purpose']) ?><?= $p['plan'] ? ' · ' . e(MEMBERSHIP_PLANS[$p['plan']]['name'] ?? '') : '' ?></td>
                    <td><strong><?= money($p['amount']) ?></strong></td>
                    <td style="font-size:0.78rem"><?= e(PAY_METHOD_LABELS[$p['method']] ?? $p['method']) ?><br /><span style="color:var(--text-muted)"><?= e($p['reference'] ?? '') ?></span></td>
                    <td><span class="chip <?= $p['status'] === 'PAID' ? 'chip--ok' : ($p['status'] === 'REFUNDED' ? 'chip--danger' : 'chip--warn') ?>"><?= e(strtolower($p['status'])) ?></span></td>
                    <td>
<?php if ($isOwner && $p['status'] === 'PAID'): ?>
                      <form method="post" class="inline-form" data-confirm="Mark OR-<?= str_pad((string) $p['id'], 6, '0', STR_PAD_LEFT) ?> (<?= e(money($p['amount'])) ?>) as refunded? Refund the money through the original channel.">
                        <?= csrf_field() ?><input type="hidden" name="action" value="refund" /><input type="hidden" name="payment_id" value="<?= (int) $p['id'] ?>" />
                        <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm">Refund</button>
                      </form>
<?php endif; ?>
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
