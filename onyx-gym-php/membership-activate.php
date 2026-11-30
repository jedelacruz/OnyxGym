<?php
// ============================================
// ONYX GYM — Membership activation: 1 Details → 2 Payment → success
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
require_complete_profile($user);

$planId = $_SESSION['activate_plan'] ?? 'STANDARD';
$plan = MEMBERSHIP_PLANS[$planId] ?? MEMBERSHIP_PLANS['STANDARD'];
[$first, $last] = split_name($user['full_name']);
$act = $_SESSION['activate'] ?? [
    'step' => 1,
    'details' => ['first' => $first, 'last' => $last, 'email' => $user['email'], 'phone' => $user['phone'] ?? '',
        'gender' => $user['gender'] ?? '', 'dob' => $user['date_of_birth'] ?? ''],
];
$error = '';
$done = get('done') === '1';

if (is_post()) {
    verify_csrf();
    $action = post('action');
    if ($action === 'details') {
        $d = ['first' => post('first'), 'last' => post('last'), 'email' => post('email'), 'phone' => post('phone'), 'gender' => post('gender'), 'dob' => post('dob')];
        $act['details'] = $d;
        if (in_array('', $d, true)) $error = 'Please fill in all fields.';
        elseif (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email address.';
        elseif (email_taken($d['email'], (int) $user['id'])) $error = 'That email is already used by another account.';
        else $act['step'] = 2;
    } elseif ($action === 'back') {
        $act['step'] = 1;
    } elseif ($action === 'pay' && $act['step'] === 2) {
        $card = preg_replace('/\s/', '', post('card_number'));
        if (strlen($card) < 13 || !ctype_digit($card)) {
            $error = 'Please enter a valid card number.';
        } elseif (!post('card_name') || !post('card_expiry') || !post('card_cvv')) {
            $error = 'Please complete all card fields.';
        } else {
            $d = $act['details'];
            update('users', [
                'full_name' => join_name($d['first'], $d['last']), 'email' => $d['email'], 'phone' => $d['phone'],
                'gender' => $d['gender'], 'date_of_birth' => $d['dob'] ?: null,
            ], 'id = ?', [$user['id']]);
            activate_membership((int) $user['id'], $planId);
            unset($_SESSION['activate'], $_SESSION['activate_plan']);
            redirect('membership-activate.php?done=1');
        }
    }
    $_SESSION['activate'] = $act;
    if (!$error) redirect('membership-activate.php');
}

if ($done) {
    $plan = MEMBERSHIP_PLANS[get_membership((int) $user['id'])['plan'] ?? 'STANDARD'] ?? $plan;
}
$step = $act['step'];
$d = $act['details'];

ob_start();
?>
    <!-- Success Modal -->
    <div class="member-modal-overlay<?= $done ? ' is-open' : '' ?>" id="success-modal">
      <div class="member-modal member-modal-wrap">
        <h2 class="member-modal-plan" style="font-size:1.5rem">Welcome to the Circle!</h2>
        <p style="color:var(--text-muted);font-size:0.85rem;margin:0 0 1.5rem">Your membership is now active. See you at the facility.</p>
        <a href="dashboard.php" class="member-btn" id="btn-success-proceed" style="width:100%">Proceed</a>
      </div>
    </div>
<?php
$afterSite = ob_get_clean();

$pageTitle = 'Activate Membership — TITAN / ONYX';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="member-wrap">
          <a href="membership.php" class="member-back-link">← Back to Membership</a>
          <p class="member-breadcrumb">Membership / <span>Activate</span></p>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2.25rem);margin-bottom:1.5rem">ACTIVATE MEMBERSHIP</h1>

          <div class="activate-steps">
            <div class="activate-step<?= $step === 1 ? ' is-active' : ' is-done' ?>" id="step-indicator-1">1 — Details</div>
            <div class="activate-step<?= $step === 2 ? ' is-active' : '' ?>" id="step-indicator-2">2 — Payment</div>
          </div>

          <div class="activate-layout">
            <div class="activate-main">
              <div id="activate-msg" class="member-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>

