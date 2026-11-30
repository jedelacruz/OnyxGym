<?php
// ============================================
// ONYX GYM — Checkout: 1 Shipping → 2 Billing → 3 Payment
// Progress is kept in $_SESSION['checkout'] between steps.
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
require_complete_profile($user);
$uid = (int) $user['id'];

$items = cart_items($uid, true);
if (!$items) redirect('member-cart.php');

[$first, $last] = split_name($user['full_name']);
$saved = row('SELECT * FROM billing_addresses WHERE user_id = ?', [$uid]);
$co = $_SESSION['checkout'] ?? [
    'step' => 1,
    'shipping' => [
        'first' => $first, 'last' => $last, 'email' => $user['email'], 'phone' => $user['phone'] ?? '',
        'address' => $user['address'] ?? '', 'city' => $user['city'] ?? '', 'province' => $user['province'] ?? '', 'zip' => $user['zip_code'] ?? '',
    ],
    'billing' => $saved ? [
        'first' => $saved['first_name'], 'last' => $saved['last_name'], 'email' => $saved['email'], 'phone' => $saved['phone'],
        'address' => $saved['address'], 'city' => $saved['city'], 'province' => $saved['province'], 'zip' => $saved['zip_code'],
    ] : array_fill_keys(['first', 'last', 'email', 'phone', 'address', 'city', 'province', 'zip'], ''),
    'billing_same' => !$saved,
    'voucher' => null,
];

$subtotal = cart_subtotal($items);
$error = '';
$voucherMsg = null;
$pay = ['pay_method' => 'CREDIT_CARD'];

$readAddress = function (string $prefix): array {
    $a = [];
    foreach (['first', 'last', 'email', 'phone', 'address', 'city', 'province', 'zip'] as $k) $a[$k] = post("{$prefix}_$k");
    return $a;
};
$addressComplete = fn(array $a) => $a['first'] && $a['last'] && $a['phone'] && $a['address'] && $a['city'] && $a['province'] && $a['zip'];
$toInfo = fn(array $a) => [
    'full_name' => join_name($a['first'], $a['last']), 'email' => $a['email'] ?: null, 'phone' => $a['phone'],
    'address' => $a['address'], 'city' => $a['city'], 'province' => $a['province'], 'zip_code' => $a['zip'],
];

