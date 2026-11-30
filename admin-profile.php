<?php
require __DIR__ . '/includes/functions.php';
$me = require_admin();
$others = rows("SELECT * FROM users WHERE role = 'ADMIN' AND id <> ? ORDER BY full_name", [$me['id']]);

$card = fn(array $u) => '<div class="admin-avatar" aria-hidden="true">' . e(initial($u['full_name'])) . '</div>'
    . '<div class="admin-profile-info"><h3>' . e($u['full_name']) . '</h3><p>' . e($u['email']) . '</p></div>';

$pageTitle = 'Admin Account — TITAN / ONYX';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <h1 class="admin-title">ADMIN ACCOUNT</h1>
            </header>

            <?= flash_box('admin-msg') ?>

            <div id="profile-content">
              <section class="admin-section" aria-labelledby="my-profile-heading">
                <div class="admin-section-header">
                  <h2 class="admin-section-title" id="my-profile-heading">Admin Profile</h2>
                  <a href="admin-profile-self.php" class="admin-btn admin-btn--sm">Edit Profile</a>
                </div>
                <div class="admin-profile-card" id="my-profile-card"><?= $card($me) ?></div>
              </section>

              <section class="admin-section" aria-labelledby="other-admins-heading">
                <div class="admin-section-header">
                  <h2 class="admin-section-title" id="other-admins-heading">Other Admin</h2>
                  <a href="admin-profile-add.php" class="admin-btn admin-btn--sm">+ Add Admin</a>
                </div>
                <div class="admin-staff-list" id="other-admins-list">
<?php if (!$others): ?>
                  <p class="admin-empty" style="padding:1.5rem 0">No other admin accounts yet.</p>
<?php endif; ?>
<?php foreach ($others as $u): ?>
                  <div class="admin-staff-row">
                    <div class="admin-profile-card"><?= $card($u) ?></div>
                    <div class="admin-table-actions">
                      <a href="admin-profile-edit.php?id=<?= (int) $u['id'] ?>" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a>
                      <button type="button" class="admin-btn admin-btn--danger admin-btn--sm" disabled title="Admin accounts can't be deleted.">Remove</button>
                    </div>
                  </div>
<?php endforeach; ?>
                </div>
              </section>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
