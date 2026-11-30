<?php
// ============================================
// ONYX GYM — Membership activation: 1 Details → 2 Review → ONYX Pay → receipt
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
require_complete_profile($user);
$uid = (int) $user['id'];

$planId = $_SESSION['activate_plan'] ?? null;
if (!isset(MEMBERSHIP_PLANS[$planId])) redirect('membership.php');
$plan = MEMBERSHIP_PLANS[$planId];
$m = get_membership($uid);
if ((int) $m['is_suspended']) { flash('error', 'Your membership is suspended. Please visit the front desk.'); redirect('membership.php'); }
if (membership_is_active($m)) { flash('error', 'You already have an active plan. Use Renew or Upgrade instead.'); redirect('membership.php'); }

[$first, $last] = split_name($user['full_name']);
$act = $_SESSION['activate'] ?? [
    'step' => 1,
    'details' => ['first' => $first, 'last' => $last, 'phone' => $user['phone'] ?? '',
        'gender' => $user['gender'] ?? '', 'dob' => $user['date_of_birth'] ?? ''],
];
$error = '';

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($action === 'details') {
        $d = ['first' => post('first'), 'last' => post('last'), 'phone' => post('phone'), 'gender' => post('gender'), 'dob' => post('dob')];
        $act['details'] = $d;
        if (in_array('', $d, true)) $error = 'Please fill in all fields.';
        elseif (!preg_match('/^[0-9+\-\s()]{7,20}$/', $d['phone'])) $error = 'Please enter a valid contact number.';
        elseif (strtotime($d['dob']) === false || $d['dob'] > date('Y-m-d', strtotime('-13 years'))) $error = 'Members must be at least 13 years old.';
        else $act['step'] = 2;
    } elseif ($action === 'back') {
        $act['step'] = 1;
    } elseif ($action === 'pay' && $act['step'] === 2) {
        $purpose = $m['plan'] === $planId ? 'RENEW' : 'ACTIVATE';
        $_SESSION['activate'] = $act;
        $token = create_intent($uid, $purpose, $plan['name'] . ' membership · 30 days', plan_price($planId),
            ['plan' => $planId, 'details' => $act['details'], 'back' => 'membership-activate.php']);
        go_pay($token);
    }
    $_SESSION['activate'] = $act;
    if (!$error) redirect('membership-activate.php');
}

$step = $act['step'];
$d = $act['details'];

$pageTitle = 'Join — ' . $plan['name'] . ' — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="membership.php" class="member-back-link">← Back to Membership</a>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2.25rem);margin-bottom:1.5rem">JOIN ONYX GYM</h1>

          <div class="activate-steps">
            <div class="activate-step<?= $step === 1 ? ' is-active' : ' is-done' ?>">1 — Your details</div>
            <div class="activate-step<?= $step === 2 ? ' is-active' : '' ?>">2 — Review &amp; pay</div>
          </div>

          <div class="activate-layout">
            <div class="activate-main">
              <?= $error ? '<div class="member-msg error" role="alert">' . e($error) . '</div>' : flash_box('member-msg') ?>

<?php if ($step === 1): ?>
              <form class="member-form" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="details" />
                <div class="member-field-row">
                  <div class="member-field">
                    <label for="act-first">First name</label>
                    <input type="text" id="act-first" name="first" required value="<?= e($d['first']) ?>" />
                  </div>
                  <div class="member-field">
                    <label for="act-last">Last name</label>
                    <input type="text" id="act-last" name="last" required value="<?= e($d['last']) ?>" />
                  </div>
                </div>
                <div class="member-field">
                  <label for="act-email">Email</label>
                  <input type="email" id="act-email" value="<?= e($user['email']) ?>" readonly />
                  <small class="field-hint">Change your email in Profile → Edit.</small>
                </div>
                <div class="member-field">
                  <label for="act-phone">Contact number</label>
                  <input type="tel" id="act-phone" name="phone" required placeholder="09XX XXX XXXX" value="<?= e($d['phone']) ?>" />
                </div>
                <div class="member-field-row">
                  <div class="member-field">
                    <label for="act-gender">Gender</label>
                    <select id="act-gender" name="gender" required><?= select_options(GENDERS, $d['gender']) ?></select>
                  </div>
                  <div class="member-field">
                    <label for="act-dob">Date of birth</label>
                    <input type="date" id="act-dob" name="dob" required value="<?= e($d['dob']) ?>" max="<?= date('Y-m-d', strtotime('-13 years')) ?>" />
                  </div>
                </div>
                <div class="member-form-actions">
                  <a href="membership.php" class="member-btn member-btn--ghost">Cancel</a>
                  <button type="submit" class="member-btn">Continue</button>
                </div>
              </form>
<?php else: ?>
              <div class="activate-review">
                <dl class="review-list">
                  <div><dt>Member</dt><dd><?= e(join_name($d['first'], $d['last'])) ?> · <?= e($user['email']) ?></dd></div>
                  <div><dt>Plan</dt><dd><?= e($plan['name']) ?> · <?= plan_price_label($planId) ?></dd></div>
                  <div><dt>Starts</dt><dd>Today, <?= fmt_long(now()) ?></dd></div>
                  <div><dt>Valid until</dt><dd><?= fmt_long(date('Y-m-d', strtotime('+' . MEMBERSHIP_DAYS . ' days'))) ?></dd></div>
                  <div><dt>Due today</dt><dd class="review-total"><?= money(plan_price($planId)) ?></dd></div>
                </dl>
                <form method="post" class="member-form-actions">
                  <?= csrf_field() ?>
                  <button type="submit" class="member-btn member-btn--ghost" name="action" value="back" formnovalidate>Back</button>
                  <button type="submit" class="member-btn" name="action" value="pay" data-once>Pay <?= money(plan_price($planId)) ?></button>
                </form>
                <p class="text-muted" style="font-size:0.8rem">You'll confirm with card or GCash on the secure ONYX Pay page.</p>
              </div>
<?php endif; ?>
            </div>

            <aside class="activate-summary">
              <p class="activate-summary-title">Selected plan</p>
              <p class="activate-summary-plan"><?= e($plan['name']) ?></p>
              <p class="activate-summary-price"><?= plan_price_label($plan['id']) ?></p>
              <ul class="activate-summary-features">
<?php foreach ($plan['features'] as $feat): ?>
                <li><?= e($feat) ?></li>
<?php endforeach; ?>
              </ul>
              <p style="font-size:0.75rem;color:var(--text-muted);margin:0">30 days per payment. Renew any time; no auto-charge.</p>
            </aside>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
