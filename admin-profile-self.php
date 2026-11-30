<?php
require __DIR__ . '/includes/functions.php';
$me = require_staff();
$backHref = $me['role'] === 'ADMIN' ? 'admin-profile.php' : 'checkin.php';
$msg = null;
$f = $me;

if (is_post()) {
    verify_csrf();
    if (post('action') === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if ($current === '' || $new === '' || $confirm === '') $msg = ['error', 'Fill in all password fields.'];
        elseif ($pwProblem = password_problem($new)) $msg = ['error', $pwProblem];
        elseif ($new !== $confirm) $msg = ['error', 'New passwords do not match.'];
        elseif (!password_verify($current, $me['password'])) $msg = ['error', 'Current password is incorrect.'];
        else {
            update('users', ['password' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$me['id']]);
            flash('success', 'Password updated successfully.');
            redirect('admin-profile-self.php');
        }
    } else {
        $f = array_merge($me, ['full_name' => post('full_name'), 'email' => post('email')]);
        if ($f['full_name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $msg = ['error', 'Enter a full name and a valid email.'];
        elseif (email_taken($f['email'], (int) $me['id'])) $msg = ['error', 'That email is already used by another account.'];
        else {
            update('users', ['full_name' => $f['full_name'], 'email' => $f['email']], 'id = ?', [$me['id']]);
            flash('success', 'Profile saved.');
            redirect($backHref);
        }
    }
}
$flashMsg = $msg ? ['type' => $msg[0], 'message' => $msg[1]] : take_flash();

$pageTitle = 'Edit Profile — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main admin-form-page">
            <a href="<?= $backHref ?>" class="admin-back-link">← Back</a>
            <p class="admin-breadcrumb">Admin / Profile / <span>Edit</span></p>
            <header class="admin-header">
              <h1 class="admin-title">EDIT PROFILE</h1>
            </header>
            <?= flash_box('admin-msg', $flashMsg) ?>

            <form class="admin-form" id="admin-form" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="profile" />
              <div class="admin-field">
                <label for="admin-name">Full Name</label>
                <input type="text" id="admin-name" name="full_name" required value="<?= e($f['full_name']) ?>" />
              </div>
              <div class="admin-field">
                <label for="admin-email">Email Address</label>
                <input type="email" id="admin-email" name="email" required value="<?= e($f['email']) ?>" />
              </div>
              <div class="admin-form-actions">
                <a href="<?= $backHref ?>" class="admin-btn admin-btn--ghost">Cancel</a>
                <button type="submit" class="admin-btn">Save Profile</button>
              </div>
            </form>

            <hr class="admin-form-divider" />
            <form class="admin-form" method="post">
              <?= csrf_field() ?>
              <input type="hidden" name="action" value="password" />
              <p class="admin-subsection-title">Change Password</p>
<?php foreach (['current-password' => ['current_password', 'Current Password', 'current-password'], 'new-password' => ['new_password', 'New Password', 'new-password'], 'confirm-password' => ['confirm_password', 'Confirm New Password', 'new-password']] as $id => [$name, $label, $ac]): ?>
              <div class="admin-field">
                <label for="<?= $id ?>"><?= $label ?></label>
                <div class="admin-password-wrap">
                  <input type="password" id="<?= $id ?>" name="<?= $name ?>" autocomplete="<?= $ac ?>"<?= $id !== 'current-password' ? ' minlength="6"' : '' ?> />
                  <?= eye_button($id, 'admin-password-toggle') ?>
                </div>
              </div>
<?php endforeach; ?>
              <p><button type="submit" class="admin-link-btn" id="btn-update-password">Update Password</button></p>
            </form>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
