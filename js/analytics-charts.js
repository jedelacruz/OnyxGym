// ============================================
// ONYX GYM — Draws the analytics charts.
// The numbers come pre-calculated from admin-analytics.php (window.ANALYTICS);
// this file only passes them to Chart.js with the original colours/styles.
// ============================================
(function () {
  'use strict';
  var D = window.ANALYTICS;
  if (!D || typeof Chart === 'undefined') return;

  Chart.defaults.color = 'rgba(255,255,255,0.42)';
  Chart.defaults.borderColor = 'rgba(255,255,255,0.07)';
  Chart.defaults.font.family = '"Inter", ui-sans-serif, system-ui, sans-serif';
  Chart.defaults.font.size = 11;

  var ACCENT = '#ccff00', BLUE = '#88aaff', GREEN = '#00cc66', RED = '#ff5555',
      PURPLE = '#bb88ff', ORANGE = '#ffaa44', TEAL = '#44ddcc', PINK = '#ff88cc';
  var STATUS_COLORS = { PENDING: '#ffcc00', PROCESSING: '#88aaff', SHIPPED: '#bb88ff', DELIVERED: '#00cc66', CANCELLED: '#ff5555' };
  var grid = { color: 'rgba(255,255,255,0.04)' };
  var money = function (n) { return '₱' + Number(n).toLocaleString('en-PH', { minimumFractionDigits: 2 }); };
  var compact = function (v) { return '₱' + Number(v).toLocaleString('en-PH', { notation: 'compact' }); };
  var points = D.labels.length > 30 ? 0 : 3;
  function grad(ctx, h, c1, c2) { var g = ctx.createLinearGradient(0, 0, 0, h); g.addColorStop(0, c1); g.addColorStop(1, c2); return g; }

  var builders = {
    line: function (ctx) {
      return {
        type: 'line',
        data: { labels: D.labels, datasets: [
          { label: 'Revenue', data: D.revenue, borderColor: ACCENT, backgroundColor: grad(ctx, 360, 'rgba(204,255,0,0.2)', 'rgba(204,255,0,0)'), borderWidth: 2.5, pointRadius: points, tension: 0.4, fill: true },
          { label: 'Gross profit', data: D.profit, borderColor: BLUE, backgroundColor: grad(ctx, 360, 'rgba(136,170,255,0.15)', 'rgba(136,170,255,0)'), borderWidth: 2, pointRadius: points, tension: 0.4, fill: true }
        ] },
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
          plugins: { legend: { position: 'top', align: 'end' }, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.y); } } } },
          scales: { x: { grid: grid, ticks: { maxTicksLimit: 10 } }, y: { grid: grid, ticks: { callback: compact } } } }
      };
    },
    stacked: function () {
      return {
        type: 'bar',
        data: { labels: D.labels, datasets: [
          { label: 'Shop', data: D.shop, backgroundColor: ACCENT + 'bb', borderColor: ACCENT, borderWidth: 1, borderRadius: 3, stack: 'r' },
          { label: 'Memberships & services', data: D.membership, backgroundColor: BLUE + 'bb', borderColor: BLUE, borderWidth: 1, borderRadius: 3, stack: 'r' }
        ] },
        options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
          plugins: { legend: { position: 'top', align: 'end' }, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.y); } } } },
          scales: { x: { stacked: true, grid: grid, ticks: { maxTicksLimit: 10 } }, y: { stacked: true, grid: grid, ticks: { callback: compact } } } }
      };
    },
    area: function (ctx) {
      return {
        type: 'line',
        data: { labels: D.labels, datasets: [{ label: 'Cumulative Profit', data: D.cumulative, borderColor: GREEN, backgroundColor: grad(ctx, 380, GREEN + '55', GREEN + '00'), borderWidth: 2.5, pointRadius: points, tension: 0.35, fill: true }] },
        options: { responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' Profit: ' + money(c.parsed.y); } } } },
          scales: { x: { grid: grid, ticks: { maxTicksLimit: 10 } }, y: { grid: grid, ticks: { callback: compact } } } }
      };
    },
    orders: function () {
      return {
        type: 'bar',
        data: { labels: D.labels, datasets: [{ label: 'Orders', data: D.orders, backgroundColor: PURPLE + 'aa', borderColor: PURPLE, borderWidth: 1, borderRadius: 5 }] },
        options: { responsive: true, maintainAspectRatio: false,
          plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return ' ' + c.parsed.y + ' order' + (c.parsed.y !== 1 ? 's' : ''); } } } },
          scales: { x: { grid: grid, ticks: { maxTicksLimit: 14 } }, y: { grid: grid, ticks: { stepSize: 1 } } } }
      };
    },
    status: function () {
      return {
        type: 'doughnut',
        data: { labels: D.statuses, datasets: [{ data: D.statusCounts, backgroundColor: D.statuses.map(function (s) { return STATUS_COLORS[s] + '99'; }), borderColor: D.statuses.map(function (s) { return STATUS_COLORS[s]; }), borderWidth: 2, hoverOffset: 8 }] },
        options: { responsive: true, maintainAspectRatio: false, cutout: '65%',
          plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 14, font: { size: 11 } } }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + c.parsed + ' orders'; } } } } }
      };
    },
    category: function () {
      var pal = [ACCENT, BLUE, GREEN, ORANGE, PURPLE, TEAL, PINK, RED].slice(0, D.categories.length);
      return {
        type: 'pie',
        data: { labels: D.categories, datasets: [{ data: D.categoryRevenue, backgroundColor: pal.map(function (c) { return c + 'cc'; }), borderColor: pal, borderWidth: 2, hoverOffset: 8 }] },
        options: { responsive: true, maintainAspectRatio: false,
          plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 10, font: { size: 11 } } }, tooltip: { callbacks: { label: function (c) { return ' ' + c.label + ': ' + money(c.parsed); } } } } }
      };
    },
    products: function () {
      return {
        type: 'bar',
        data: { labels: D.products, datasets: [
          { label: 'Revenue', data: D.productRevenue, backgroundColor: ACCENT + 'bb', borderColor: ACCENT, borderWidth: 1, borderRadius: 5 },
          { label: 'Profit', data: D.productProfit, backgroundColor: BLUE + 'bb', borderColor: BLUE, borderWidth: 1, borderRadius: 5 }
        ] },
        options: { indexAxis: 'y', responsive: true, maintainAspectRatio: false,
          plugins: { legend: { position: 'top', align: 'end' }, tooltip: { callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + money(c.parsed.x); } } } },
          scales: { x: { grid: grid, ticks: { callback: compact } }, y: { grid: { display: false } } } }
      };
    },
    customers: function () {
      var pal = [ACCENT, BLUE, GREEN, ORANGE, PURPLE, TEAL];
      var maxR = Math.max.apply(null, D.customers.map(function (c) { return c.revenue; }).concat([1]));
      var maxO = Math.max.apply(null, D.customers.map(function (c) { return c.orders; }).concat([1]));
      return {
        type: 'radar',
        data: { labels: ['Revenue', 'Profit', 'Order Count'], datasets: D.customers.map(function (c, i) {
          return { label: c.name, data: [c.revenue / maxR * 100, Math.max(0, c.profit) / maxR * 100, c.orders / maxO * 100], borderColor: pal[i], backgroundColor: pal[i] + '22', borderWidth: 2, pointBackgroundColor: pal[i], pointRadius: 4 };
        }) },
        options: { responsive: true, maintainAspectRatio: false,
          plugins: { legend: { position: 'right', labels: { boxWidth: 12, padding: 14, font: { size: 11 } } },
            tooltip: { callbacks: { title: function (c) { return c[0].dataset.label; }, label: function (c) {
              var d = D.customers[c.datasetIndex];
              if (c.label === 'Revenue') return ' Revenue: ' + money(d.revenue);
              if (c.label === 'Profit') return ' Profit: ' + money(d.profit);
              return ' Orders: ' + d.orders;
            } } } },
          scales: { r: { min: 0, max: 100, grid: { color: 'rgba(255,255,255,0.07)' }, angleLines: { color: 'rgba(255,255,255,0.07)' }, pointLabels: { color: 'rgba(255,255,255,0.6)', font: { size: 11, weight: '600' } }, ticks: { display: false } } } }
      };
    }
  };

  document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
    var build = builders[canvas.dataset.chart];
    if (build) new Chart(canvas.getContext('2d'), build(canvas.getContext('2d')));
  });
})();
