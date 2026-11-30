<?php
require __DIR__ . '/includes/functions.php';
require_admin();
$error = '';
$f = ['full_name' => '', 'email' => ''];

if (is_post()) {
    verify_csrf();
    $f = ['full_name' => post('full_name'), 'email' => post('email')];
    $password = (string) ($_POST['password'] ?? '');
    if ($f['full_name'] === '' || !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) $error = 'Enter a full name and a valid email.';
    elseif (strlen($password) < 6) $error = 'Password must be at least 6 characters.';
    elseif (email_taken($f['email'])) $error = 'That email is already used by another account.';
    else {
        $id = insert('users', $f + ['password' => password_hash($password, PASSWORD_DEFAULT), 'phone' => '', 'role' => 'ADMIN', 'discount_type' => 'NONE', 'created_at' => now()]);
        audit('ADMIN_CREATED', "Created admin account: {$f['full_name']} (id=$id)");
        flash('success', "Admin \"{$f['full_name']}\" added.");
        redirect('admin-profile.php');
    }
}

$pageTitle = 'Add Admin — TITAN / ONYX';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main admin-form-page">
            <a href="admin-profile.php" class="admin-back-link">← Back to Admin Profile</a>
            <p class="admin-breadcrumb">Admin / Profile / <span>Add</span></p>
            <header class="admin-header">
              <h1 class="admin-title">ADD ADMIN</h1>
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
                <label for="admin-password">Temporary Password</label>
                <div class="admin-password-wrap">
                  <input type="password" id="admin-password" name="password" required minlength="6" placeholder="Min. 6 characters" autocomplete="new-password" />
                  <?= eye_button('admin-password', 'admin-password-toggle') ?>
                </div>
              </div>
              <div class="admin-form-actions">
                <a href="admin-profile.php" class="admin-btn admin-btn--ghost">Cancel</a>
                <button type="submit" class="admin-btn">Add Admin</button>
              </div>
            </form>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
