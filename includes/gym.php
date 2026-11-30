<?php
// ============================================
// ONYX GYM — Gym operations
//   membership billing · freeze · check-in · day passes
//   classes + bookings + waitlist · personal training · maintenance (auto-expiry, reminders)
// ============================================

const MEMBERSHIP_DAYS = 30;
const DAY_PASS_PRICE = 500;
const PT_SESSION_PRICE = 1000;
const ELITE_FREE_PT_PER_MONTH = 2;
const FREEZE_MIN_DAYS = 7;
const FREEZE_MAX_DAYS = 30;
const CHECKIN_COOLDOWN_SECONDS = 7200;     // one check-in per member per 2 hours
const BOOKING_CANCEL_CUTOFF_SECONDS = 7200; // cancel a class up to 2 hours before
const SESSIONS_AHEAD_DAYS = 14;
const GYM_OPEN_HOUR = 6;
const GYM_CLOSE_HOUR = 22;
const WEEKDAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

function plan_price(?string $planId): float
{
    return (float) (MEMBERSHIP_PLANS[$planId]['price'] ?? 0);
}

/** Days left (with fractions) until expiry, never negative */
function days_left_exact($expiry): float
{
    if (!$expiry) return 0;
    return max(0, (strtotime($expiry) - time()) / 86400);
}

/** Standard → Elite for the rest of the current term: price difference × days left / 30 */
function upgrade_price(array $m): float
{
    $diff = plan_price('ELITE') - plan_price('STANDARD');
    $days = min(MEMBERSHIP_DAYS, (int) ceil(days_left_exact($m['expiry_date'] ?? null)));
    return max(1, round($diff * $days / MEMBERSHIP_DAYS, 2));
}

function is_frozen(array $m): bool
{
    return !empty($m['frozen_until']) && strtotime($m['frozen_until']) > time()
        && (empty($m['frozen_from']) || strtotime($m['frozen_from']) <= time());
}

/** Save a payment row (+ loyalty points for paid ones). Returns its id. */
function record_membership_payment(int $userId, string $purpose, ?string $plan, float $amount, string $method, string $status,
    ?string $reference, ?string $details, ?string $start = null, ?string $end = null): int
{
    $id = insert('membership_payments', [
        'user_id' => $userId, 'purpose' => $purpose, 'plan' => $plan, 'amount' => round($amount, 2), 'method' => $method,
        'status' => $status, 'reference' => $reference, 'details' => $details,
        'period_start' => $start, 'period_end' => $end, 'created_at' => now(),
    ]);
    if ($status === 'PAID') add_loyalty_points($userId, (int) floor($amount / 100));
    return $id;
}

/**
 * Apply a paid activation / renewal / upgrade. $meta: ['plan' => 'STANDARD'|'ELITE', 'details' => profile fields (activation)]
 * Returns the membership_payments id.
 */
