<?php
// ============================================
// ONYX GYM — Shared helpers
// Every page starts with: require __DIR__ . '/includes/functions.php';
// ============================================

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/mail.php';
require_once __DIR__ . '/payments.php';
require_once __DIR__ . '/gym.php';

date_default_timezone_set(APP_TIMEZONE);

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    // Session cookie: not readable by JavaScript, not sent by other sites' forms, HTTPS-only when the site uses HTTPS
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();
}
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    header('X-Content-Type-Options: nosniff');      // don't guess file types (e.g. uploads)
    header('X-Frame-Options: SAMEORIGIN');           // can't be embedded by other sites (clickjacking)
    header('Referrer-Policy: same-origin');
}
if (PHP_SAPI === 'cli' && session_status() === PHP_SESSION_NONE) {
    $_SESSION = $_SESSION ?? [];
}

// --------------------------------------------
// Constants (same rules as the original JS)
// --------------------------------------------
const SHIPPING_COST = 150;
const TAX_RATE = 0.12;
const DISCOUNT_RATES = ['PWD' => 0.20, 'SENIOR' => 0.20];
const LOW_STOCK_THRESHOLD = 5;
const ORDER_STATUSES = ['PENDING', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'];
const PRODUCT_CATEGORIES = ['Strength', 'Cardio', 'Supplements'];

const PAYMENT_LABELS = PAY_METHOD_LABELS;
const LOYALTY_MAX_REDEEM_RATE = 0.5;   // points can pay for up to 50% of the subtotal (1 point = ₱1)

const SECURITY_QUESTIONS = [
    'What was the name of your first pet?',
    "What is your mother's maiden name?",
    'What was the name of your elementary school?',
    'What city were you born in?',
    'What was your childhood nickname?',
    'What is the name of your favorite teacher?',
    'What was the make of your first car?',
    'What is your favorite food?',
    'What street did you grow up on?',
    'Who is your childhood best friend?',
];

const FACILITY_REPORT_CATEGORIES = [
    'EQUIPMENT'   => 'Broken / Faulty Equipment',
    'CLEANLINESS' => 'Cleanliness Issue',
    'FACILITY'    => 'Facility / Maintenance Issue',
    'SAFETY'      => 'Safety Concern',
    'OTHER'       => 'Other',
];

const MEMBERSHIP_PLANS = [
    'STANDARD' => [
        'id' => 'STANDARD',
        'name' => 'Standard',
        'price' => 3500,
        'tagline' => 'Everything you need to train on your own.',
        'features' => ['24/7 gym floor access', 'All group classes (except Elite clinics)', 'Locker + shower access', 'Free fitness assessment', 'One membership freeze per term'],
        'access' => [
            ['Gym access', '24/7'],
            ['Group classes', 'Unlimited (standard classes)'],
            ['Personal training', '₱1,000 per session'],
            ['Recovery zone', 'Sauna'],
            ['Elite clinics', '—'],
            ['Guest day pass', '₱500 each'],
            ['Membership freeze', '7–30 days, once per term'],
        ],
    ],
    'ELITE' => [
        'id' => 'ELITE',
        'name' => 'Elite',
        'price' => 15000,
        'tagline' => 'Coaching, recovery and priority for serious results.',
        'features' => ['Everything in Standard', '2 free personal training sessions / month', 'Elite-only powerlifting clinics', 'Unlimited sauna, ice bath + recovery suite', 'Monthly body composition scan', 'Priority class booking'],
        'access' => [
            ['Gym access', '24/7'],
            ['Group classes', 'Unlimited + Elite clinics'],
            ['Personal training', '2 free / month, then ₱1,000'],
            ['Recovery zone', 'Sauna, ice bath + recovery suite'],
            ['Elite clinics', 'Included'],
            ['Guest day pass', '₱500 each'],
            ['Membership freeze', '7–30 days, once per term'],
        ],
    ],
];

// --------------------------------------------
// Output helpers
// --------------------------------------------

/** Escape for HTML */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function money($amount, int $decimals = 2): string
{
    return '₱' . number_format((float) $amount, $decimals);
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function fmt_date($date, string $format = 'M j, Y'): string
{
    if (!$date) return '—';
    $ts = strtotime($date);
    return $ts ? date($format, $ts) : '—';
}

/** "November 30, 2026" */
function fmt_long($date): string { return fmt_date($date, 'F j, Y'); }

/** "Nov 30, 2026, 08:30 AM" */
function fmt_datetime($date): string { return fmt_date($date, 'M j, Y, h:i A'); }

function time_ago($date): string
{
    $s = time() - strtotime($date);
    if ($s < 60) return 'just now';
    $m = intdiv($s, 60);
    if ($m < 60) return $m . 'm ago';
    $h = intdiv($m, 60);
    if ($h < 24) return $h . 'h ago';
    $d = intdiv($h, 24);
    if ($d < 7) return $d . 'd ago';
    return date('M j', strtotime($date));
}

function days_left($expiry): int
{
    if (!$expiry) return 0;
    $diff = strtotime($expiry) - time();
    return max(0, (int) ceil($diff / 86400));
}

function describe_countdown($expiry): string
{
    if (!$expiry) return '';
    $days = (int) ceil((strtotime($expiry) - time()) / 86400);
    if ($days > 1) return "Expires in $days days";
    if ($days === 1) return 'Expires tomorrow';
    if ($days === 0) return 'Expires today';
    if ($days === -1) return 'Expired yesterday';
    return 'Expired ' . abs($days) . ' days ago';
}

function describe_tenure($joined): string
{
    if (!$joined) return '—';
    $diff = (new DateTime($joined))->diff(new DateTime());
    $months = $diff->y * 12 + $diff->m;
    $parts = [];
    if ($months > 0) $parts[] = $months . ' month' . ($months !== 1 ? 's' : '');
    $parts[] = $diff->d . ' day' . ($diff->d !== 1 ? 's' : '');
    return implode(', ', $parts);
}

function member_id($userId): string
{
    return 'ONYX-' . str_pad((string) $userId, 5, '0', STR_PAD_LEFT);
}

function plan_price_label(?string $planId): string
{
    if (!$planId || !isset(MEMBERSHIP_PLANS[$planId])) return '—';
    return '₱' . number_format(MEMBERSHIP_PLANS[$planId]['price']) . '/mo';
}

function split_name(?string $full): array
{
    $parts = preg_split('/\s+/', trim((string) $full));
    if (count($parts) <= 1) return [$parts[0] ?? '', ''];
    return [$parts[0], implode(' ', array_slice($parts, 1))];
}

function join_name(string $first, string $last): string
{
    return trim(trim($first) . ' ' . trim($last));
}

function first_name(?string $full): string
{
    return split_name($full)[0] ?: 'Member';
}

function initial(?string $full): string
{
    return strtoupper(mb_substr(first_name($full), 0, 1));
}

/** Address as multi-line text (use with nl2br or white-space:pre-line) */
function address_block(?array $a): string
{
    if (!$a) return '—';
    return trim(($a['full_name'] ?? '') . "\n" . ($a['address'] ?? '') . "\n" .
        ($a['city'] ?? '') . ', ' . ($a['province'] ?? '') . ' ' . ($a['zip_code'] ?? '') . "\n" . ($a['phone'] ?? ''));
}

// --------------------------------------------
// Requests, redirects, flash messages, CSRF
// --------------------------------------------

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function post(string $key, $default = '')
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function get(string $key, $default = '')
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Store a one-time message shown on the next page: flash('success', 'Saved!') */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Prints the flash box using the site's own message classes. */
function flash_box(string $class = 'member-msg', ?array $f = null): string
{
    $f = $f ?? take_flash();
    if (!$f) return '<div class="' . $class . '"></div>';
    return '<div class="' . $class . ' ' . e($f['type']) . '">' . e($f['message']) . '</div>';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '" />';
}

/** Call at the top of every POST handler */
function verify_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(419);
        exit('Your session expired. Go back, refresh the page and try again.');
    }
}

