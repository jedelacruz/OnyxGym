<?php
// ============================================
// ONYX GYM — Forgot password
//   Default: email a one-time reset link (valid 60 minutes) → reset-password.php
//   Fallback: answer the 3 security questions (3 wrong tries per 30 min, counted in the database)
// Messages never reveal whether an email has an account.
// ============================================
require __DIR__ . '/includes/functions.php';

const RESET_LINK_MINUTES = 60;

$mode = get('mode') === 'questions' ? 'questions' : 'email';
$fp = $_SESSION['fp'] ?? ['user_id' => null, 'email' => '', 'verified' => false];
$msg = null;  // ['error'|'success', text]
$sent = false;

if (get('restart')) {
    unset($_SESSION['fp']);
    redirect('forgot-password.php' . ($mode === 'questions' ? '?mode=questions' : ''));
}

/** Creates the token + email for a user */
function send_reset_link(array $user): void
{
    q('UPDATE password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL', [$user['id']]);
    $token = bin2hex(random_bytes(32));
    insert('password_resets', ['user_id' => $user['id'], 'token_hash' => hash('sha256', $token),
        'expires_at' => date('Y-m-d H:i:s', time() + RESET_LINK_MINUTES * 60), 'created_at' => now()]);
    send_mail((int) $user['id'], $user['email'], 'Reset your ONYX GYM password', email_layout('Reset your password',
        '<p>We got a request to reset the password for <strong>' . e($user['email']) . '</strong>.</p><p>This link works once and expires in ' . RESET_LINK_MINUTES . ' minutes. If you didn\'t ask for this, you can ignore this email.</p>',
        'Choose a new password', app_url('reset-password.php?token=' . $token)), true);
}

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'send_link') {
        $email = post('email');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = ['error', 'Please enter a valid email address.'];
        } elseif (attempts_locked($email, 'RESET_MAIL') > 0) {
            $msg = ['error', 'Too many reset requests. Please wait a few minutes and try again.'];
        } else {
            record_attempt($email, 'RESET_MAIL');
            $user = row('SELECT * FROM users WHERE LOWER(email) = LOWER(?)', [$email]);
            if ($user) send_reset_link($user);
            $sent = true;
        }
    } elseif ($action === 'q_email') {
        $email = post('email');
        $user = $email ? row('SELECT * FROM users WHERE LOWER(email) = LOWER(?)', [$email]) : null;
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $msg = ['error', 'Please enter a valid email address.'];
        } elseif (!$user || !$user['security_question_1']) {
            $msg = ['error', 'Security questions are not available for that email. Use the email link instead, or contact the front desk.'];
        } else {
            $fp = ['user_id' => (int) $user['id'], 'email' => $user['email'], 'verified' => false];
        }
    } elseif ($action === 'answers' && $fp['user_id']) {
        $wait = attempts_locked($fp['email'], 'RECOVERY');
        if ($wait > 0) {
            $msg = ['error', 'Too many incorrect answers. Try again in ' . describe_wait($wait) . ', or use the email link.'];
        } else {
            $user = row('SELECT * FROM users WHERE id = ?', [$fp['user_id']]);
            $ok = (bool) $user;
            for ($i = 1; $ok && $i <= 3; $i++) {
                $ok = password_verify(mb_strtolower(trim(post("a$i"))), (string) $user["security_answer_$i"]);
            }
            if ($ok) {
                clear_attempts($fp['email'], 'RECOVERY');
                $fp['verified'] = true;
            } else {
                record_attempt($fp['email'], 'RECOVERY');
                $left = RECOVERY_MAX_FAILURES - failures_count($fp['email'], 'RECOVERY');
                $msg = ['error', 'One or more answers were incorrect.' . ($left > 0 ? " $left tr" . ($left === 1 ? 'y' : 'ies') . ' left.' : ' Locked for 30 minutes.')];
                if ($left <= 0) {
                    insert('contact_messages', [
                        'user_id' => $fp['user_id'], 'name' => 'Security Alert — Account Recovery', 'email' => $fp['email'],
                        'message' => "Someone failed the security questions for {$fp['email']} " . RECOVERY_MAX_FAILURES . ' times. Recovery is locked for 30 minutes. Verify the member\'s identity before resetting manually.',
                        'status' => 'UNREAD', 'is_security_alert' => 1, 'created_at' => now(),
                    ]);
                }
            }
        }
    } elseif ($action === 'q_reset' && $fp['user_id'] && $fp['verified']) {
        $pw1 = (string) ($_POST['new_password'] ?? '');
        $pw2 = (string) ($_POST['new_password2'] ?? '');
        if ($problem = password_problem($pw1)) {
            $msg = ['error', $problem];
        } elseif ($pw1 !== $pw2) {
            $msg = ['error', 'Passwords do not match.'];
        } else {
            update('users', ['password' => password_hash($pw1, PASSWORD_DEFAULT)], 'id = ?', [$fp['user_id']]);
            clear_attempts($fp['email']);
            mail_user($fp['user_id'], 'Your ONYX GYM password was changed', 'Password changed',
                '<p>Your password was just changed using your security questions. If this wasn\'t you, contact the front desk right away.</p>', null, null, true);
            unset($_SESSION['fp']);
            flash('success', 'Password updated. You can log in now.');
            redirect('login.php');
        }
    }
    $_SESSION['fp'] = $fp;
}

