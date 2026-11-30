<?php
require __DIR__ . '/includes/functions.php';
require_admin();
$error = '';
$f = ['full_name' => '', 'email' => '', 'role' => 'STAFF'];

if (is_post()) {
    verify_csrf();
    $f = ['full_name' => post('full_name'), 'email' => post('email'), 'role' => post('role') === 'ADMIN' ? 'ADMIN' : 'STAFF'];
    $password = (string) ($_POST['password'] ?? '');
    if ($f['full_name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $error = 'Enter a full name and a valid email.';
    elseif ($pwProblem = password_problem($password)) $error = $pwProblem;
    elseif (email_taken($f['email'])) $error = 'That email is already used by another account.';
    else {
        $id = insert('users', $f + ['password' => password_hash($password, PASSWORD_DEFAULT), 'phone' => '', 'discount_type' => 'NONE', 'created_at' => now()]);
        audit($f['role'] === 'ADMIN' ? 'ADMIN_CREATED' : 'STAFF_CREATED', "Created " . ($f['role'] === 'ADMIN' ? 'admin' : 'staff') . " account: {$f['full_name']} (id=$id)");
        mail_user($id, 'Your ONYX GYM staff account', 'Welcome to the team',
            '<p>An account was created for you (' . ($f['role'] === 'ADMIN' ? 'owner / admin' : 'front desk') . ').</p><p>Log in with <strong>' . e($f['email']) . '</strong> and the temporary password you were given, then change it under My account.</p>',
            'Log in', 'login.php', true);
        flash('success', ($f['role'] === 'ADMIN' ? 'Admin' : 'Staff member') . " \"{$f['full_name']}\" added.");
        redirect('admin-profile.php');
    }
}

$pageTitle = 'Add Staff — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main admin-form-page">
            <a href="admin-profile.php" class="admin-back-link">← Back to Staff Accounts</a>
            <p class="admin-breadcrumb">Admin / Profile / <span>Add</span></p>
            <header class="admin-header">
              <h1 class="admin-title">ADD STAFF ACCOUNT</h1>
            </header>
            <div id="form-msg" class="admin-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>
            <form class="admin-form" id="admin-form" method="post">
              <?= csrf_field() ?>
              <div class="admin-field">
                <label for="admin-name">Full Name</label>
                <input type="text" id="admin-name" name="full_name" required placeholder="Enter full name" value="<?= e($f['full_name']) ?>" />
              </div>
              <div class="admin-field">
                <label for="admin-email">Email Address</label>
                <input type="email" id="admin-email" name="email" required placeholder="email@example.com" value="<?= e($f['email']) ?>" />
              </div>
              <div class="admin-field">
                <label for="admin-role">Role</label>
                <select id="admin-role" name="role"><?= select_options(['STAFF' => 'Front desk staff — check-in, classes, PT, orders', 'ADMIN' => 'Owner / admin — everything'], $f['role']) ?></select>
              </div>
              <div class="admin-field">
                <label for="admin-password">Temporary Password</label>
                <div class="admin-password-wrap">
                  <input type="password" id="admin-password" name="password" required minlength="8" placeholder="At least 8 characters, letter + number" autocomplete="new-password" />
                  <?= eye_button('admin-password', 'admin-password-toggle') ?>
                </div>
              </div>
              <div class="admin-form-actions">
                <a href="admin-profile.php" class="admin-btn admin-btn--ghost">Cancel</a>
                <button type="submit" class="admin-btn">Create account</button>
              </div>
            </form>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
