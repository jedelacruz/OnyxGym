<?php
// ============================================
// ONYX GYM — End-to-end tests (drives the real site over HTTP, checks the database)
//
//   1. Reset the database:   C:\xampp\mysql\bin\mysql -u root < database\onyx_gym.sql
//   2. Start the site, e.g.  C:\xampp\php\php.exe -S 127.0.0.1:8090
//   3. Run:                  C:\xampp\php\php.exe tests\e2e.php [http://127.0.0.1:8090]
//
// Every test creates its own data, so it can be run against the sample database.
// ============================================
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/functions.php';

$BASE = rtrim($argv[1] ?? 'http://127.0.0.1:8090', '/');
$pass = 0;
$fail = 0;
function ok(string $name, bool $cond, string $detail = ''): void
{
    global $pass, $fail;
    if ($cond) { $pass++; echo "  PASS  $name\n"; } else { $fail++; echo "  FAIL  $name" . ($detail !== '' ? "  ($detail)" : '') . "\n"; }
}

/** Tiny browser: keeps cookies, follows redirects, remembers the last CSRF token */
final class Browser
{
    private string $jar;
    public string $html = '';
    public string $url = '';
    public int $code = 0;
    public function __construct(private string $base)
    {
        $this->jar = tempnam(sys_get_temp_dir(), 'onyx');
    }
    public function get(string $path): self { return $this->req('GET', $path); }
    public function post(string $path, array $data, bool $withCsrf = true): self
    {
        if ($withCsrf && !isset($data['csrf'])) $data['csrf'] = $this->csrf();
        return $this->req('POST', $path, $data);
    }
    public function csrf(): string
    {
        if (!preg_match('/name="csrf" value="([a-f0-9]+)"/', $this->html, $m)) {
            $this->get('/contact.php');
            preg_match('/name="csrf" value="([a-f0-9]+)"/', $this->html, $m);
        }
        return $m[1] ?? '';
    }
    private function req(string $method, string $path, array $data = []): self
    {
        $ch = curl_init(str_starts_with($path, 'http') ? $path : $this->base . '/' . ltrim($path, '/'));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 10,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_TIMEOUT => 30,
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        }
        $this->html = (string) curl_exec($ch);
        $this->url = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        $this->code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return $this;
    }
    public function has(string $text): bool { return str_contains(html_entity_decode($this->html, ENT_QUOTES, 'UTF-8'), $text); }
    public function at(string $page): bool { return str_contains(parse_url($this->url, PHP_URL_PATH) ?? '', $page); }
    public function token(): ?string { parse_str((string) parse_url($this->url, PHP_URL_QUERY), $q); return $q['t'] ?? null; }
    public function login(string $email, string $password = 'password123'): self
    {
        $this->get('/login.php');
        return $this->post('/login.php', ['email' => $email, 'password' => $password]);
    }
}

$card = ['method' => 'CREDIT_CARD', 'card_name' => 'Test Member', 'card_number' => '4242 4242 4242 4242', 'card_expiry' => '12/30', 'card_cvv' => '123'];
$stamp = date('His') . random_int(10, 99);

// ------------------------------------------------------------
echo "Registration + profile\n";
$email = "e2e.$stamp@example.com";
$b = new Browser($BASE);
$b->get('/register.php');
$reg = ['name' => 'Eli Tester', 'email' => $email, 'sq1' => SECURITY_QUESTIONS[0], 'sq2' => SECURITY_QUESTIONS[1], 'sq3' => SECURITY_QUESTIONS[2],
    'sa1' => 'rex', 'sa2' => 'cruz', 'sa3' => 'school'];
$b->post('/register.php', $reg + ['password' => 'weakpass', 'password_confirm' => 'weakpass']);
ok('weak password is rejected', $b->has('letter and one number'));
$b->post('/register.php', $reg + ['password' => 'Strong123', 'password_confirm' => 'Strong123']);
ok('register lands on complete-profile', $b->at('complete-profile.php'), $b->url);
$uid = (int) val('SELECT id FROM users WHERE email = ?', [$email]);
ok('welcome email queued in outbox', (bool) val("SELECT id FROM email_outbox WHERE user_id = ? AND subject LIKE 'Welcome%'", [$uid]));
$b->post('/complete-profile.php', ['phone' => '09171112222', 'address' => '1 Test St', 'city' => 'Taguig', 'province' => 'Metro Manila', 'zip_code' => '1634',
    'date_of_birth' => '1998-05-05', 'gender' => 'Male', 'ec_name' => 'Ana', 'ec_rel' => 'Sister', 'ec_phone' => '09170000000', 'next' => 'dashboard.php']);