$pageTitle = 'Forgot Password — ONYX GYM';
$bodyClass = 'page-auth';
$footer = 'short';
require __DIR__ . '/includes/header.php';
$err = fn() => $msg ? '<p class="form-msg ' . ($msg[0] === 'error' ? 'is-error' : 'is-success') . '" role="alert">' . e($msg[1]) . '</p>' : '';
?>
      <main class="page-inner" id="main">
        <section class="auth-section section-padding">
          <div class="auth-layout">
            <header class="auth-header">
              <span class="page-kicker">Account Recovery</span>
              <h1 class="auth-title page-title">FORGOT PASSWORD</h1>
              <p class="auth-lead">
                <?= $mode === 'email' ? 'Enter your email and we\'ll send you a link to choose a new password.' : 'Answer your security questions to set a new password.' ?>
              </p>
            </header>

            <div class="auth-card">
<?php if ($mode === 'email'): ?>
<?php if ($sent): ?>
              <div class="auth-notice" role="status">
                <p><strong>Check your email.</strong> If an account exists for that address, a reset link is on its way. It expires in <?= RESET_LINK_MINUTES ?> minutes.</p>
<?php if (SMTP_HOST === ''): ?>
                <p class="text-muted" style="font-size:0.8rem">Demo mode: no mail server is configured, so emails are kept in <strong>Admin → Email Outbox</strong>.</p>
<?php endif; ?>
              </div>
<?php endif; ?>
              <form class="auth-form" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="send_link" />
                <div class="form-field">
                  <label for="fp-email">Email</label>
                  <input id="fp-email" name="email" type="email" autocomplete="email" required value="<?= e(post('email')) ?>" />
                </div>
                <button type="submit" class="cta-neon cta-neon--submit">Send reset link</button>
                <?= $err() ?>
              </form>
              <p class="auth-footnote text-muted">Can't open your email? <a href="forgot-password.php?mode=questions&amp;restart=1">Use your security questions</a></p>

<?php elseif (!$fp['user_id']): ?>
              <form class="auth-form" method="post" action="forgot-password.php?mode=questions" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="q_email" />
                <div class="form-field">
                  <label for="fq-email">Email</label>
                  <input id="fq-email" name="email" type="email" autocomplete="email" required value="<?= e(post('email')) ?>" />
                </div>
                <button type="submit" class="cta-neon cta-neon--submit">Continue</button>
                <?= $err() ?>
              </form>

<?php elseif (!$fp['verified']):
    $u = row('SELECT security_question_1, security_question_2, security_question_3 FROM users WHERE id = ?', [$fp['user_id']]); ?>
              <form class="auth-form" method="post" action="forgot-password.php?mode=questions" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="answers" />
<?php for ($n = 1; $n <= 3; $n++): ?>
                <div class="form-field">
                  <label for="fp-a<?= $n ?>"><?= e($u["security_question_$n"]) ?></label>
                  <input id="fp-a<?= $n ?>" name="a<?= $n ?>" type="text" autocomplete="off" required />
                </div>
<?php endfor; ?>
                <button type="submit" class="cta-neon cta-neon--submit">Verify answers</button>
                <?= $err() ?>
              </form>

<?php else: ?>
              <form class="auth-form" method="post" action="forgot-password.php?mode=questions" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="q_reset" />
                <div class="form-field">
                  <label for="fp-new-password">New password</label>
                  <div class="auth-password-wrap">
                    <input id="fp-new-password" name="new_password" type="password" autocomplete="new-password" required />
                    <?= auth_eye('fp-new-password') ?>
                  </div>
                  <small class="field-hint"><?= e(password_hint()) ?></small>
                </div>
                <div class="form-field">
                  <label for="fp-new-password2">Confirm new password</label>
                  <input id="fp-new-password2" name="new_password2" type="password" autocomplete="new-password" required />
                </div>
                <button type="submit" class="cta-neon cta-neon--submit">Save new password</button>
                <?= $err() ?>
              </form>
<?php endif; ?>
<?php if ($mode === 'questions'): ?>
              <p class="auth-footnote text-muted"><a href="forgot-password.php?restart=1">Email me a reset link instead</a></p>
<?php endif; ?>
              <p class="auth-footnote text-muted">Remembered it? <a href="login.php">Back to login</a></p>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
