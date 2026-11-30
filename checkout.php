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
    'use_points' => false,
];
$co['use_points'] = $co['use_points'] ?? false;
$pointsBalance = (int) get_membership($uid)['loyalty_points'];

$subtotal = cart_subtotal($items);
$error = '';
$voucherMsg = null;
$payMethod = post('pay_method', 'CREDIT_CARD');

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
    } elseif ($action === 'points') {
        $co['use_points'] = post('use_points') === '1' && $pointsBalance > 0;
    } elseif ($action === 'place_order' && $co['step'] === 3) {
        $orderItems = array_map(fn($i) => ['product_id' => (int) $i['product_id'], 'quantity' => (int) $i['quantity']], $items);
        $orderOpts = [
            'voucher_code' => $co['voucher'],
            'points' => $co['use_points'] ? $pointsBalance : 0,
            'shipping' => $toInfo($co['shipping']),
            'billing' => $co['billing_same'] ? null : $toInfo($co['billing']),
        ];
        if (!in_array($payMethod, ['CREDIT_CARD', 'GCASH', 'COD'], true)) {
            $error = 'Please choose a payment method.';
        } elseif ($payMethod === 'COD') {
            try {
                $orderId = create_order($uid, $orderItems, $orderOpts + ['payment' => ['method' => 'COD', 'details' => 'Pay cash on delivery']]);
                after_order_placed($uid, $orderId, $orderItems);
                unset($_SESSION['checkout']);
                redirect('order-confirmed.php?id=' . $orderId);
            } catch (RuntimeException $ex) {
                $error = 'Checkout failed. ' . $ex->getMessage();
            }
        } else {
            // Card / GCash → ONYX Pay gateway. The order is only created after the payment succeeds.
            $vd = 0;
            try { $vd = $co['voucher'] ? validate_voucher($co['voucher'], $subtotal)['discount'] : 0; } catch (RuntimeException $ex) { $co['voucher'] = null; }
            $t = calc_totals($subtotal, $user['discount_type'] ?: 'NONE', $vd, $orderOpts['points']);
            $count = array_sum(array_column($orderItems, 'quantity'));
            $token = create_intent($uid, 'ORDER', 'Shop order · ' . $count . ' item' . ($count === 1 ? '' : 's'), $t['total_amount'],
                $orderOpts + ['items' => $orderItems, 'back' => 'checkout.php']);
            $_SESSION['checkout'] = $co;
            go_pay($token);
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
$totals = calc_totals($subtotal, $user['discount_type'] ?: 'NONE', $voucherDiscount, $co['use_points'] ? $pointsBalance : 0);
$step = $co['step'];
$redeemable = loyalty_redeemable($pointsBalance, $subtotal);

$addrFields = function (string $prefix, array $a, bool $required) {
    $req = ($prefix === 'bill' ? ' data-required' : '') . ($required ? ' required' : '');
    $f = fn($k, $label, $type = 'text') => '<div class="member-field"><label for="' . "$prefix-$k" . '">' . $label . '</label><input type="' . $type . '" id="' . "$prefix-$k" . '" name="' . "{$prefix}_$k" . '" value="' . e($a[$k] ?? '') . '"' . ($k === 'email' && $prefix === 'bill' ? '' : $req) . ' /></div>';
    return '<div class="member-field-row">' . $f('first', 'First Name') . $f('last', 'Last Name') . '</div>'
        . '<div class="member-field-row">' . $f('email', 'Email', 'email') . $f('phone', 'Phone Number', 'tel') . '</div>'
        . $f('address', 'Address')
        . '<div class="member-field-row">' . $f('city', 'City') . $f('province', 'State / Province') . '</div>'
        . $f('zip', 'Zip Code');
};

$pageTitle = 'Checkout — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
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
<?php foreach (['CREDIT_CARD' => 'Credit / Debit Card', 'GCASH' => 'GCash', 'COD' => 'Cash on Delivery (COD)'] as $value => $label): ?>
                    <label class="checkout-pay-option">
                      <input type="radio" name="pay_method" value="<?= $value ?>"<?= $payMethod === $value ? ' checked' : '' ?> />
                      <span><?= e($label) ?></span>
                    </label>
<?php endforeach; ?>
                  </fieldset>
                  <div class="checkout-pay-details" data-pay-panel="CREDIT_CARD">
                    <p class="checkout-pay-note">You'll enter your card on the secure ONYX Pay page next. We never store your card number.</p>
                  </div>
                  <div class="checkout-pay-details" data-pay-panel="GCASH" style="display:none">
                    <p class="checkout-pay-note">You'll confirm with your GCash number and authentication code on the next page.</p>
                  </div>
                  <div class="checkout-pay-details" data-pay-panel="COD" style="display:none">
                    <p class="checkout-pay-note">Pay with cash when your order is delivered. Your shipping phone number will be used for coordination.</p>
                  </div>
                  <div class="member-form-actions">
                    <button type="submit" class="member-btn member-btn--ghost" form="back-form-2">Back</button>
                    <button type="submit" class="member-btn" id="btn-place-order" data-once>Place Order · <?= money($totals['total_amount']) ?></button>
                  </div>
                </form>
                <form id="back-form-2" method="post" style="display:none"><?= csrf_field() ?><input type="hidden" name="action" value="back" /><input type="hidden" name="to" value="2" /></form>
              </div>
<?php endif; ?>
            </div>

            <aside class="shop-summary-panel">
              <div id="checkout-summary"><?= order_summary_html($items, $totals, $co['voucher']) ?></div>
<?php if ($pointsBalance > 0): ?>
              <form method="post" class="points-box">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="points" />
                <input type="hidden" name="use_points" value="0" />
                <label class="checkout-same-as">
                  <input type="checkbox" name="use_points" value="1" data-autosubmit<?= $co['use_points'] ? ' checked' : '' ?> />
                  <span>Use loyalty points — you have <strong><?= number_format($pointsBalance) ?></strong> pts (save up to <?= money($redeemable) ?>)</span>
                </label>
                <noscript><button type="submit" class="voucher-btn">Update</button></noscript>
              </form>
<?php endif; ?>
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
