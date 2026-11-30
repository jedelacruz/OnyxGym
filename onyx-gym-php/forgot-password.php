<?php
// ============================================
// ONYX GYM — Forgot password (3 steps, kept in the PHP session)
//   1. email  ->  2. answer 3 security questions  ->  3. new password
// After 3 wrong attempts the "Notify Admin" box appears.
// ============================================
require __DIR__ . '/includes/functions.php';

const FP_MAX_ATTEMPTS = 3;
$fp = $_SESSION['fp'] ?? ['step' => 1, 'user_id' => null, 'email' => '', 'attempts' => 0, 'notified' => false];
$msg = null; // ['type' => 'error'|'success', 'text' => '...']

if (get('restart')) {
    unset($_SESSION['fp']);
    redirect('forgot-password.php');
}

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'email') {
        $email = post('email');
        $user = $email ? row('SELECT * FROM users WHERE LOWER(email) = LOWER(?)', [$email]) : null;
        if ($email === '') {
            $msg = ['type' => 'error', 'text' => 'Please enter your email address.'];
        } elseif (!$user) {
            $msg = ['type' => 'error', 'text' => 'No account found with that email.'];
        } elseif (!$user['security_question_1'] || !$user['security_answer_1']) {
            $msg = ['type' => 'error', 'text' => 'This account has no security questions set up. Please contact support.'];
        } else {
            $fp = ['step' => 2, 'user_id' => (int) $user['id'], 'email' => $user['email'], 'attempts' => 0, 'notified' => false];
        }
    } elseif ($action === 'answers' && $fp['step'] === 2) {
        $user = row('SELECT * FROM users WHERE id = ?', [$fp['user_id']]);
        $ok = $user;
        for ($i = 1; $ok && $i <= 3; $i++) {
            $ok = password_verify(mb_strtolower(post("a$i")), (string) $user["security_answer_$i"]);
        }
        if ($ok) {
            $fp['step'] = 3;
        } else {
            $fp['attempts']++;
            $msg = ['type' => 'error', 'text' => 'One or more answers were incorrect.'];
        }
    } elseif ($action === 'notify' && $fp['step'] === 2 && $fp['attempts'] >= FP_MAX_ATTEMPTS && !$fp['notified']) {
        insert('contact_messages', [
            'user_id' => null,
            'name' => 'Security Alert — Account Recovery',
            'email' => $fp['email'] ?: 'unknown',
            'message' => "A user at {$fp['email']} failed their security questions {$fp['attempts']} time(s) while trying to recover their password. They may need manual identity verification and a password reset.",
            'status' => 'UNREAD',
            'is_security_alert' => 1,
            'created_at' => now(),
        ]);
        $fp['notified'] = true;
        $msg = ['type' => 'success', 'text' => 'An admin has been notified and will help verify your identity.'];
    } elseif ($action === 'reset' && $fp['step'] === 3) {
        $pw1 = (string) ($_POST['new_password'] ?? '');
        $pw2 = (string) ($_POST['new_password2'] ?? '');
        if (strlen($pw1) < 6) {
            $msg = ['type' => 'error', 'text' => 'Password must be at least 6 characters.'];
        } elseif ($pw1 !== $pw2) {
            $msg = ['type' => 'error', 'text' => 'Passwords do not match.'];
        } else {
            update('users', ['password' => password_hash($pw1, PASSWORD_DEFAULT)], 'id = ?', [$fp['user_id']]);
            $fp = ['step' => 4];
        }
    }
    $_SESSION['fp'] = $fp;
    if ($fp['step'] === 4) unset($_SESSION['fp']);
}

$step = $fp['step'];
$questions = [];
if ($step === 2) {
    $u = row('SELECT security_question_1, security_question_2, security_question_3 FROM users WHERE id = ?', [$fp['user_id']]);
    $questions = $u ? [$u['security_question_1'], $u['security_question_2'], $u['security_question_3']] : [];
}
$leads = [
    1 => 'Enter your account email to get started.',
    2 => 'Answer your 3 security questions to continue.',
    3 => 'Verified! Set a new password for your account.',
    4 => 'All set.',
];
$msgColor = $msg ? ($msg['type'] === 'error' ? '#ff4444' : '#00ff88') : 'var(--text-muted)';

