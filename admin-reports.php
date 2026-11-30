<?php
// ============================================
// ONYX GYM — Admin facility reports   ?filter=OPEN|IN_PROGRESS|RESOLVED   ?update=ID
// ============================================
require __DIR__ . '/includes/functions.php';
require_staff();

const R_STATUS = ['OPEN' => 'Open', 'IN_PROGRESS' => 'In Progress', 'RESOLVED' => 'Resolved'];
$filter = isset(R_STATUS[get('filter')]) ? get('filter') : 'all';
$listHref = 'admin-reports.php' . ($filter !== 'all' ? '?filter=' . $filter : '');

if (is_post() && post('action') === 'update') {
    verify_csrf();
    $r = row('SELECT * FROM facility_reports WHERE id = ?', [(int) post('report_id')]);
    $status = post('status');
    if ($r && isset(R_STATUS[$status])) {
        $note = post('note');
        update('facility_reports', [
            'status' => $status, 'admin_note' => $note,
            'resolved_at' => $status === 'RESOLVED' ? ($r['resolved_at'] ?: now()) : null,
        ], 'id = ?', [$r['id']]);
        $labels = [
            'OPEN' => '📋 Your facility report is open and awaiting review.',
            'IN_PROGRESS' => '🛠️ Your facility report is being worked on.',
            'RESOLVED' => '✅ Your facility report has been resolved.',
        ];
        notify((int) $r['user_id'], 'REPORT', '🔧 Facility Report — ' . R_STATUS[$status], $labels[$status] . ($note ? " Note: $note" : ''), 'member-reports.php');
        audit('REPORT_UPDATED', "Facility report #{$r['id']} set to $status");
        flash('success', 'Report updated to ' . R_STATUS[$status] . '.');
    } else {
        flash('error', 'Failed to update report.');
    }
    redirect('admin-reports.php' . (isset(R_STATUS[post('filter')]) ? '?filter=' . post('filter') : ''));
}

$reports = rows('SELECT r.*, u.full_name, u.email FROM facility_reports r JOIN users u ON u.id = r.user_id' .
    ($filter !== 'all' ? ' WHERE r.status = ?' : '') . ' ORDER BY r.created_at DESC, r.id DESC', $filter !== 'all' ? [$filter] : []);
$style = [
    'OPEN' => 'background:rgba(255,200,0,0.12);color:#ffcc00',
    'IN_PROGRESS' => 'background:rgba(0,170,255,0.12);color:#00aaff',
    'RESOLVED' => 'background:rgba(0,255,100,0.12);color:#00cc66',
];
$edit = row('SELECT r.*, u.full_name FROM facility_reports r JOIN users u ON u.id = r.user_id WHERE r.id = ?', [(int) get('update')]);

ob_start();
if ($edit): ?>
    <!-- Resolve Modal -->
    <div class="admin-modal-overlay is-open" id="report-resolve-modal" data-close-href="<?= e($listHref) ?>">
      <form class="admin-modal" style="max-width:480px" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update" />
        <input type="hidden" name="report_id" value="<?= (int) $edit['id'] ?>" />
        <input type="hidden" name="filter" value="<?= e($filter) ?>" />
        <div class="admin-modal-header">
          <h2 id="report-modal-title">Update Report</h2>
          <a href="<?= e($listHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">✕</a>
        </div>
        <div class="admin-modal-body">
          <div style="margin-bottom:1rem">
            <p style="margin:0 0 0.25rem;font-size:0.8rem;color:var(--text-muted)">Report</p>
            <p id="report-resolve-summary" style="margin:0;font-weight:700;font-size:0.9rem"><?= e(FACILITY_REPORT_CATEGORIES[$edit['category']] ?? $edit['category']) ?> — <?= e($edit['full_name']) ?></p>
          </div>
          <div class="admin-field" style="margin-bottom:1rem">
            <label for="report-status-select">Status</label>
            <select id="report-status-select" name="status"><?= select_options(R_STATUS, $edit['status']) ?></select>
          </div>
          <div class="admin-field">
            <label for="report-resolve-note">Staff Note <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
            <textarea id="report-resolve-note" name="note" rows="3" placeholder="Add a note to the member about this update…"><?= e($edit['admin_note']) ?></textarea>
          </div>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" id="btn-confirm-report-update" class="admin-btn">Save Update</button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Facility Reports — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Facility Reports</span>
              <h1 class="admin-title">FACILITY REPORTS</h1>
              <p class="admin-desc">Member-submitted reports of broken equipment, cleanliness, and safety issues.</p>
            </header>

            <div class="admin-toolbar">
              <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
<?php foreach (['all' => 'All'] + R_STATUS as $k => $label): ?>
                <a class="admin-btn report-filter-btn<?= $filter === $k ? ' is-active' : '' ?>" href="admin-reports.php<?= $k !== 'all' ? '?filter=' . $k : '' ?>"><?= $label ?></a>
<?php endforeach; ?>
              </div>
              <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost" id="btn-refresh-reports">Refresh</a>
            </div>

            <?= flash_box('admin-msg') ?>

<?php if (!$reports): ?>
            <div id="reports-empty" style="text-align:center;padding:3rem 1rem;color:var(--text-muted)">
              <p style="font-size:1.5rem;margin:0 0 0.5rem">🛠️</p>
              <p style="margin:0;font-size:0.875rem">No facility reports found.</p>
            </div>
<?php endif; ?>
            <div id="reports-list" style="display:flex;flex-direction:column;gap:0.75rem">
<?php foreach ($reports as $r): ?>
              <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
                  <div style="flex:1;min-width:220px">
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.3rem;flex-wrap:wrap">
                      <strong style="font-size:0.875rem"><?= e(FACILITY_REPORT_CATEGORIES[$r['category']] ?? $r['category']) ?></strong>
                      <span style="font-size:0.65rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;<?= $style[$r['status']] ?? '' ?>"><?= e(R_STATUS[$r['status']] ?? $r['status']) ?></span>
                    </div>
                    <p style="margin:0;font-size:0.8rem"><?= e($r['full_name']) ?><span style="color:var(--text-muted);font-weight:400"> · <?= e($r['email']) ?></span></p>
<?php if ($r['location']): ?>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Location: <?= e($r['location']) ?></p>
<?php endif; ?>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Submitted: <?= fmt_datetime($r['created_at']) ?></p>
<?php if ($r['resolved_at']): ?>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Resolved: <?= fmt_date($r['resolved_at']) ?></p>
<?php endif; ?>
                  </div>
                  <div style="flex-shrink:0">
                    <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-reports.php?<?= e(http_build_query(array_filter(['filter' => $filter !== 'all' ? $filter : null, 'update' => $r['id']]))) ?>">Update Status</a>
                  </div>
                </div>
                <div style="margin-top:0.85rem;padding:0.7rem 0.9rem;background:rgba(255,255,255,0.025);border-radius:var(--radius-sm)">
                  <p style="margin:0;font-size:0.82rem;white-space:pre-wrap"><?= e($r['description']) ?></p>
<?php if ($r['image_url']): ?>
                  <div style="margin-top:0.75rem"><a href="<?= e($r['image_url']) ?>" target="_blank" rel="noopener"><img src="<?= e($r['image_url']) ?>" alt="Report photo" style="max-width:100%;max-height:220px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover" /></a></div>
<?php endif; ?>
                </div>
<?php if ($r['admin_note']): ?>
                <div style="margin-top:0.75rem;padding:0.6rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid rgba(204,255,0,0.5);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.78rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Staff note:</strong> <?= e($r['admin_note']) ?></div>
<?php endif; ?>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