/** Only allow redirecting to our own .php pages */
function safe_next(?string $target, string $default): string
{
    $target = (string) $target;
    if ($target === '' || preg_match('#^[a-z]+:|^//|\\\\#i', $target)) return $default;
    if (!preg_match('/^[a-z0-9\-]+\.php(\?.*)?$/i', $target)) return $default;
    return $target;
}

function current_page(): string
{
    return basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
}

// --------------------------------------------
// Auth
// --------------------------------------------

function current_user(): ?array
{
    static $cache = false;
    if ($cache !== false) return $cache;
    $id = $_SESSION['user_id'] ?? null;
    $cache = $id ? row('SELECT * FROM users WHERE id = ?', [$id]) : null;
    if ($id && !$cache) unset($_SESSION['user_id']); // account was deleted
    return $cache;
}

function is_logged_in(): bool { return current_user() !== null; }

function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'ADMIN';
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
}

function logout_user(): void
{
    $_SESSION = [];
    session_destroy();
}

/** Customer-only page guard */
function require_member(): array
{
    $u = current_user();
    if (!$u) redirect('login.php?redirect=' . urlencode(current_page() . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING'])));
    if ($u['role'] !== 'CUSTOMER') redirect(home_for($u));
    return $u;
}

/** Owner-only page guard (staff are sent to the front desk) */
function require_admin(): array
{
    $u = current_user();
    if (!$u) redirect('login.php?redirect=' . urlencode(current_page()));
    if ($u['role'] === 'STAFF') { flash('error', 'That page is for the gym owner only.'); redirect('checkin.php'); }
    if ($u['role'] !== 'ADMIN') redirect('dashboard.php');
    return $u;
}

/** Send members to complete-profile.php once before checkout / membership activation */
function require_complete_profile(array $user): void
{
    if (!(int) $user['profile_completed']) {
        $next = current_page() . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
        redirect('complete-profile.php?next=' . urlencode($next));
    }
}

function profile_is_complete(array $u): int
{
    foreach (['phone', 'address', 'city', 'province', 'zip_code'] as $f) {
        if (trim((string) ($u[$f] ?? '')) === '') return 0;
    }
    return 1;
}

function email_taken(string $email, int $exceptId = 0): bool
{
    return (bool) val('SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id <> ?', [$email, $exceptId]);
}

function hash_answer(string $answer): string
{
    return password_hash(mb_strtolower(trim($answer)), PASSWORD_DEFAULT);
}

// --------------------------------------------
// Memberships
// --------------------------------------------

function get_membership(int $userId): array
{
    $m = row('SELECT * FROM memberships WHERE user_id = ?', [$userId]);
    return $m ?: [
        'user_id' => $userId, 'plan' => null, 'status' => 'INACTIVE', 'joined_date' => null,
        'expiry_date' => null, 'visits' => 0, 'loyalty_points' => 0,
        'is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null,
    ];
}

/** Insert or update the membership row for a user (only the given fields change) */
function save_membership(int $userId, array $data): void
{
    if (val('SELECT user_id FROM memberships WHERE user_id = ?', [$userId])) {
        if ($data) update('memberships', $data, 'user_id = ?', [$userId]);
    } else {
        insert('memberships', array_merge(['user_id' => $userId, 'status' => 'INACTIVE'], $data));
    }
}

/** ACTIVE / FROZEN / SUSPENDED / EXPIRED / INACTIVE */
function membership_status(array $m): string
{
    if ((int) $m['is_suspended']) return 'SUSPENDED';
    if (!$m['plan']) return 'INACTIVE';
    if (is_frozen($m)) return 'FROZEN';
    if ($m['status'] === 'EXPIRED' || ($m['status'] === 'ACTIVE' && days_left($m['expiry_date'] ?? null) <= 0)) return 'EXPIRED';
    return $m['status'] ?: 'ACTIVE';
}

function membership_status_pill(string $status): string
{
    $styles = [
        'ACTIVE' => 'background:rgba(0,255,136,0.12);color:#00ff88;border:1px solid rgba(0,255,136,0.3)',
        'FROZEN' => 'background:rgba(120,180,255,0.12);color:#8cc4ff;border:1px solid rgba(120,180,255,0.3)',
        'SUSPENDED' => 'background:rgba(255,68,68,0.12);color:#ff6b6b;border:1px solid rgba(255,68,68,0.3)',
        'EXPIRED' => 'background:rgba(255,170,0,0.12);color:#ffb340;border:1px solid rgba(255,170,0,0.3)',
        'INACTIVE' => 'background:rgba(255,255,255,0.06);color:#999;border:1px solid rgba(255,255,255,0.15)',
    ];
    return pill($status, $styles[$status] ?? $styles['INACTIVE']);
}

/** Active AND not expired */
function membership_is_active(array $m): bool
{
    return $m['plan'] && $m['status'] === 'ACTIVE' && !(int) $m['is_suspended'] && days_left($m['expiry_date']) > 0;
}

function add_loyalty_points(int $userId, int $points): void
{
    $m = get_membership($userId);
    save_membership($userId, ['loyalty_points' => (int) $m['loyalty_points'] + $points]);
}

// --------------------------------------------
// Pricing (same formula as calculateOrderTotals in member-common.js)
// --------------------------------------------

function discount_label(?string $type): string
{
    if ($type === 'PWD') return 'PWD Discount (20%)';
    if ($type === 'SENIOR') return 'Senior Discount (20%)';
    return 'Discount';
}

/** How many points can be used on this subtotal (1 point = ₱1, max 50% of the subtotal) */
function loyalty_redeemable(int $points, float $subtotal): int
{
    return max(0, min($points, (int) floor($subtotal * LOYALTY_MAX_REDEEM_RATE)));
}

function calc_totals(float $subtotal, string $discountType = 'NONE', float $voucherDiscount = 0, int $points = 0): array
{
    $personal = round($subtotal * (DISCOUNT_RATES[$discountType] ?? 0), 2);
    $voucher = min($voucherDiscount, max(0, $subtotal - $personal));
    $pointsUsed = (int) min(loyalty_redeemable($points, $subtotal), floor(max(0, $subtotal - $personal - $voucher)));
    $totalDiscount = min($personal + $voucher + $pointsUsed, $subtotal);
    $after = max(0, $subtotal - $totalDiscount);
    $tax = round($after * TAX_RATE, 2);
    return [
        'subtotal' => $subtotal,
        'discount_type' => $discountType ?: 'NONE',
        'personal_discount' => $personal,
        'voucher_discount' => round($voucher, 2),
        'points_used' => $pointsUsed,
        'points_discount' => (float) $pointsUsed,
        'discount_amount' => round($totalDiscount, 2),
        'shipping_cost' => SHIPPING_COST,
        'tax_amount' => $tax,
        'total_amount' => round($after + SHIPPING_COST + $tax, 2),
    ];
}

function voucher_status(array $v): string
{
    if (!(int) $v['is_active']) return 'inactive';
    if ($v['expires_at'] && strtotime($v['expires_at']) < time()) return 'expired';
    if ($v['usage_limit'] !== null && (int) $v['times_used'] >= (int) $v['usage_limit']) return 'exhausted';
    return 'active';
}

/**
 * Check a voucher code against a subtotal.
 * Returns ['voucher' => row, 'discount' => amount] or throws RuntimeException with a friendly message.
 */
function validate_voucher(string $code, float $subtotal): array
{
    $v = row('SELECT * FROM vouchers WHERE UPPER(code) = UPPER(?)', [trim($code)]);
    if (!$v) throw new RuntimeException('Invalid voucher code.');
    $status = voucher_status($v);
    if ($status === 'inactive') throw new RuntimeException('This voucher is no longer active.');
    if ($status === 'expired') throw new RuntimeException('This voucher has expired.');
    if ($status === 'exhausted') throw new RuntimeException('This voucher has reached its usage limit.');
    if ($v['min_order_amount'] !== null && $subtotal < (float) $v['min_order_amount']) {
        throw new RuntimeException('Minimum order of ' . money($v['min_order_amount']) . ' required for this voucher.');
    }
    if ($v['discount_type'] === 'PERCENT') {
        $discount = $subtotal * (float) $v['value'] / 100;
        if ($v['max_discount'] !== null) $discount = min($discount, (float) $v['max_discount']);
    } else {
        $discount = (float) $v['value'];
    }
    return ['voucher' => $v, 'discount' => round(min($discount, $subtotal), 2)];
}

function voucher_discount_label(array $v): string
{
    return $v['discount_type'] === 'PERCENT' ? rtrim(rtrim(number_format((float) $v['value'], 2), '0'), '.') . '%' : money($v['value']);
}

// --------------------------------------------
// Cart
// --------------------------------------------

function cart_items(int $userId, bool $onlySelected = false): array
{
    return rows(
        'SELECT c.id, c.product_id, c.quantity, c.selected, p.name, p.price, p.stock, p.category, p.image_url, p.is_active
         FROM cart_items c JOIN products p ON p.id = c.product_id
         WHERE c.user_id = ?' . ($onlySelected ? ' AND c.selected = 1' : '') . ' ORDER BY c.id',
        [$userId]
    );
}

function cart_count(int $userId): int
{
    return (int) val('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?', [$userId]);
}

function cart_subtotal(array $items): float
{
    $sum = 0;
    foreach ($items as $i) $sum += (float) $i['price'] * (int) $i['quantity'];
    return round($sum, 2);
}

function add_to_cart(int $userId, int $productId, int $qty = 1): void
{
    $p = row('SELECT * FROM products WHERE id = ? AND is_active = 1', [$productId]);
    if (!$p) throw new RuntimeException('Product not found.');
    $existing = row('SELECT * FROM cart_items WHERE user_id = ? AND product_id = ?', [$userId, $productId]);
    $newQty = ($existing ? (int) $existing['quantity'] : 0) + $qty;
    if ((int) $p['stock'] <= 0) throw new RuntimeException('This product is out of stock.');
    if ($newQty > (int) $p['stock']) throw new RuntimeException('Only ' . $p['stock'] . ' available in stock.');
    if ($existing) {
        update('cart_items', ['quantity' => $newQty, 'selected' => 1], 'id = ?', [$existing['id']]);
    } else {
        insert('cart_items', ['user_id' => $userId, 'product_id' => $productId, 'quantity' => $newQty, 'selected' => 1, 'created_at' => now()]);
    }
}

// --------------------------------------------
// Orders
// --------------------------------------------

/**
 * Create an order with items, shipping/billing and payment.
 * $items = [['product_id' => 1, 'quantity' => 2], ...]
 * $opts: voucher_code, points (loyalty points to redeem), shipping, billing, payment, status, created_at
 * Product rows are locked (SELECT ... FOR UPDATE) so two buyers can't both take the last item.
 * Works inside an existing transaction (e.g. the payment gateway). Returns the new order id.
 */
function create_order(int $userId, array $items, array $opts = []): int
{
    $pdo = db();
    $user = row('SELECT * FROM users WHERE id = ?', [$userId]);
    if (!$user) throw new RuntimeException('Customer not found.');

    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $lines = [];
        $subtotal = 0;
        $ids = array_map(fn($it) => (int) $it['product_id'], $items);
        sort($ids); // lock in a fixed order to avoid deadlocks
        foreach (array_unique($ids) as $pid) q('SELECT id FROM products WHERE id = ? FOR UPDATE', [$pid]);
        foreach ($items as $it) {
            $p = row('SELECT * FROM products WHERE id = ?', [(int) $it['product_id']]);
            $qty = (int) $it['quantity'];
            if (!$p) throw new RuntimeException('A product in this order no longer exists.');
            if ($qty < 1) throw new RuntimeException('Quantity must be at least 1.');
            if ((int) $p['stock'] < $qty) throw new RuntimeException('Not enough stock for "' . $p['name'] . '" (only ' . $p['stock'] . ' left).');
            $lines[] = ['p' => $p, 'qty' => $qty];
            $subtotal += (float) $p['price'] * $qty;
        }
        if (!$lines) throw new RuntimeException('No items to order.');

        $voucherDiscount = 0;
        $voucherCode = null;
        if (!empty($opts['voucher_code'])) {
            q('SELECT id FROM vouchers WHERE UPPER(code) = UPPER(?) FOR UPDATE', [$opts['voucher_code']]);
            $res = validate_voucher($opts['voucher_code'], $subtotal);
            $voucherDiscount = $res['discount'];
            $voucherCode = $res['voucher']['code'];
            q('UPDATE vouchers SET times_used = times_used + 1 WHERE id = ?', [$res['voucher']['id']]);
        }

        $points = 0;
        if (!empty($opts['points'])) {
            $balance = (int) val('SELECT loyalty_points FROM memberships WHERE user_id = ? FOR UPDATE', [$userId]);
            $points = min((int) $opts['points'], $balance);
        }

        $t = calc_totals(round($subtotal, 2), $user['discount_type'] ?: 'NONE', $voucherDiscount, $points);
        if ($t['points_used'] > 0) q('UPDATE memberships SET loyalty_points = loyalty_points - ? WHERE user_id = ?', [$t['points_used'], $userId]);
        $status = $opts['status'] ?? 'PENDING';
        $orderId = insert('orders', [
            'user_id' => $userId,
            'status' => $status,
            'subtotal' => $t['subtotal'],
            'discount_type' => $t['discount_type'],
            'personal_discount' => $t['personal_discount'],
            'voucher_code' => $voucherCode,
            'voucher_discount' => $t['voucher_discount'],
            'points_used' => $t['points_used'],
            'points_discount' => $t['points_discount'],
            'discount_amount' => $t['discount_amount'],
            'shipping_cost' => $t['shipping_cost'],
            'tax_amount' => $t['tax_amount'],
            'total_amount' => $t['total_amount'],
            'billing_same' => empty($opts['billing']) ? 1 : 0,
            'created_at' => $opts['created_at'] ?? now(),
        ]);

        foreach ($lines as $l) {
            insert('order_items', [
                'order_id' => $orderId, 'product_id' => $l['p']['id'], 'product_name' => $l['p']['name'],
                'quantity' => $l['qty'], 'price' => $l['p']['price'],
            ]);
            if ($status !== 'CANCELLED') {
                q('UPDATE products SET stock = stock - ? WHERE id = ?', [$l['qty'], $l['p']['id']]);
            }
        }

        $ship = $opts['shipping'] ?? [
            'full_name' => $user['full_name'], 'email' => $user['email'], 'phone' => $user['phone'] ?: '—',
            'address' => $user['address'] ?: '—', 'city' => $user['city'] ?: '—',
            'province' => $user['province'] ?: '—', 'zip_code' => $user['zip_code'] ?: '—',
        ];
        $bill = $opts['billing'] ?? $ship;
        insert('shipping_info', array_merge(['order_id' => $orderId], $ship));
        insert('billing_info', array_merge(['order_id' => $orderId], $bill));

        $pay = $opts['payment'] ?? ['method' => 'COD', 'details' => 'Created by admin'];
        insert('payments', [
            'order_id' => $orderId,
            'method' => $pay['method'],
            'status' => in_array($pay['method'], ['COD', 'BANK_TRANSFER'], true) ? 'PENDING' : ($pay['status'] ?? 'PAID'),
            'details' => $pay['details'] ?? null,
        ]);

        if ($own) $pdo->commit();
        return $orderId;
    } catch (Throwable $ex) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
}

/** After a member's order is placed: clear those cart rows, give points, notify + email the receipt */
function after_order_placed(int $uid, int $orderId, array $items): void
{
    $ids = array_map(fn($i) => (int) $i['product_id'], $items);
    if ($ids) q('DELETE FROM cart_items WHERE user_id = ? AND product_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')', array_merge([$uid], $ids));
    $o = load_order($orderId, $uid);
    add_loyalty_points($uid, (int) floor((float) $o['total_amount'] / 100));
    notify_order_status($uid, $orderId, 'PENDING');
    $lines = '';
    foreach ($o['items'] as $i) {
        $lines .= '<tr><td style="padding:4px 0">' . e($i['product_name']) . ' × ' . (int) $i['quantity'] . '</td><td style="text-align:right">' . money($i['price'] * $i['quantity']) . '</td></tr>';
    }
    mail_user($uid, "Order #$orderId confirmed — " . APP_NAME, "Thanks for your order #$orderId",
        '<table style="width:100%;font-size:14px;color:#cfcfcf">' . $lines . '<tr><td style="padding-top:10px"><strong>Total</strong></td><td style="text-align:right;padding-top:10px"><strong>' . money($o['total_amount']) . '</strong></td></tr></table>'
        . '<p>Payment: ' . e(PAY_METHOD_LABELS[$o['payment']['method']] ?? $o['payment']['method']) . ' (' . e($o['payment']['status']) . ').<br>Estimated delivery: ' . e(fmt_long(estimated_delivery($o['created_at']))) . '.</p>',
        'Track order', 'order-detail.php?id=' . $orderId, true);
}

/** Change status; gives stock back when cancelled, takes it again if un-cancelled. */
function change_order_status(int $orderId, string $newStatus): array
{
    if (!in_array($newStatus, ORDER_STATUSES, true)) throw new RuntimeException('Invalid status.');
    $order = row('SELECT * FROM orders WHERE id = ?', [$orderId]);
    if (!$order) throw new RuntimeException('Order not found.');
    $old = $order['status'];
    if ($old === $newStatus) return $order;

    $items = rows('SELECT * FROM order_items WHERE order_id = ?', [$orderId]);
    $pointsEarned = (int) floor((float) $order['total_amount'] / 100);
    $pointsUsed = (int) ($order['points_used'] ?? 0);
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        if ($newStatus === 'CANCELLED') {
            // Give back stock, the points the member spent and the voucher use; take back the points the order earned
            foreach ($items as $i) q('UPDATE products SET stock = stock + ? WHERE id = ?', [$i['quantity'], $i['product_id']]);
            q("UPDATE payments SET status = 'CANCELLED' WHERE order_id = ? AND status = 'PENDING'", [$orderId]);
            q('UPDATE memberships SET loyalty_points = GREATEST(0, loyalty_points + ? - ?) WHERE user_id = ?', [$pointsUsed, $pointsEarned, $order['user_id']]);
            if ($order['voucher_code']) q('UPDATE vouchers SET times_used = GREATEST(0, times_used - 1) WHERE code = ?', [$order['voucher_code']]);
        } elseif ($old === 'CANCELLED') {
            // Re-opening a cancelled order takes the stock, points and voucher use again
            foreach ($items as $i) {
                $stock = (int) val('SELECT stock FROM products WHERE id = ? FOR UPDATE', [$i['product_id']]);
                if ($stock < (int) $i['quantity']) {
                    throw new RuntimeException('Not enough stock to re-open this order ("' . $i['product_name'] . '" has ' . $stock . ' left).');
                }
            }
            foreach ($items as $i) q('UPDATE products SET stock = stock - ? WHERE id = ?', [$i['quantity'], $i['product_id']]);
            q('UPDATE memberships SET loyalty_points = GREATEST(0, loyalty_points - ? + ?) WHERE user_id = ?', [$pointsUsed, $pointsEarned, $order['user_id']]);
            if ($order['voucher_code']) q('UPDATE vouchers SET times_used = times_used + 1 WHERE code = ?', [$order['voucher_code']]);
        }
        update('orders', ['status' => $newStatus], 'id = ?', [$orderId]);
        if ($newStatus === 'DELIVERED') {
            q("UPDATE payments SET status = 'PAID' WHERE order_id = ? AND status = 'PENDING'", [$orderId]);
        }
        if ($own) $pdo->commit();
    } catch (Throwable $ex) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
    $order['status'] = $newStatus;
    return $order;
}

