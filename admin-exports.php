<?php
// ============================================
// ONYX GYM — Reports & exports (owner)
//   ?type=orders|payments|members|checkins|bookings&from=&to=&download=1  → CSV (opens in Excel / Sheets)
//   ?type=...&print=1                                                     → printable report (Save as PDF)
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

$types = [
    'orders' => ['Shop orders', 'Every order with totals, discounts, points and payment.'],
    'payments' => ['Membership & service payments', 'Activations, renewals, upgrades, day passes and PT.'],
    'members' => ['Members', 'All customers with plan, status, expiry, visits and points.'],
    'checkins' => ['Check-ins', 'Front-desk attendance log.'],
    'bookings' => ['Class bookings', 'Who booked which class, and attendance.'],
];
$type = isset($types[get('type')]) ? get('type') : null;
$from = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('from')) ? get('from') : date('Y-m-01', strtotime('-2 months'));
$to = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('to')) ? get('to') : date('Y-m-d');
$range = ["$from 00:00:00", date('Y-m-d 00:00:00', strtotime("$to +1 day"))];

/** [headers, rows] for a report */
function export_data(string $type, array $range): array
{
    switch ($type) {
        case 'orders':
            return [['Order', 'Date', 'Customer', 'Email', 'Status', 'Subtotal', 'PWD/Senior', 'Voucher', 'Voucher discount', 'Points used', 'Shipping', 'VAT', 'Total', 'Payment', 'Payment status'],
                array_map('array_values', rows("SELECT o.id, o.created_at, u.full_name, u.email, o.status, o.subtotal, o.personal_discount, o.voucher_code, o.voucher_discount, o.points_used,
                    o.shipping_cost, o.tax_amount, o.total_amount, p.method, p.status AS pstatus FROM orders o JOIN users u ON u.id = o.user_id LEFT JOIN payments p ON p.order_id = o.id
                    WHERE o.created_at >= ? AND o.created_at < ? ORDER BY o.created_at", $range))];
        case 'payments':
            return [['Receipt', 'Date', 'Member', 'Email', 'Purpose', 'Plan', 'Amount', 'Method', 'Reference', 'Status', 'Coverage start', 'Coverage end'],
                array_map(fn($r) => array_merge(['OR-' . str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT)], array_values(array_slice($r, 1))), rows("SELECT p.id, p.created_at, u.full_name, u.email, p.purpose, p.plan, p.amount, p.method, p.reference, p.status, p.period_start, p.period_end
                    FROM membership_payments p JOIN users u ON u.id = p.user_id WHERE p.created_at >= ? AND p.created_at < ? ORDER BY p.created_at", $range))];
        case 'members':
            return [['Member ID', 'Name', 'Email', 'Phone', 'Plan', 'Status', 'Joined', 'Expires', 'Visits', 'Loyalty points', 'Discount', 'Account created'],
                array_map(function ($r) {
                    $status = membership_status(['plan' => $r['plan'], 'status' => $r['status'] ?: 'INACTIVE', 'is_suspended' => (int) $r['is_suspended'],
                        'expiry_date' => $r['expiry_date'], 'frozen_from' => $r['frozen_from'], 'frozen_until' => $r['frozen_until']]);
                    return [member_id($r['id']), $r['full_name'], $r['email'], $r['phone'], $r['plan'] ?: '—', $status, $r['joined_date'], $r['expiry_date'], (int) $r['visits'], (int) $r['loyalty_points'], $r['discount_type'], $r['created_at']];
                }, rows("SELECT u.id, u.full_name, u.email, u.phone, u.discount_type, u.created_at, m.plan, m.status, m.is_suspended, m.joined_date, m.expiry_date, m.visits, m.loyalty_points, m.frozen_from, m.frozen_until
                    FROM users u LEFT JOIN memberships m ON m.user_id = u.id WHERE u.role = 'CUSTOMER' ORDER BY u.full_name"))];
        case 'checkins':
            return [['Date', 'Time', 'Member / guest', 'Member ID', 'Plan', 'Method', 'Checked in by'],
                array_map(fn($r) => [substr($r['created_at'], 0, 10), substr($r['created_at'], 11, 5), $r['full_name'] ?? ($r['guest_name'] . ' (day pass)'),
                    $r['user_id'] ? member_id($r['user_id']) : $r['code'], $r['plan'] ?? '', $r['method'], $r['staff'] ?? ''],
                    rows("SELECT c.created_at, c.user_id, c.method, u.full_name, m.plan, d.guest_name, d.code, s.full_name AS staff FROM checkins c LEFT JOIN users u ON u.id = c.user_id
                    LEFT JOIN memberships m ON m.user_id = c.user_id LEFT JOIN day_passes d ON d.id = c.day_pass_id LEFT JOIN users s ON s.id = c.checked_in_by
                    WHERE c.created_at >= ? AND c.created_at < ? ORDER BY c.created_at", $range))];
        case 'bookings':
            return [['Class date', 'Class', 'Coach', 'Room', 'Member', 'Email', 'Booking status', 'Booked at'],
                array_map('array_values', rows("SELECT cs.starts_at, c.name, t.name AS coach, c.room, u.full_name, u.email, b.status, b.created_at FROM class_bookings b
                    JOIN class_sessions cs ON cs.id = b.session_id JOIN classes c ON c.id = cs.class_id LEFT JOIN trainers t ON t.id = c.trainer_id JOIN users u ON u.id = b.user_id
                    WHERE cs.starts_at >= ? AND cs.starts_at < ? ORDER BY cs.starts_at, u.full_name", $range))];
    }
    return [[], []];
}

if ($type && get('download')) {
    [$head, $data] = export_data($type, $range);
    audit('EXPORT', "Exported $type ($from to $to), " . count($data) . ' rows');
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="onyx-gym-' . $type . '-' . $from . '-to-' . $to . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₱ and ñ correctly
    fputcsv($out, $head);
    foreach ($data as $r) {
        // Neutralise spreadsheet formulas in text cells
        fputcsv($out, array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r));
    }
    fclose($out);
    exit;
}

$preview = $type ? export_data($type, $range) : null;

$pageTitle = 'Reports & Exports — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header no-print">
              <span class="page-kicker">Insights / Reports</span>
              <h1 class="admin-title">REPORTS &amp; EXPORTS</h1>
              <p class="admin-desc">Download CSV files for Excel or Google Sheets, or open a printable report and save it as PDF.</p>
            </header>
            <form method="get" class="admin-toolbar no-print" style="gap:0.5rem;flex-wrap:wrap">
              <select name="type" class="admin-status-select" aria-label="Report" required><?= select_options(['' => 'Choose a report'] + array_map(fn($t) => $t[0], $types), $type) ?></select>
              <label class="text-muted" style="font-size:0.75rem">From <input type="date" name="from" value="<?= e($from) ?>" class="admin-status-select" /></label>
              <label class="text-muted" style="font-size:0.75rem">To <input type="date" name="to" value="<?= e($to) ?>" class="admin-status-select" /></label>
              <button type="submit" class="admin-btn admin-btn--sm">Preview</button>
              <button type="submit" name="download" value="1" class="admin-btn admin-btn--ghost admin-btn--sm">Download CSV</button>
            </form>

<?php if (!$type): ?>
            <div class="ov-grid">
<?php foreach ($types as $k => [$label, $desc]): ?>
              <a class="ov-kpi" href="admin-exports.php?type=<?= $k ?>&amp;from=<?= e($from) ?>&amp;to=<?= e($to) ?>"><p class="k">Report</p><p class="v" style="font-size:1.05rem"><?= e($label) ?></p><p class="s"><?= e($desc) ?></p></a>
<?php endforeach; ?>
            </div>
<?php else: [$head, $data] = $preview; ?>
            <section class="admin-section">
              <div class="admin-section-header">
                <h2 class="admin-section-title"><?= e($types[$type][0]) ?> · <?= e(fmt_date($from)) ?> – <?= e(fmt_date($to)) ?> · <?= count($data) ?> rows</h2>
                <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm no-print" data-print>Print / Save as PDF</button>
              </div>
              <div class="admin-table-wrap">
                <table class="admin-table">
                  <thead><tr><?php foreach ($head as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
                  <tbody>
<?php if (!$data): ?>
                    <tr><td colspan="<?= count($head) ?>" class="admin-empty">No rows in this period.</td></tr>
<?php endif; ?>
<?php foreach (array_slice($data, 0, 200) as $r): ?>
                    <tr><?php foreach ($r as $v): ?><td style="font-size:0.75rem"><?= e(is_float($v) ? number_format($v, 2) : $v) ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
<?php if (count($data) > 200): ?>
              <p class="text-muted" style="font-size:0.8rem">Showing the first 200 rows. Download the CSV for all <?= count($data) ?>.</p>
<?php endif; ?>
            </section>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
