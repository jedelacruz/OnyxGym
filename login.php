<?php
require __DIR__ . '/includes/functions.php';

$redirectTo = safe_next(get('redirect'), '');

// Already logged in → straight to the right place
if ($u = current_user()) {
    redirect($u['role'] === 'CUSTOMER' ? ($redirectTo ?: 'dashboard.php') : home_for($u));
}

$error = '';
$email = '';
if (is_post()) {
    verify_csrf();
    $email = post('email');
    $password = (string) ($_POST['password'] ?? '');
    $redirectTo = safe_next(post('redirect'), '');

    $wait = $email !== '' ? attempts_locked($email) : 0;
    if ($email === '' || $password === '') {
        $error = 'Please fill in all fields.';
    } elseif ($wait > 0) {
        $error = 'Too many failed attempts. For your security, try again in ' . describe_wait($wait) . ' or reset your password.';
    } else {
        $user = row('SELECT * FROM users WHERE LOWER(email) = LOWER(?)', [$email]);
        if (!$user || !password_verify($password, $user['password'])) {
            record_attempt($email);
            $left = LOGIN_MAX_FAILURES - failures_count($email, 'LOGIN');
            $error = 'Invalid email or password.' . ($left > 0 && $left <= 2 ? " $left attempt" . ($left === 1 ? '' : 's') . ' left before a 15-minute lock.' : '');
            if ($left <= 0) $error = 'Too many failed attempts. For your security, try again in 15 minutes or reset your password.';
        } else {
            clear_attempts($email);
            if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
                update('users', ['password' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
            }
            login_user($user);
            if ($user['role'] !== 'CUSTOMER') redirect(home_for($user));
            $target = $redirectTo ?: 'dashboard.php';
            if (!(int) $user['profile_completed']) redirect('complete-profile.php?next=' . urlencode($target));
            redirect($target);
        }
    }
}

$pageTitle = 'Login — ONYX GYM';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="auth-section section-padding">
          <div class="auth-layout">
            <header class="auth-header">
              <span class="page-kicker">Member Access</span>
              <h1 class="auth-title page-title">LOGIN</h1>
              <p class="auth-lead">Log in to manage your membership, book classes and track orders.</p>
            </header>

            <div class="auth-card">
<?php if ($f = take_flash()): ?>
              <p class="form-msg <?= $f['type'] === 'error' ? 'is-error' : 'is-success' ?>" role="status" style="margin:0 0 1rem"><?= e($f['message']) ?></p>
<?php endif; ?>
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
                <button type="submit" class="cta-neon cta-neon--submit">Log In</button>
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
