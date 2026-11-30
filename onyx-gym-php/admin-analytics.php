<?php
// ============================================
// ONYX GYM — Admin analytics
//   ?period=7|30|90|all   ?view=overview|revenue|orders|products|customers
// All numbers are calculated here in PHP; Chart.js only draws them.
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$period = in_array(get('period'), ['7', '30', '90', 'all'], true) ? get('period') : '30';
$views = [
    'overview' => ['Overview', 'KPIs &amp; summary charts'],
    'revenue' => ['Revenue', 'Revenue &amp; profit trends'],
    'orders' => ['Orders', 'Volume &amp; status breakdown'],
    'products' => ['Products', 'Top earners by revenue'],
    'customers' => ['Customers', 'Top 6 spend breakdown'],
];
$view = isset($views[get('view')]) ? get('view') : 'overview';
$link = fn(array $p) => 'admin-analytics.php?' . http_build_query(array_merge(['period' => $period, 'view' => $view], $p));

// ---- Data for the selected period ----
$start = $period === 'all' ? null : date('Y-m-d 00:00:00', strtotime("-$period days"));
$orders = rows('SELECT o.*, u.full_name FROM orders o JOIN users u ON u.id = o.user_id' . ($start ? ' WHERE o.created_at >= ?' : '') . ' ORDER BY o.created_at', $start ? [$start] : []);
$items = rows('SELECT oi.*, p.category, o.created_at FROM order_items oi JOIN orders o ON o.id = oi.order_id LEFT JOIN products p ON p.id = oi.product_id' . ($start ? ' WHERE o.created_at >= ?' : ''), $start ? [$start] : []);

$revenue = array_sum(array_column($orders, 'total_amount'));
$count = count($orders);
$delivered = count(array_filter($orders, fn($o) => $o['status'] === 'DELIVERED'));
$cancelled = count(array_filter($orders, fn($o) => $o['status'] === 'CANCELLED'));
$pct = fn($n) => $count ? number_format($n / $count * 100, 1) . '%' : '—';

// Daily buckets
$days = [];
if ($orders) {
    $cursor = strtotime($start ?: substr($orders[0]['created_at'], 0, 10));
    $end = strtotime(date('Y-m-d'));
    for ($d = $cursor; $d <= $end; $d = strtotime('+1 day', $d)) $days[date('Y-m-d', $d)] = ['rev' => 0, 'orders' => 0];
}
foreach ($orders as $o) {
    $k = substr($o['created_at'], 0, 10);
    if (isset($days[$k])) { $days[$k]['rev'] += (float) $o['total_amount']; $days[$k]['orders']++; }
}
$labels = array_map(fn($d) => date('M j', strtotime($d)), array_keys($days));
$dailyRevenue = array_map(fn($d) => round($d['rev'], 2), array_values($days));
$dailyProfit = array_map(fn($v) => round($v * PROFIT_RATE, 2), $dailyRevenue);
$cumulative = [];
$run = 0;
foreach ($dailyProfit as $p) { $run += $p; $cumulative[] = round($run, 2); }

// Status, category, products, customers
$statusCounts = array_map(fn($s) => count(array_filter($orders, fn($o) => $o['status'] === $s)), ORDER_STATUSES);
$catRevenue = [];
$prodRevenue = [];
foreach ($items as $i) {
    $line = (float) $i['price'] * (int) $i['quantity'];
    $c = $i['category'] ?: 'Uncategorized';
    $catRevenue[$c] = ($catRevenue[$c] ?? 0) + $line;
    $prodRevenue[$i['product_name']] = ($prodRevenue[$i['product_name']] ?? 0) + $line;
}
arsort($prodRevenue);
$topProducts = array_slice($prodRevenue, 0, 8, true);
$cust = [];
foreach ($orders as $o) {
    $n = $o['full_name'];
    $cust[$n] = $cust[$n] ?? ['revenue' => 0, 'orders' => 0];
    $cust[$n]['revenue'] += (float) $o['total_amount'];
    $cust[$n]['orders']++;
}
uasort($cust, fn($a, $b) => $b['revenue'] <=> $a['revenue']);
$topCustomers = array_slice($cust, 0, 6, true);

