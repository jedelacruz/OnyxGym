<?php
require __DIR__ . '/includes/functions.php';

if ($u = current_user()) redirect($u['role'] === 'ADMIN' ? 'admin.php' : 'dashboard.php');

$error = '';
$f = ['name' => '', 'email' => '', 'sq1' => '', 'sq2' => '', 'sq3' => '', 'sa1' => '', 'sa2' => '', 'sa3' => ''];

if (is_post()) {
    verify_csrf();
    foreach ($f as $k => $_) $f[$k] = post($k);
    $password = (string) ($_POST['password'] ?? '');
    $password2 = (string) ($_POST['password_confirm'] ?? '');

    if ($f['name'] === '' || $f['email'] === '' || $password === '' || $password2 === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif ($password !== $password2) {
        $error = 'Passwords do not match.';
    } elseif ($pwProblem = password_problem($password)) {
        $error = $pwProblem;
    } elseif (!$f['sq1'] || !$f['sq2'] || !$f['sq3'] || $f['sa1'] === '' || $f['sa2'] === '' || $f['sa3'] === '') {
        $error = 'Please select and answer all 3 security questions.';
    } elseif ($f['sq1'] === $f['sq2'] || $f['sq1'] === $f['sq3'] || $f['sq2'] === $f['sq3']) {
        $error = 'Please choose 3 different security questions.';
    } elseif (array_diff([$f['sq1'], $f['sq2'], $f['sq3']], SECURITY_QUESTIONS)) {
        $error = 'Please pick questions from the list.';
    } elseif (email_taken($f['email'])) {
        $error = 'An account with that email already exists.';
    } else {
        $id = insert('users', [
            'full_name' => $f['name'],
            'email' => $f['email'],
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'phone' => '',
            'role' => 'CUSTOMER',
            'discount_type' => 'NONE',
            'security_question_1' => $f['sq1'], 'security_answer_1' => hash_answer($f['sa1']),
            'security_question_2' => $f['sq2'], 'security_answer_2' => hash_answer($f['sa2']),
            'security_question_3' => $f['sq3'], 'security_answer_3' => hash_answer($f['sa3']),
            'created_at' => now(),
        ]);
        mail_user($id, 'Welcome to ONYX GYM', 'Welcome, ' . first_name($f['name']) . '!',
            '<p>Your account is ready. Next steps:</p><ol><li>Complete your profile</li><li>Pick a membership plan (or buy a day pass)</li><li>Book your first class</li></ol>',
            'Go to my dashboard', 'dashboard.php');
        login_user(['id' => $id]);
        flash('success', 'Account created! Set up your profile below.');
        redirect('complete-profile.php');
    }
}

$questionSelect = function (string $name, string $id) use ($f): string {
    $html = '<select id="' . $id . '" name="' . $name . '" required><option value="">Select a question</option>';
    foreach (SECURITY_QUESTIONS as $q) {
        $html .= '<option value="' . e($q) . '"' . ($f[$name] === $q ? ' selected' : '') . '>' . e($q) . '</option>';
    }
    return $html . '</select>';
};

$pageTitle = 'Register — ONYX GYM';
$bodyClass = 'page-auth';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="auth-section section-padding">
          <div class="auth-layout">
            <header class="auth-header">
              <span class="page-kicker">Onboarding</span>
              <h1 class="auth-title page-title">REGISTER</h1>
              <p class="auth-lead">Create your account to buy a membership, book classes and shop.</p>
            </header>
            <div class="auth-card">
              <form class="auth-form" action="register.php" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="form-field">
                  <label for="reg-name">Full name</label>
                  <input id="reg-name" name="name" type="text" autocomplete="name" required value="<?= e($f['name']) ?>" />
                </div>
                <div class="form-field">
                  <label for="reg-email">Email</label>
                  <input id="reg-email" name="email" type="email" autocomplete="email" required value="<?= e($f['email']) ?>" />
                </div>
                <div class="form-row-split">
                  <div class="form-field">
                    <label for="reg-password">Password</label>
                    <div class="auth-password-wrap">
                      <input id="reg-password" name="password" type="password" autocomplete="new-password" required />
                      <?= auth_eye('reg-password') ?>
                    </div>
                    <small class="field-hint"><?= e(password_hint()) ?></small>
                  </div>
                  <div class="form-field">
                    <label for="reg-password2">Confirm Password</label>
                    <div class="auth-password-wrap">
                      <input id="reg-password2" name="password_confirm" type="password" autocomplete="new-password" required />
                      <?= auth_eye('reg-password2', 'Show confirm password') ?>
                    </div>
                  </div>
                </div>

                <p class="page-kicker" style="margin-top:0.5rem">Security Questions</p>
                <p class="text-muted" style="font-size:0.8rem;margin:-0.25rem 0 0.5rem">
                  Pick 3 different questions. We'll use these to verify it's you if you ever forget your password.
                </p>
<?php for ($i = 1; $i <= 3; $i++): ?>
                <div class="form-field">
                  <label for="reg-sq<?= $i ?>">Security Question <?= $i ?></label>
                  <?= $questionSelect("sq$i", "reg-sq$i") ?>
                </div>
                <div class="form-field">
                  <label for="reg-sa<?= $i ?>">Answer <?= $i ?></label>
                  <input id="reg-sa<?= $i ?>" name="sa<?= $i ?>" type="text" autocomplete="off" required value="<?= e($f["sa$i"]) ?>" />
                </div>
<?php endfor; ?>
                <button type="submit" class="cta-neon cta-neon--submit">Create account</button>
<?php if ($error): ?>
                <p class="form-msg" style="margin-top:8px;font-size:0.875rem;color:#ff4444"><?= e($error) ?></p>
<?php endif; ?>
              </form>
              <p class="auth-footnote text-muted">
                Already onboard?
                <a href="login.php">Log in</a>
              </p>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
