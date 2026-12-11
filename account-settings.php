<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$msg = null;

if (is_post()) {
    verify_csrf();
    if (post('action') === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        if ($current === '' || $new === '' || $confirm === '') {
            $msg = ['error', 'Fill in all password fields.'];
        } elseif ($pwProblem = password_problem($new)) {
            $msg = ['error', $pwProblem];
        } elseif ($new !== $confirm) {
            $msg = ['error', 'New passwords do not match.'];
        } elseif (!password_verify($current, $user['password'])) {
            $msg = ['error', 'Current password is incorrect.'];
        } else {
            update('users', ['password' => password_hash($new, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
            flash('success', 'Password updated successfully.');
            redirect('account-settings.php');
        }
    } elseif (post('action') === 'preferences') {
        update('users', ['email_notifications' => post('email_notifications') ? 1 : 0], 'id = ?', [$user['id']]);
        flash('success', 'Preferences saved.');
        redirect('account-settings.php');
    }
}
$flashMsg = $msg ? ['type' => $msg[0], 'message' => $msg[1]] : take_flash();

$pageTitle = 'Account Settings — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="dashboard.php" class="member-back-link">← Back to Dashboard</a>
          <p class="member-breadcrumb">Member / <span>Settings</span></p>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin-bottom:1.5rem">ACCOUNT SETTINGS</h1>

          <?= flash_box('member-msg', $flashMsg) ?>

          <p class="member-subsection-title">Security Settings</p>
          <form class="member-form" id="password-form" method="post" style="margin-bottom:2.5rem">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="password" />
<?php foreach (['current-pw' => ['current_password', 'Current Password', 'current-password'], 'new-pw' => ['new_password', 'New Password', 'new-password'], 'confirm-pw' => ['confirm_password', 'Confirm New Password', 'new-password']] as $id => [$name, $label, $ac]): ?>
            <div class="member-field">
              <label for="<?= $id ?>"><?= $label ?></label>
              <div class="member-password-wrap">
                <input type="password" id="<?= $id ?>" name="<?= $name ?>" autocomplete="<?= $ac ?>"<?= $id !== 'current-pw' ? ' minlength="6"' : '' ?> />
                <?= eye_button($id) ?>
              </div>
            </div>
<?php endforeach; ?>
            <div class="member-form-actions" style="justify-content:flex-start">
              <button type="submit" class="member-btn">Update Password</button>
            </div>
          </form>

          <hr class="member-form-divider" />

          <p class="member-subsection-title">Account Preferences</p>
          <form method="post" style="margin:0">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="preferences" />
            <input type="hidden" name="email_notifications" value="0" />
            <div class="member-toggle-row">
              <span id="email-notifications-label">Email Notifications</span>
              <label class="member-toggle">
                <input type="checkbox" id="email-notifications" name="email_notifications" value="1" aria-labelledby="email-notifications-label" data-autosubmit<?= (int) $user['email_notifications'] ? ' checked' : '' ?> />
                <span class="member-toggle-track" aria-hidden="true"></span>
              </label>
            </div>
            <noscript><button type="submit" class="member-btn member-btn--sm">Save</button></noscript>
          </form>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
