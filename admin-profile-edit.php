<?php
require __DIR__ . '/includes/functions.php';
$me = require_admin();
$id = (int) (get('id') ?: post('id'));
if ($id === (int) $me['id']) redirect('admin-profile-self.php');
$target = row("SELECT * FROM users WHERE id = ? AND role IN ('ADMIN','STAFF')", [$id]);
$error = '';
$f = $target;

if ($target && is_post()) {
    verify_csrf();
    $f = array_merge($target, ['full_name' => post('full_name'), 'email' => post('email'), 'role' => post('role') === 'ADMIN' ? 'ADMIN' : 'STAFF']);
    $password = (string) ($_POST['password'] ?? '');
    if ($f['full_name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $error = 'Enter a full name and a valid email.';
    elseif ($password !== '' && ($pwProblem = password_problem($password))) $error = $pwProblem;
    elseif (email_taken($f['email'], $id)) $error = 'That email is already used by another account.';
    else {
        $data = ['full_name' => $f['full_name'], 'email' => $f['email'], 'role' => $f['role']];
        if ($password !== '') $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        update('users', $data, 'id = ?', [$id]);
        audit('STAFF_UPDATED', "Updated staff account: {$f['full_name']} (id=$id, role={$f['role']})");
        flash('success', "\"{$f['full_name']}\" updated.");
        redirect('admin-profile.php');
    }
}

$pageTitle = 'Edit Staff — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main admin-form-page">
            <a href="admin-profile.php" class="admin-back-link">← Back to Staff Accounts</a>
            <p class="admin-breadcrumb" id="edit-breadcrumb">Admin / Profile / <span><?= e($target['full_name'] ?? 'Edit') ?></span></p>
            <header class="admin-header">
              <h1 class="admin-title">EDIT STAFF ACCOUNT</h1>
            </header>
<?php if (!$target): ?>
            <div id="form-error" class="admin-error">Staff account not found.</div>
<?php else: ?>
            <div id="form-msg" class="admin-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>
            <form class="admin-form" id="admin-form" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="id" value="<?= (int) $target['id'] ?>" />
              <div class="admin-field">
                <label for="admin-name">Full Name</label>
                <input type="text" id="admin-name" name="full_name" required value="<?= e($f['full_name']) ?>" />
              </div>
              <div class="admin-field">
                <label for="admin-email">Email Address</label>
                <input type="email" id="admin-email" name="email" required value="<?= e($f['email']) ?>" />
              </div>
              <div class="admin-field">
                <label for="admin-role">Role</label>
                <select id="admin-role" name="role"><?= select_options(['STAFF' => 'Front desk staff', 'ADMIN' => 'Owner / admin'], $f['role']) ?></select>
              </div>
              <div class="admin-field">
                <label for="admin-password">New temporary password</label>
                <div class="admin-password-wrap">
                  <input type="password" id="admin-password" name="password" minlength="8" placeholder="Leave blank to keep current" autocomplete="new-password" />
                  <?= eye_button('admin-password', 'admin-password-toggle') ?>
                </div>
              </div>
              <div class="admin-form-actions">
                <a href="admin-profile.php" class="admin-btn admin-btn--ghost">Cancel</a>
                <button type="submit" class="admin-btn">Update</button>
              </div>
            </form>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
