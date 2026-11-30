<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$m = get_membership((int) $user['id']);
$plan = $m['plan'] ? MEMBERSHIP_PLANS[$m['plan']] : null;
$addr = array_filter([$user['address'], $user['city'], $user['province'], $user['zip_code']]);
$orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$user['id']]);
$status = membership_status($m);

$fields = [
    'Full Name' => e($user['full_name']),
    'Member ID' => e(member_id($user['id'])),
    'Email Address' => e($user['email']),
    'Contact Number' => e($user['phone'] ?: '—'),
    'Address' => e($addr ? implode(', ', $addr) : '—'),
    'Gender' => e($user['gender'] ?: '—'),
    'Date of Birth' => e($user['date_of_birth'] ? fmt_long($user['date_of_birth']) : '—'),
    'Membership Type' => e($plan ? $plan['name'] : 'None'),
    'Joined Date' => e(fmt_long($m['joined_date'] ?: $user['created_at'])),
    'Membership Status' => $status === 'ACTIVE'
        ? '<span class="member-badge member-badge--active">Active</span>'
        : '<span class="member-badge member-badge--inactive">' . ($status === 'SUSPENDED' ? 'Suspended' : 'Inactive') . '</span>',
];

$pageTitle = 'Profile — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="dashboard.php" class="member-back-link">← Back to Dashboard</a>
          <p class="member-breadcrumb">Member / <span>Profile</span></p>
          <div class="member-section-header">
            <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin:0">PROFILE INFORMATION</h1>
            <a href="profile-edit.php" class="member-btn member-btn--sm">Edit Profile</a>
          </div>
          <?= flash_box('member-msg') ?>

          <div id="profile-content">
            <div class="member-profile-grid" id="profile-grid">
<?php foreach ($fields as $label => $value): ?>
              <div class="member-profile-field">
                <label><?= e($label) ?></label>
                <p><?= $value ?></p>
              </div>
<?php endforeach; ?>
            </div>

            <div class="member-section-header" style="margin-top:2.5rem">
              <p class="member-section-title" style="margin:0">My Orders</p>
            </div>
<?php if ($orders): ?>
            <div class="order-table-wrap" id="profile-orders-wrap">
              <table class="order-table">
                <thead>
                  <tr><th>ID</th><th>Date</th><th>Status</th><th>Shipping</th><th>Total</th><th>Details</th></tr>
                </thead>
                <tbody id="profile-orders-tbody"><?= order_rows_html($orders) ?></tbody>
              </table>
            </div>
<?php else: ?>
            <div id="profile-orders-empty" class="shop-empty-state">
              <p>No orders yet.</p>
              <a href="shop.php" class="member-btn" style="margin-top:1rem">Start Shopping</a>
            </div>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
