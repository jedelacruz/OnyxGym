<?php
require __DIR__ . '/includes/functions.php';
require_admin();

$q = get('q');
$logs = rows('SELECT a.*, u.full_name AS admin_name FROM audit_logs a LEFT JOIN users u ON u.id = a.admin_id ORDER BY a.created_at DESC, a.id DESC');
if ($q !== '') {
    $n = mb_strtolower($q);
    $logs = array_values(array_filter($logs, fn($l) => str_contains(mb_strtolower($l['action']), $n) || str_contains(mb_strtolower((string) $l['description']), $n)));
}

$pageTitle = 'Audit Logs — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Audit</span>
              <h1 class="admin-title">AUDIT LOGS</h1>
              <p class="admin-desc">View admin activity and system change history.</p>
            </header>

            <form class="admin-toolbar" method="get">
              <input type="search" id="audit-search" name="q" class="admin-search" placeholder="Search by action or description..." value="<?= e($q) ?>" />
              <a href="admin-audit.php" class="admin-btn admin-btn--ghost" id="btn-refresh-audit">Refresh</a>
            </form>

            <div class="admin-table-wrap" id="audit-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr><th>ID</th><th>Admin</th><th>Action</th><th>Description</th><th>Date</th></tr>
                </thead>
                <tbody id="audit-tbody">
<?php if (!$logs): ?>
                  <tr><td colspan="5" class="admin-empty">No audit logs found.</td></tr>
<?php endif; ?>
<?php foreach ($logs as $l): ?>
                  <tr>
                    <td><?= (int) $l['id'] ?></td>
                    <td><?= e($l['admin_name'] ?: ($l['admin_id'] ? 'Admin #' . $l['admin_id'] : 'System / Member')) ?></td>
                    <td><span class="admin-badge admin-badge--admin"><?= e($l['action']) ?></span></td>
                    <td><?= e($l['description'] ?: '—') ?></td>
                    <td><?= fmt_datetime($l['created_at']) ?></td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