function order_steps(string $status): array
{
    $labels = ['Order Placed', 'Order Paid', 'Out for Delivery', 'Order Delivered'];
    $idx = ['PENDING' => 0, 'PROCESSING' => 1, 'SHIPPED' => 2, 'DELIVERED' => 3][$status] ?? 0;
    $out = [];
    foreach ($labels as $i => $label) {
        $out[] = [
            'label' => $label,
            'done' => $status !== 'CANCELLED' && $i < $idx,
            'active' => $status !== 'CANCELLED' && $i === $idx,
        ];
    }
    return $out;
}

function estimated_delivery($createdAt): string
{
    return date('Y-m-d H:i:s', strtotime('+7 days', strtotime($createdAt ?: 'now')));
}

// --------------------------------------------
// Reviews / ratings
// --------------------------------------------

/** [product_id => ['avg' => 4.5, 'count' => 2]] */
function product_ratings(): array
{
    $out = [];
    foreach (rows('SELECT product_id, AVG(rating) AS avg_rating, COUNT(*) AS cnt FROM reviews GROUP BY product_id') as $r) {
        $out[(int) $r['product_id']] = ['avg' => round((float) $r['avg_rating'], 1), 'count' => (int) $r['cnt']];
    }
    return $out;
}

function render_stars($rating, string $size = '1em'): string
{
    $rating = (float) $rating;
    $full = (int) floor($rating);
    $half = ($rating - $full) >= 0.5;
    $empty = 5 - $full - ($half ? 1 : 0);
    $poly = '12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26';
    $star = function (string $type) use ($size, $poly) {
        if ($type === 'half') {
            $inner = '<defs><linearGradient id="hg"><stop offset="50%" stop-color="#ccff00"/><stop offset="50%" stop-color="rgba(255,255,255,0.2)"/></linearGradient></defs><polygon points="' . $poly . '" fill="url(#hg)" stroke="none"/>';
        } else {
            $color = $type === 'empty' ? 'rgba(255,255,255,0.2)' : '#ccff00';
            $inner = '<polygon points="' . $poly . '" fill="' . $color . '" stroke="none"/>';
        }
        return '<svg width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" style="display:inline-block;vertical-align:middle">' . $inner . '</svg>';
    };
    return str_repeat($star('full'), $full) . ($half ? $star('half') : '') . str_repeat($star('empty'), max(0, $empty));
}

