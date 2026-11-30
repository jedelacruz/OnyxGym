<?php
// ============================================
// ONYX GYM — Payments ("ONYX Pay", simulated gateway in TEST MODE)
//
// Flow used by every paid feature (shop checkout, memberships, day pass, PT):
//   1. create_intent()  → a one-time token + what to create once paid (meta JSON)
//   2. pay.php?t=TOKEN  → gateway page: card or GCash form
//   3. pay_intent()     → validates, "charges" (gateway_charge), then fulfils the purpose
// A token can only be paid once, so refresh / back-button never charges twice.
// To use a real gateway later (e.g. PayMongo), replace gateway_charge().
//
// Test numbers
//   Card  4242 4242 4242 4242 (Visa) / 5555 5555 5555 4444 (Mastercard) → approved
//         any valid card ending 0002 → declined · ending 9995 → insufficient funds
//   GCash any 09XXXXXXXXX + any 6-digit code → approved
//         code 000000 → wrong code · number ending 0002 → insufficient balance
// ============================================

const PAY_METHOD_LABELS = [
    'CREDIT_CARD' => 'Credit / Debit Card',
    'GCASH'       => 'GCash',
    'COD'         => 'Cash on Delivery',
    'FRONT_DESK'  => 'Paid at Front Desk',
    'BANK_TRANSFER' => 'Bank Transfer',
];

const INTENT_PURPOSE_LABELS = [
    'ORDER'      => 'Shop order',
    'ACTIVATE'   => 'Membership activation',
    'RENEW'      => 'Membership renewal',
    'UPGRADE'    => 'Membership upgrade',
    'DAY_PASS'   => 'Day pass',
    'PT_SESSION' => 'Personal training session',
];

function luhn_ok(string $digits): bool
{
    if (!preg_match('/^\d{13,19}$/', $digits)) return false;
    $sum = 0;
    $alt = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int) $digits[$i];
        if ($alt) { $n *= 2; if ($n > 9) $n -= 9; }
        $sum += $n;
        $alt = !$alt;
    }
    return $sum % 10 === 0;
}

function card_brand(string $digits): string
{
    if (preg_match('/^4/', $digits)) return 'Visa';
    if (preg_match('/^(5[1-5]|2[2-7])/', $digits)) return 'Mastercard';
    if (preg_match('/^3[47]/', $digits)) return 'Amex';
    if (preg_match('/^35/', $digits)) return 'JCB';
    return 'Card';
}

