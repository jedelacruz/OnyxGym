<?php
// ============================================
// ONYX GYM — Class schedule (public) + booking (members)
//   ?day=YYYY-MM-DD   show one day (default: next 7 days)
//   ?view=mine        my bookings
//   POST action=book    session_id   → BOOKED or WAITLIST (see book_session())
//   POST action=cancel  booking_id   → frees the spot, promotes the waitlist
// ============================================
require __DIR__ . '/includes/functions.php';
$user = current_user();
$isMember = $user && $user['role'] === 'CUSTOMER';

if (is_post()) {
    verify_csrf();
    if (!$user) redirect('login.php?redirect=classes.php');
    if (!$isMember) redirect(home_for($user));
    $back = safe_next(post('back'), 'classes.php');
    try {
        if (post('action') === 'book') {
            $status = book_session((int) $user['id'], (int) post('session_id'));
            flash('success', $status === 'BOOKED' ? 'Booked! See you there. A confirmation was emailed to you.' : 'The class is full, so you are on the waitlist. We\'ll notify you if a spot opens.');
        } elseif (post('action') === 'cancel') {
            cancel_booking((int) $user['id'], (int) post('booking_id'));
            flash('success', 'Booking cancelled.');
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect($back);
}

$view = $isMember && get('view') === 'mine' ? 'mine' : 'all';
$day = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('day')) ? get('day') : null;
$from = $day ? "$day 00:00:00" : date('Y-m-d H:i:s');
$to = $day ? date('Y-m-d 00:00:00', strtotime("$day +1 day")) : date('Y-m-d 00:00:00', strtotime('+8 days'));
$sessions = session_rows("cs.starts_at >= ? AND cs.starts_at < ? AND cs.status <> 'CANCELLED'", [$from, $to]);

$mine = [];
$m = null;
if ($isMember) {
    $m = get_membership((int) $user['id']);
    foreach (rows("SELECT b.* FROM class_bookings b JOIN class_sessions cs ON cs.id = b.session_id WHERE b.user_id = ? AND cs.starts_at >= ?", [$user['id'], date('Y-m-d 00:00:00', strtotime('-1 day'))]) as $b) {
        $mine[(int) $b['session_id']] = $b;
    }
}
if ($view === 'mine') {
    $sessions = session_rows("cs.id IN (SELECT session_id FROM class_bookings WHERE user_id = ? AND status IN ('BOOKED','WAITLIST','ATTENDED')) AND cs.starts_at >= ?",
        [$user['id'], date('Y-m-d 00:00:00', strtotime('-14 days'))]);
    $sessions = array_reverse($sessions);
}

$byDay = [];
foreach ($sessions as $s) $byDay[substr($s['starts_at'], 0, 10)][] = $s;
$selfUrl = 'classes.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');

$pageTitle = 'Class Schedule — ONYX GYM';
$pageCss = ['css/member.css'];
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="section-padding page-hero text-center page-hero--compact">
          <div class="page-intro text-center">
            <span class="page-kicker">Group classes</span>
            <h1 class="page-title"><?= $view === 'mine' ? 'MY CLASSES' : 'SCHEDULE' ?></h1>
            <p class="text-muted page-lead">Coached classes are included in every membership. Book up to <?= SESSIONS_AHEAD_DAYS ?> days ahead; cancel up to 2 hours before.</p>
          </div>
        </section>

        <div class="sched-wrap">
          <?= flash_box('member-msg') ?>
<?php if (!$user): ?>
          <p class="mem-alert mem-alert--info"><a href="login.php?redirect=classes.php" class="auth-inline-link">Log in</a> or <a href="register.php" class="auth-inline-link">join</a> to book a class. Visiting once? Buy a <a href="day-pass.php" class="auth-inline-link">day pass</a>.</p>
<?php elseif ($isMember && !membership_is_active($m)): ?>
          <p class="mem-alert mem-alert--warn">You need an active membership to book. <a href="membership.php" class="auth-inline-link">Choose or renew a plan</a>.</p>
<?php endif; ?>

          <div class="sched-filters">
            <nav class="sched-tabs" aria-label="Pick a day">
              <a href="classes.php"<?= !$day && $view === 'all' ? ' class="is-active"' : '' ?>>Next 7 days</a>
<?php for ($i = 0; $i < 7; $i++): $d = date('Y-m-d', strtotime("+$i days")); ?>
              <a href="classes.php?day=<?= $d ?>"<?= $day === $d ? ' class="is-active"' : '' ?>><?= $i === 0 ? 'Today' : ($i === 1 ? 'Tomorrow' : date('D j', strtotime($d))) ?></a>