// --------------------------------------------
// Notifications + audit log
// --------------------------------------------

function notify(int $userId, string $type, string $title, string $desc, ?string $link = null): void
{
    insert('notifications', [
        'user_id' => $userId, 'type' => strtoupper($type), 'title' => $title,
        'description' => $desc, 'link' => $link, 'is_read' => 0, 'created_at' => now(),
    ]);
}

function notify_order_status(int $userId, int $orderId, string $status, ?string $adminName = null): void
{
    $labels = [
        'PENDING' => 'Your order has been received.', 'PROCESSING' => 'Your order is being prepared.',
        'SHIPPED' => 'Your order is on its way!', 'DELIVERED' => 'Your order has been delivered.',
        'CANCELLED' => 'Your order has been cancelled.',
    ];
    notify($userId, 'ORDER', "Order #$orderId — $status",
        ($labels[$status] ?? "Status changed to $status.") . ($adminName ? " (Updated by $adminName)" : ''), 'order-detail.php?id=' . $orderId);
    if ($status !== 'PENDING') {
        mail_user($userId, "Order #$orderId is $status", "Order #$orderId update", '<p>' . e($labels[$status] ?? "Status changed to $status.") . '</p>', 'View order', 'order-detail.php?id=' . $orderId);
    }
}

function notify_membership(int $userId, string $action): void
{
    $msgs = [
        'ACTIVATED' => 'Your membership is active. See you at the gym!', 'SUSPENDED' => 'Your membership has been suspended. Please visit the front desk.',
        'RENEWED' => 'Your membership has been renewed.', 'UPGRADED' => 'You are now an Elite member.',
        'RESTORED' => 'Your membership suspension has been lifted.', 'UPDATED' => 'Your membership details were updated by an admin.',
        'REMOVED' => 'Your membership plan has been removed.',
    ];
    notify($userId, 'MEMBERSHIP', 'Membership ' . strtolower($action), $msgs[$action] ?? 'Membership status updated.', 'membership.php');
}