function new_reference(string $prefix = 'ONYXPAY'): string
{
    return $prefix . '-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * Simulated charge. Never stores the card number.
 * Returns ['ok' => bool, 'reference' => ?string, 'details' => string, 'error' => ?string]
 */
function gateway_charge(string $method, array $in): array
{
    $fail = fn(string $msg) => ['ok' => false, 'reference' => null, 'details' => '', 'error' => $msg];

    if ($method === 'CREDIT_CARD') {
        $num = preg_replace('/\D/', '', (string) ($in['card_number'] ?? ''));
        $name = trim((string) ($in['card_name'] ?? ''));
        $exp = trim((string) ($in['card_expiry'] ?? ''));
        $cvv = trim((string) ($in['card_cvv'] ?? ''));
        if ($name === '') return $fail('Enter the name on the card.');
        if (!luhn_ok($num)) return $fail('That card number is not valid. Check the digits and try again.');
        if (!preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', $exp, $m)) return $fail('Enter the expiry date as MM/YY.');
        $expTs = mktime(23, 59, 59, (int) $m[1] + 1, 0, 2000 + (int) $m[2]); // last day of that month
        if ($expTs < time()) return $fail('This card has expired.');
        if (!preg_match('/^\d{3,4}$/', $cvv)) return $fail('Enter the 3 or 4-digit security code (CVV).');
        if (str_ends_with($num, '0002')) return $fail('Your bank declined this card. Try another card or GCash.');
        if (str_ends_with($num, '9995')) return $fail('Insufficient funds on this card.');
        return ['ok' => true, 'reference' => new_reference(), 'details' => card_brand($num) . ' •••• ' . substr($num, -4), 'error' => null];
    }

    if ($method === 'GCASH') {
        $num = preg_replace('/\D/', '', (string) ($in['gcash_number'] ?? ''));
        $code = trim((string) ($in['gcash_code'] ?? ''));
        if (!preg_match('/^09\d{9}$/', $num)) return $fail('Enter your 11-digit GCash number (09XXXXXXXXX).');
        if (!preg_match('/^\d{6}$/', $code)) return $fail('Enter the 6-digit authentication code sent to your phone.');
        if ($code === '000000') return $fail('Incorrect authentication code.');
        if (str_ends_with($num, '0002')) return $fail('Insufficient GCash balance.');
        return ['ok' => true, 'reference' => new_reference(), 'details' => 'GCash ' . substr($num, 0, 4) . '•••' . substr($num, -4), 'error' => null];
    }

    return $fail('Choose a payment method.');
}

// --------------------------------------------
// Payment intents
// --------------------------------------------

function create_intent(int $userId, string $purpose, string $title, float $amount, array $meta): string
{
    if (!isset(INTENT_PURPOSE_LABELS[$purpose])) throw new InvalidArgumentException("Unknown purpose $purpose");
    $token = bin2hex(random_bytes(16));
    insert('payment_intents', [
        'token' => $token, 'user_id' => $userId, 'purpose' => $purpose, 'title' => $title,
        'amount' => round($amount, 2), 'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
        'status' => 'PENDING', 'created_at' => now(),
    ]);
    return $token;
}

function load_intent(string $token, int $userId): ?array
{
    if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
    $i = row('SELECT * FROM payment_intents WHERE token = ? AND user_id = ?', [$token, $userId]);
    if ($i) $i['meta'] = json_decode($i['meta'], true) ?: [];
    return $i;
}

/** Redirect to the gateway page for this intent */
function go_pay(string $token): void
{
    redirect('pay.php?t=' . $token);
}

/**
 * Pay an intent. Returns ['ok' => bool, 'error' => ?string, 'link' => ?string].
 * Runs in one transaction with the intent row locked, so a double submit can't charge twice.
 */
function pay_intent(string $token, int $userId, string $method, array $input): array
{
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $intent = row('SELECT * FROM payment_intents WHERE token = ? AND user_id = ? FOR UPDATE', [$token, $userId]);
        if (!$intent) throw new RuntimeException('Payment not found.');
        if ($intent['status'] === 'PAID') { $pdo->commit(); return ['ok' => true, 'error' => null, 'link' => $intent['result_link']]; }
        if ($intent['status'] !== 'PENDING') throw new RuntimeException('This payment was cancelled. Please start again.');
        $intent['meta'] = json_decode($intent['meta'], true) ?: [];

        intent_precheck($intent);   // e.g. still in stock, class slot still free — before charging

        q('UPDATE payment_intents SET attempts = attempts + 1 WHERE id = ?', [$intent['id']]);
        $charge = gateway_charge($method, $input);
        if (!$charge['ok']) { $pdo->commit(); return ['ok' => false, 'error' => $charge['error'], 'link' => null]; }
        $charge['method'] = $method;

        $link = intent_fulfil($intent, $charge);
        update('payment_intents', ['status' => 'PAID', 'result_ref' => $charge['reference'], 'result_link' => $link, 'completed_at' => now()],
            'id = ?', [$intent['id']]);
        $pdo->commit();
        return ['ok' => true, 'error' => null, 'link' => $link];
    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        if (!$ex instanceof RuntimeException) throw $ex;
        return ['ok' => false, 'error' => $ex->getMessage(), 'link' => null];
    }
}

function cancel_intent(string $token, int $userId): ?array
{
    $i = load_intent($token, $userId);
    if ($i && $i['status'] === 'PENDING') update('payment_intents', ['status' => 'CANCELLED', 'completed_at' => now()], 'id = ?', [$i['id']]);
    return $i;
}

/** Throws RuntimeException if the purchase can no longer happen */
function intent_precheck(array $intent): void
{
    $m = $intent['meta'];
    switch ($intent['purpose']) {
        case 'ORDER':
            foreach ($m['items'] as $it) {
                $p = row('SELECT name, stock, is_active FROM products WHERE id = ?', [(int) $it['product_id']]);
                if (!$p || !(int) $p['is_active']) throw new RuntimeException('A product in your order is no longer available. You were not charged.');
                if ((int) $p['stock'] < (int) $it['quantity']) throw new RuntimeException('"' . $p['name'] . '" only has ' . $p['stock'] . ' left. You were not charged — please update your cart.');
            }
            break;
        case 'UPGRADE':
            $mem = get_membership((int) $intent['user_id']);
            if ($mem['plan'] !== 'STANDARD' || !membership_is_active($mem)) throw new RuntimeException('Your plan can no longer be upgraded. You were not charged.');
            break;
        case 'PT_SESSION':
            $problem = pt_slot_problem((int) $m['trainer_id'], $m['starts_at']);
            if ($problem) throw new RuntimeException($problem . ' You were not charged.');
            break;
        case 'DAY_PASS':
            $problem = day_pass_date_problem($m['visit_date']);
            if ($problem) throw new RuntimeException($problem . ' You were not charged.');
            break;
    }
}

/** Creates whatever was paid for. Returns the page to show afterwards. */
function intent_fulfil(array $intent, array $charge): string
{
    $uid = (int) $intent['user_id'];
    $m = $intent['meta'];
    switch ($intent['purpose']) {
        case 'ORDER':
            $orderId = create_order($uid, $m['items'], [
                'voucher_code' => $m['voucher_code'] ?? null,
                'points' => (int) ($m['points'] ?? 0),
                'shipping' => $m['shipping'],
                'billing' => $m['billing'] ?? null,
                'payment' => ['method' => $charge['method'], 'status' => 'PAID', 'details' => $charge['details'] . ' · ' . $charge['reference']],
            ]);
            after_order_placed($uid, $orderId, $m['items']);
            return 'order-confirmed.php?id=' . $orderId;
        case 'ACTIVATE':
        case 'RENEW':
        case 'UPGRADE':
            $payId = apply_membership_payment($uid, $intent['purpose'], $m, (float) $intent['amount'], $charge);
            return 'receipt.php?id=' . $payId;
        case 'DAY_PASS':
            $payId = record_membership_payment($uid, 'DAY_PASS', null, (float) $intent['amount'], $charge['method'], 'PAID', $charge['reference'], $charge['details']);
            $passId = create_day_pass($uid, $m['guest_name'], $m['visit_date'], $payId);
            return 'day-pass.php?pass=' . $passId;
        case 'PT_SESSION':
            $payId = record_membership_payment($uid, 'PT_SESSION', null, (float) $intent['amount'], $charge['method'], 'PAID', $charge['reference'], $charge['details']);
            create_pt_request($uid, (int) $m['trainer_id'], $m['starts_at'], $m['notes'] ?? '', false, $payId);
            return 'pt.php?booked=1';
    }
    throw new RuntimeException('Unknown payment purpose.');
}
