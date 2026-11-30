<?php
// ============================================
// ONYX GYM — Member dashboard
//   membership card + check-in QR, upcoming classes / PT, visits, points, recent orders
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];

$m = get_membership($uid);
$plan = $m['plan'] ? MEMBERSHIP_PLANS[$m['plan']] : null;
$status = membership_status($m);
$isActive = membership_is_active($m);
$recent = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', [$uid]);
$visitsMonth = (int) val('SELECT COUNT(*) FROM checkins WHERE user_id = ? AND created_at >= ?', [$uid, date('Y-m-01 00:00:00')]);
$lastVisits = rows('SELECT created_at, method FROM checkins WHERE user_id = ? ORDER BY created_at DESC LIMIT 5', [$uid]);
$bookings = rows("SELECT b.id, b.status, cs.starts_at, c.name, c.room, t.name AS trainer_name FROM class_bookings b
    JOIN class_sessions cs ON cs.id = b.session_id JOIN classes c ON c.id = cs.class_id LEFT JOIN trainers t ON t.id = c.trainer_id
    WHERE b.user_id = ? AND b.status IN ('BOOKED','WAITLIST') AND cs.starts_at > NOW() ORDER BY cs.starts_at LIMIT 4", [$uid]);
$nextPt = row("SELECT p.*, t.name AS trainer_name FROM pt_sessions p JOIN trainers t ON t.id = p.trainer_id
    WHERE p.user_id = ? AND p.status IN ('REQUESTED','CONFIRMED') AND p.starts_at > NOW() ORDER BY p.starts_at LIMIT 1", [$uid]);
$activePass = row("SELECT * FROM day_passes WHERE user_id = ? AND status = 'ACTIVE' AND visit_date >= CURDATE() ORDER BY visit_date LIMIT 1", [$uid]);
$freePt = free_pt_left($uid, $m);

$pageTitle = 'Dashboard — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'system';
$needsQr = $plan !== null;
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <h1 class="member-greeting">HELLO,<br/><span id="dash-greeting-name"><?= e(mb_strtoupper(first_name($user['full_name']))) ?></span></h1>
          <?= flash_box('member-msg') ?>

          <div class="dash-grid">
<?php if ($plan): ?>
            <section class="dash-card dash-member-card" aria-labelledby="dash-plan-title">
              <div>
                <h2 id="dash-plan-title">Membership</h2>
                <p class="dash-plan"><?= e(mb_strtoupper($plan['name'])) ?></p>
                <div style="margin-top:0.6rem"><?= membership_status_pill($status) ?></div>
                <div class="dash-member-meta">
                  <span>Member ID <strong><?= e(member_id($uid)) ?></strong></span>
                  <span><?= $status === 'EXPIRED' ? 'Expired' : 'Valid until' ?> <strong><?= fmt_long($m['expiry_date']) ?></strong></span>
<?php if ($status === 'FROZEN'): ?>
                  <span>Frozen until <strong><?= fmt_long($m['frozen_until']) ?></strong></span>
<?php elseif ($isActive): ?>
                  <span><strong><?= days_left($m['expiry_date']) ?></strong> days left</span>
<?php endif; ?>
                </div>
                <div class="mem-actions" style="margin:1rem 0 0">
<?php if (!$isActive || days_left($m['expiry_date']) <= 7): ?>
                  <a href="membership.php" class="member-btn"><?= $isActive ? 'Renew early' : 'Renew now' ?></a>
<?php else: ?>
                  <a href="membership.php" class="member-btn member-btn--ghost">Manage plan</a>
<?php endif; ?>
                </div>
              </div>
              <div class="qr-box" title="Show this at the front desk to check in">
                <div data-qr="<?= e(member_qr_payload($uid)) ?>" data-qr-size="132">QR loads when online.<br />Tell staff your ID.</div>
                <span class="qr-caption"><?= e(member_id($uid)) ?></span>
              </div>
            </section>
<?php else: ?>
            <section class="dash-card">
              <h2>Membership</h2>
              <p style="font-size:1.05rem;margin:0 0 0.5rem;font-weight:600">You don't have a plan yet.</p>
              <p class="text-muted" style="margin:0 0 1rem;font-size:0.88rem">Choose Standard or Elite for 24/7 access and classes — or try us first with a day pass.</p>
              <div class="mem-actions" style="margin:0">
                <a href="membership.php" class="member-btn">Choose a plan</a>
                <a href="day-pass.php" class="member-btn member-btn--ghost">Buy a day pass · ₱<?= number_format(DAY_PASS_PRICE) ?></a>
              </div>
            </section>
<?php endif; ?>

            <section class="dash-card" aria-labelledby="dash-kpi-title">
              <h2 id="dash-kpi-title">This month</h2>
              <div class="dash-kpis">
                <div class="dash-kpi"><p class="k">Visits</p><p class="v"><?= $visitsMonth ?></p></div>
                <div class="dash-kpi"><p class="k">Points</p><p class="v" id="dash-stat-points"><?= number_format((int) $m['loyalty_points']) ?></p></div>
                <div class="dash-kpi"><p class="k"><?= $m['plan'] === 'ELITE' ? 'Free PT left' : 'Total visits' ?></p><p class="v"><?= $m['plan'] === 'ELITE' ? $freePt : (int) $m['visits'] ?></p></div>
              </div>
              <p class="text-muted" style="font-size:0.78rem;margin:0.85rem 0 0">Points are worth ₱1 each at checkout (up to half of your order).</p>
<?php if ($activePass): ?>
              <p style="font-size:0.82rem;margin:0.75rem 0 0">Day pass <a href="day-pass.php?pass=<?= (int) $activePass['id'] ?>" class="auth-inline-link"><?= e($activePass['code']) ?></a> for <?= fmt_long($activePass['visit_date']) ?>.</p>
<?php endif; ?>
            </section>

            <section class="dash-card" aria-labelledby="dash-up-title">
              <h2 id="dash-up-title">Coming up</h2>
<?php if (!$bookings && !$nextPt): ?>
              <p class="text-muted" style="font-size:0.88rem;margin:0 0 1rem">Nothing booked yet.</p>
<?php else: ?>
              <ul class="dash-list">
<?php foreach ($bookings as $b): ?>
                <li>
                  <span><strong><?= e($b['name']) ?></strong><br /><small><?= e($b['trainer_name'] ?? '') ?> · <?= e($b['room']) ?></small></span>
                  <span style="text-align:right"><?= fmt_date($b['starts_at'], 'D M j') ?><br /><small><?= date('g:i A', strtotime($b['starts_at'])) ?><?= $b['status'] === 'WAITLIST' ? ' · waitlist' : '' ?></small></span>
                </li>
<?php endforeach; ?>
<?php if ($nextPt): ?>
                <li>
                  <span><strong>Personal training</strong><br /><small>with <?= e($nextPt['trainer_name']) ?> · <?= e(strtolower($nextPt['status'])) ?></small></span>
                  <span style="text-align:right"><?= fmt_date($nextPt['starts_at'], 'D M j') ?><br /><small><?= date('g:i A', strtotime($nextPt['starts_at'])) ?></small></span>
                </li>
<?php endif; ?>
              </ul>
<?php endif; ?>
              <div class="mem-actions" style="margin:1rem 0 0">
                <a href="classes.php" class="member-btn member-btn--ghost">Book a class</a>
                <a href="pt.php" class="member-btn member-btn--ghost">Book a trainer</a>
              </div>
            </section>

            <section class="dash-card" aria-labelledby="dash-visits-title">
              <h2 id="dash-visits-title">Recent check-ins</h2>
<?php if (!$lastVisits): ?>
              <p class="text-muted" style="font-size:0.88rem;margin:0">No visits yet. Show your QR code at the front desk to check in.</p>
<?php else: ?>
              <ul class="dash-list">
<?php foreach ($lastVisits as $v): ?>
                <li><span><?= fmt_date($v['created_at'], 'l, M j') ?></span><small><?= date('g:i A', strtotime($v['created_at'])) ?> · <?= e(strtolower($v['method'])) ?></small></li>
<?php endforeach; ?>
              </ul>
<?php endif; ?>
            </section>
          </div>

          <div class="member-section-header">
            <p class="member-section-title" style="margin:0">Recent orders</p>
            <a href="member-orders.php" class="member-stat-action">View all</a>
          </div>
<?php if ($recent): ?>
          <div class="order-table-wrap" id="dash-orders-wrap">
            <table class="order-table">
              <thead>
                <tr><th>ID</th><th>Date</th><th>Status</th><th>Shipping</th><th>Total</th><th>Details</th></tr>
              </thead>
              <tbody id="dash-orders-tbody"><?= order_rows_html($recent) ?></tbody>
            </table>
          </div>
<?php else: ?>
          <p id="dash-orders-empty" style="color:var(--text-muted);font-size:0.85rem">No orders yet. <a href="shop.php" style="color:var(--accent)">Browse the shop</a></p>
<?php endif; ?>

          <p class="member-section-title">Quick access</p>
          <div class="member-quick-links">
            <a href="profile.php" class="member-quick-card"><h3>My profile</h3><p>Personal details, address and emergency contact.</p></a>
            <a href="membership.php" class="member-quick-card"><h3>Membership &amp; receipts</h3><p>Renew, upgrade, freeze and download receipts.</p></a>
            <a href="classes.php?view=mine" class="member-quick-card"><h3>My classes</h3><p>See and cancel your class bookings.</p></a>
            <a href="wishlist.php" class="member-quick-card"><h3>Wishlist</h3><p>Gear you saved for later.</p></a>
            <a href="member-refunds.php" class="member-quick-card"><h3>Refund requests</h3><p>Request and track refunds for shop orders.</p></a>
            <a href="member-reports.php" class="member-quick-card"><h3>Report an issue</h3><p>Broken equipment or something that needs attention.</p></a>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