function audit(string $action, string $description): void
{
    $u = current_user();
    insert('audit_logs', [
        'admin_id' => ($u && in_array($u['role'], ['ADMIN', 'STAFF'], true)) ? $u['id'] : null,
        'action' => $action, 'description' => $description, 'created_at' => now(),
    ]);
}

function unread_messages_count(): int
{
    return (int) val("SELECT COUNT(*) FROM contact_messages WHERE status = 'UNREAD'");
}

// --------------------------------------------
// Uploads (product images, refund / report / review photos)
// --------------------------------------------

/**
 * Save an uploaded image from $_FILES[$field] into uploads/$folder/.
 * Returns the relative path, null if no file was chosen, or throws with a friendly message.
 */
function upload_image(string $field, string $folder): ?string
{
    if (empty($_FILES[$field]) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Try a smaller image (max 5 MB).');
    if ($f['size'] > 5 * 1024 * 1024) throw new RuntimeException('Image must be under 5 MB.');
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp', IMAGETYPE_GIF => 'gif'];
    if (!$info || !isset($types[$info[2]])) throw new RuntimeException('Please choose a JPG, PNG, WEBP or GIF image.');
    $dir = __DIR__ . '/../uploads/' . $folder;
    if (!is_dir($dir)) mkdir($dir, 0775, true);
    $name = date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.' . $types[$info[2]];
    if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) throw new RuntimeException('Could not save the uploaded image.');
    return "uploads/$folder/$name";
}

