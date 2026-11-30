<?php
// ============================================
// ONYX GYM — Admin refunds   ?filter=PENDING|APPROVED|REJECTED   ?resolve=ID&do=APPROVED|REJECTED
// Approving a refund also marks the order payment as REFUNDED.
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$filter = in_array(get('filter'), ['PENDING', 'APPROVED', 'REJECTED'], true) ? get('filter') : 'all';
$listHref = 'admin-refunds.php' . ($filter !== 'all' ? '?filter=' . $filter : '');

if (is_post() && post('action') === 'resolve') {
    verify_csrf();
    $r = row("SELECT * FROM refunds WHERE id = ? AND status = 'PENDING'", [(int) post('refund_id')]);
    $decision = post('decision');
    if ($r && in_array($decision, ['APPROVED', 'REJECTED'], true)) {
        $note = post('note');
        update('refunds', ['status' => $decision, 'admin_note' => $note, 'resolved_at' => now()], 'id = ?', [$r['id']]);
        if ($decision === 'APPROVED') q("UPDATE payments SET status = 'REFUNDED' WHERE order_id = ?", [$r['order_id']]);
        $labels = ['APPROVED' => '✅ Your refund has been approved.', 'REJECTED' => '❌ Your refund request was not approved.'];
        notify((int) $r['user_id'], 'REFUND', "💰 Refund #{$r['id']} — $decision", $labels[$decision] . ($note ? " Note: $note" : ''), 'member-refunds.php');
        audit('REFUND_' . $decision, "Refund #{$r['id']} for Order #{$r['order_id']} " . strtolower($decision));
        flash('success', 'Refund ' . ($decision === 'APPROVED' ? 'approved' : 'rejected') . " for Order #{$r['order_id']}.");
    } else {
        flash('error', 'Failed to update refund. Please try again.');
    }
    redirect('admin-refunds.php' . (post('filter') && post('filter') !== 'all' ? '?filter=' . urlencode(post('filter')) : ''));
}

$refunds = rows('SELECT r.*, u.full_name, u.email FROM refunds r JOIN users u ON u.id = r.user_id' .
    ($filter !== 'all' ? ' WHERE r.status = ?' : '') . ' ORDER BY r.created_at DESC, r.id DESC', $filter !== 'all' ? [$filter] : []);
$style = [
    'PENDING' => 'background:rgba(255,200,0,0.12);color:#ffcc00',
    'APPROVED' => 'background:rgba(0,255,100,0.12);color:#00cc66',
    'REJECTED' => 'background:rgba(255,50,50,0.12);color:#ff5555',
];

$resolve = row("SELECT r.*, u.full_name FROM refunds r JOIN users u ON u.id = r.user_id WHERE r.id = ? AND r.status = 'PENDING'", [(int) get('resolve')]);
$decision = get('do') === 'REJECTED' ? 'REJECTED' : 'APPROVED';

ob_start();
if ($resolve): ?>
    <!-- Resolve Modal -->
    <div class="admin-modal-overlay is-open" id="refund-resolve-modal" data-close-href="<?= e($listHref) ?>">
      <form class="admin-modal" style="max-width:480px" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="resolve" />
        <input type="hidden" name="refund_id" value="<?= (int) $resolve['id'] ?>" />
        <input type="hidden" name="decision" value="<?= $decision ?>" />
        <input type="hidden" name="filter" value="<?= e($filter) ?>" />
        <div class="admin-modal-header">
          <h2 id="resolve-modal-title"><?= $decision === 'APPROVED' ? 'Approve Refund' : 'Reject Refund' ?></h2>
          <a href="<?= e($listHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">✕</a>
        </div>
        <div class="admin-modal-body">
          <div style="margin-bottom:1rem">
            <p style="margin:0 0 0.25rem;font-size:0.8rem;color:var(--text-muted)">Refund for</p>
            <p id="resolve-summary" style="margin:0;font-weight:700;font-size:0.9rem">Order #<?= (int) $resolve['order_id'] ?> — <?= e($resolve['full_name']) ?></p>
          </div>
          <div class="admin-field">
            <label for="resolve-note">Admin Note <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
            <textarea id="resolve-note" name="note" rows="3" placeholder="Add a note to the member about this decision…"></textarea>
          </div>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" id="btn-confirm-resolve" class="admin-btn<?= $decision === 'REJECTED' ? ' admin-btn--danger' : '' ?>"><?= $decision === 'APPROVED' ? 'Approve Refund' : 'Reject Refund' ?></button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Refunds — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Refunds</span>
              <h1 class="admin-title">REFUND REQUESTS</h1>
              <p class="admin-desc">Review, approve, or reject member refund requests.</p>
            </header>

            <div class="admin-toolbar">
              <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
