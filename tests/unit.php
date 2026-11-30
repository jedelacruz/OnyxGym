<?php
// ============================================
// ONYX GYM — Unit tests for pure business rules
// Run:  C:\xampp\php\php.exe tests\unit.php
// (needs the database for the bootstrap, but changes nothing)
// ============================================
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../includes/functions.php';

$pass = 0;
$fail = 0;
function check(string $name, bool $ok, string $detail = ''): void
{
    global $pass, $fail;
    if ($ok) { $pass++; echo "  PASS  $name\n"; }
    else { $fail++; echo "  FAIL  $name" . ($detail ? "  ($detail)" : '') . "\n"; }
}

echo "Payments\n";
check('luhn accepts 4242 4242 4242 4242', luhn_ok('4242424242424242'));
check('luhn rejects 4242 4242 4242 4241', !luhn_ok('4242424242424241'));
check('luhn rejects letters', !luhn_ok('4242abcd42424242'));
check('card brand Visa', card_brand('4242424242424242') === 'Visa');
check('card brand Mastercard', card_brand('5555555555554444') === 'Mastercard');
$ok = gateway_charge('CREDIT_CARD', ['card_name' => 'Test', 'card_number' => '4242 4242 4242 4242', 'card_expiry' => '12/30', 'card_cvv' => '123']);
check('approved card charge', $ok['ok'] && str_starts_with($ok['reference'], 'ONYXPAY-') && $ok['details'] === 'Visa •••• 4242', json_encode($ok));
$dec = gateway_charge('CREDIT_CARD', ['card_name' => 'Test', 'card_number' => '4000000000000002', 'card_expiry' => '12/30', 'card_cvv' => '123']);
check('card ending 0002 is declined', !$dec['ok'] && str_contains($dec['error'], 'declined'), json_encode($dec));
$exp = gateway_charge('CREDIT_CARD', ['card_name' => 'Test', 'card_number' => '4242424242424242', 'card_expiry' => '01/20', 'card_cvv' => '123']);
check('expired card rejected', !$exp['ok'] && str_contains($exp['error'], 'expired'));
check('GCash approved', gateway_charge('GCASH', ['gcash_number' => '09171234567', 'gcash_code' => '123456'])['ok']);
check('GCash wrong code', !gateway_charge('GCASH', ['gcash_number' => '09171234567', 'gcash_code' => '000000'])['ok']);
check('GCash bad number', !gateway_charge('GCASH', ['gcash_number' => '0917123', 'gcash_code' => '123456'])['ok']);

echo "Passwords\n";
check('abc12345 is fine', password_problem('abc12345') === null);
check('abcdefgh needs a number', password_problem('abcdefgh') !== null);
check('12345678 needs a letter', password_problem('12345678') !== null);
check('short password rejected', password_problem('ab1') !== null);

echo "Memberships\n";
$m15 = ['plan' => 'STANDARD', 'expiry_date' => date('Y-m-d H:i:s', time() + 15 * 86400 - 60)];
check('upgrade with 15 days left = ₱5,750', abs(upgrade_price($m15) - 5750.0) < 0.01, (string) upgrade_price($m15));
$m30 = ['plan' => 'STANDARD', 'expiry_date' => date('Y-m-d H:i:s', time() + 30 * 86400 - 60)];
check('upgrade with 30 days left = ₱11,500', abs(upgrade_price($m30) - 11500.0) < 0.01, (string) upgrade_price($m30));
check('upgrade never free', upgrade_price(['plan' => 'STANDARD', 'expiry_date' => date('Y-m-d H:i:s', time() + 30)]) >= 1);
$frozen = ['plan' => 'ELITE', 'status' => 'ACTIVE', 'is_suspended' => 0, 'expiry_date' => date('Y-m-d H:i:s', time() + 86400 * 20),
    'frozen_from' => date('Y-m-d H:i:s', time() - 60), 'frozen_until' => date('Y-m-d H:i:s', time() + 86400)];
check('frozen status', membership_status($frozen) === 'FROZEN');
$expired = ['plan' => 'STANDARD', 'status' => 'ACTIVE', 'is_suspended' => 0, 'expiry_date' => date('Y-m-d H:i:s', time() - 60), 'frozen_until' => null];
check('lapsed plan shows EXPIRED', membership_status($expired) === 'EXPIRED');

echo "Loyalty + totals\n";
check('redeem capped at 50% of subtotal', loyalty_redeemable(10000, 3000) === 1500);
check('redeem limited by balance', loyalty_redeemable(200, 3000) === 200);
check('redeem never negative', loyalty_redeemable(-5, 3000) === 0);
$t = calc_totals(1000, 'NONE', 0, 300);
check('points reduce total before tax', $t['points_used'] === 300 && abs($t['total_amount'] - (700 * 1.12 + 150)) < 0.01, json_encode($t));
$t = calc_totals(1000, 'PWD', 500, 1000);
check('points never push discount past subtotal', $t['discount_amount'] <= 1000 && $t['points_used'] === 300, json_encode($t));

echo "Member QR codes\n";
$qr = member_qr_payload(2);
check('signed QR parses back to member', parse_member_code($qr) === 2);
check('tampered QR rejected', parse_member_code(preg_replace('/^ONYX:2:/', 'ONYX:3:', $qr)) === null);
check('typed member ID ONYX-00002', parse_member_code('onyx-00002') === 2);

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