<?php if ($step === 1): ?>
              <div class="activate-panel is-active" id="panel-details">
                <form class="member-form" id="details-form" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="details" />
                  <div class="member-field-row">
                    <div class="member-field">
                      <label for="act-first">First Name</label>
                      <input type="text" id="act-first" name="first" required value="<?= e($d['first']) ?>" />
                    </div>
                    <div class="member-field">
                      <label for="act-last">Last Name</label>
                      <input type="text" id="act-last" name="last" required value="<?= e($d['last']) ?>" />
                    </div>
                  </div>
                  <div class="member-field">
                    <label for="act-email">Email Address</label>
                    <input type="email" id="act-email" name="email" required value="<?= e($d['email']) ?>" />
                  </div>
                  <div class="member-field">
                    <label for="act-phone">Contact Number</label>
                    <input type="tel" id="act-phone" name="phone" required placeholder="+63 9XX XXX XXXX" value="<?= e($d['phone']) ?>" />
                  </div>
                  <div class="member-field-row">
                    <div class="member-field">
                      <label for="act-gender">Gender</label>
                      <select id="act-gender" name="gender" required><?= select_options(GENDERS, $d['gender']) ?></select>
                    </div>
                    <div class="member-field">
                      <label for="act-dob">Date of Birth</label>
                      <input type="date" id="act-dob" name="dob" required value="<?= e($d['dob']) ?>" />
                    </div>
                  </div>
                  <div class="member-form-actions">
                    <a href="membership.php" class="member-btn member-btn--ghost">Cancel</a>
                    <button type="submit" class="member-btn">Confirm and Proceed</button>
                  </div>
                </form>
              </div>
<?php else: ?>
              <div class="activate-panel is-active" id="panel-payment">
                <form class="member-form" id="payment-form" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="pay" />
                  <div class="member-field">
                    <label for="act-card-name">Name on Card</label>
                    <input type="text" id="act-card-name" name="card_name" required placeholder="As shown on card" value="<?= e(post('card_name')) ?>" />
                  </div>
                  <div class="member-field">
                    <label for="act-card-number">Card Number</label>
                    <input type="text" id="act-card-number" name="card_number" required placeholder="0000 0000 0000 0000" maxlength="19" inputmode="numeric" value="<?= e(post('card_number')) ?>" />
                  </div>
                  <div class="member-field-row">
                    <div class="member-field">
                      <label for="act-expiry">Expiry Date</label>
                      <input type="text" id="act-expiry" name="card_expiry" required placeholder="MM/YY" maxlength="5" value="<?= e(post('card_expiry')) ?>" />
                    </div>
                    <div class="member-field">
                      <label for="act-cvv">CVV</label>
                      <input type="text" id="act-cvv" name="card_cvv" required placeholder="123" maxlength="4" inputmode="numeric" />
                    </div>
                  </div>
                  <div class="member-form-actions">
                    <button type="submit" class="member-btn member-btn--ghost" form="back-form" formnovalidate>Back</button>
                    <button type="submit" class="member-btn">Pay Now</button>
                  </div>
                </form>
                <form id="back-form" method="post" style="display:none"><?= csrf_field() ?><input type="hidden" name="action" value="back" /></form>
              </div>
<?php endif; ?>
            </div>

            <aside class="activate-summary" id="activate-summary">
              <p class="activate-summary-title">Selected Plan</p>
              <p class="activate-summary-plan" id="summary-plan"><?= e($plan['name']) ?></p>
              <p class="activate-summary-price" id="summary-price"><?= plan_price_label($plan['id']) ?></p>
              <ul class="activate-summary-features" id="summary-features">
<?php foreach ($plan['features'] as $feat): ?>
                <li><?= e($feat) ?></li>
<?php endforeach; ?>
              </ul>
              <p style="font-size:0.75rem;color:var(--text-muted);margin:0">Billed monthly. Cancel anytime with 30-day notice.</p>
            </aside>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
