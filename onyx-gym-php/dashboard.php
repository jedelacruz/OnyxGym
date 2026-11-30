<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];

// "Renew" link on the membership tier card (same as renewMembership() before)
if (is_post() && post('action') === 'renew') {
    verify_csrf();
    $m = get_membership($uid);
    if (!$m['plan']) redirect('membership.php');
    renew_membership($uid);
    flash('success', 'Membership renewed for another 30 days.');
    redirect('dashboard.php');
}

$m = get_membership($uid);
$plan = $m['plan'] ? MEMBERSHIP_PLANS[$m['plan']] : null;
$hasActive = $m['plan'] && $m['status'] === 'ACTIVE';
$isActive = membership_is_active($m);
$recent = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 5', [$uid]);
$address = $user['address'] ? trim($user['address'] . ', ' . ($user['city'] ?? '') . ' ' . ($user['province'] ?? '')) : 'No address saved';
$statusLabel = membership_status($m);

$pageTitle = 'Dashboard — TITAN / ONYX';
$pageCss = ['css/member.css'];
$footer = 'system';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="member-wrap">
          <h1 class="member-greeting">HELLO,<br/><span id="dash-greeting-name"><?= e(mb_strtoupper($user['full_name'])) ?></span></h1>
          <?= flash_box('member-msg') ?>

          <div class="member-stats" id="dash-user-stats">
            <div class="member-stat-card">
              <p class="member-stat-label">Membership</p>
              <p class="member-stat-value accent" id="dash-stat-membership"><?= e($plan ? mb_strtoupper($plan['name']) : 'NONE') ?></p>
            </div>
            <div class="member-stat-card">
              <p class="member-stat-label">Loyalty Points</p>
              <p class="member-stat-value" id="dash-stat-points"><?= number_format((int) $m['loyalty_points']) ?></p>
            </div>
            <div class="member-stat-card">
              <p class="member-stat-label">Address</p>
              <p class="dash-address-text" id="dash-stat-address" style="font-size:0.8rem;margin:0"><?= e($address) ?></p>
              <a href="profile-edit.php" class="member-stat-action">Edit</a>
            </div>
          </div>

<?php if (!$hasActive): ?>
          <div id="no-membership" class="member-empty-cta">
            <h2>No Active Membership</h2>
            <p>Join the Circle and unlock full access to TITAN / ONYX facilities.</p>
            <a href="membership.php" class="member-btn">Choose a Plan</a>
          </div>
<?php else: ?>
          <div id="membership-dashboard">
            <div class="member-stats">
              <div class="member-stat-card">
                <p class="member-stat-label">Membership Tier</p>
                <p class="member-stat-value accent" id="stat-tier"><?= e(mb_strtoupper($plan['name'])) ?></p>
                <form method="post" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="renew" />
                  <button type="submit" class="member-stat-action" id="stat-renew" style="background:none;border:none;padding:0;cursor:pointer;font:inherit">Renew</button>
                </form>
              </div>
              <div class="member-stat-card">
                <p class="member-stat-label">Days Left</p>
                <p class="member-stat-value" id="stat-days"><?= days_left($m['expiry_date']) ?></p>
              </div>
              <div class="member-stat-card">
                <p class="member-stat-label">Total Visits</p>
                <p class="member-stat-value" id="stat-visits"><?= (int) $m['visits'] ?></p>
              </div>
            </div>

            <div class="member-section-header">
              <p class="member-section-title" style="margin:0">Membership Details</p>
            </div>
            <table class="member-details-table">
              <tbody>
                <tr><th>Membership Tier</th><td id="detail-tier"><?= e(mb_strtoupper($plan['name'])) ?></td></tr>
                <tr><th>Status</th><td id="detail-status">
<?php if ($statusLabel === 'SUSPENDED'): ?>
                  <span class="member-badge member-badge--inactive">Suspended</span>
<?php elseif ($isActive): ?>
                  <span class="member-badge member-badge--active">Active</span>
<?php else: ?>
                  <span class="member-badge member-badge--inactive">Inactive</span>
<?php endif; ?>
                </td></tr>
                <tr><th>Joined Date</th><td id="detail-joined"><?= fmt_long($m['joined_date']) ?></td></tr>
                <tr><th>Expiry Date</th><td id="detail-expiry"><?= fmt_long($m['expiry_date']) ?></td></tr>
                <tr><th>Monthly Rate</th><td id="detail-rate"><?= plan_price_label($m['plan']) ?></td></tr>
              </tbody>
            </table>
          </div>
<?php endif; ?>

          <div class="member-section-header" style="margin-top:2.5rem">
            <p class="member-section-title" style="margin:0">Recent Orders</p>
            <a href="member-orders.php" class="member-stat-action">View All</a>
          </div>
<?php if ($recent): ?>
          <div class="order-table-wrap" id="dash-orders-wrap">
            <table class="order-table">
              <thead>
                <tr><th>ID</th><th>Date</th><th>Status</th><th>Shipping</th><th>Order</th><th>Details</th></tr>
              </thead>
              <tbody id="dash-orders-tbody"><?= order_rows_html($recent) ?></tbody>
            </table>
          </div>
<?php else: ?>
          <p id="dash-orders-empty" style="color:var(--text-muted);font-size:0.85rem">No orders yet. <a href="shop.php" style="color:var(--accent)">Shop now</a></p>
<?php endif; ?>

          <p class="member-section-title">Quick Access</p>
          <div class="member-quick-links">
            <a href="profile.php" class="member-quick-card">
              <h3>My Profile</h3>
              <p>View and edit your personal information.</p>
            </a>
            <a href="member-cart.php" class="member-quick-card">
              <h3>My Cart</h3>
              <p>Review items and checkout from the shop.</p>
            </a>
            <a href="member-orders.php" class="member-quick-card">
              <h3>Order History</h3>
              <p>Track your shop orders and status.</p>
            </a>
            <a href="account-settings.php" class="member-quick-card">
              <h3>Account Settings</h3>
              <p>Password, security, and preferences.</p>
            </a>
            <a href="member-refunds.php" class="member-quick-card">
              <h3>Refund Requests</h3>
              <p>Submit and track refunds for your orders.</p>
            </a>
            <a href="member-reports.php" class="member-quick-card">
              <h3>Report an Issue</h3>
              <p>Tell us about broken equipment or facilities that need attention.</p>
            </a>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
