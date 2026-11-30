<?php
// ============================================
// ONYX GYM — Staff accounts (owner): owners/admins and front-desk staff
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_admin();
$staff = rows("SELECT u.*, (SELECT COUNT(*) FROM checkins c WHERE c.checked_in_by = u.id AND c.created_at >= ?) AS checkins_month
    FROM users u WHERE u.role IN ('ADMIN','STAFF') ORDER BY u.role, u.full_name", [date('Y-m-01 00:00:00')]);

$pageTitle = 'Staff Accounts — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">System / Staff</span>
              <h1 class="admin-title">STAFF ACCOUNTS</h1>
              <p class="admin-desc">Owners see everything. Front-desk staff can check members in, run classes and PT, take membership payments and update order status.</p>
            </header>
            <?= flash_box('admin-msg') ?>
            <div class="admin-toolbar">
              <a href="admin-profile-self.php" class="admin-btn admin-btn--ghost">Edit my account</a>
              <a href="admin-profile-add.php" class="admin-btn">+ Add staff account</a>
            </div>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Check-ins this month</th><th>Since</th><th></th></tr></thead>
                <tbody>
<?php foreach ($staff as $u): ?>
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:0.5rem">
                        <span class="nav-avatar"><?= e(initial($u['full_name'])) ?></span>
                        <strong><?= e($u['full_name']) ?></strong><?= (int) $u['id'] === (int) $me['id'] ? ' <span class="chip">you</span>' : '' ?>
                      </div>
                    </td>
                    <td><?= e($u['email']) ?></td>
                    <td><span class="chip <?= $u['role'] === 'ADMIN' ? 'chip--accent' : 'chip--info' ?>"><?= $u['role'] === 'ADMIN' ? 'Owner / admin' : 'Front desk' ?></span></td>
                    <td><?= (int) $u['checkins_month'] ?></td>
                    <td><?= fmt_date($u['created_at']) ?></td>
                    <td>
<?php if ((int) $u['id'] !== (int) $me['id']): ?>
                      <a href="admin-profile-edit.php?id=<?= (int) $u['id'] ?>" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a>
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
