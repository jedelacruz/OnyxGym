<?php
// ============================================
// ONYX GYM — Security helpers
//   password rules, login / recovery throttling, roles
// ============================================

const PASSWORD_MIN_LENGTH = 8;
const LOGIN_MAX_FAILURES = 5;        // per email + IP ...
const LOGIN_WINDOW_SECONDS = 900;    // ... within 15 minutes → locked for 15 minutes
const RECOVERY_MAX_FAILURES = 3;     // wrong security-question answers per email
const RECOVERY_WINDOW_SECONDS = 1800;

/** null when the password is acceptable, otherwise a friendly reason */
function password_problem(string $pw): ?string
{
    if (strlen($pw) < PASSWORD_MIN_LENGTH) return 'Password must be at least ' . PASSWORD_MIN_LENGTH . ' characters.';
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) return 'Password must contain at least one letter and one number.';
    return null;
}

/** Short hint shown under password fields */
function password_hint(): string
{
    return 'At least ' . PASSWORD_MIN_LENGTH . ' characters, with a letter and a number.';
}

function client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'cli'), 0, 45);
}

/** Seconds until this email (+ IP for logins) may try again; 0 = not locked */
function attempts_locked(string $email, string $kind = 'LOGIN'): int
{
    [$max, $window] = $kind === 'LOGIN' ? [LOGIN_MAX_FAILURES, LOGIN_WINDOW_SECONDS] : [RECOVERY_MAX_FAILURES, RECOVERY_WINDOW_SECONDS];
    $since = date('Y-m-d H:i:s', time() - $window);
    $params = [$kind, mb_strtolower(trim($email)), $since];
    $ipSql = '';
    if ($kind === 'LOGIN') { $ipSql = ' AND ip = ?'; $params[] = client_ip(); }
    $times = rows("SELECT created_at FROM login_attempts WHERE kind = ? AND email = ? AND created_at >= ?$ipSql ORDER BY created_at DESC LIMIT $max", $params);
    if (count($times) < $max) return 0;
    $oldest = strtotime(end($times)['created_at']);
    return max(0, $oldest + $window - time());
}

function record_attempt(string $email, string $kind = 'LOGIN'): void
{
    insert('login_attempts', ['kind' => $kind, 'email' => mb_strtolower(trim($email)), 'ip' => client_ip(), 'created_at' => now()]);
}

function clear_attempts(string $email, string $kind = 'LOGIN'): void
{
    q('DELETE FROM login_attempts WHERE kind = ? AND email = ?', [$kind, mb_strtolower(trim($email))]);
}

function failures_count(string $email, string $kind): int
{
    $window = $kind === 'LOGIN' ? LOGIN_WINDOW_SECONDS : RECOVERY_WINDOW_SECONDS;
    return (int) val('SELECT COUNT(*) FROM login_attempts WHERE kind = ? AND email = ? AND created_at >= ?',
        [$kind, mb_strtolower(trim($email)), date('Y-m-d H:i:s', time() - $window)]);
}

function describe_wait(int $seconds): string
{
    $m = (int) ceil($seconds / 60);
    return $m <= 1 ? 'about a minute' : "$m minutes";
}

// --------------------------------------------
// Roles: CUSTOMER (member), STAFF (front desk), ADMIN (owner)
// --------------------------------------------

function is_staff(): bool
{
    $u = current_user();
    return $u && in_array($u['role'], ['STAFF', 'ADMIN'], true);
}

/** Front desk + owner pages */
function require_staff(): array
{
    $u = current_user();
    if (!$u) redirect('login.php?redirect=' . urlencode(current_page()));
    if (!in_array($u['role'], ['STAFF', 'ADMIN'], true)) redirect('dashboard.php');
    return $u;
}

/** Where a user lands after logging in */
function home_for(array $u): string
{
    if ($u['role'] === 'ADMIN') return 'admin.php';
    if ($u['role'] === 'STAFF') return 'checkin.php';
    return 'dashboard.php';
}

/** Signed value for the member QR code: "ONYX:<id>:<sig>" */
function member_qr_payload(int $userId): string
{
    return 'ONYX:' . $userId . ':' . substr(hash_hmac('sha256', 'member:' . $userId, APP_SECRET), 0, 12);
}

/** Returns the user id if the scanned QR / typed code is a valid member code, else null */
function parse_member_code(string $code): ?int
{
    $code = strtoupper(trim($code));
    if (preg_match('/^ONYX:(\d+):([A-F0-9]{12})$/i', $code, $m)) {
        $id = (int) $m[1];
        return hash_equals(strtoupper(substr(hash_hmac('sha256', 'member:' . $id, APP_SECRET), 0, 12)), strtoupper($m[2])) ? $id : null;
    }
    if (preg_match('/^ONYX-?(\d{1,7})$/', $code, $m)) return (int) $m[1];
    return null;
}
