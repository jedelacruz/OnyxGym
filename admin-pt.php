<?php
// ============================================
// ONYX GYM — Personal training requests (staff + owner)
//   ?filter=REQUESTED|CONFIRMED|ALL · POST action=status (pt_id, status, note)
//   Cancelling a paid session marks its payment REFUNDED (set_pt_status()).
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_staff();

if (is_post() && post('action') === 'status') {
    verify_csrf();
    try {
        set_pt_status((int) post('pt_id'), post('status'), post('note'));
        audit('PT_' . post('status'), 'PT session #' . (int) post('pt_id') . ' set to ' . post('status'));
        flash('success', 'Session updated and the member was notified.');
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('admin-pt.php?' . http_build_query(['filter' => post('filter', 'UPCOMING')]));
}

$filter = in_array(get('filter'), ['REQUESTED', 'UPCOMING', 'ALL'], true) ? get('filter') : 'UPCOMING';
$where = ['REQUESTED' => "p.status = 'REQUESTED'", 'UPCOMING' => "p.status IN ('REQUESTED','CONFIRMED') AND p.starts_at > DATE_SUB(NOW(), INTERVAL 2 HOUR)", 'ALL' => '1=1'][$filter];
$list = rows("SELECT p.*, u.full_name, u.phone, t.name AS trainer_name, m.plan FROM pt_sessions p JOIN users u ON u.id = p.user_id JOIN trainers t ON t.id = p.trainer_id
    LEFT JOIN memberships m ON m.user_id = p.user_id WHERE $where ORDER BY " . ($filter === 'ALL' ? 'p.starts_at DESC' : 'p.starts_at') . ' LIMIT 100');
$chip = ['REQUESTED' => 'chip--warn', 'CONFIRMED' => 'chip--ok', 'COMPLETED' => 'chip--accent', 'CANCELLED' => 'chip--danger'];

$pageTitle = 'Personal Training — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Front Desk / PT</span>
              <h1 class="admin-title">PERSONAL TRAINING</h1>
              <p class="admin-desc">Confirm requests, mark sessions done, or cancel (paid sessions are refunded automatically).</p>
            </header>
            <?= flash_box('admin-msg') ?>
            <div class="admin-toolbar">
              <div class="sched-tabs">
<?php foreach (['UPCOMING' => 'Upcoming', 'REQUESTED' => 'Needs confirmation', 'ALL' => 'All'] as $k => $l): ?>
                <a href="admin-pt.php?filter=<?= $k ?>"<?= $filter === $k ? ' class="is-active"' : '' ?>><?= $l ?></a>
<?php endforeach; ?>
              </div>
            </div>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>When</th><th>Member</th><th>Coach</th><th>Paid</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
<?php if (!$list): ?>
                  <tr><td colspan="7" class="admin-empty">No sessions here.</td></tr>
<?php endif; ?>
<?php foreach ($list as $p): $open = in_array($p['status'], ['REQUESTED', 'CONFIRMED'], true); ?>
                  <tr>
                    <td><strong><?= fmt_date($p['starts_at'], 'D M j') ?></strong><br /><span style="font-size:0.75rem"><?= date('g:i A', strtotime($p['starts_at'])) ?></span></td>
                    <td><?= e($p['full_name']) ?><br /><span style="font-size:0.7rem;color:var(--text-muted)"><?= e($p['phone'] ?: member_id($p['user_id'])) ?><?= $p['plan'] ? ' · ' . e(MEMBERSHIP_PLANS[$p['plan']]['name']) : '' ?></span></td>
                    <td><?= e($p['trainer_name']) ?></td>
                    <td><?= (int) $p['is_free'] ? 'Free (Elite)' : ($p['payment_id'] ? '<a href="receipt.php?id=' . (int) $p['payment_id'] . '">' . money(PT_SESSION_PRICE, 0) . '</a>' : '—') ?></td>
                    <td style="white-space:normal;max-width:14rem;font-size:0.78rem"><?= e($p['notes'] ?? '') ?></td>
                    <td><span class="chip <?= $chip[$p['status']] ?? '' ?>"><?= e(strtolower($p['status'])) ?></span></td>
                    <td>
<?php if ($open): ?>
                      <form method="post" class="admin-table-actions" style="flex-wrap:wrap">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status" />
                        <input type="hidden" name="pt_id" value="<?= (int) $p['id'] ?>" />
                        <input type="hidden" name="filter" value="<?= e($filter) ?>" />
                        <input type="text" name="note" placeholder="Note to member (optional)" aria-label="Note to member" style="min-width:10rem;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:6px;color:var(--text-main);padding:0.35rem 0.5rem;font-size:0.75rem" />
<?php if ($p['status'] === 'REQUESTED'): ?>
                        <button type="submit" name="status" value="CONFIRMED" class="admin-btn admin-btn--sm">Confirm</button>
<?php else: ?>
                        <button type="submit" name="status" value="COMPLETED" class="admin-btn admin-btn--sm">Done</button>
<?php endif; ?>
                        <button type="submit" name="status" value="CANCELLED" class="admin-btn admin-btn--danger admin-btn--sm">Cancel</button>
                      </form>
<?php else: ?>—<?php endif; ?>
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