ok('profile completed', (int) val('SELECT profile_completed FROM users WHERE id = ?', [$uid]) === 1);

// ------------------------------------------------------------
echo "Membership purchase (gateway)\n";
$b->get('/membership.php?select=STANDARD');
$b->post('/membership.php', ['action' => 'choose', 'plan' => 'STANDARD']);
ok('choose plan → activation page', $b->at('membership-activate.php'), $b->url);
$b->post('/membership-activate.php', ['action' => 'details', 'first' => 'Eli', 'last' => 'Tester', 'phone' => '09171112222', 'gender' => 'Male', 'dob' => '1998-05-05']);
$b->post('/membership-activate.php', ['action' => 'pay']);
$token = $b->token();
ok('activation → ONYX Pay page', $b->at('pay.php') && $token && $b->has('TEST MODE'), $b->url);
ok('intent amount is ₱3,500', (float) val('SELECT amount FROM payment_intents WHERE token = ?', [$token]) === 3500.0);
$b->post('/pay.php', ['t' => $token, 'action' => 'pay'] + array_merge($card, ['card_number' => '4000 0000 0000 0002']));
ok('declined card shows an error, nothing charged', $b->has('declined') && !val("SELECT id FROM membership_payments WHERE user_id = ?", [$uid]));
$b->post('/pay.php', ['t' => $token, 'action' => 'pay'] + $card);
ok('approved card → receipt page', $b->at('receipt.php') && $b->has('Official Receipt'), $b->url);
$m = get_membership($uid);
ok('membership is ACTIVE Standard for 30 days', $m['plan'] === 'STANDARD' && $m['status'] === 'ACTIVE' && days_left($m['expiry_date']) === 30, json_encode($m));
$b->post('/pay.php', ['t' => $token, 'action' => 'pay'] + $card);
ok('paying the same token twice does not double-charge', (int) val('SELECT COUNT(*) FROM membership_payments WHERE user_id = ?', [$uid]) === 1);
ok('receipt email queued', (bool) val("SELECT id FROM email_outbox WHERE user_id = ? AND subject LIKE 'Receipt:%'", [$uid]));
ok('loyalty points earned on membership (35)', (int) get_membership($uid)['loyalty_points'] === 35);

// ------------------------------------------------------------
echo "Upgrade is no longer free\n";
$b->post('/membership.php', ['action' => 'upgrade']);
$token = $b->token();
$expected = upgrade_price(get_membership($uid));
ok('upgrade goes to the gateway', $b->at('pay.php') && $token, $b->url);
ok('upgrade price is prorated (₱11,500 for 30 days)', abs((float) val('SELECT amount FROM payment_intents WHERE token = ?', [$token]) - $expected) < 0.01 && abs($expected - 11500) < 0.01, (string) $expected);
ok('still Standard before paying', get_membership($uid)['plan'] === 'STANDARD');
$b->post('/pay.php', ['t' => $token, 'action' => 'pay', 'method' => 'GCASH', 'gcash_number' => '09171112222', 'gcash_code' => '123456']);
ok('Elite after paying with GCash', get_membership($uid)['plan'] === 'ELITE');