// --------------------------------------------
// Recycle bin
// --------------------------------------------

function archive_to_bin(string $type, string $label, array $data): void
{
    insert('recycle_bin', [
        'item_type' => $type, 'label' => $label,
        'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'deleted_at' => now(),
    ]);
}

/** Inserts $data into $table, keeping the old id if it's still free */
function insert_restored(string $table, array $data, string $pk = 'id'): int
{
    if (isset($data[$pk]) && val("SELECT $pk FROM $table WHERE $pk = ?", [$data[$pk]])) {
        unset($data[$pk]);
    }
    $id = insert($table, $data);
    return $id ?: (int) ($data[$pk] ?? 0);
}

// --------------------------------------------
// Small HTML snippets reused by several pages
// --------------------------------------------

/** Eye button for login/register/forgot-password (auth pages) */
function auth_eye(string $inputId, string $label = 'Show password'): string
{
    return '<button type="button" class="auth-password-toggle" data-toggle="' . e($inputId) . '" aria-label="' . e($label) . '">'
        . '<svg class="eye-icon eye-show" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
        . '<svg class="eye-icon eye-hide" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>'
        . '</button>';
}

/** Eye button for member / admin forms */
function eye_button(string $inputId, string $cls = 'member-password-toggle'): string
{
    return '<button type="button" class="' . $cls . '" data-toggle-password="' . e($inputId) . '" aria-label="Show password">'
        . '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg></button>';
}

