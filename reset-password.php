<?php
// ============================================
// ONYX GYM — Choose a new password from an emailed link (?token=...)
// The token is stored only as a sha256 hash, works once and expires after 60 minutes.
// ============================================
require __DIR__ . '/includes/functions.php';

$token = (string) ($_POST['token'] ?? get('token'));
$reset = preg_match('/^[a-f0-9]{64}$/', $token)
    ? row('SELECT r.*, u.email FROM password_resets r JOIN users u ON u.id = r.user_id WHERE r.token_hash = ?', [hash('sha256', $token)])
    : null;
$valid = $reset && !$reset['used_at'] && strtotime($reset['expires_at']) > time();
$error = '';

if (is_post() && $valid) {
    verify_csrf();
    $pw1 = (string) ($_POST['new_password'] ?? '');
    $pw2 = (string) ($_POST['new_password2'] ?? '');
    if ($problem = password_problem($pw1)) {
        $error = $problem;
    } elseif ($pw1 !== $pw2) {
        $error = 'Passwords do not match.';
    } else {
        update('users', ['password' => password_hash($pw1, PASSWORD_DEFAULT)], 'id = ?', [$reset['user_id']]);
        update('password_resets', ['used_at' => now()], 'id = ?', [$reset['id']]);
        clear_attempts($reset['email']);
        mail_user((int) $reset['user_id'], 'Your ONYX GYM password was changed', 'Password changed',
            '<p>Your password was just changed. If this wasn\'t you, contact the front desk right away.</p>', null, null, true);
        flash('success', 'Password updated. You can log in with your new password.');
        redirect('login.php');
    }
}

$pageTitle = 'Reset Password — ONYX GYM';
$bodyClass = 'page-auth';
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="auth-section section-padding">
          <div class="auth-layout">
            <header class="auth-header">
              <span class="page-kicker">Account Recovery</span>
              <h1 class="auth-title page-title">NEW PASSWORD</h1>
              <p class="auth-lead"><?= $valid ? 'Choose a new password for ' . e($reset['email']) . '.' : 'This reset link can\'t be used.' ?></p>
            </header>
            <div class="auth-card">
<?php if (!$valid): ?>
              <p class="form-msg is-error" role="alert">
                <?= $reset && $reset['used_at'] ? 'This link was already used.' : ($reset ? 'This link has expired.' : 'This link is not valid.') ?>
                Request a new one below.
              </p>
              <a href="forgot-password.php" class="cta-neon cta-neon--submit" style="display:block;text-align:center">Send a new link</a>
<?php else: ?>
              <form class="auth-form" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>" />
                <div class="form-field">
                  <label for="rp-new">New password</label>
                  <div class="auth-password-wrap">
                    <input id="rp-new" name="new_password" type="password" autocomplete="new-password" required />
                    <?= auth_eye('rp-new') ?>
                  </div>
                  <small class="field-hint"><?= e(password_hint()) ?></small>
                </div>
                <div class="form-field">
                  <label for="rp-new2">Confirm new password</label>
                  <input id="rp-new2" name="new_password2" type="password" autocomplete="new-password" required />
                </div>
                <button type="submit" class="cta-neon cta-neon--submit">Save new password</button>
<?php if ($error): ?>
                <p class="form-msg is-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
              </form>
<?php endif; ?>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