if (is_post()) {
    verify_csrf();
    $action = post('action');

    if ($action === 'shipping') {
        $co['shipping'] = $readAddress('ship');
        if (!$co['shipping']['email']) $error = 'Email is required for shipping.';
        elseif (!$addressComplete($co['shipping'])) $error = 'Please complete all shipping fields.';
        else $co['step'] = 2;
    } elseif ($action === 'billing') {
        $co['billing_same'] = post('billing_same') === '1';
        if (!$co['billing_same']) {
            $co['billing'] = $readAddress('bill');
            if (!$addressComplete($co['billing'])) $error = 'Please complete all billing fields.';
        }
        if (!$error) {
            // Remember a different billing address for next time
            q('DELETE FROM billing_addresses WHERE user_id = ?', [$uid]);
            if (!$co['billing_same']) {
                $b = $co['billing'];
                insert('billing_addresses', [
                    'user_id' => $uid, 'first_name' => $b['first'], 'last_name' => $b['last'], 'email' => $b['email'], 'phone' => $b['phone'],
                    'address' => $b['address'], 'city' => $b['city'], 'province' => $b['province'], 'zip_code' => $b['zip'],
                ]);
            }
            $co['step'] = 3;
        }
    } elseif ($action === 'back') {
        $co['step'] = max(1, min(3, (int) post('to')));
    } elseif ($action === 'voucher_apply') {
        $code = post('voucher_code');
        if ($code === '') {
            $voucherMsg = ['error', 'Please enter a voucher code.'];
        } else {
            try {
                $res = validate_voucher($code, $subtotal);
                $co['voucher'] = $res['voucher']['code'];
                $voucherMsg = ['success', '"' . $res['voucher']['code'] . '" applied — you saved ' . money($res['discount']) . '.'];
            } catch (RuntimeException $ex) {
                $co['voucher'] = null;
                $voucherMsg = ['error', $ex->getMessage()];
            }
        }
    } elseif ($action === 'voucher_remove') {
        $co['voucher'] = null;
    } elseif ($action === 'place_order' && $co['step'] === 3) {
        $pay = $_POST;
        $method = post('pay_method');
        $details = '';
        $payStatus = 'PAID';
        if ($method === 'CREDIT_CARD') {
            $card = preg_replace('/\D/', '', post('card_number'));
            if (!post('card_name') || strlen($card) < 13 || !post('card_expiry') || !post('card_cvv')) $error = 'Please complete all credit card fields.';
            $details = 'Card ending in ' . substr($card, -4) . ' (' . post('card_name') . ', exp ' . post('card_expiry') . ')';
        } elseif ($method === 'GCASH') {
            $num = preg_replace('/\D/', '', post('gcash_number'));
            if (!post('gcash_name') || strlen($num) < 10) $error = 'Please enter a valid GCash account name and mobile number.';
            $details = 'GCash ' . post('gcash_name') . ' — ' . substr($num, 0, 4) . '•••' . substr($num, -4);
        } elseif ($method === 'BANK_TRANSFER') {
            if (!post('bank_name') || !post('account_name')) $error = 'Please enter bank name and account name.';
            $details = post('bank_name') . ' — ' . post('account_name');
            $payStatus = 'PENDING';
        } elseif ($method === 'COD') {
            $details = 'Pay cash on delivery';
            $payStatus = 'PENDING';
        } else {
            $error = 'Please choose a payment method.';
        }

        if (!$error) {
            try {
                $orderId = create_order($uid, array_map(fn($i) => ['product_id' => $i['product_id'], 'quantity' => $i['quantity']], $items), [
                    'voucher_code' => $co['voucher'],
                    'shipping' => $toInfo($co['shipping']),
                    'billing' => $co['billing_same'] ? null : $toInfo($co['billing']),
                    'payment' => ['method' => $method, 'status' => $payStatus, 'details' => $details],
                ]);
                q('DELETE FROM cart_items WHERE user_id = ? AND selected = 1', [$uid]);
                $total = (float) val('SELECT total_amount FROM orders WHERE id = ?', [$orderId]);
                add_loyalty_points($uid, (int) floor($total / 100));
                unset($_SESSION['checkout']);
                redirect('order-confirmed.php?id=' . $orderId);
            } catch (RuntimeException $ex) {
                $error = 'Checkout failed. ' . $ex->getMessage();
            }
        }
    }
    $_SESSION['checkout'] = $co;
    if (!$error && !$voucherMsg && $action !== 'place_order') redirect('checkout.php');
}

// Totals (voucher re-checked every time in case it expired / ran out)
$voucherDiscount = 0;
if ($co['voucher']) {
    try {
        $voucherDiscount = validate_voucher($co['voucher'], $subtotal)['discount'];
    } catch (RuntimeException $ex) {
        $voucherMsg = $voucherMsg ?? ['error', $ex->getMessage()];
        $co['voucher'] = null;
        $_SESSION['checkout'] = $co;
    }
}
$totals = calc_totals($subtotal, $user['discount_type'] ?: 'NONE', $voucherDiscount);
$step = $co['step'];
$payMethod = $pay['pay_method'] ?? 'CREDIT_CARD';

$addrFields = function (string $prefix, array $a, bool $required) {
    $req = ($prefix === 'bill' ? ' data-required' : '') . ($required ? ' required' : '');
    $f = fn($k, $label, $type = 'text') => '<div class="member-field"><label for="' . "$prefix-$k" . '">' . $label . '</label><input type="' . $type . '" id="' . "$prefix-$k" . '" name="' . "{$prefix}_$k" . '" value="' . e($a[$k] ?? '') . '"' . ($k === 'email' && $prefix === 'bill' ? '' : $req) . ' /></div>';
    return '<div class="member-field-row">' . $f('first', 'First Name') . $f('last', 'Last Name') . '</div>'
        . '<div class="member-field-row">' . $f('email', 'Email', 'email') . $f('phone', 'Phone Number', 'tel') . '</div>'
        . $f('address', 'Address')
        . '<div class="member-field-row">' . $f('city', 'City') . $f('province', 'State / Province') . '</div>'
        . $f('zip', 'Zip Code');
};