$pageTitle = 'Forgot Password — TITAN / ONYX';
$bodyClass = 'page-auth';
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <section class="auth-section section-padding">
          <div class="auth-layout">
            <header class="auth-header">
              <span class="page-kicker">Account Recovery</span>
              <h1 class="auth-title page-title">FORGOT PASSWORD</h1>
              <p class="auth-lead" id="fp-lead"><?= e($leads[$step]) ?></p>
            </header>

            <div class="auth-card">
              <div id="fp-msg" class="form-msg" style="font-size:0.875rem;margin-bottom:0.5rem;color:<?= $msgColor ?>"><?= e($msg['text'] ?? '') ?></div>

<?php if ($step === 1): ?>
              <form class="auth-form" id="fp-email-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="email" />
                <div class="form-field">
                  <label for="fp-email">Email</label>
                  <input id="fp-email" name="email" type="email" autocomplete="email" required value="<?= e(post('email')) ?>" />
                </div>
                <button type="submit" class="cta-neon cta-neon--submit">Continue</button>
              </form>

<?php elseif ($step === 2): ?>
              <form class="auth-form" id="fp-questions-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="answers" />
<?php foreach ($questions as $i => $question): $n = $i + 1; ?>
                <div class="form-field">
                  <label id="fp-q<?= $n ?>-label" for="fp-a<?= $n ?>"><?= e($question) ?></label>
                  <input id="fp-a<?= $n ?>" name="a<?= $n ?>" type="text" autocomplete="off" required />
                </div>
<?php endforeach; ?>
                <button type="submit" class="cta-neon cta-neon--submit">Verify Answers</button>
              </form>
<?php if ($fp['attempts'] >= FP_MAX_ATTEMPTS): ?>
              <div id="fp-notify-block" style="margin-top:1rem;padding:1rem;border:1px solid rgba(255,80,80,0.3);border-radius:8px;background:rgba(255,80,80,0.06)">
                <p style="margin:0 0 0.75rem;font-size:0.85rem;color:var(--text-main)">
                  That's a few incorrect attempts. If you're having trouble, you can notify an admin
                  and they'll help verify your identity manually.
                </p>
                <form method="post" style="margin:0">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="notify" />
                  <button type="submit" class="cta-neon" id="fp-notify-btn" style="width:100%;background:transparent;border:1px solid rgba(255,80,80,0.5);color:#ff8080;box-shadow:none"<?= $fp['notified'] ? ' disabled' : '' ?>><?= $fp['notified'] ? 'Admin Notified ✓' : 'Notify Admin' ?></button>
                </form>
              </div>
<?php endif; ?>

<?php elseif ($step === 3): ?>
              <form class="auth-form" id="fp-reset-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="reset" />
                <div class="form-field">
                  <label for="fp-new-password">New Password</label>
                  <input id="fp-new-password" name="new_password" type="password" autocomplete="new-password" required />
                </div>
                <div class="form-field">
                  <label for="fp-new-password2">Confirm New Password</label>
                  <input id="fp-new-password2" name="new_password2" type="password" autocomplete="new-password" required />
                </div>
                <button type="submit" class="cta-neon cta-neon--submit">Reset Password</button>
              </form>

<?php else: ?>
              <div id="fp-success" style="text-align:center;padding:1rem 0">
                <p style="color:var(--text-main);margin-bottom:1rem">Your password has been reset.</p>
                <a href="login.php" class="cta-neon" style="display:inline-block">Go to Login</a>
              </div>
<?php endif; ?>

              <p class="auth-footnote text-muted">
                Remembered it after all?
                <a href="login.php">Back to login</a>
<?php if ($step === 2 || $step === 3): ?>
                · <a href="forgot-password.php?restart=1">Use a different email</a>
<?php endif; ?>
              </p>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