// ------------------------------------------------------------
echo "Front desk check-in\n";
$staff = new Browser($BASE);
$staff->login('staff@onyxgym.ph');
ok('staff lands on check-in', $staff->at('checkin.php'), $staff->url);
$staff->get('/admin-analytics.php');
ok('staff cannot open owner analytics', $staff->at('checkin.php'), $staff->url);
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => member_qr_payload($uid)]);
ok('valid QR → ALLOWED', $staff->has('ALLOWED') && (int) val('SELECT COUNT(*) FROM checkins WHERE user_id = ?', [$uid]) === 1);
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => member_qr_payload($uid)]);
ok('second check-in within 2h → DENIED', $staff->has('DENIED') && $staff->has('Already checked in'));
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => preg_replace('/:[A-F0-9]+$/i', ':AAAAAAAAAAAA', member_qr_payload($uid))]);
ok('tampered QR → DENIED', $staff->has('DENIED'));
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => 'ONYX-00006']);
ok('suspended member (Chloe) → DENIED with reason', $staff->has('DENIED') && $staff->has('suspended'));
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => 'ONYX-00004']);
ok('expired member (Nena) → DENIED', $staff->has('DENIED') && $staff->has('expired'));

// ------------------------------------------------------------
echo "Freeze\n";
$b->post('/membership.php', ['action' => 'freeze', 'days' => '7']);
$m = get_membership($uid);
ok('freeze 7 days moves expiry by 7 days', membership_status($m) === 'FROZEN' && days_left($m['expiry_date']) === 37, membership_status($m) . ' ' . days_left($m['expiry_date']));
q('DELETE FROM checkins WHERE user_id = ?', [$uid]);
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => 'ONYX-' . str_pad((string) $uid, 5, '0', STR_PAD_LEFT)]);
ok('frozen member → DENIED', $staff->has('DENIED') && $staff->has('frozen'));
$b->post('/membership.php', ['action' => 'freeze', 'days' => '7']);
ok('cannot freeze twice', $b->has('already frozen') || $b->has('already used'));
$b->post('/membership.php', ['action' => 'unfreeze']);
$m = get_membership($uid);
ok('unfreeze gives back unused days', membership_status($m) === 'ACTIVE' && days_left($m['expiry_date']) === 30, days_left($m['expiry_date']) . '');

// ------------------------------------------------------------
echo "Classes + waitlist\n";
$cid = insert('classes', ['name' => "E2E Class $stamp", 'trainer_id' => 1, 'weekday' => (int) date('N'), 'start_time' => '23:59:00', 'duration_min' => 30, 'room' => 'Test Room', 'capacity' => 1, 'elite_only' => 0, 'is_active' => 0]);
$sid = insert('class_sessions', ['class_id' => $cid, 'starts_at' => date('Y-m-d H:i:s', strtotime('+2 days 10:00')), 'ends_at' => date('Y-m-d H:i:s', strtotime('+2 days 10:30')), 'status' => 'SCHEDULED']);
$b->get('/classes.php');
$b->post('/classes.php', ['action' => 'book', 'session_id' => $sid]);
ok('book a class → BOOKED', val('SELECT status FROM class_bookings WHERE session_id = ? AND user_id = ?', [$sid, $uid]) === 'BOOKED');
$b->post('/classes.php', ['action' => 'book', 'session_id' => $sid]);
ok('booking twice is refused', $b->has('already booked') && (int) val('SELECT COUNT(*) FROM class_bookings WHERE session_id = ?', [$sid]) === 1);
$maria = (int) val("SELECT id FROM users WHERE email = 'maria.santos@gmail.com'");
ok('full class → WAITLIST', book_session($maria, $sid) === 'WAITLIST');
$bid = (int) val('SELECT id FROM class_bookings WHERE session_id = ? AND user_id = ?', [$sid, $uid]);
$b->post('/classes.php', ['action' => 'cancel', 'booking_id' => $bid]);
ok('cancelling promotes the waitlist', val('SELECT status FROM class_bookings WHERE session_id = ? AND user_id = ?', [$sid, $maria]) === 'BOOKED');
ok('promoted member is notified', (bool) val("SELECT id FROM notifications WHERE user_id = ? AND title = 'You got a spot!'", [$maria]));
$juan = (int) val("SELECT id FROM users WHERE email = 'juan.delacruz@gmail.com'");
$elite = insert('class_sessions', ['class_id' => 9, 'starts_at' => date('Y-m-d H:i:s', strtotime('+3 days 23:00')), 'ends_at' => date('Y-m-d H:i:s', strtotime('+3 days 23:59')), 'status' => 'SCHEDULED']);
try { book_session($juan, $elite); $denied = false; } catch (RuntimeException $ex) { $denied = str_contains($ex->getMessage(), 'Elite'); }
ok('Standard member cannot book an Elite-only class', $denied);

