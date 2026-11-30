<?php
// ============================================
// ONYX GYM — Admin analytics
//   ?period=7|30|90|all   ?view=overview|revenue|orders|products|customers
// All numbers are calculated here in PHP; Chart.js only draws them.
//
// Revenue = shop orders (not cancelled / refunded) + membership & service payments (PAID)
// Profit  = shop: (subtotal − discounts) − product cost   +   memberships/services: amount ex-VAT
//           (shipping and VAT are pass-through, so they're not profit)
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$period = in_array(get('period'), ['7', '30', '90', 'all'], true) ? get('period') : '30';
$views = [
    'overview' => ['Overview', 'KPIs &amp; summary charts'],
    'revenue' => ['Revenue', 'Shop vs membership, profit'],
    'orders' => ['Orders', 'Volume &amp; status breakdown'],
    'products' => ['Products', 'Top earners by revenue'],
    'customers' => ['Customers', 'Top 6 spend breakdown'],
];
$view = isset($views[get('view')]) ? get('view') : 'overview';
$link = fn(array $p) => 'admin-analytics.php?' . http_build_query(array_merge(['period' => $period, 'view' => $view], $p));

// ---- Data for the selected period ----
$start = $period === 'all' ? null : date('Y-m-d 00:00:00', strtotime('-' . ((int) $period - 1) . ' days'));
$w = $start ? ' AND o.created_at >= ?' : '';
$args = $start ? [$start] : [];
$allOrders = rows("SELECT o.*, u.full_name, p.status AS pay_status,
        (SELECT COALESCE(SUM(oi.quantity * COALESCE(pr.cost_price, 0)), 0) FROM order_items oi LEFT JOIN products pr ON pr.id = oi.product_id WHERE oi.order_id = o.id) AS cost
    FROM orders o JOIN users u ON u.id = o.user_id LEFT JOIN payments p ON p.order_id = o.id WHERE 1=1$w ORDER BY o.created_at", $args);
$isCounted = fn($o) => $o['status'] !== 'CANCELLED' && $o['pay_status'] !== 'REFUNDED';
$orders = array_values(array_filter($allOrders, $isCounted));
$items = rows("SELECT oi.*, p.category, COALESCE(p.cost_price, 0) AS cost_price, o.created_at FROM order_items oi JOIN orders o ON o.id = oi.order_id
    LEFT JOIN products p ON p.id = oi.product_id LEFT JOIN payments pay ON pay.order_id = o.id
    WHERE o.status <> 'CANCELLED' AND (pay.status IS NULL OR pay.status <> 'REFUNDED')$w", $args);
$memPays = rows("SELECT * FROM membership_payments o WHERE status = 'PAID'$w ORDER BY created_at", $args);

$orderProfit = fn($o) => (float) $o['subtotal'] - (float) $o['discount_amount'] - (float) $o['cost'];
$shopRevenue = array_sum(array_column($orders, 'total_amount'));
$memRevenue = array_sum(array_column($memPays, 'amount'));
$revenue = $shopRevenue + $memRevenue;
$shopProfit = array_sum(array_map($orderProfit, $orders));
$memProfit = $memRevenue / 1.12;
$profit = $shopProfit + $memProfit;
$count = count($allOrders);
$counted = count($orders);
$delivered = count(array_filter($allOrders, fn($o) => $o['status'] === 'DELIVERED'));
$cancelled = count(array_filter($allOrders, fn($o) => $o['status'] === 'CANCELLED'));
$pct = fn($n) => $count ? number_format($n / $count * 100, 1) . '%' : '—';
$activeMembers = (int) val("SELECT COUNT(*) FROM memberships WHERE plan IS NOT NULL AND status = 'ACTIVE' AND is_suspended = 0 AND expiry_date > NOW()");
$mrr = (float) val("SELECT COALESCE(SUM(CASE plan WHEN 'ELITE' THEN ? ELSE ? END), 0) FROM memberships WHERE plan IS NOT NULL AND status = 'ACTIVE' AND is_suspended = 0 AND expiry_date > NOW()",
    [plan_price('ELITE'), plan_price('STANDARD')]);

// Daily buckets
$days = [];
$firstDate = $start ?: min(array_filter([$allOrders[0]['created_at'] ?? null, $memPays[0]['created_at'] ?? null]) ?: [date('Y-m-d')]);
for ($d = strtotime(substr($firstDate, 0, 10)), $end = strtotime(date('Y-m-d')); $d <= $end; $d = strtotime('+1 day', $d)) {
    $days[date('Y-m-d', $d)] = ['shop' => 0, 'mem' => 0, 'profit' => 0, 'orders' => 0];
}
foreach ($allOrders as $o) {
    $k = substr($o['created_at'], 0, 10);
    if (!isset($days[$k])) continue;
    $days[$k]['orders']++;
    if ($isCounted($o)) { $days[$k]['shop'] += (float) $o['total_amount']; $days[$k]['profit'] += $orderProfit($o); }
}
foreach ($memPays as $p) {
    $k = substr($p['created_at'], 0, 10);
    if (isset($days[$k])) { $days[$k]['mem'] += (float) $p['amount']; $days[$k]['profit'] += (float) $p['amount'] / 1.12; }
}
$labels = array_map(fn($d) => date('M j', strtotime($d)), array_keys($days));
$dailyShop = array_map(fn($d) => round($d['shop'], 2), array_values($days));
$dailyMem = array_map(fn($d) => round($d['mem'], 2), array_values($days));
$dailyRevenue = array_map(fn($d) => round($d['shop'] + $d['mem'], 2), array_values($days));
$dailyProfit = array_map(fn($d) => round($d['profit'], 2), array_values($days));
$cumulative = [];
$run = 0;
foreach ($dailyProfit as $p) { $run += $p; $cumulative[] = round($run, 2); }

// Status, category, products, customers
$statusCounts = array_map(fn($s) => count(array_filter($allOrders, fn($o) => $o['status'] === $s)), ORDER_STATUSES);
$catRevenue = [];
$prodRevenue = [];
$prodProfit = [];
foreach ($items as $i) {
    $line = (float) $i['price'] * (int) $i['quantity'];
    $c = $i['category'] ?: 'Uncategorized';
    $catRevenue[$c] = ($catRevenue[$c] ?? 0) + $line;
    $prodRevenue[$i['product_name']] = ($prodRevenue[$i['product_name']] ?? 0) + $line;
    $prodProfit[$i['product_name']] = ($prodProfit[$i['product_name']] ?? 0) + $line - (float) $i['cost_price'] * (int) $i['quantity'];
}
$memByPurpose = [];
foreach ($memPays as $p) {
    $k = INTENT_PURPOSE_LABELS[$p['purpose']] ?? $p['purpose'];
    $memByPurpose[$k] = ($memByPurpose[$k] ?? 0) + (float) $p['amount'];
}
arsort($prodRevenue);
$topProducts = array_slice($prodRevenue, 0, 8, true);
$cust = [];
foreach ($orders as $o) {
    $n = $o['full_name'];
    $cust[$n] = $cust[$n] ?? ['revenue' => 0, 'profit' => 0, 'orders' => 0];
    $cust[$n]['revenue'] += (float) $o['total_amount'];
    $cust[$n]['profit'] += $orderProfit($o);
    $cust[$n]['orders']++;
}
uasort($cust, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
$topCustomers = array_slice($cust, 0, 6, true);

$chartData = [
    'labels' => $labels, 'revenue' => $dailyRevenue, 'shop' => $dailyShop, 'membership' => $dailyMem, 'profit' => $dailyProfit, 'cumulative' => $cumulative,
    'orders' => array_map(fn($d) => $d['orders'], array_values($days)),
    'statuses' => ORDER_STATUSES, 'statusCounts' => $statusCounts,
    'categories' => array_merge(array_keys($catRevenue), array_keys($memByPurpose)),
    'categoryRevenue' => array_map(fn($v) => round($v, 2), array_merge(array_values($catRevenue), array_values($memByPurpose))),
    'products' => array_map(fn($n) => mb_strlen($n) > 24 ? mb_substr($n, 0, 22) . '…' : $n, array_keys($topProducts)),
    'productRevenue' => array_map(fn($v) => round($v, 2), array_values($topProducts)),
    'productProfit' => array_map(fn($n) => round($prodProfit[$n], 2), array_keys($topProducts)),
    'customers' => array_map(fn($n, $d) => ['name' => mb_strlen($n) > 16 ? mb_substr($n, 0, 14) . '…' : $n, 'revenue' => round($d['revenue'], 2), 'profit' => round($d['profit'], 2), 'orders' => $d['orders']], array_keys($topCustomers), array_values($topCustomers)),
    'view' => $view,
];

$pageTitle = 'Analytics — Admin — ONYX GYM';
$pageCss = ['css/admin.css', 'css/admin-analytics.css'];
$footer = 'system';
$pageScripts = '    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>' . "\n"
    . '    <script>window.ANALYTICS = ' . json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>' . "\n"
    . '    <script src="js/analytics-charts.js"></script>' . "\n";
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Analytics</span>
              <h1 class="admin-title">DATA ANALYTICS</h1>
              <p class="admin-desc">Revenue, profits, orders, and product performance.</p>
            </header>

            <!-- ── Top bar: period pill + dropdown nav ── -->
            <div class="an-topbar">
              <div class="an-period-pill">
<?php foreach (['7' => '7D', '30' => '30D', '90' => '90D', 'all' => 'All'] as $p => $label): ?>
                <a class="an-period-btn<?= $period === (string) $p ? ' is-active' : '' ?>" href="<?= e($link(['period' => $p])) ?>" style="text-decoration:none"><?= $label ?></a>
<?php endforeach; ?>
              </div>

              <div class="an-dropdown-wrap">
                <button class="an-dropdown-trigger" id="an-dropdown-trigger" data-toggle-open="an-dropdown-menu" aria-haspopup="true" aria-expanded="false">
                  <svg class="an-dd-icon" width="14" height="14" viewBox="0 0 16 16" fill="none"><rect x="1" y="1" width="6" height="6" rx="1" fill="currentColor"/><rect x="9" y="1" width="6" height="6" rx="1" fill="currentColor" opacity=".5"/><rect x="1" y="9" width="6" height="6" rx="1" fill="currentColor" opacity=".5"/><rect x="9" y="9" width="6" height="6" rx="1" fill="currentColor"/></svg>
                  <span class="an-dd-label" id="an-dd-label"><?= $views[$view][0] ?></span>
                  <svg class="an-dd-caret" width="10" height="10" viewBox="0 0 10 10" fill="none"><path d="M2 3.5L5 6.5L8 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
                <div class="an-dropdown-menu" id="an-dropdown-menu" role="menu">
<?php foreach ($views as $key => [$label, $desc]): ?>
                  <a class="an-dd-item<?= $view === $key ? ' is-active' : '' ?>" href="<?= e($link(['view' => $key])) ?>" role="menuitem" style="text-decoration:none">
                    <span><?= $label ?></span>
                    <span class="an-dd-desc"><?= $desc ?></span>
                  </a>
<?php endforeach; ?>
                </div>
              </div>
              <span class="an-profit-note" title="Shop: sales after discounts minus product cost. Memberships & services: amount excluding 12% VAT. Shipping and VAT are not profit.">Profit = sales − cost (ex-VAT)</span>
              <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-exports.php">Export CSV</a>
            </div>

<?php if ($view === 'overview'): ?>
            <section class="an-view" id="view-overview">
              <div class="an-kpi-grid">
                <div class="an-kpi-card an-kpi--accent"><p class="an-kpi-label">Total Revenue</p><p class="an-kpi-value" id="kpi-revenue"><?= money($revenue) ?></p><p class="an-kpi-sub">shop <?= money($shopRevenue, 0) ?> · memberships <?= money($memRevenue, 0) ?></p></div>
                <div class="an-kpi-card an-kpi--accent"><p class="an-kpi-label">Gross Profit</p><p class="an-kpi-value" id="kpi-profit"><?= money($profit) ?></p><p class="an-kpi-sub"><?= $revenue > 0 ? number_format($profit / $revenue * 100, 1) . '% of revenue' : '—' ?></p></div>
                <div class="an-kpi-card"><p class="an-kpi-label">Active Members</p><p class="an-kpi-value" id="kpi-members"><?= $activeMembers ?></p><p class="an-kpi-sub"><?= money($mrr, 0) ?> monthly recurring</p></div>
                <div class="an-kpi-card"><p class="an-kpi-label">Orders</p><p class="an-kpi-value" id="kpi-orders"><?= $count ?></p><p class="an-kpi-sub">avg <?= money($counted ? $shopRevenue / $counted : 0) ?> per paid order</p></div>
                <div class="an-kpi-card"><p class="an-kpi-label">Completed Orders</p><p class="an-kpi-value" id="kpi-delivered"><?= $delivered ?></p><p class="an-kpi-sub"><?= $pct($delivered) ?> completion rate</p></div>
                <div class="an-kpi-card an-kpi--danger"><p class="an-kpi-label">Cancelled Orders</p><p class="an-kpi-value" id="kpi-cancelled"><?= $cancelled ?></p><p class="an-kpi-sub"><?= $pct($cancelled) ?> · not counted as revenue</p></div>
              </div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Revenue &amp; Profit Trend</p><p class="an-card-sub">Daily shop + membership revenue and gross profit</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-overview-line" data-chart="line"></canvas></div>
              </div>
            </section>

<?php elseif ($view === 'revenue'): ?>
            <section class="an-view" id="view-revenue">
              <div class="an-view-hd"><h2 class="an-view-title">Revenue &amp; Profit</h2><p class="an-view-sub">Shop sales vs membership income, and cumulative profit.</p></div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Revenue &amp; Profit Over Time</p><p class="an-card-sub">Stacked: shop sales and membership / service payments</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-revenue-line" data-chart="stacked"></canvas></div>
              </div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Cumulative Profit Growth</p><p class="an-card-sub">Running total profit over time</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-cumulative-area" data-chart="area"></canvas></div>
              </div>
            </section>

<?php elseif ($view === 'orders'): ?>
            <section class="an-view" id="view-orders">
              <div class="an-view-hd"><h2 class="an-view-title">Order Analytics</h2><p class="an-view-sub">Daily volume, status distribution, and category split.</p></div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Daily Order Volume</p><p class="an-card-sub">Number of orders placed each day</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-orders-bar" data-chart="orders"></canvas></div>
              </div>
              <div class="an-two-col">
                <div class="an-card">
                  <div class="an-card-hd"><p class="an-card-title">Orders by Status</p><p class="an-card-sub">Distribution across all statuses</p></div>
                  <div class="an-canvas-wrap an-canvas-md"><canvas id="chart-status-doughnut" data-chart="status"></canvas></div>
                </div>
                <div class="an-card">
                  <div class="an-card-hd"><p class="an-card-title">Revenue by Source</p><p class="an-card-sub">Shop categories and membership income</p></div>
                  <div class="an-canvas-wrap an-canvas-md"><canvas id="chart-category-pie" data-chart="category"></canvas></div>
                </div>
              </div>
            </section>

<?php elseif ($view === 'products'): ?>
            <section class="an-view" id="view-products">
              <div class="an-view-hd"><h2 class="an-view-title">Product Performance</h2><p class="an-view-sub">Top 8 products by revenue and profit contribution.</p></div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Top Products by Revenue</p><p class="an-card-sub">Revenue and real profit (price − cost) per product</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-products-bar" data-chart="products"></canvas></div>
              </div>
            </section>

<?php else: ?>
            <section class="an-view" id="view-customers">
              <div class="an-view-hd"><h2 class="an-view-title">Customer Insights</h2><p class="an-view-sub">Revenue, order count &amp; profit of top 6 customers.</p></div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Top Customers — Spend Breakdown</p><p class="an-card-sub">Normalized comparison across revenue, profit &amp; order count</p></div>
                <div class="an-canvas-wrap an-canvas-radar">
<?php if (!$topCustomers): ?>
                  <p style="text-align:center;color:var(--text-muted);font-size:0.8rem;padding-top:120px">No customer data in this period.</p>
<?php else: ?>
                  <canvas id="chart-customers-radar" data-chart="customers"></canvas>
<?php endif; ?>
                </div>
              </div>
            </section>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
