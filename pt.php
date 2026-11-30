<?php
// ============================================
// ONYX GYM — Personal training (members)
//   Request a 1-hour session with a coach. Elite: free allowance this month, otherwise ₱1,000 via ONYX Pay.
//   Staff confirm / complete / cancel in admin-pt.php. Members can cancel a request until 12 hours before.
//   ?trainer=ID preselects a coach.
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];
$m = get_membership($uid);
$trainers = rows('SELECT * FROM trainers WHERE is_active = 1 ORDER BY name');
$f = ['trainer_id' => (int) get('trainer'), 'date' => date('Y-m-d', strtotime('+1 day')), 'hour' => '17', 'notes' => ''];
$error = '';

if (is_post()) {
    verify_csrf();
    if (post('action') === 'request') {
        $f = ['trainer_id' => (int) post('trainer_id'), 'date' => post('date'), 'hour' => post('hour'), 'notes' => mb_substr(post('notes'), 0, 500)];
        $startsAt = $f['date'] . ' ' . str_pad((string) (int) $f['hour'], 2, '0', STR_PAD_LEFT) . ':00:00';
        if (!membership_is_active($m) || (int) $m['is_suspended']) {
            $error = 'You need an active membership to book personal training.';
        } elseif (is_frozen($m)) {
            $error = 'Your membership is frozen. Unfreeze it to book.';
        } elseif (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['date'])) {
            $error = 'Choose a date.';
        } elseif ($problem = pt_slot_problem($f['trainer_id'], $startsAt)) {
            $error = $problem;
        } elseif (free_pt_left($uid, $m, $startsAt) > 0) {
            create_pt_request($uid, $f['trainer_id'], $startsAt, $f['notes'], true, null);
            flash('success', 'Requested! This uses one of your free Elite sessions. We\'ll confirm shortly.');
            redirect('pt.php');
        } else {
            $trainer = val('SELECT name FROM trainers WHERE id = ?', [$f['trainer_id']]);
            $token = create_intent($uid, 'PT_SESSION', "PT with $trainer · " . fmt_date($startsAt, 'D M j, g:i A'), PT_SESSION_PRICE,
                ['trainer_id' => $f['trainer_id'], 'starts_at' => $startsAt, 'notes' => $f['notes'], 'back' => 'pt.php']);
            go_pay($token);
        }
    } elseif (post('action') === 'cancel') {
        $p = row("SELECT * FROM pt_sessions WHERE id = ? AND user_id = ? AND status IN ('REQUESTED','CONFIRMED')", [(int) post('pt_id'), $uid]);
        if (!$p) {
            flash('error', 'Session not found.');
        } elseif (strtotime($p['starts_at']) - time() < 12 * 3600) {
            flash('error', 'Sessions can be cancelled up to 12 hours before. Please call the front desk.');
        } else {
            set_pt_status((int) $p['id'], 'CANCELLED', 'Cancelled by member');
            flash('success', 'Session cancelled' . ($p['payment_id'] ? ' and refunded to your original payment method.' : '. Your free session is available again.'));
        }
        redirect('pt.php');
    }
}

$sessions = rows('SELECT p.*, t.name AS trainer_name FROM pt_sessions p JOIN trainers t ON t.id = p.trainer_id WHERE p.user_id = ? ORDER BY p.starts_at DESC LIMIT 20', [$uid]);
$freeLeft = free_pt_left($uid, $m);
$statusChip = ['REQUESTED' => 'chip--warn', 'CONFIRMED' => 'chip--ok', 'COMPLETED' => 'chip--accent', 'CANCELLED' => 'chip--danger'];

$pageTitle = 'Personal Training — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="dashboard.php" class="member-back-link">← Dashboard</a>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2.25rem);margin-bottom:0.5rem">PERSONAL TRAINING</h1>
          <p class="text-muted" style="margin:0 0 1.5rem">1-hour sessions with a coach.
            <?= $m['plan'] === 'ELITE' ? "You have <strong style=\"color:var(--accent)\">$freeLeft</strong> free Elite session" . ($freeLeft === 1 ? '' : 's') . ' left this month.' : '₱' . number_format(PT_SESSION_PRICE) . ' per session — Elite members get ' . ELITE_FREE_PT_PER_MONTH . ' free every month.' ?></p>
          <?= $error ? '<div class="member-msg error" role="alert">' . e($error) . '</div>' : flash_box('member-msg') ?>