// ------------------------------------------------------------
echo "Shop checkout with voucher + points (gateway)\n";
$pointsBefore = (int) get_membership($uid)['loyalty_points'];
$stockBefore = (int) val('SELECT stock FROM products WHERE id = 9');
$b->get('/shop.php?view=9');
$b->post('/shop.php', ['action' => 'add', 'product_id' => 9]);
$b->post('/shop.php', ['action' => 'add', 'product_id' => 9]);
ok('cart has 2 items', cart_count($uid) === 2);
$b->get('/checkout.php');
$b->post('/checkout.php', ['action' => 'shipping', 'ship_first' => 'Eli', 'ship_last' => 'Tester', 'ship_email' => $email, 'ship_phone' => '09171112222',
    'ship_address' => '1 Test St', 'ship_city' => 'Taguig', 'ship_province' => 'Metro Manila', 'ship_zip' => '1634']);
$b->post('/checkout.php', ['action' => 'billing', 'billing_same' => '1']);
$b->post('/checkout.php', ['action' => 'voucher_apply', 'voucher_code' => 'welcome10']);
ok('voucher WELCOME10 applies', $b->has('applied'));
$b->post('/checkout.php', ['action' => 'points', 'use_points' => '1']);
ok('points line in summary', $b->has('Loyalty points'));
$b->post('/checkout.php', ['action' => 'place_order', 'pay_method' => 'CREDIT_CARD']);
$token = $b->token();
ok('card checkout → gateway, no order yet', $b->at('pay.php') && !val('SELECT id FROM orders WHERE user_id = ?', [$uid]));
$b->post('/pay.php', ['t' => $token, 'action' => 'pay'] + $card);
$order = row('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
ok('order created after payment', $order && $b->at('order-confirmed.php'), $b->url);
$t = calc_totals(2398, 'NONE', 239.80, $pointsBefore);
ok('order totals: voucher + points + 12% VAT + shipping', $order && abs((float) $order['total_amount'] - $t['total_amount']) < 0.01 && (int) $order['points_used'] === $t['points_used'],
    json_encode(['db' => $order['total_amount'] ?? null, 'expected' => $t['total_amount']]));
ok('points deducted, new points earned', (int) get_membership($uid)['loyalty_points'] === $pointsBefore - $t['points_used'] + (int) floor($t['total_amount'] / 100));
ok('stock reduced by 2', (int) val('SELECT stock FROM products WHERE id = 9') === $stockBefore - 2);
ok('payment PAID with masked card', (bool) val("SELECT id FROM payments WHERE order_id = ? AND status = 'PAID' AND details LIKE 'Visa •••• 4242%'", [$order['id'] ?? 0]));
ok('cart emptied', cart_count($uid) === 0);
q('UPDATE products SET stock = 1 WHERE id = 10');
$b->post('/shop.php', ['action' => 'add', 'product_id' => 10]);
$b->post('/shop.php', ['action' => 'add', 'product_id' => 10]);
ok('cannot add more than stock', cart_count($uid) === 1);

// ------------------------------------------------------------
echo "Personal training + day pass\n";
$day = date('Y-m-d', strtotime('+5 days'));
$b->get('/pt.php');
$b->post('/pt.php', ['action' => 'request', 'trainer_id' => 3, 'date' => $day, 'hour' => '8', 'notes' => 'mobility']);
ok('Elite PT request is free (no payment)', (bool) val("SELECT id FROM pt_sessions WHERE user_id = ? AND is_free = 1 AND status = 'REQUESTED'", [$uid]));
$b->post('/pt.php', ['action' => 'request', 'trainer_id' => 3, 'date' => $day, 'hour' => '8', 'notes' => '']);
ok('same coach + time is refused', $b->has('already booked'));
$b->get('/day-pass.php');
$b->post('/day-pass.php', ['guest_name' => 'Friend Tester', 'visit_date' => date('Y-m-d')]);
$token = $b->token();
$b->post('/pay.php', ['t' => $token, 'action' => 'pay'] + $card);
$dp = row('SELECT * FROM day_passes WHERE user_id = ? ORDER BY id DESC LIMIT 1', [$uid]);
ok("day pass created after payment", $dp && $dp['status'] === 'ACTIVE' && $b->at('day-pass.php'));
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => $dp["code"] ?? ""]);
ok('front desk accepts the day pass', $staff->has('ALLOWED') && val('SELECT status FROM day_passes WHERE id = ?', [$dp["id"] ?? 0]) === 'USED');
$staff->post('/checkin.php', ['action' => 'checkin', 'code' => $dp["code"] ?? ""]);
ok('day pass cannot be used twice', $staff->has('DENIED'));