function apply_membership_payment(int $uid, string $purpose, array $meta, float $amount, array $charge): int
{
    $m = get_membership($uid);
    $now = now();
    if ($purpose === 'UPGRADE') {
        save_membership($uid, ['plan' => 'ELITE', 'status' => 'ACTIVE', 'pending_plan' => null]);
        $start = $now;
        $end = $m['expiry_date'];
        $plan = 'ELITE';
        notify_membership($uid, 'UPGRADED');
    } elseif ($purpose === 'RENEW') {
        $plan = $m['pending_plan'] ?: ($meta['plan'] ?? $m['plan']);
        $base = $m['expiry_date'] && strtotime($m['expiry_date']) > time() ? $m['expiry_date'] : $now;
        $start = $base;
        $end = date('Y-m-d H:i:s', strtotime('+' . MEMBERSHIP_DAYS . ' days', strtotime($base)));
        save_membership($uid, ['plan' => $plan, 'status' => 'ACTIVE', 'expiry_date' => $end, 'pending_plan' => null,
            'freeze_used' => 0, 'reminder_sent_for' => null, 'expired_notice_for' => null]);
        if ($m['pending_plan']) q("UPDATE membership_requests SET status = 'APPROVED' WHERE user_id = ? AND status = 'PENDING'", [$uid]);
        notify_membership($uid, 'RENEWED');
    } else { // ACTIVATE (new plan, or switching plan after it lapsed)
        $plan = $meta['plan'];
        $d = $meta['details'] ?? null;
        if ($d) {
            update('users', [
                'full_name' => join_name($d['first'], $d['last']), 'phone' => $d['phone'],
                'gender' => $d['gender'] ?: null, 'date_of_birth' => $d['dob'] ?: null,
            ], 'id = ?', [$uid]);
        }
        $start = $now;
        $end = date('Y-m-d H:i:s', strtotime('+' . MEMBERSHIP_DAYS . ' days'));
        save_membership($uid, ['plan' => $plan, 'status' => 'ACTIVE', 'joined_date' => $m['joined_date'] ?: $now, 'expiry_date' => $end,
            'pending_plan' => null, 'freeze_used' => 0, 'frozen_from' => null, 'frozen_until' => null,
            'reminder_sent_for' => null, 'expired_notice_for' => null]);
        notify_membership($uid, 'ACTIVATED');
    }
    $payId = record_membership_payment($uid, $purpose, $plan, $amount, $charge['method'], 'PAID', $charge['reference'], $charge['details'], $start, $end);

    $label = INTENT_PURPOSE_LABELS[$purpose] ?? 'Membership';
    mail_user($uid, "Receipt: $label — " . APP_NAME, 'Payment received',
        '<p>Thanks! We received <strong>' . money($amount) . '</strong> for your <strong>' . e(MEMBERSHIP_PLANS[$plan]['name']) . '</strong> membership.</p>'
        . '<p>Valid until <strong>' . e(fmt_long($end)) . '</strong>.<br>Reference: ' . e($charge['reference']) . '<br>Paid with: ' . e($charge['details']) . '</p>',
        'View receipt', 'receipt.php?id=' . $payId, true);
    return $payId;
}

// --------------------------------------------
// Freeze
// --------------------------------------------

/** Throws RuntimeException with a friendly message if not allowed */
function freeze_membership(int $uid, int $days): void
{
    $m = get_membership($uid);
    if (!membership_is_active($m)) throw new RuntimeException('Only an active membership can be frozen.');
    if (is_frozen($m)) throw new RuntimeException('Your membership is already frozen.');
    if ((int) $m['freeze_used']) throw new RuntimeException('You have already used your freeze for this billing period. It resets when you renew.');
    if ($days < FREEZE_MIN_DAYS || $days > FREEZE_MAX_DAYS) throw new RuntimeException('Choose between ' . FREEZE_MIN_DAYS . ' and ' . FREEZE_MAX_DAYS . ' days.');
    $until = date('Y-m-d H:i:s', strtotime("+$days days"));
    $newExpiry = date('Y-m-d H:i:s', strtotime("+$days days", strtotime($m['expiry_date'])));
    save_membership($uid, ['frozen_from' => now(), 'frozen_until' => $until, 'freeze_used' => 1, 'expiry_date' => $newExpiry, 'reminder_sent_for' => null]);
    notify($uid, 'MEMBERSHIP', 'Membership frozen', "Your membership is frozen until " . fmt_long($until) . ". Your expiry moved to " . fmt_long($newExpiry) . '.', 'membership.php');
}

/** End a freeze early; unused frozen days are taken back off the expiry date */
function unfreeze_membership(int $uid): void
{
    $m = get_membership($uid);
    if (!is_frozen($m)) return;
    $unused = max(0, strtotime($m['frozen_until']) - time());
    $newExpiry = date('Y-m-d H:i:s', strtotime($m['expiry_date']) - $unused);
    save_membership($uid, ['frozen_from' => null, 'frozen_until' => null, 'expiry_date' => $newExpiry]);
    notify($uid, 'MEMBERSHIP', 'Membership unfrozen', 'Welcome back! Your membership is active again until ' . fmt_long($newExpiry) . '.', 'membership.php');
}

