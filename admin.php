<?php
// ============================================
// ONYX GYM — Owner / front-desk overview
//   Today at a glance: check-ins, classes, money in, what needs attention.
//   Money and stock numbers are shown to the owner only.
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_staff();
$isOwner = $me['role'] === 'ADMIN';

$today = date('Y-m-d 00:00:00');
$monthStart = date('Y-m-01 00:00:00');
$activeSql = "plan IS NOT NULL AND status = 'ACTIVE' AND is_suspended = 0 AND expiry_date > NOW()";

$k = [
    'checkins_today' => (int) val('SELECT COUNT(*) FROM checkins WHERE created_at >= ?', [$today]),
    'checkins_yesterday' => (int) val('SELECT COUNT(*) FROM checkins WHERE created_at >= ? AND created_at < ?', [date('Y-m-d 00:00:00', strtotime('-1 day')), $today]),
    'active' => (int) val("SELECT COUNT(*) FROM memberships WHERE $activeSql"),
    'elite' => (int) val("SELECT COUNT(*) FROM memberships WHERE $activeSql AND plan = 'ELITE'"),
    'mrr' => (float) val("SELECT COALESCE(SUM(CASE plan WHEN 'ELITE' THEN ? ELSE ? END), 0) FROM memberships WHERE $activeSql", [plan_price('ELITE'), plan_price('STANDARD')]),
    'mem_month' => (float) val("SELECT COALESCE(SUM(amount), 0) FROM membership_payments WHERE status = 'PAID' AND created_at >= ?", [$monthStart]),
    'shop_month' => (float) val("SELECT COALESCE(SUM(o.total_amount), 0) FROM orders o LEFT JOIN payments p ON p.order_id = o.id
        WHERE o.status <> 'CANCELLED' AND (p.status IS NULL OR p.status <> 'REFUNDED') AND o.created_at >= ?", [$monthStart]),
    'pending_orders' => (int) val("SELECT COUNT(*) FROM orders WHERE status = 'PENDING'"),
    'pending_refunds' => (int) val("SELECT COUNT(*) FROM refunds WHERE status = 'PENDING'"),
    'pt_requests' => (int) val("SELECT COUNT(*) FROM pt_sessions WHERE status = 'REQUESTED'"),
    'open_reports' => (int) val("SELECT COUNT(*) FROM facility_reports WHERE status <> 'RESOLVED'"),
    'unread' => unread_messages_count(),
];

$todaySessions = session_rows('cs.starts_at >= ? AND cs.starts_at < ?', [$today, date('Y-m-d 00:00:00', strtotime('+1 day'))]);
$expiring = rows("SELECT m.user_id, m.plan, m.expiry_date, u.full_name FROM memberships m JOIN users u ON u.id = m.user_id
    WHERE $activeSql AND m.expiry_date <= DATE_ADD(NOW(), INTERVAL 7 DAY) ORDER BY m.expiry_date LIMIT 6");
$recentCheckins = rows("SELECT c.created_at, c.method, u.full_name, m.plan, d.guest_name FROM checkins c
    LEFT JOIN users u ON u.id = c.user_id LEFT JOIN memberships m ON m.user_id = c.user_id LEFT JOIN day_passes d ON d.id = c.day_pass_id
    ORDER BY c.created_at DESC LIMIT 6");
$lowStock = $isOwner ? rows('SELECT id, name, stock FROM products WHERE is_active = 1 AND stock <= ? ORDER BY stock, name LIMIT 6', [LOW_STOCK_THRESHOLD]) : [];
$activity = $isOwner ? rows('SELECT a.*, u.full_name FROM audit_logs a LEFT JOIN users u ON u.id = a.admin_id ORDER BY a.created_at DESC, a.id DESC LIMIT 6') : [];

$todo = array_filter([
    ['admin-orders.php?status=PENDING', 'Pending orders to process', $k['pending_orders']],
    ['admin-pt.php', 'PT requests to confirm', $k['pt_requests']],
    $isOwner ? ['admin-refunds.php', 'Refund requests', $k['pending_refunds']] : null,
    ['admin-reports.php', 'Open facility reports', $k['open_reports']],
    ['admin-messages.php', 'Unread messages', $k['unread']],
], fn($t) => $t && $t[2] > 0);

$pageTitle = ($isOwner ? 'Owner' : 'Front Desk') . ' Overview — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'system';
require __DIR__ . '/includes/header.php';
$delta = $k['checkins_today'] - $k['checkins_yesterday'];
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker"><?= e(date('l, F j')) ?></span>
              <h1 class="admin-title">GOOD <?= (int) date('G') < 12 ? 'MORNING' : ((int) date('G') < 18 ? 'AFTERNOON' : 'EVENING') ?>, <?= e(mb_strtoupper(first_name($me['full_name']))) ?></h1>
              <p class="admin-desc">Today at ONYX GYM at a glance.</p>
            </header>
            <?= flash_box('admin-msg') ?>

            <div class="ov-grid">
              <a class="ov-kpi ov-kpi--accent" href="checkin.php"><p class="k">Check-ins today</p><p class="v"><?= $k['checkins_today'] ?></p><p class="s"><?= $delta === 0 ? 'same as' : ($delta > 0 ? "+$delta vs" : "$delta vs") ?> yesterday</p></a>
              <a class="ov-kpi" href="admin-memberships.php?filter=ACTIVE"><p class="k">Active members</p><p class="v"><?= $k['active'] ?></p><p class="s"><?= $k['elite'] ?> Elite · <?= $k['active'] - $k['elite'] ?> Standard</p></a>
<?php if ($isOwner): ?>
              <a class="ov-kpi" href="admin-analytics.php"><p class="k">Monthly recurring</p><p class="v"><?= money($k['mrr'], 0) ?></p><p class="s">from active plans</p></a>
              <a class="ov-kpi" href="admin-payments.php"><p class="k">Revenue this month</p><p class="v"><?= money($k['mem_month'] + $k['shop_month'], 0) ?></p><p class="s">memberships <?= money($k['mem_month'], 0) ?> · shop <?= money($k['shop_month'], 0) ?></p></a>
<?php endif; ?>
              <a class="ov-kpi<?= count($expiring) ? ' ov-kpi--warn' : '' ?>" href="admin-memberships.php?filter=EXPIRING"><p class="k">Expiring ≤ 7 days</p><p class="v"><?= count($expiring) ?></p><p class="s">reminders are emailed automatically</p></a>
              <a class="ov-kpi<?= $k['pending_orders'] ? ' ov-kpi--warn' : '' ?>" href="admin-orders.php?status=PENDING"><p class="k">Pending orders</p><p class="v"><?= $k['pending_orders'] ?></p><p class="s">waiting to be processed</p></a>
            </div>

            <div class="ov-cols">
              <section class="ov-panel" aria-labelledby="ov-classes">
                <div class="ov-panel-hd"><h2 id="ov-classes">Today's classes</h2><a href="admin-classes.php">Manage →</a></div>
<?php if (!$todaySessions): ?>
                <p class="ov-empty">No classes scheduled today.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($todaySessions as $s): $fill = min(100, (int) round((int) $s['booked'] / max(1, (int) $s['capacity']) * 100)); ?>
                  <li>
                    <span><strong><?= date('g:i A', strtotime($s['starts_at'])) ?></strong> <?= e($s['name']) ?><br /><span class="muted"><?= e($s['trainer_name'] ?? 'TBA') ?> · <?= e($s['room']) ?><?= $s['status'] === 'COMPLETED' ? ' · done' : '' ?></span></span>
                    <span style="display:flex;align-items:center;gap:0.5rem"><span class="muted"><?= (int) $s['booked'] ?>/<?= (int) $s['capacity'] ?><?= (int) $s['waitlist'] ? ' +' . (int) $s['waitlist'] : '' ?></span><span class="ov-bar" aria-hidden="true"><span style="width:<?= $fill ?>%"></span></span></span>
                  </li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>

              <section class="ov-panel" aria-labelledby="ov-todo">
                <div class="ov-panel-hd"><h2 id="ov-todo">Needs attention</h2></div>
<?php if (!$todo): ?>
                <p class="ov-empty">All caught up. Nothing waiting.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($todo as [$href, $label, $n]): ?>
                  <li><a href="<?= e($href) ?>" style="color:inherit"><?= e($label) ?></a><span class="chip chip--warn"><?= $n ?></span></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>

              <section class="ov-panel" aria-labelledby="ov-checkins">
                <div class="ov-panel-hd"><h2 id="ov-checkins">Latest check-ins</h2><a href="checkin.php">Front desk →</a></div>
<?php if (!$recentCheckins): ?>
                <p class="ov-empty">No check-ins yet.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($recentCheckins as $c): ?>
                  <li><span><?= e($c['full_name'] ?? ($c['guest_name'] . ' (day pass)')) ?><?= $c['plan'] ? ' <span class="chip">' . e(MEMBERSHIP_PLANS[$c['plan']]['name'] ?? '') . '</span>' : '' ?></span><span class="muted"><?= e(time_ago($c['created_at'])) ?></span></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>

              <section class="ov-panel" aria-labelledby="ov-expiring">
                <div class="ov-panel-hd"><h2 id="ov-expiring">Expiring soon</h2><a href="admin-memberships.php?filter=EXPIRING">All →</a></div>
<?php if (!$expiring): ?>
                <p class="ov-empty">No memberships expire in the next 7 days.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($expiring as $x): ?>
                  <li><a href="admin-memberships.php?manage=<?= (int) $x['user_id'] ?>" style="color:inherit"><?= e($x['full_name']) ?></a><span class="muted"><?= e(MEMBERSHIP_PLANS[$x['plan']]['name']) ?> · <?= e(describe_countdown($x['expiry_date'])) ?></span></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>

<?php if ($isOwner): ?>
              <section class="ov-panel" aria-labelledby="ov-stock">
                <div class="ov-panel-hd"><h2 id="ov-stock">Low stock</h2><a href="admin-inventory.php">Inventory →</a></div>
<?php if (!$lowStock): ?>
                <p class="ov-empty">Everything is well stocked.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($lowStock as $p): ?>
                  <li><a href="admin-inventory.php?stock=<?= (int) $p['id'] ?>" style="color:inherit"><?= e($p['name']) ?></a><span class="chip <?= (int) $p['stock'] === 0 ? 'chip--danger' : 'chip--warn' ?>"><?= (int) $p['stock'] === 0 ? 'Out' : (int) $p['stock'] . ' left' ?></span></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>

              <section class="ov-panel" aria-labelledby="ov-activity">
                <div class="ov-panel-hd"><h2 id="ov-activity">Recent activity</h2><a href="admin-audit.php">Audit log →</a></div>
<?php if (!$activity): ?>
                <p class="ov-empty">No activity yet.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($activity as $a): ?>
                  <li><span><?= e($a['description']) ?><br /><span class="muted"><?= e($a['full_name'] ?? 'System') ?></span></span><span class="muted"><?= e(time_ago($a['created_at'])) ?></span></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>
<?php endif; ?>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