<?php endfor; ?>
<?php if ($isMember): ?>
              <a href="classes.php?view=mine"<?= $view === 'mine' ? ' class="is-active"' : '' ?>>My bookings</a>
<?php endif; ?>
            </nav>
          </div>

<?php if (!$byDay): ?>
          <div class="empty-state">
            <h3><?= $view === 'mine' ? 'No bookings yet' : 'No classes on this day' ?></h3>
            <p><?= $view === 'mine' ? 'Pick a class from the schedule to book your first one.' : 'Try another day.' ?></p>
            <a href="classes.php" class="member-btn">See the schedule</a>
          </div>
<?php endif; ?>

<?php foreach ($byDay as $date => $list): ?>
          <section class="sched-day" aria-label="<?= e(fmt_long($date)) ?>">
            <h2 class="sched-day-title"><strong><?= $date === date('Y-m-d') ? 'Today' : e(date('l', strtotime($date))) ?></strong> · <?= e(date('F j', strtotime($date))) ?></h2>
            <div class="sched-list">
<?php foreach ($list as $s):
    $b = $mine[(int) $s['id']] ?? null;
    $left = max(0, (int) $s['capacity'] - (int) $s['booked']);
    $fill = min(100, (int) round((int) $s['booked'] / max(1, (int) $s['capacity']) * 100));
    $past = strtotime($s['starts_at']) <= time();
    $bStatus = $b['status'] ?? null; ?>
              <article class="sched-item">
                <p class="sched-time"><?= date('g:i A', strtotime($s['starts_at'])) ?><small><?= (int) $s['duration_min'] ?> min</small></p>
                <div>
                  <p class="sched-name"><?= e($s['name']) ?> <?= (int) $s['elite_only'] ? '<span class="chip chip--accent">Elite only</span>' : '' ?></p>
                  <p class="sched-meta"><?= e($s['trainer_name'] ?? 'Coach TBA') ?> · <?= e($s['room']) ?> · <?= (int) $s['booked'] ?>/<?= (int) $s['capacity'] ?> booked<?= (int) $s['waitlist'] ? ' · ' . (int) $s['waitlist'] . ' waiting' : '' ?></p>
                  <div class="sched-cap" aria-hidden="true"><span style="width:<?= $fill ?>%"></span></div>
                </div>
                <div class="sched-action">
<?php if ($bStatus === 'ATTENDED'): ?>
                  <span class="chip chip--ok">Attended</span>
<?php elseif ($past): ?>
                  <span class="chip"><?= $bStatus === 'BOOKED' ? 'Booked · finished' : 'Finished' ?></span>
<?php elseif (in_array($bStatus, ['BOOKED', 'WAITLIST'], true)): ?>
                  <form method="post" data-confirm="Cancel your <?= $bStatus === 'WAITLIST' ? 'waitlist spot' : 'booking' ?> for <?= e($s['name']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel" />
                    <input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>" />
                    <input type="hidden" name="back" value="<?= e($selfUrl) ?>" />
                    <span class="chip <?= $bStatus === 'BOOKED' ? 'chip--ok' : 'chip--warn' ?>" style="margin-right:0.4rem"><?= $bStatus === 'BOOKED' ? 'Booked' : 'Waitlist' ?></span>
                    <button type="submit" class="member-btn member-btn--ghost" style="padding:0.45rem 0.9rem;font-size:0.7rem">Cancel</button>
                  </form>
<?php elseif ($isMember): ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="book" />
                    <input type="hidden" name="session_id" value="<?= (int) $s['id'] ?>" />
                    <input type="hidden" name="back" value="<?= e($selfUrl) ?>" />
                    <button type="submit" class="member-btn" style="padding:0.5rem 1rem;font-size:0.72rem"<?= (int) $s['elite_only'] && ($m['plan'] ?? '') !== 'ELITE' ? ' disabled title="Elite members only"' : '' ?>><?= $left === 0 ? 'Join waitlist' : 'Book' ?></button>
                  </form>
<?php elseif (!$user): ?>
                  <a href="login.php?redirect=classes.php" class="member-btn member-btn--ghost" style="padding:0.5rem 1rem;font-size:0.72rem">Log in to book</a>
<?php else: ?>
                  <span class="chip"><?= $left ?> left</span>
<?php endif; ?>
                </div>
              </article>
<?php endforeach; ?>
            </div>
          </section>
<?php endforeach; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