// --------------------------------------------
// Check-in
// --------------------------------------------

/** Why a member may not enter right now, or null if they may */
function checkin_denial(array $user, array $m): ?string
{
    if ($user['role'] !== 'CUSTOMER') return 'This account is not a member account.';
    if (!$m['plan']) return 'No membership plan. Offer a plan or a day pass.';
    if ((int) $m['is_suspended']) return 'Membership suspended' . ($m['suspend_reason'] ? ': ' . $m['suspend_reason'] : '') . '.';
    if (is_frozen($m)) return 'Membership is frozen until ' . fmt_long($m['frozen_until']) . '.';
    if ($m['status'] !== 'ACTIVE' || days_left($m['expiry_date']) <= 0) return 'Membership expired on ' . fmt_long($m['expiry_date']) . '.';
    $last = val('SELECT MAX(created_at) FROM checkins WHERE user_id = ?', [$user['id']]);
    if ($last && time() - strtotime($last) < CHECKIN_COOLDOWN_SECONDS) return 'Already checked in at ' . date('g:i A', strtotime($last)) . '.';
    return null;
}

/**
 * Check a member in. Returns ['ok' => bool, 'reason' => string, 'user' => ?array, 'membership' => ?array]
 */
function checkin_member(int $userId, string $method, ?int $byId): array
{
    $u = row('SELECT * FROM users WHERE id = ?', [$userId]);
    if (!$u) return ['ok' => false, 'reason' => 'No member with that ID.', 'user' => null, 'membership' => null];
    $m = get_membership($userId);
    $deny = checkin_denial($u, $m);
    if ($deny) return ['ok' => false, 'reason' => $deny, 'user' => $u, 'membership' => $m];
    insert('checkins', ['user_id' => $userId, 'method' => $method, 'checked_in_by' => $byId, 'created_at' => now()]);
    q('UPDATE memberships SET visits = visits + 1 WHERE user_id = ?', [$userId]);
    $m['visits'] = (int) $m['visits'] + 1;
    return ['ok' => true, 'reason' => 'Welcome, ' . first_name($u['full_name']) . '! Visit #' . $m['visits'] . '.', 'user' => $u, 'membership' => $m];
}

// --------------------------------------------
// Day passes
// --------------------------------------------

function day_pass_date_problem(string $date): ?string
{
    $d = DateTime::createFromFormat('Y-m-d', $date);
    if (!$d || $d->format('Y-m-d') !== $date) return 'Choose a valid date.';
    if ($date < date('Y-m-d')) return 'The visit date cannot be in the past.';
    if ($date > date('Y-m-d', strtotime('+30 days'))) return 'Day passes can be bought up to 30 days ahead.';
    return null;
}

function create_day_pass(int $uid, string $guest, string $date, ?int $paymentId): int
{
    do {
        $code = 'DP-' . strtoupper(substr(str_replace(['0', 'O', '1', 'I'], '', base_convert(bin2hex(random_bytes(6)), 16, 36)), 0, 6));
    } while (strlen($code) < 9 || val('SELECT id FROM day_passes WHERE code = ?', [$code]));
    $id = insert('day_passes', ['user_id' => $uid, 'code' => $code, 'guest_name' => $guest, 'visit_date' => $date,
        'status' => 'ACTIVE', 'payment_id' => $paymentId, 'created_at' => now()]);
    notify($uid, 'SYSTEM', 'Day pass ready', "Day pass $code for $guest on " . fmt_long($date) . '. Show the code at the front desk.', 'day-pass.php?pass=' . $id);
    mail_user($uid, 'Your ONYX GYM day pass', 'Day pass confirmed',
        '<p>Guest: <strong>' . e($guest) . '</strong><br>Date: <strong>' . e(fmt_long($date)) . '</strong></p>'
        . '<p style="font-size:26px;letter-spacing:.2em;color:#ccff00;font-weight:800">' . e($code) . '</p><p>Show this code (or its QR) at the front desk.</p>',
        'Open day pass', 'day-pass.php?pass=' . $id, true);
    return $id;
}