/** Coloured pill used for refund / report / membership statuses */
function pill(string $text, string $style): string
{
    return '<span style="font-size:0.65rem;font-weight:700;padding:0.15rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;' . $style . '">' . e($text) . '</span>';
}

function select_options(array $options, $selected): string
{
    $html = '';
    foreach ($options as $value => $label) {
        $html .= '<option value="' . e($value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $html;
}

const GENDERS = ['' => 'Select', 'Male' => 'Male', 'Female' => 'Female', 'Other' => 'Other', 'Prefer not to say' => 'Prefer not to say'];

/** Same markup as renderOrderSummaryEl() in member-common.js */
function order_summary_html(array $items, array $t, ?string $voucherCode = null): string
{
    $h = '<p class="shop-summary-title">Order Summary</p><div class="shop-summary-lines">';
    foreach ($items as $i) {
        $h .= '<div class="shop-summary-item"><span>' . e($i['name']) . ' × ' . (int) $i['quantity'] . '</span><span>'
            . money((float) $i['price'] * (int) $i['quantity']) . '</span></div>';
    }
    $h .= '</div><div class="shop-summary-divider"></div>';
    $h .= '<div class="shop-summary-row"><span>Subtotal</span><span>' . money($t['subtotal']) . '</span></div>';
    if ($t['personal_discount'] > 0) {
        $h .= '<div class="shop-summary-row shop-summary-discount"><span>' . e(discount_label($t['discount_type'])) . '</span><span>-' . money($t['personal_discount']) . '</span></div>';
    }
    if ($t['voucher_discount'] > 0) {
        $h .= '<div class="shop-summary-row shop-summary-discount"><span>Voucher' . ($voucherCode ? ' (' . e($voucherCode) . ')' : '') . '</span><span>-' . money($t['voucher_discount']) . '</span></div>';
    }
    if (($t['points_used'] ?? 0) > 0) {
        $h .= '<div class="shop-summary-row shop-summary-discount"><span>Loyalty points (' . number_format($t['points_used']) . ' pts)</span><span>-' . money($t['points_discount']) . '</span></div>';
    }
    $h .= '<div class="shop-summary-row"><span>Shipping</span><span>' . money($t['shipping_cost']) . '</span></div>';
    $h .= '<div class="shop-summary-row"><span>Tax (12%)</span><span>' . money($t['tax_amount']) . '</span></div>';
    $h .= '<div class="shop-summary-row shop-summary-total"><span>Total</span><span>' . money($t['total_amount']) . '</span></div>';
    return $h;
}

/** Load an order with its items, shipping, billing and payment. Pass $userId to restrict to that customer. */
function load_order(int $orderId, ?int $userId = null): ?array
{
    $o = $userId === null
        ? row('SELECT o.*, u.full_name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ?', [$orderId])
        : row('SELECT o.*, u.full_name AS customer_name, u.email AS customer_email FROM orders o JOIN users u ON u.id = o.user_id WHERE o.id = ? AND o.user_id = ?', [$orderId, $userId]);
    if (!$o) return null;
    $o['items'] = rows('SELECT oi.*, p.image_url, p.category FROM order_items oi LEFT JOIN products p ON p.id = oi.product_id WHERE oi.order_id = ? ORDER BY oi.id', [$orderId]);
    $o['shipping'] = row('SELECT * FROM shipping_info WHERE order_id = ?', [$orderId]);
    $o['billing'] = row('SELECT * FROM billing_info WHERE order_id = ?', [$orderId]);
    $o['payment'] = row('SELECT * FROM payments WHERE order_id = ?', [$orderId]);
    return $o;
}

/** <tr> rows used by dashboard / profile / order history tables */
function order_rows_html(array $orders, bool $withCancel = false): string
{
    $h = '';
    foreach ($orders as $o) {
        $actions = '<a href="order-detail.php?id=' . (int) $o['id'] . '" class="order-detail-link">View</a>';
        if ($withCancel) {
            if (in_array($o['status'], ['PENDING', 'PROCESSING'], true)) {
                $actions .= ' <form method="post" class="inline-form" data-confirm="Cancel order #' . (int) $o['id'] . '? This cannot be undone.">'
                    . csrf_field() . '<input type="hidden" name="action" value="cancel" /><input type="hidden" name="order_id" value="' . (int) $o['id'] . '" />'
                    . '<button type="submit" class="order-cancel-btn">Cancel</button></form>';
            } elseif (in_array($o['status'], ['SHIPPED', 'DELIVERED'], true)) {
                $actions .= ' <span style="font-size:0.72rem;color:var(--text-muted)" title="' . ($o['status'] === 'SHIPPED' ? 'Item is already shipped and cannot be cancelled' : 'Order delivered') . '">Cannot cancel</span>';
            }
        }
        $h .= '<tr><td><strong>#' . (int) $o['id'] . '</strong></td><td>' . fmt_date($o['created_at']) . '</td>'
            . '<td><span class="order-status-badge status-' . e($o['status']) . '">' . e($o['status']) . '</span></td>'
            . '<td>' . money($o['shipping_cost']) . '</td>'
            . '<td style="color:var(--accent);font-weight:700">' . money($o['total_amount']) . '</td>'
            . '<td>' . $actions . '</td></tr>';
    }
    return $h;
}

// Hourly housekeeping (auto-expiry, reminders, class sessions). Never breaks a page.
if (PHP_SAPI !== 'cli') {
    try { maintenance(); } catch (Throwable $ex) { error_log('ONYX maintenance: ' . $ex->getMessage()); }
}
