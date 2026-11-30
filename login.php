<?php
require __DIR__ . '/includes/functions.php';

$redirectTo = safe_next(get('redirect'), '');

// Already logged in → straight to the right place
if ($u = current_user()) {
    redirect($u['role'] === 'ADMIN' ? 'admin.php' : ($redirectTo ?: 'dashboard.php'));
}

$error = '';
$email = '';
if (is_post()) {
    verify_csrf();
    $email = post('email');
    $password = (string) ($_POST['password'] ?? '');
    $redirectTo = safe_next(post('redirect'), '');

    if ($email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } else {
        $user = row('SELECT * FROM users WHERE LOWER(email) = LOWER(?)', [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
        } else {
            login_user($user);
            if ($user['role'] === 'ADMIN') redirect('admin.php');
            $target = $redirectTo ?: 'dashboard.php';
            if (!(int) $user['profile_completed']) redirect('complete-profile.php?next=' . urlencode($target));
            redirect($target);
        }
    }
}

$pageTitle = 'Login — TITAN / ONYX';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <section class="auth-section section-padding">
          <div class="auth-layout">
            <header class="auth-header">
              <span class="page-kicker">Member Access</span>
              <h1 class="auth-title page-title">LOGIN</h1>
              <p class="auth-lead">Authenticate to sync your lab profile and membership status.</p>
            </header>

            <div class="auth-card">
              <form class="auth-form" action="login.php" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= e($redirectTo) ?>" />
                <div class="form-field">
                  <label for="login-email">Email</label>
                  <input id="login-email" name="email" type="email" autocomplete="email" required value="<?= e($email) ?>" />
                </div>
                <div class="form-field">
                  <label for="login-password">Password</label>
                  <div class="auth-password-wrap">
                    <input id="login-password" name="password" type="password" autocomplete="current-password" required />
                    <?= auth_eye('login-password') ?>
                  </div>
                </div>
                <p style="margin:-0.5rem 0 0;text-align:right">
                  <a href="forgot-password.php" class="text-muted" style="font-size:0.8rem">Forgot password?</a>
                </p>
                <button type="submit" class="cta-neon cta-neon--submit">Access Lab</button>
<?php if ($error): ?>
                <p class="form-error" style="color:#ff4444;margin-top:8px;font-size:0.875rem;"><?= e($error) ?></p>
<?php endif; ?>
              </form>
              <p class="auth-footnote text-muted">
                New here?
                <a href="register.php">Create an account</a>
              </p>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