/** Front desk: use a day pass code. Same return shape as checkin_member(). */
function checkin_day_pass(string $code, ?int $byId): array
{
    $p = row('SELECT * FROM day_passes WHERE code = ?', [strtoupper(trim($code))]);
    $out = fn($ok, $reason) => ['ok' => $ok, 'reason' => $reason, 'user' => null, 'membership' => null, 'pass' => $p];
    if (!$p) return $out(false, 'Day pass code not found.');
    if ($p['status'] === 'USED') return $out(false, 'This day pass was already used on ' . fmt_datetime($p['used_at']) . '.');
    if ($p['status'] === 'EXPIRED' || $p['visit_date'] < date('Y-m-d')) return $out(false, 'This day pass was for ' . fmt_long($p['visit_date']) . ' and has expired.');
    if ($p['visit_date'] > date('Y-m-d')) return $out(false, 'This day pass is for ' . fmt_long($p['visit_date']) . ', not today.');
    update('day_passes', ['status' => 'USED', 'used_at' => now()], 'id = ?', [$p['id']]);
    insert('checkins', ['user_id' => null, 'day_pass_id' => $p['id'], 'method' => 'DAY_PASS', 'checked_in_by' => $byId, 'created_at' => now()]);
    return $out(true, 'Day pass accepted. Welcome, ' . $p['guest_name'] . '!');
}

// --------------------------------------------
// Classes, sessions, bookings, waitlist
// --------------------------------------------

/** Create class_sessions for the next N days from the weekly timetable (idempotent) */
function generate_sessions(int $days = SESSIONS_AHEAD_DAYS): int
{
    $classes = rows('SELECT * FROM classes WHERE is_active = 1');
    $made = 0;
    for ($i = 0; $i <= $days; $i++) {
        $date = date('Y-m-d', strtotime("+$i days"));
        $wd = (int) date('N', strtotime($date));
        foreach ($classes as $c) {
            if ((int) $c['weekday'] !== $wd) continue;
            $start = "$date {$c['start_time']}";
            if (strtotime($start) < time()) continue;
            $end = date('Y-m-d H:i:s', strtotime($start) + (int) $c['duration_min'] * 60);
            $made += q('INSERT IGNORE INTO class_sessions (class_id, starts_at, ends_at, status) VALUES (?, ?, ?, ?)',
                [$c['id'], $start, $end, 'SCHEDULED'])->rowCount();
        }
    }
    return $made;
}