<?php if (!membership_is_active($m)): ?>
          <div class="member-empty-cta">
            <h2>Membership needed</h2>
            <p>Personal training is for members. Pick a plan to start.</p>
            <a href="membership.php" class="member-btn">Choose a plan</a>
          </div>
<?php else: ?>
          <form method="post" class="pt-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="request" />
            <div>
              <label for="pt-trainer">Coach</label>
              <select id="pt-trainer" name="trainer_id" required>
                <option value="">Choose a coach</option>
<?php foreach ($trainers as $t): ?>
                <option value="<?= (int) $t['id'] ?>"<?= (int) $f['trainer_id'] === (int) $t['id'] ? ' selected' : '' ?>><?= e($t['name']) ?> — <?= e($t['specialty']) ?></option>
<?php endforeach; ?>
              </select>
            </div>
            <div class="pt-row">
              <div>
                <label for="pt-date">Date</label>
                <input id="pt-date" type="date" name="date" required value="<?= e($f['date']) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" />
              </div>
              <div>
                <label for="pt-hour">Time</label>
                <select id="pt-hour" name="hour">
<?php for ($h = GYM_OPEN_HOUR; $h <= GYM_CLOSE_HOUR - 2; $h++): ?>
                  <option value="<?= $h ?>"<?= (int) $f['hour'] === $h ? ' selected' : '' ?>><?= date('g:00 A', mktime($h, 0)) ?></option>
<?php endfor; ?>
                </select>
              </div>
            </div>
            <div>
              <label for="pt-notes">Goals or notes (optional)</label>
              <textarea id="pt-notes" name="notes" rows="3" maxlength="500" placeholder="e.g. improve squat depth, return from a knee injury"><?= e($f['notes']) ?></textarea>
            </div>
            <div>
              <button type="submit" class="member-btn" data-once><?= $m['plan'] === 'ELITE' ? 'Request session' : 'Continue to payment · ₱' . number_format(PT_SESSION_PRICE) ?></button>
<?php if ($m['plan'] === 'ELITE'): ?>
              <small class="field-hint">Uses one of your <?= ELITE_FREE_PT_PER_MONTH ?> free sessions for that month if any are left; otherwise you'll pay ₱<?= number_format(PT_SESSION_PRICE) ?>.</small>
<?php endif; ?>
            </div>
          </form>
<?php endif; ?>

          <p class="member-section-title" style="margin-top:2.5rem">My sessions</p>
<?php if (!$sessions): ?>
          <p class="text-muted" style="font-size:0.88rem">No sessions yet.</p>
<?php else: ?>
          <div class="member-table-wrap">
            <table class="member-table">
              <thead><tr><th>When</th><th>Coach</th><th>Status</th><th>Paid</th><th>Coach notes</th><th></th></tr></thead>
              <tbody>
<?php foreach ($sessions as $s): ?>
                <tr>
                  <td><?= fmt_date($s['starts_at'], 'D, M j · g:i A') ?></td>
                  <td><?= e($s['trainer_name']) ?></td>
                  <td><span class="chip <?= $statusChip[$s['status']] ?? '' ?>"><?= e(strtolower($s['status'])) ?></span></td>
                  <td><?= (int) $s['is_free'] ? 'Free (Elite)' : ($s['payment_id'] ? '<a href="receipt.php?id=' . (int) $s['payment_id'] . '" class="order-detail-link">' . money(PT_SESSION_PRICE, 0) . '</a>' : '—') ?></td>
                  <td style="white-space:normal;max-width:16rem;font-size:0.78rem"><?= e($s['admin_note'] ?? '') ?></td>
                  <td>
<?php if (in_array($s['status'], ['REQUESTED', 'CONFIRMED'], true) && strtotime($s['starts_at']) > time()): ?>
                    <form method="post" data-confirm="Cancel this session?">
                      <?= csrf_field() ?><input type="hidden" name="action" value="cancel" /><input type="hidden" name="pt_id" value="<?= (int) $s['id'] ?>" />
                      <button type="submit" class="order-cancel-btn">Cancel</button>
                    </form>
<?php endif; ?>
                  </td>
                </tr>
<?php endforeach; ?>
              </tbody>
            </table>
          </div>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