$chartData = [
    'labels' => $labels, 'revenue' => $dailyRevenue, 'profit' => $dailyProfit, 'cumulative' => $cumulative,
    'orders' => array_map(fn($d) => $d['orders'], array_values($days)),
    'statuses' => ORDER_STATUSES, 'statusCounts' => $statusCounts,
    'categories' => array_keys($catRevenue), 'categoryRevenue' => array_map(fn($v) => round($v, 2), array_values($catRevenue)),
    'products' => array_map(fn($n) => mb_strlen($n) > 24 ? mb_substr($n, 0, 22) . '…' : $n, array_keys($topProducts)),
    'productRevenue' => array_map(fn($v) => round($v, 2), array_values($topProducts)),
    'customers' => array_map(fn($n, $d) => ['name' => mb_strlen($n) > 16 ? mb_substr($n, 0, 14) . '…' : $n, 'revenue' => round($d['revenue'], 2), 'orders' => $d['orders']], array_keys($topCustomers), array_values($topCustomers)),
    'profitRate' => PROFIT_RATE,
    'view' => $view,
];

$pageTitle = 'Analytics — Admin — TITAN / ONYX';
$pageCss = ['css/admin.css', 'css/admin-analytics.css'];
$footer = 'system';
$pageScripts = '    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>' . "\n"
    . '    <script>window.ANALYTICS = ' . json_encode($chartData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';</script>' . "\n"
    . '    <script src="js/analytics-charts.js"></script>' . "\n";
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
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
              <span class="an-profit-note">Profit = 30% margin</span>
            </div>

<?php if ($view === 'overview'): ?>
            <section class="an-view" id="view-overview">
              <div class="an-kpi-grid">
                <div class="an-kpi-card an-kpi--accent"><p class="an-kpi-label">Total Revenue</p><p class="an-kpi-value" id="kpi-revenue"><?= money($revenue) ?></p><p class="an-kpi-sub">across <?= $count ?> order<?= $count !== 1 ? 's' : '' ?></p></div>
                <div class="an-kpi-card an-kpi--accent"><p class="an-kpi-label">Total Profit (30%)</p><p class="an-kpi-value" id="kpi-profit"><?= money($revenue * PROFIT_RATE) ?></p><p class="an-kpi-sub">30% margin on all items</p></div>
                <div class="an-kpi-card"><p class="an-kpi-label">Orders</p><p class="an-kpi-value" id="kpi-orders"><?= $count ?></p><p class="an-kpi-sub">in selected period</p></div>
                <div class="an-kpi-card"><p class="an-kpi-label">Avg Order Value</p><p class="an-kpi-value" id="kpi-aov"><?= money($count ? $revenue / $count : 0) ?></p><p class="an-kpi-sub">average per transaction</p></div>
                <div class="an-kpi-card"><p class="an-kpi-label">Completed Orders</p><p class="an-kpi-value" id="kpi-delivered"><?= $delivered ?></p><p class="an-kpi-sub"><?= $pct($delivered) ?> completion rate</p></div>
                <div class="an-kpi-card an-kpi--danger"><p class="an-kpi-label">Cancelled Orders</p><p class="an-kpi-value" id="kpi-cancelled"><?= $cancelled ?></p><p class="an-kpi-sub"><?= $pct($cancelled) ?> cancellation rate</p></div>
              </div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Revenue &amp; Profit Trend</p><p class="an-card-sub">Daily totals across the selected period</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-overview-line" data-chart="line"></canvas></div>
              </div>
            </section>

<?php elseif ($view === 'revenue'): ?>
            <section class="an-view" id="view-revenue">
              <div class="an-view-hd"><h2 class="an-view-title">Revenue &amp; Profit</h2><p class="an-view-sub">Daily revenue and cumulative profit growth.</p></div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Revenue &amp; Profit Over Time</p><p class="an-card-sub">Daily revenue vs 30% profit margin</p></div>
                <div class="an-canvas-wrap an-canvas-lg"><canvas id="chart-revenue-line" data-chart="line"></canvas></div>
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
                  <div class="an-card-hd"><p class="an-card-title">Revenue by Category</p><p class="an-card-sub">Product category breakdown</p></div>
                  <div class="an-canvas-wrap an-canvas-md"><canvas id="chart-category-pie" data-chart="category"></canvas></div>
                </div>
              </div>
            </section>

<?php elseif ($view === 'products'): ?>
            <section class="an-view" id="view-products">
              <div class="an-view-hd"><h2 class="an-view-title">Product Performance</h2><p class="an-view-sub">Top 8 products by revenue and profit contribution.</p></div>
              <div class="an-card">
                <div class="an-card-hd"><p class="an-card-title">Top Products by Revenue</p><p class="an-card-sub">Revenue &amp; profit per product</p></div>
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
