<?php
// ============================================
// ONYX GYM — ONYX Pay gateway page (simulated, TEST MODE)
//   pay.php?t=TOKEN   shows the amount + card / GCash form
//   POST action=pay   charges once (see includes/payments.php), then shows the result page
//   POST action=cancel cancels and goes back
// ============================================
require __DIR__ . '/includes/functions.php';
$user = current_user();
if (!$user) redirect('login.php');

$token = (string) ($_POST['t'] ?? get('t'));
$intent = load_intent($token, (int) $user['id']);
if (!$intent) {
    flash('error', 'That payment link is not valid.');
    redirect(home_for($user));
}
$back = safe_next($intent['meta']['back'] ?? '', home_for($user));
if ($intent['status'] === 'PAID') redirect($intent['result_link'] ?: $back);

$error = '';
$method = post('method', 'CREDIT_CARD');
if (is_post()) {
    verify_csrf();
    if (post('action') === 'cancel') {
        cancel_intent($token, (int) $user['id']);
        flash('error', 'Payment cancelled. You were not charged.');
        redirect($back);
    }
    if ($intent['status'] !== 'PENDING') {
        $error = 'This payment was cancelled. Please start again.';
    } else {
        $res = pay_intent($token, (int) $user['id'], $method, $_POST);
        if ($res['ok']) {
            unset($_SESSION['checkout'], $_SESSION['activate'], $_SESSION['activate_plan']);
            flash('success', 'Payment successful.');
            redirect($res['link'] ?: $back);
        }
        $error = $res['error'];
    }
}

$pageTitle = 'Secure Payment — ONYX GYM';
$bodyClass = 'page-auth';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="auth-section section-padding">
          <div class="auth-layout pay-layout">
            <div class="pay-testmode" role="note">
              <strong>TEST MODE</strong> — no real money moves. Use the test numbers below.
            </div>
            <div class="auth-card pay-card">
              <div class="pay-head">
                <div>
                  <p class="pay-merchant">ONYX Pay · Paying ONYX GYM</p>
                  <h1 class="pay-title"><?= e($intent['title']) ?></h1>
                </div>
                <p class="pay-amount"><?= money($intent['amount']) ?></p>
              </div>

<?php if ($intent['status'] !== 'PENDING'): ?>
              <p class="form-msg is-error" role="alert">This payment was cancelled or expired. You were not charged.</p>
              <a href="<?= e($back) ?>" class="cta-neon cta-neon--submit" style="display:block;text-align:center">Go back</a>
<?php else: ?>
              <form method="post" class="auth-form" id="pay-form" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="t" value="<?= e($token) ?>" />
                <input type="hidden" name="action" value="pay" />
                <fieldset class="pay-methods">
                  <legend class="visually-hidden">Payment method</legend>
<?php foreach (['CREDIT_CARD' => 'Card', 'GCASH' => 'GCash'] as $value => $label): ?>
                  <label class="pay-method">
                    <input type="radio" name="method" value="<?= $value ?>" data-pay-tab<?= $method === $value ? ' checked' : '' ?> />
                    <span><?= $label ?></span>
                  </label>
<?php endforeach; ?>
                </fieldset>

                <div data-pay-panel="CREDIT_CARD"<?= $method === 'CREDIT_CARD' ? '' : ' hidden' ?>>
                  <div class="form-field">
                    <label for="pay-card-name">Name on card</label>
                    <input id="pay-card-name" name="card_name" type="text" autocomplete="cc-name" value="<?= e(post('card_name', $user['full_name'])) ?>" />
                  </div>
                  <div class="form-field">
                    <label for="pay-card-number">Card number</label>
                    <input id="pay-card-number" name="card_number" type="text" inputmode="numeric" autocomplete="cc-number" maxlength="23" placeholder="4242 4242 4242 4242" value="<?= e(post('card_number')) ?>" data-format="card" />
                  </div>
                  <div class="form-row-split">
                    <div class="form-field">
                      <label for="pay-exp">Expiry (MM/YY)</label>
                      <input id="pay-exp" name="card_expiry" type="text" inputmode="numeric" autocomplete="cc-exp" maxlength="5" placeholder="12/30" value="<?= e(post('card_expiry')) ?>" data-format="expiry" />
                    </div>
                    <div class="form-field">
                      <label for="pay-cvv">CVV</label>
                      <input id="pay-cvv" name="card_cvv" type="password" inputmode="numeric" autocomplete="cc-csc" maxlength="4" placeholder="123" />
                    </div>
                  </div>
                </div>

                <div data-pay-panel="GCASH"<?= $method === 'GCASH' ? '' : ' hidden' ?>>
                  <div class="form-field">
                    <label for="pay-gcash">GCash number</label>
                    <input id="pay-gcash" name="gcash_number" type="tel" inputmode="numeric" maxlength="13" placeholder="09171234567" value="<?= e(post('gcash_number', $user['phone'] ?? '')) ?>" />
                  </div>
                  <div class="form-field">
                    <label for="pay-gcash-code">6-digit authentication code</label>
                    <input id="pay-gcash-code" name="gcash_code" type="text" inputmode="numeric" maxlength="6" placeholder="123456" autocomplete="one-time-code" />
                    <small class="field-hint">In test mode, any 6 digits work (000000 = wrong code).</small>
                  </div>
                </div>

<?php if ($error): ?>
                <p class="form-msg is-error" role="alert"><?= e($error) ?></p>
<?php endif; ?>
                <button type="submit" class="cta-neon cta-neon--submit" data-once>Pay <?= money($intent['amount']) ?></button>
              </form>
              <form method="post" style="margin-top:0.75rem;text-align:center">
                <?= csrf_field() ?>
                <input type="hidden" name="t" value="<?= e($token) ?>" />
                <input type="hidden" name="action" value="cancel" />
                <button type="submit" class="link-btn">Cancel and go back</button>
              </form>

              <details class="pay-testcards">
                <summary>Test numbers</summary>
                <ul>
                  <li><code>4242 4242 4242 4242</code> Visa — approved</li>
                  <li><code>5555 5555 5555 4444</code> Mastercard — approved</li>
                  <li><code>4000 0000 0000 0002</code> — declined by bank</li>
                  <li><code>4000 0000 0000 9995</code> — insufficient funds</li>
                  <li>Any future expiry (e.g. 12/30) and any 3-digit CVV</li>
                  <li>GCash: any <code>09XXXXXXXXX</code>, any 6-digit code · number ending <code>0002</code> = no balance</li>
                </ul>
              </details>
<?php endif; ?>
              <p class="pay-secure">🔒 Card numbers are never stored — only the brand and last 4 digits.</p>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
