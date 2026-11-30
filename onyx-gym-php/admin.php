<?php
require __DIR__ . '/includes/functions.php';
require_admin();

$stats = [
    'products' => (int) val('SELECT COUNT(*) FROM products'),
    'customers' => (int) val("SELECT COUNT(*) FROM users WHERE role = 'CUSTOMER'"),
    'orders' => (int) val('SELECT COUNT(*) FROM orders'),
    'pending' => (int) val("SELECT COUNT(*) FROM orders WHERE status = 'PENDING'"),
];

$pageTitle = 'Admin — TITAN / ONYX';
$pageCss = ['css/admin.css'];
$footer = 'system';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Control Center</span>
              <h1 class="admin-title">ADMIN OVERVIEW</h1>
              <p class="admin-desc">Manage inventory, customers, orders, and system activity.</p>
            </header>

            <div class="admin-stats" id="admin-stats">
              <div class="admin-stat-card">
                <p class="admin-stat-label">Products</p>
                <p class="admin-stat-value accent" id="stat-products"><?= $stats['products'] ?></p>
              </div>
              <div class="admin-stat-card">
                <p class="admin-stat-label">Customers</p>
                <p class="admin-stat-value" id="stat-customers"><?= $stats['customers'] ?></p>
              </div>
              <div class="admin-stat-card">
                <p class="admin-stat-label">Orders</p>
                <p class="admin-stat-value" id="stat-orders"><?= $stats['orders'] ?></p>
              </div>
              <div class="admin-stat-card">
                <p class="admin-stat-label">Pending Orders</p>
                <p class="admin-stat-value" id="stat-pending"><?= $stats['pending'] ?></p>
              </div>
            </div>

            <p class="dash-section-title" style="margin-top:0">Quick Access</p>
            <div class="admin-quick-links">
              <a href="admin-analytics.php" class="admin-quick-card">
                <h3>Analytics</h3>
                <p>Revenue, profit, order volume, and product performance charts.</p>
              </a>
              <a href="admin-inventory.php" class="admin-quick-card">
                <h3>Inventory</h3>
                <p>Add, edit, and remove products from the shop catalog.</p>
              </a>
              <a href="admin-customers.php" class="admin-quick-card">
                <h3>Customers</h3>
                <p>Manage user accounts, roles, and discount types.</p>
              </a>
              <a href="admin-memberships.php" class="admin-quick-card">
                <h3>Memberships</h3>
                <p>Activate, edit, renew, suspend, and remove member plans in detail.</p>
              </a>
              <a href="admin-orders.php" class="admin-quick-card">
                <h3>Orders</h3>
                <p>Review and update order fulfillment status.</p>
              </a>
              <a href="admin-audit.php" class="admin-quick-card">
                <h3>Audit Logs</h3>
                <p>View admin activity and system change history.</p>
              </a>
              <a href="admin-profile.php" class="admin-quick-card">
                <h3>Admin Account</h3>
                <p>Manage admin profiles and staff accounts.</p>
              </a>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