<?php foreach (['all' => 'All', 'PENDING' => 'Pending', 'APPROVED' => 'Approved', 'REJECTED' => 'Rejected'] as $k => $label): ?>
                <a class="admin-btn refund-filter-btn<?= $filter === $k ? ' is-active' : '' ?>" href="admin-refunds.php<?= $k !== 'all' ? '?filter=' . $k : '' ?>"><?= $label ?></a>
<?php endforeach; ?>
              </div>
              <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost" id="btn-refresh-refunds">Refresh</a>
            </div>

            <?= flash_box('admin-msg') ?>

<?php if (!$refunds): ?>
            <div id="refunds-empty" style="text-align:center;padding:3rem 1rem;color:var(--text-muted)">
              <p style="font-size:1.5rem;margin:0 0 0.5rem">↩️</p>
              <p style="margin:0;font-size:0.875rem">No refund requests found.</p>
            </div>
<?php endif; ?>
            <div id="refunds-list" style="display:flex;flex-direction:column;gap:0.75rem">
<?php foreach ($refunds as $r): $base = 'admin-refunds.php?' . http_build_query(array_filter(['filter' => $filter !== 'all' ? $filter : null, 'resolve' => $r['id']])); ?>
              <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
                  <div style="flex:1;min-width:220px">
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.3rem;flex-wrap:wrap">
                      <strong style="font-size:0.875rem">Order #<?= (int) $r['order_id'] ?></strong>
                      <span style="font-size:0.65rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;<?= $style[$r['status']] ?>"><?= e($r['status']) ?></span>
                    </div>
                    <p style="margin:0;font-size:0.8rem"><?= e($r['full_name']) ?><span style="color:var(--text-muted);font-weight:400"> · <?= e($r['email']) ?></span></p>
<?php if ((float) $r['order_total']): ?>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Order total: <?= money($r['order_total']) ?></p>
<?php endif; ?>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Submitted: <?= fmt_datetime($r['created_at']) ?></p>
<?php if ($r['resolved_at']): ?>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Resolved: <?= fmt_date($r['resolved_at']) ?></p>
<?php endif; ?>
                  </div>
<?php if ($r['status'] === 'PENDING'): ?>
                  <div style="display:flex;gap:0.5rem;flex-shrink:0">
                    <a class="admin-btn admin-btn--sm" style="background:rgba(0,255,100,0.15);color:#00cc66;border-color:rgba(0,255,100,0.3)" href="<?= e($base) ?>&amp;do=APPROVED">Approve</a>
                    <a class="admin-btn admin-btn--danger admin-btn--sm" href="<?= e($base) ?>&amp;do=REJECTED">Reject</a>
                  </div>
<?php else: ?>
                  <div style="flex-shrink:0;font-size:0.72rem;color:var(--text-muted);white-space:nowrap"><?= $r['status'] === 'APPROVED' ? '✓ Approved' : '✕ Rejected' ?></div>
<?php endif; ?>
                </div>
                <div style="margin-top:0.85rem;padding:0.7rem 0.9rem;background:rgba(255,255,255,0.025);border-radius:var(--radius-sm)">
                  <p style="margin:0;color:var(--text-muted);margin-bottom:0.2rem;text-transform:uppercase;letter-spacing:0.06em;font-size:0.65rem">Member's reason</p>
                  <p style="margin:0;font-size:0.82rem;white-space:pre-wrap"><?= e($r['reason']) ?></p>
<?php if ($r['image_url']): ?>
                  <div style="margin-top:0.75rem"><p style="margin:0 0 0.35rem;font-size:0.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.06em">Supporting Photo</p><a href="<?= e($r['image_url']) ?>" target="_blank" rel="noopener"><img src="<?= e($r['image_url']) ?>" alt="Refund proof" style="max-width:100%;max-height:220px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover" /></a></div>
<?php endif; ?>
                </div>
<?php if ($r['admin_note']): ?>
                <div style="margin-top:0.75rem;padding:0.6rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid rgba(204,255,0,0.5);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.78rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Admin note:</strong> <?= e($r['admin_note']) ?></div>
<?php endif; ?>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