$pageTitle = 'Checkout — TITAN / ONYX';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="member-wrap">
          <a href="member-cart.php" class="member-back-link">← Back to Cart</a>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin-bottom:1rem">CHECKOUT</h1>

          <div class="checkout-steps">
<?php foreach ([1 => 'Shipping', 2 => 'Billing', 3 => 'Payment'] as $n => $label): ?>
            <div class="checkout-step<?= $n === $step ? ' is-active' : '' ?><?= $n < $step ? ' is-done' : '' ?>" id="step-label-<?= $n ?>"><?= $n ?> — <?= $label ?></div>
<?php endforeach; ?>
          </div>

          <div id="checkout-msg" class="member-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>

          <div class="shop-page-layout">
            <div>
<?php if ($step === 1): ?>
              <div class="checkout-panel is-active" id="panel-shipping">
                <form class="member-form" id="shipping-form" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="shipping" />
                  <?= $addrFields('ship', $co['shipping'], true) ?>
                  <div class="member-form-actions">
                    <button type="submit" class="member-btn">Continue to Billing</button>
                  </div>
                </form>
              </div>

<?php elseif ($step === 2): ?>
              <div class="checkout-panel is-active" id="panel-billing">
                <form class="member-form" id="billing-form" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="billing" />
                  <input type="hidden" name="billing_same" value="0" />
                  <label class="checkout-same-as">
                    <input type="checkbox" id="billing-same" name="billing_same" value="1"<?= $co['billing_same'] ? ' checked' : '' ?> />
                    <span>Billing address is the same as shipping address</span>
                  </label>
                  <div id="billing-fields" style="<?= $co['billing_same'] ? 'display:none;' : '' ?>margin-top:1.25rem">
                    <?= $addrFields('bill', $co['billing'], !$co['billing_same']) ?>
                  </div>
                  <div class="member-form-actions">
                    <button type="submit" class="member-btn member-btn--ghost" form="back-form-1">Back</button>
                    <button type="submit" class="member-btn">Continue to Payment</button>
                  </div>
                </form>
                <form id="back-form-1" method="post" style="display:none"><?= csrf_field() ?><input type="hidden" name="action" value="back" /><input type="hidden" name="to" value="1" /></form>
              </div>

<?php else: ?>
              <div class="checkout-panel is-active" id="panel-payment">
                <form class="member-form" id="payment-form" method="post">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="place_order" />
                  <fieldset class="checkout-pay-methods">
                    <legend class="checkout-pay-legend">Payment Method</legend>
<?php foreach (PAYMENT_LABELS as $value => $label): ?>
                    <label class="checkout-pay-option">
                      <input type="radio" name="pay_method" value="<?= $value ?>"<?= $payMethod === $value ? ' checked' : '' ?> />
                      <span><?= $value === 'COD' ? 'Cash on Delivery (COD)' : e($label) ?></span>
                    </label>