/** Sessions with class + trainer info and booking counts. $where uses alias cs / c. */
function session_rows(string $where = '1=1', array $params = []): array
{
    return rows("SELECT cs.*, c.name, c.description, c.room, c.capacity, c.elite_only, c.duration_min, c.trainer_id, t.name AS trainer_name,
            (SELECT COUNT(*) FROM class_bookings b WHERE b.session_id = cs.id AND b.status IN ('BOOKED','ATTENDED')) AS booked,
            (SELECT COUNT(*) FROM class_bookings b WHERE b.session_id = cs.id AND b.status = 'WAITLIST') AS waitlist
        FROM class_sessions cs JOIN classes c ON c.id = cs.class_id LEFT JOIN trainers t ON t.id = c.trainer_id
        WHERE $where ORDER BY cs.starts_at", $params);
}

/**
 * Book a class session. Returns 'BOOKED' or 'WAITLIST'. Throws RuntimeException with a friendly message.
 */
function book_session(int $userId, int $sessionId): string
{
    $pdo = db();
    $own = !$pdo->inTransaction();
    if ($own) $pdo->beginTransaction();
    try {
        $s = row('SELECT cs.*, c.name, c.capacity, c.elite_only FROM class_sessions cs JOIN classes c ON c.id = cs.class_id WHERE cs.id = ? FOR UPDATE', [$sessionId]);
        if (!$s) throw new RuntimeException('Class not found.');
        if ($s['status'] !== 'SCHEDULED' || strtotime($s['starts_at']) <= time()) throw new RuntimeException('This class has already started or is no longer available.');
        $m = get_membership($userId);
        if (!membership_is_active($m)) throw new RuntimeException('You need an active membership to book classes.');
        if (is_frozen($m)) throw new RuntimeException('Your membership is frozen. Unfreeze it to book classes.');
        if ((int) $s['elite_only'] && $m['plan'] !== 'ELITE') throw new RuntimeException('This class is for Elite members only.');
        if (strtotime($s['starts_at']) > strtotime($m['expiry_date'])) throw new RuntimeException('This class is after your membership expires. Renew first to book it.');

        $existing = row('SELECT * FROM class_bookings WHERE session_id = ? AND user_id = ?', [$sessionId, $userId]);
        if ($existing && in_array($existing['status'], ['BOOKED', 'WAITLIST', 'ATTENDED'], true)) {
            throw new RuntimeException($existing['status'] === 'WAITLIST' ? 'You are already on the waitlist for this class.' : 'You have already booked this class.');
        }
        $booked = (int) val("SELECT COUNT(*) FROM class_bookings WHERE session_id = ? AND status IN ('BOOKED','ATTENDED')", [$sessionId]);
        $status = $booked < (int) $s['capacity'] ? 'BOOKED' : 'WAITLIST';
        if ($existing) {
            update('class_bookings', ['status' => $status, 'created_at' => now()], 'id = ?', [$existing['id']]);
        } else {
            insert('class_bookings', ['session_id' => $sessionId, 'user_id' => $userId, 'status' => $status, 'created_at' => now()]);
        }
        if ($own) $pdo->commit();
    } catch (Throwable $ex) {
        if ($own && $pdo->inTransaction()) $pdo->rollBack();
        throw $ex;
    }
    $when = fmt_date($s['starts_at'], 'D, M j · g:i A');
    if ($status === 'BOOKED') {
        mail_user($userId, "Booked: {$s['name']} — $when", 'Class booked',
            '<p>You are booked for <strong>' . e($s['name']) . '</strong> on <strong>' . e($when) . '</strong>.</p><p>Cancel at least 2 hours before if you can\'t make it, so someone on the waitlist gets your spot.</p>',
            'My classes', 'classes.php?view=mine');
    }
    return $status;
}

/** Member cancels their booking; frees the spot for the first person on the waitlist */
function cancel_booking(int $userId, int $bookingId): void
{
    $b = row('SELECT b.*, cs.starts_at, c.name FROM class_bookings b JOIN class_sessions cs ON cs.id = b.session_id JOIN classes c ON c.id = cs.class_id
              WHERE b.id = ? AND b.user_id = ?', [$bookingId, $userId]);
    if (!$b || !in_array($b['status'], ['BOOKED', 'WAITLIST'], true)) throw new RuntimeException('Booking not found.');
    if ($b['status'] === 'BOOKED' && strtotime($b['starts_at']) - time() < BOOKING_CANCEL_CUTOFF_SECONDS) {
        throw new RuntimeException('Classes can only be cancelled up to 2 hours before they start.');
    }
    update('class_bookings', ['status' => 'CANCELLED'], 'id = ?', [$bookingId]);
    if ($b['status'] === 'BOOKED') promote_waitlist((int) $b['session_id']);
}

/** Move the earliest waitlisted member into a free spot */
function promote_waitlist(int $sessionId): void
{
    $s = row('SELECT cs.*, c.name, c.capacity FROM class_sessions cs JOIN classes c ON c.id = cs.class_id WHERE cs.id = ?', [$sessionId]);
    if (!$s || strtotime($s['starts_at']) <= time()) return;
    $booked = (int) val("SELECT COUNT(*) FROM class_bookings WHERE session_id = ? AND status IN ('BOOKED','ATTENDED')", [$sessionId]);
    if ($booked >= (int) $s['capacity']) return;
    $next = row("SELECT * FROM class_bookings WHERE session_id = ? AND status = 'WAITLIST' ORDER BY created_at, id LIMIT 1", [$sessionId]);
    if (!$next) return;
    update('class_bookings', ['status' => 'BOOKED'], 'id = ?', [$next['id']]);
    $when = fmt_date($s['starts_at'], 'D, M j · g:i A');
    notify((int) $next['user_id'], 'SYSTEM', 'You got a spot!', "A spot opened in {$s['name']} ($when). You're booked.", 'classes.php?view=mine');
    mail_user((int) $next['user_id'], "You're in: {$s['name']}", 'A spot opened up',
        '<p>Good news — you moved off the waitlist and are now booked for <strong>' . e($s['name']) . '</strong> on <strong>' . e($when) . '</strong>.</p>',
        'My classes', 'classes.php?view=mine');
}

// --------------------------------------------
// Personal training
// --------------------------------------------

/** PT sessions this member already used this calendar month (not cancelled) */
/** Free (Elite) PT sessions already used in the calendar month of $date (default: this month) */
function free_pt_used_in_month(int $uid, ?string $date = null): int
{
    $ts = $date ? strtotime($date) : time();
    $start = date('Y-m-01 00:00:00', $ts);
    $end = date('Y-m-01 00:00:00', strtotime('first day of next month', $ts));
    return (int) val("SELECT COUNT(*) FROM pt_sessions WHERE user_id = ? AND is_free = 1 AND status <> 'CANCELLED'
        AND starts_at >= ? AND starts_at < ?", [$uid, $start, $end]);
}

/**
 * Free Elite sessions left for the month of $forDate (default: this month).
 * The member must be Elite and the session must fall inside their paid membership.
 */
function free_pt_left(int $uid, array $m, ?string $forDate = null): int
{
    if ($m['plan'] !== 'ELITE' || !membership_is_active($m)) return 0;
    if ($forDate && strtotime($forDate) > strtotime($m['expiry_date'])) return 0;
    return max(0, ELITE_FREE_PT_PER_MONTH - free_pt_used_in_month($uid, $forDate));
}

/** Why this trainer / time can't be booked, or null */
function pt_slot_problem(int $trainerId, string $startsAt): ?string
{
    $t = row('SELECT * FROM trainers WHERE id = ? AND is_active = 1', [$trainerId]);
    if (!$t) return 'Choose a trainer.';
    $ts = strtotime($startsAt);
    if (!$ts) return 'Choose a valid date and time.';
    if ($ts < time() + 3600) return 'Sessions must be booked at least 1 hour ahead.';
    if ($ts > strtotime('+30 days')) return 'Sessions can be booked up to 30 days ahead.';
    $h = (int) date('G', $ts);
    if ($h < GYM_OPEN_HOUR || $h > GYM_CLOSE_HOUR - 2 || (int) date('i', $ts) !== 0) return 'Choose a full hour between 6:00 AM and 8:00 PM.';
    $clash = val("SELECT id FROM pt_sessions WHERE trainer_id = ? AND starts_at = ? AND status IN ('REQUESTED','CONFIRMED')", [$trainerId, date('Y-m-d H:i:s', $ts)]);
    if ($clash) return $t['name'] . ' is already booked at that time.';
    $classClash = val("SELECT cs.id FROM class_sessions cs JOIN classes c ON c.id = cs.class_id WHERE c.trainer_id = ? AND cs.status = 'SCHEDULED'
        AND cs.starts_at < ? AND cs.ends_at > ?", [$trainerId, date('Y-m-d H:i:s', $ts + 3600), date('Y-m-d H:i:s', $ts)]);
    if ($classClash) return $t['name'] . ' is teaching a class at that time.';
    return null;
}

function create_pt_request(int $uid, int $trainerId, string $startsAt, string $notes, bool $free, ?int $paymentId): int
{
    $id = insert('pt_sessions', ['user_id' => $uid, 'trainer_id' => $trainerId, 'starts_at' => date('Y-m-d H:i:s', strtotime($startsAt)),
        'status' => 'REQUESTED', 'is_free' => $free ? 1 : 0, 'payment_id' => $paymentId, 'notes' => mb_substr($notes, 0, 500), 'created_at' => now()]);
    $trainer = val('SELECT name FROM trainers WHERE id = ?', [$trainerId]);
    notify($uid, 'SYSTEM', 'PT session requested', "Your session with $trainer on " . fmt_datetime($startsAt) . ' is waiting for confirmation.', 'pt.php');
    return $id;
}

/** Staff/admin changes a PT session status; cancelling refunds a paid session */
function set_pt_status(int $ptId, string $status, string $note = ''): void
{
    if (!in_array($status, ['CONFIRMED', 'COMPLETED', 'CANCELLED'], true)) throw new RuntimeException('Invalid status.');
    $p = row('SELECT p.*, t.name AS trainer_name FROM pt_sessions p JOIN trainers t ON t.id = p.trainer_id WHERE p.id = ?', [$ptId]);
    if (!$p) throw new RuntimeException('Session not found.');
    update('pt_sessions', ['status' => $status, 'admin_note' => $note !== '' ? mb_substr($note, 0, 500) : $p['admin_note']], 'id = ?', [$ptId]);
    if ($status === 'CANCELLED' && $p['payment_id']) {
        q("UPDATE membership_payments SET status = 'REFUNDED' WHERE id = ? AND status = 'PAID'", [$p['payment_id']]);
    }
    $when = fmt_datetime($p['starts_at']);
    $msg = [
        'CONFIRMED' => "Your session with {$p['trainer_name']} on $when is confirmed.",
        'COMPLETED' => "Thanks for training with {$p['trainer_name']}!",
        'CANCELLED' => "Your session with {$p['trainer_name']} on $when was cancelled" . ($p['payment_id'] ? ' and refunded' : '') . '.',
    ][$status];
    notify((int) $p['user_id'], 'SYSTEM', 'PT session ' . strtolower($status), $msg . ($note ? " Note: $note" : ''), 'pt.php');
    if ($status !== 'COMPLETED') mail_user((int) $p['user_id'], 'PT session ' . strtolower($status), 'Personal training update', '<p>' . e($msg) . '</p>' . ($note ? '<p>Note: ' . e($note) . '</p>' : ''), 'My sessions', 'pt.php');
}

// --------------------------------------------
// Maintenance — runs at most once an hour (page loads) or via `php cron.php`
// --------------------------------------------

function setting(string $k, ?string $default = null): ?string
{
    $v = val('SELECT v FROM settings WHERE k = ?', [$k]);
    return $v === null ? $default : (string) $v;
}

function set_setting(string $k, string $v): void
{
    q('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
}

/** Returns a summary of what changed */
function maintenance(bool $force = false): array
{
    $last = (int) setting('maintenance_last_run', '0');
    if (!$force && time() - $last < 3600) return [];
    set_setting('maintenance_last_run', (string) time());
    $out = [];

    $out['sessions_created'] = generate_sessions();
    $out['sessions_completed'] = q("UPDATE class_sessions SET status = 'COMPLETED' WHERE status = 'SCHEDULED' AND ends_at < NOW()")->rowCount();

    // Freezes that ended
    $out['freezes_ended'] = q('UPDATE memberships SET frozen_from = NULL, frozen_until = NULL WHERE frozen_until IS NOT NULL AND frozen_until <= NOW()')->rowCount();

    // 3-day expiry reminders (once per expiry date)
    $soon = rows("SELECT m.*, u.full_name FROM memberships m JOIN users u ON u.id = m.user_id
        WHERE m.plan IS NOT NULL AND m.status = 'ACTIVE' AND m.is_suspended = 0
          AND m.expiry_date > NOW() AND m.expiry_date <= DATE_ADD(NOW(), INTERVAL 3 DAY)
          AND (m.reminder_sent_for IS NULL OR m.reminder_sent_for <> m.expiry_date)");
    foreach ($soon as $m) {
        $uid = (int) $m['user_id'];
        notify($uid, 'MEMBERSHIP', 'Membership expiring soon', describe_countdown($m['expiry_date']) . '. Renew to keep your access and class bookings.', 'membership.php');
        mail_user($uid, 'Your ONYX GYM membership ' . strtolower(describe_countdown($m['expiry_date'])), 'Time to renew',
            '<p>Hi ' . e(first_name($m['full_name'])) . ', your <strong>' . e(MEMBERSHIP_PLANS[$m['plan']]['name'] ?? '') . '</strong> membership ends on <strong>' . e(fmt_long($m['expiry_date'])) . '</strong>.</p><p>Renew now so your access and class bookings continue without a gap.</p>',
            'Renew membership', 'membership.php');
        save_membership($uid, ['reminder_sent_for' => $m['expiry_date']]);
    }
    $out['reminders_sent'] = count($soon);

    // Expire lapsed memberships
    $lapsed = rows("SELECT m.*, u.full_name FROM memberships m JOIN users u ON u.id = m.user_id
        WHERE m.plan IS NOT NULL AND m.status = 'ACTIVE' AND m.expiry_date <= NOW()");
    foreach ($lapsed as $m) {
        $uid = (int) $m['user_id'];
        save_membership($uid, ['status' => 'EXPIRED', 'expired_notice_for' => $m['expiry_date']]);
        // Free their upcoming class spots
        foreach (rows("SELECT b.id, b.session_id FROM class_bookings b JOIN class_sessions cs ON cs.id = b.session_id
            WHERE b.user_id = ? AND b.status IN ('BOOKED','WAITLIST') AND cs.starts_at > NOW()", [$uid]) as $b) {
            update('class_bookings', ['status' => 'CANCELLED'], 'id = ?', [$b['id']]);
            promote_waitlist((int) $b['session_id']);
        }
        notify($uid, 'MEMBERSHIP', 'Membership expired', 'Your membership expired on ' . fmt_long($m['expiry_date']) . '. Renew any time to get back in.', 'membership.php');
        mail_user($uid, 'Your ONYX GYM membership has expired', 'We miss you already',
            '<p>Your membership expired on <strong>' . e(fmt_long($m['expiry_date'])) . '</strong>. Renew in one minute and pick up where you left off.</p>',
            'Renew membership', 'membership.php');
    }
    $out['memberships_expired'] = count($lapsed);

    $out['day_passes_expired'] = q("UPDATE day_passes SET status = 'EXPIRED' WHERE status = 'ACTIVE' AND visit_date < CURDATE()")->rowCount();
    $out['pt_completed'] = q("UPDATE pt_sessions SET status = 'COMPLETED' WHERE status = 'CONFIRMED' AND starts_at < DATE_SUB(NOW(), INTERVAL 1 HOUR)")->rowCount();
    $out['intents_cancelled'] = q("UPDATE payment_intents SET status = 'CANCELLED', completed_at = NOW() WHERE status = 'PENDING' AND created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)")->rowCount();
    q('DELETE FROM login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
    q('DELETE FROM password_resets WHERE expires_at < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    return $out;
}