// ------------------------------------------------------------
echo "Auto-expiry + reminders (maintenance)\n";
save_membership($uid, ['expiry_date' => date('Y-m-d H:i:s', strtotime('+2 days')), 'reminder_sent_for' => null]);
maintenance(true);
ok('3-day reminder email sent', (bool) val("SELECT id FROM email_outbox WHERE user_id = ? AND subject LIKE '%expires%'", [$uid]));
save_membership($uid, ['expiry_date' => date('Y-m-d H:i:s', strtotime('-1 hour'))]);
maintenance(true);
ok('lapsed membership becomes EXPIRED', get_membership($uid)['status'] === 'EXPIRED');
ok('"expired" email sent', (bool) val("SELECT id FROM email_outbox WHERE user_id = ? AND subject LIKE '%has expired%'", [$uid]));

// ------------------------------------------------------------
echo "Password reset by email + lockout\n";
$anon = new Browser($BASE);
$anon->get('/forgot-password.php');
$anon->post('/forgot-password.php', ['action' => 'send_link', 'email' => $email]);
ok('reset request shows a neutral message', $anon->has('If an account exists'));
$body = (string) val("SELECT body_html FROM email_outbox WHERE user_id = ? AND subject LIKE 'Reset%' ORDER BY id DESC LIMIT 1", [$uid]);
preg_match('/token=([a-f0-9]{64})/', $body, $mm);
ok('reset email has a one-time link', !empty($mm[1]));
$anon->get('/reset-password.php?token=' . ($mm[1] ?? ''));
$anon->post('/reset-password.php', ['token' => $mm[1] ?? '', 'new_password' => 'NewPass456', 'new_password2' => 'NewPass456']);
ok('new password saved', $anon->at('login.php') && password_verify('NewPass456', (string) val('SELECT password FROM users WHERE id = ?', [$uid])));
$anon->get('/reset-password.php?token=' . ($mm[1] ?? ''));
ok('reset link cannot be reused', $anon->has('already used'));
$bad = new Browser($BASE);
for ($i = 0; $i < 5; $i++) $bad->login($email, 'WrongPass1');
$bad->login($email, 'NewPass456');
ok('after 5 failures even the right password is locked out', $bad->has('Too many failed attempts') && !$bad->at('dashboard.php'));
clear_attempts($email);
$bad->login($email, 'NewPass456');
ok('login works again after the lock clears', $bad->at('dashboard.php'), $bad->url);

// ------------------------------------------------------------
echo "Owner pages\n";
$owner = new Browser($BASE);
$owner->login('admin@onyxgym.ph');
ok('owner lands on overview', $owner->at('admin.php') && $owner->has('Check-ins today'));
$owner->get('/admin-analytics.php');
ok('analytics shows membership revenue + real profit', $owner->has('Gross Profit') && $owner->has('memberships'));
$owner->get('/admin-exports.php?type=payments&download=1&from=' . date('Y-m-01', strtotime('-3 months')) . '&to=' . date('Y-m-d'));
ok('payments CSV export downloads', str_contains($owner->html, 'Receipt,Date,Member') && str_contains($owner->html, 'OR-'));
$owner->get('/admin-outbox.php');
ok('email outbox lists the emails', $owner->has('Reset your ONYX GYM password'));

// cleanup test-only class
q('DELETE FROM classes WHERE id = ?', [$cid]);
q('DELETE FROM class_sessions WHERE id = ?', [$elite]);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