<?php endforeach; ?>
                  </fieldset>

                  <div class="checkout-pay-details" data-pay-panel="CREDIT_CARD" id="pay-details-card">
                    <div class="member-field">
                      <label for="pay-card-name">Name on Card</label>
                      <input type="text" id="pay-card-name" name="card_name" value="<?= e($pay['card_name'] ?? '') ?>" />
                    </div>
                    <div class="member-field">
                      <label for="pay-card-number">Card Number</label>
                      <input type="text" id="pay-card-number" name="card_number" placeholder="0000 0000 0000 0000" maxlength="19" inputmode="numeric" value="<?= e($pay['card_number'] ?? '') ?>" />
                    </div>
                    <div class="member-field-row">
                      <div class="member-field">
                        <label for="pay-expiry">Expiry Date</label>
                        <input type="text" id="pay-expiry" name="card_expiry" placeholder="MM/YY" maxlength="5" value="<?= e($pay['card_expiry'] ?? '') ?>" />
                      </div>
                      <div class="member-field">
                        <label for="pay-cvv">CVV</label>
                        <input type="text" id="pay-cvv" name="card_cvv" placeholder="123" maxlength="4" inputmode="numeric" />
                      </div>
                    </div>
                  </div>
                  <div class="checkout-pay-details" data-pay-panel="GCASH" id="pay-details-gcash" style="display:none">
                    <div class="member-field">
                      <label for="pay-gcash-name">GCash Account Name</label>
                      <input type="text" id="pay-gcash-name" name="gcash_name" value="<?= e($pay['gcash_name'] ?? '') ?>" />
                    </div>
                    <div class="member-field">
                      <label for="pay-gcash-number">GCash Mobile Number</label>
                      <input type="tel" id="pay-gcash-number" name="gcash_number" placeholder="09XX XXX XXXX" value="<?= e($pay['gcash_number'] ?? '') ?>" />
                    </div>
                  </div>
                  <div class="checkout-pay-details" data-pay-panel="COD" id="pay-details-cod" style="display:none">
                    <p class="checkout-pay-note">Pay with cash when your order is delivered. Your shipping phone number will be used for coordination.</p>
                  </div>
                  <div class="checkout-pay-details" data-pay-panel="BANK_TRANSFER" id="pay-details-bank" style="display:none">
                    <div class="member-field">
                      <label for="pay-bank-name">Bank Name</label>
                      <input type="text" id="pay-bank-name" name="bank_name" placeholder="e.g. BDO, BPI, Metrobank" value="<?= e($pay['bank_name'] ?? '') ?>" />
                    </div>
                    <div class="member-field">
                      <label for="pay-account-name">Account Name</label>
                      <input type="text" id="pay-account-name" name="account_name" value="<?= e($pay['account_name'] ?? '') ?>" />
                    </div>
                    <p class="checkout-pay-note">Transfer instructions will be sent to your email after placing the order.</p>
                  </div>
                  <div class="member-form-actions">
                    <button type="submit" class="member-btn member-btn--ghost" form="back-form-2">Back</button>
                    <button type="submit" class="member-btn" id="btn-place-order">Place Order</button>
                  </div>
                </form>
                <form id="back-form-2" method="post" style="display:none"><?= csrf_field() ?><input type="hidden" name="action" value="back" /><input type="hidden" name="to" value="2" /></form>
              </div>
<?php endif; ?>
            </div>

            <aside class="shop-summary-panel">
              <div id="checkout-summary"><?= order_summary_html($items, $totals, $co['voucher']) ?></div>
              <!-- Voucher — sits inside the card, below the order summary -->
              <div style="border-top:1px solid var(--border);margin-top:1rem;padding-top:1rem">
                <p style="font-size:0.7rem;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;color:var(--text-muted);margin:0 0 0.4rem">Voucher Code</p>
                <form method="post" style="display:flex;gap:0.5rem;align-items:stretch;margin:0">
                  <?= csrf_field() ?>
<?php if ($co['voucher']): ?>
                  <input type="hidden" name="action" value="voucher_remove" />
                  <input type="text" value="<?= e($co['voucher']) ?>" readonly class="voucher-input" />
                  <button type="submit" class="voucher-btn">Remove</button>
<?php else: ?>
                  <input type="hidden" name="action" value="voucher_apply" />
                  <input type="text" id="voucher-code" name="voucher_code" placeholder="ENTER CODE" autocomplete="off" autocorrect="off" autocapitalize="characters" spellcheck="false" class="voucher-input" value="<?= e(post('voucher_code')) ?>" />
                  <button type="submit" id="btn-apply-voucher" class="voucher-btn">Apply</button>
<?php endif; ?>
                </form>
                <p id="voucher-msg" style="margin:0.45rem 0 0;font-size:0.72rem;min-height:1.1em;color:<?= ($voucherMsg[0] ?? '') === 'error' ? '#ff4444' : '#00ff88' ?>"><?= e($voucherMsg[1] ?? ($co['voucher'] && $voucherDiscount ? '"' . $co['voucher'] . '" applied — you saved ' . money($voucherDiscount) . '.' : '')) ?></p>
              </div>
            </aside>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
