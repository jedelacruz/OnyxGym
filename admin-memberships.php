<?php
// ============================================
// ONYX GYM — Admin memberships
//   ?q=&filter=ALL|ACTIVE|SUSPENDED|INACTIVE|STANDARD|ELITE
//   ?manage=USER_ID  (detail + edit modal)     ?suspend=USER_ID (reason modal)
//   POST action=desk_payment | unfreeze | suspend | unsuspend | downgrade   (staff + owner)
//        action=save | clear                                               (owner only)
// Visits are counted from real check-ins and can't be edited.
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_staff();
$isOwner = $me['role'] === 'ADMIN';

$q = get('q');
$filter = get('filter', 'ALL') ?: 'ALL';
$listQs = http_build_query(array_filter(['q' => $q, 'filter' => $filter !== 'ALL' ? $filter : null]));
$listHref = 'admin-memberships.php' . ($listQs ? "?$listQs" : '');

$modalError = '';
if (is_post()) {
    verify_csrf();
    $uid = (int) post('user_id');
    $u = row("SELECT * FROM users WHERE id = ? AND role = 'CUSTOMER'", [$uid]);
    $back = 'admin-memberships.php' . (post('back') ? '?' . post('back') : '');
    if (!$u) redirect($back);
    $name = $u['full_name'];
    $action = post('action');
    if (in_array($action, ['save', 'clear'], true) && !$isOwner) {
        flash('error', 'Only the owner can edit membership details directly. Use "Record payment" instead.');
        redirect($back);
    }

    if ($action === 'desk_payment') {
        $planId = isset(MEMBERSHIP_PLANS[post('plan')]) ? post('plan') : null;
        $before = get_membership($uid);
        if (!$planId) {
            flash('error', 'Choose a plan.');
        } elseif ((int) $before['is_suspended']) {
            flash('error', 'Unsuspend the membership before taking a payment.');
        } else {
            $purpose = $before['plan'] === $planId && $before['expiry_date'] ? 'RENEW' : 'ACTIVATE';
            $charge = ['method' => 'FRONT_DESK', 'reference' => new_reference('DESK'), 'details' => 'Cash at front desk · received by ' . $me['full_name']];
            if ($purpose === 'RENEW') save_membership($uid, ['pending_plan' => null]);
            $payId = apply_membership_payment($uid, $purpose, ['plan' => $planId], plan_price($planId), $charge);
            audit('DESK_PAYMENT', "Recorded front-desk payment #$payId for $name: " . MEMBERSHIP_PLANS[$planId]['name'] . ' ' . money(plan_price($planId)));
            flash('success', "Payment recorded for \"$name\". Receipt OR-" . str_pad((string) $payId, 6, '0', STR_PAD_LEFT) . '.');
        }
        redirect($back);
    } elseif ($action === 'unfreeze') {
        unfreeze_membership($uid);
        audit('MEMBERSHIP_UNFROZEN', "Unfroze membership for $name (#$uid).");
        flash('success', "Membership for \"$name\" is active again.");
        redirect($back);
    } elseif ($action === 'save') {
        $planId = isset(MEMBERSHIP_PLANS[post('plan')]) ? post('plan') : null;
        $status = in_array(post('status'), ['ACTIVE', 'EXPIRED', 'SUSPENDED'], true) ? post('status') : 'ACTIVE';
        $joined = post('joined');
        $expiry = post('expiry');
        $loyalty = max(0, (int) post('loyalty'));
        $reason = post('reason');
        if ($planId && !$expiry) {
            $modalError = 'Please set an expiry date for an active plan.';
            $_GET['manage'] = $uid;
        } else {
            $before = get_membership($uid);
            $data = $planId ? [
                'plan' => $planId,
                'status' => $status === 'SUSPENDED' ? 'ACTIVE' : $status,
                'joined_date' => $joined ? $joined . ' 00:00:00' : ($before['joined_date'] ?: now()),
                'expiry_date' => $expiry . ' 23:59:59',
            ] : ['plan' => null, 'status' => 'INACTIVE'];
            if ($planId && $status === 'ACTIVE' && strtotime($expiry . ' 23:59:59') < time()) $data['status'] = 'EXPIRED';
            $data['loyalty_points'] = $loyalty;
            if ($status === 'SUSPENDED') {
                $data += ['is_suspended' => 1, 'suspend_reason' => $reason, 'suspended_at' => $before['is_suspended'] ? $before['suspended_at'] : now()];
            } else {
                $data += ['is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null];
            }
            save_membership($uid, $data);
            audit('UPDATE_MEMBERSHIP', "Updated membership for $name: plan=" . ($planId ?: 'NONE') . ", status=$status, loyalty=$loyalty.");
            if ($status === 'SUSPENDED' && !$before['is_suspended']) notify_membership($uid, 'SUSPENDED');
            elseif ($planId && !$before['plan']) notify_membership($uid, 'ACTIVATED');
            elseif ($before['is_suspended'] && $status !== 'SUSPENDED') notify_membership($uid, 'RESTORED');
            else notify_membership($uid, 'UPDATED');
            flash('success', "Membership for \"$name\" saved.");
            redirect($back);
        }
    } elseif ($action === 'clear') {
        save_membership($uid, ['plan' => null, 'status' => 'INACTIVE', 'joined_date' => null, 'expiry_date' => null,
            'is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null, 'frozen_from' => null, 'frozen_until' => null, 'pending_plan' => null]);
        audit('DELETE_MEMBERSHIP', "Removed membership for $name (#$uid).");
        notify_membership($uid, 'REMOVED');
        flash('success', "Membership for \"$name\" has been removed.");
        redirect($back);
    } elseif ($action === 'suspend') {
        save_membership($uid, ['is_suspended' => 1, 'suspend_reason' => post('reason'), 'suspended_at' => now()]);
        audit('SUSPEND_MEMBERSHIP', "Suspended membership for $name (#$uid).");
        notify_membership($uid, 'SUSPENDED');
        flash('success', "Membership for \"$name\" has been suspended.");
        redirect($back);
    } elseif ($action === 'unsuspend') {
        save_membership($uid, ['is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null]);
        audit('UNSUSPEND_MEMBERSHIP', "Restored membership for $name (#$uid).");
        notify_membership($uid, 'RESTORED');
        flash('success', "Membership for \"$name\" has been restored.");
        redirect($back);
    } elseif ($action === 'downgrade') {
        save_membership($uid, ['plan' => 'STANDARD', 'pending_plan' => null]);
        q("UPDATE membership_requests SET status = 'APPROVED' WHERE user_id = ? AND status = 'PENDING'", [$uid]);
        audit('UPDATE_MEMBERSHIP', "Applied downgrade now for $name: ELITE → STANDARD.");
        notify($uid, 'MEMBERSHIP', 'Membership downgraded', 'Your plan is now Standard.', 'membership.php');
        flash('success', "\"$name\" moved to the Standard plan.");
        redirect($back);
    }
}

$members = rows("SELECT u.id, u.full_name, u.email, m.plan, m.status, m.joined_date, m.expiry_date, m.visits, m.loyalty_points,
                        m.is_suspended, m.suspend_reason, m.suspended_at, m.frozen_from, m.frozen_until, m.pending_plan,
                        (SELECT MAX(c.created_at) FROM checkins c WHERE c.user_id = u.id) AS last_visit
                 FROM users u LEFT JOIN memberships m ON m.user_id = u.id WHERE u.role = 'CUSTOMER' ORDER BY u.full_name");
foreach ($members as &$r) {
    $r['status'] = $r['status'] ?: 'INACTIVE';
    $r['is_suspended'] = (int) $r['is_suspended'];
    $r['eff'] = membership_status($r);
    $r['expired'] = $r['expiry_date'] && strtotime($r['expiry_date']) < time();
}
unset($r);

$withPlan = array_filter($members, fn($r) => $r['plan']);
$stats = [
    'total' => count($withPlan),
    'active' => count(array_filter($members, fn($r) => $r['eff'] === 'ACTIVE')),
    'suspended' => count(array_filter($members, fn($r) => $r['eff'] === 'SUSPENDED')),
    'expiring' => count(array_filter($members, fn($r) => $r['eff'] === 'ACTIVE' && days_left($r['expiry_date']) <= 7)),
    'none' => count($members) - count($withPlan),
    'elite' => count(array_filter($members, fn($r) => $r['plan'] === 'ELITE')),
    'revenue' => array_sum(array_map(fn($r) => $r['plan'] && $r['eff'] === 'ACTIVE' ? MEMBERSHIP_PLANS[$r['plan']]['price'] : 0, $members)),
];

$rowsShown = array_values(array_filter($members, function ($r) use ($q, $filter) {
    if ($q !== '' && !str_contains(mb_strtolower($r['full_name']), mb_strtolower($q)) && !str_contains(mb_strtolower($r['email']), mb_strtolower($q))) return false;
    if (in_array($filter, ['ACTIVE', 'SUSPENDED', 'INACTIVE', 'EXPIRED', 'FROZEN'], true)) return $r['eff'] === $filter;
    if ($filter === 'EXPIRING') return $r['eff'] === 'ACTIVE' && days_left($r['expiry_date']) <= 7;
    if (in_array($filter, ['STANDARD', 'ELITE'], true)) return $r['plan'] === $filter;
    return true;
}));

$manage = $suspend = null;
foreach ($members as $r) {
    if ((int) $r['id'] === (int) get('manage')) $manage = $r;
    if ((int) $r['id'] === (int) get('suspend')) $suspend = $r;
}

$detailCard = fn($label, $value, $sub = null, $color = null) =>
    '<div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-sm);padding:0.7rem 0.85rem">'
    . '<p style="margin:0 0 0.3rem;font-size:0.62rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--text-muted)">' . e($label) . '</p>'
    . '<p style="margin:0;font-size:0.92rem;font-weight:700;' . ($color ? "color:$color" : '') . '">' . e($value) . '</p>'
    . ($sub ? '<p style="margin:0.2rem 0 0;font-size:0.68rem;color:var(--text-muted)">' . e($sub) . '</p>' : '') . '</div>';

ob_start();
if ($manage):
    $m = $manage;
    $pendingDowngrade = row("SELECT * FROM membership_requests WHERE user_id = ? AND status = 'PENDING'", [$m['id']]);
    $countdownColor = 'var(--text-main)';
    if ($m['eff'] === 'ACTIVE') $countdownColor = $m['expired'] ? '#ff5555' : (days_left($m['expiry_date']) <= 7 ? '#ffaa44' : '#00cc66'); ?>
    <!-- Membership Detail / Edit Modal -->
    <div class="admin-modal-overlay is-open" id="membership-modal" data-close-href="<?= e($listHref) ?>">
      <div class="admin-modal" style="max-width:640px" role="dialog" aria-labelledby="membership-modal-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="membership-modal-title">Manage Membership — <?= e(first_name($m['full_name'])) ?></h2>
          <a href="<?= e($listHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div id="mem-modal-member-card" style="display:flex;align-items:center;gap:0.85rem;padding:1rem 1.1rem;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-md);margin-bottom:1rem">
          <span id="mem-modal-avatar" style="width:2.75rem;height:2.75rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;font-weight:800;flex-shrink:0"><?= e(initial($m['full_name'])) ?></span>
          <div style="min-width:0;flex:1">
            <p id="mem-modal-name" style="margin:0;font-weight:700;font-size:0.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($m['full_name']) ?></p>
            <p id="mem-modal-email" style="margin:0;font-size:0.78rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($m['email']) ?></p>
          </div>
          <span id="mem-modal-id" style="font-size:0.65rem;color:var(--text-muted);letter-spacing:0.06em;flex-shrink:0"><?= e(member_id($m['id'])) ?></span>
        </div>

        <div id="mem-detail-panel" style="margin-bottom:1.25rem">
          <div id="mem-detail-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:0.75rem;margin-bottom:0.75rem">
<?php if ($m['plan']): $p = MEMBERSHIP_PLANS[$m['plan']]; ?>
            <?= $detailCard('Plan', mb_strtoupper($p['name'])) ?>
            <?= $detailCard('Monthly Cost', money($p['price'])) ?>
            <?= $detailCard('Member Since', fmt_long($m['joined_date']), describe_tenure($m['joined_date']) . ' as a member') ?>
            <?= $detailCard('Renews / Expires', fmt_long($m['expiry_date']), ($m['eff'] === 'ACTIVE' || $m['expired']) ? describe_countdown($m['expiry_date']) : null, $countdownColor) ?>
            <?= $detailCard('Visits', (string) (int) $m['visits'], $m['last_visit'] ? 'last ' . time_ago($m['last_visit']) : 'no check-ins yet') ?>
            <?= $detailCard('Loyalty Points', (string) (int) $m['loyalty_points'], 'earned to date') ?>
<?php else: ?>
            <div style="grid-column:1/-1;font-size:0.82rem;color:var(--text-muted);padding:0.85rem 1rem;background:rgba(255,255,255,0.02);border:1px dashed var(--border);border-radius:var(--radius-sm)">
              This member hasn't activated a plan yet. Choose a plan below to create one — the join date defaults to today and the expiry to 30 days out, both of which you can override.
            </div>
<?php endif; ?>
          </div>
<?php if ($m['is_suspended']): ?>
          <div id="mem-suspend-notice" style="font-size:0.8rem;line-height:1.6;padding:0.75rem 1rem;background:rgba(255,50,50,0.08);border:1px solid rgba(255,50,50,0.25);border-radius:var(--radius-sm);color:#ff8888;margin-bottom:0.5rem">
            <strong>Suspended</strong> on <?= fmt_long($m['suspended_at']) ?><?= $m['suspend_reason'] ? ' — "' . e($m['suspend_reason']) . '"' : ' (no reason given)' ?>.
          </div>
<?php endif; ?>
<?php if ($m['eff'] === 'FROZEN'): ?>
          <form method="post" style="font-size:0.8rem;padding:0.75rem 1rem;background:rgba(120,180,255,0.08);border:1px solid rgba(120,180,255,0.3);border-radius:var(--radius-sm);color:#a8d0ff;margin-bottom:0.5rem;display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap">
            <?= csrf_field() ?><input type="hidden" name="action" value="unfreeze" /><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
            <span>Frozen until <?= fmt_long($m['frozen_until']) ?>.</span>
            <button type="submit" class="admin-btn admin-btn--sm">Unfreeze</button>
          </form>
<?php endif; ?>
<?php if ($pendingDowngrade): ?>
          <form method="post" style="font-size:0.8rem;line-height:1.6;padding:0.75rem 1rem;background:rgba(255,170,68,0.08);border:1px solid rgba(255,170,68,0.3);border-radius:var(--radius-sm);color:#ffcc88;margin-bottom:0.5rem;display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="downgrade" /><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
            <span>Switches to Standard at next renewal (requested <?= fmt_long($pendingDowngrade['created_at']) ?>).</span>
            <button type="submit" class="admin-btn admin-btn--sm">Apply now</button>
          </form>
<?php endif; ?>
        </div>

        <p class="admin-subsection-title" style="margin-bottom:0.85rem">Record front-desk payment</p>
        <form class="admin-form desk-pay-form" method="post" data-confirm="Record a cash payment and extend this membership by 30 days?">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="desk_payment" />
          <input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" />
          <input type="hidden" name="back" value="<?= e($listQs) ?>" />
          <div class="admin-field-row" style="align-items:end">
            <div class="admin-field">
              <label for="desk-plan">Plan (30 days)</label>
              <select id="desk-plan" name="plan"><?= select_options(['STANDARD' => 'Standard — ' . money(plan_price('STANDARD'), 0), 'ELITE' => 'Elite — ' . money(plan_price('ELITE'), 0)], $m['pending_plan'] ?: ($m['plan'] ?: 'STANDARD')) ?></select>
            </div>
            <div class="admin-field">
              <button type="submit" class="admin-btn" style="width:100%">Record cash payment</button>
            </div>
          </div>
          <p class="field-hint" style="margin-top:-0.25rem">Extends from the current expiry if still active, otherwise starts today. A receipt is emailed to the member.</p>
        </form>
<?php if ($isOwner): ?>
        <p class="admin-subsection-title" style="margin:1.25rem 0 0.85rem">Edit details (owner)</p>
        <form class="admin-form" id="membership-form" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" />
          <input type="hidden" name="back" value="<?= e($listQs) ?>" />
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="mem-plan">Plan</label>
              <select id="mem-plan" name="plan"><?= select_options(['' => 'No Plan', 'STANDARD' => 'Standard — ₱3,500/mo', 'ELITE' => 'Elite — ₱15,000/mo'], $m['plan']) ?></select>
            </div>
            <div class="admin-field">
              <label for="mem-status">Status</label>
              <select id="mem-status" name="status"><?= select_options(['ACTIVE' => 'Active', 'EXPIRED' => 'Expired', 'SUSPENDED' => 'Suspended'], $m['eff'] === 'SUSPENDED' ? 'SUSPENDED' : ($m['eff'] === 'EXPIRED' ? 'EXPIRED' : 'ACTIVE')) ?></select>
            </div>
          </div>
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="mem-joined">Joined Date</label>
              <input type="date" id="mem-joined" name="joined" value="<?= e($m['joined_date'] ? substr($m['joined_date'], 0, 10) : date('Y-m-d')) ?>" />
            </div>
            <div class="admin-field">
              <label for="mem-expiry">Expiry Date</label>
              <input type="date" id="mem-expiry" name="expiry" value="<?= e($m['expiry_date'] ? substr($m['expiry_date'], 0, 10) : date('Y-m-d', strtotime('+30 days'))) ?>" />
            </div>
          </div>
          <div class="admin-field">
            <label for="mem-loyalty">Loyalty Points</label>
            <input type="number" id="mem-loyalty" name="loyalty" min="0" step="1" value="<?= (int) $m['loyalty_points'] ?>" />
          </div>
          <div class="admin-field" id="mem-suspend-reason-field" style="display:none">
            <label for="mem-suspend-reason">Suspension Reason</label>
            <textarea id="mem-suspend-reason" name="reason" rows="2" placeholder="e.g. Policy violation, unpaid dues, suspicious activity…"><?= e($m['suspend_reason']) ?></textarea>
          </div>
          <div id="membership-modal-msg" class="admin-msg<?= $modalError ? ' error' : '' ?>"><?= e($modalError) ?></div>
          <div class="admin-form-actions" style="justify-content:space-between">
            <button type="submit" form="clear-membership-form" class="admin-btn admin-btn--danger admin-btn--sm" id="btn-clear-membership">Remove Membership</button>
            <div style="display:flex;gap:0.6rem">
              <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
              <button type="submit" class="admin-btn">Save Changes</button>
            </div>
          </div>
        </form>
        <form id="clear-membership-form" method="post" style="display:none" data-confirm="Remove <?= e($m['full_name']) ?>'s membership plan? Check-in history and loyalty points are kept. This cannot be undone.">
          <?= csrf_field() ?><input type="hidden" name="action" value="clear" /><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
        </form>
<?php endif; ?>
      </div>
    </div>
<?php elseif ($suspend): ?>
    <div class="admin-modal-overlay is-open" id="suspend-modal" data-close-href="<?= e($listHref) ?>">
      <form class="admin-modal" style="max-width:460px" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="suspend" /><input type="hidden" name="user_id" value="<?= (int) $suspend['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
        <div class="admin-modal-header">
          <h2 class="admin-modal-title">Suspend Membership</h2>
          <a href="<?= e($listHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-modal-body">
          <p style="margin:0 0 1rem;font-weight:700;font-size:0.9rem">Reason for suspending <?= e($suspend['full_name']) ?>'s membership (optional):</p>
          <div class="admin-field"><textarea name="reason" rows="3" placeholder="e.g. Policy violation, unpaid dues, suspicious activity…"></textarea></div>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" class="admin-btn admin-btn--danger">Suspend Membership</button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Memberships — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Memberships</span>
              <h1 class="admin-title">MEMBERSHIP MANAGEMENT</h1>
              <p class="admin-desc">Take front-desk payments, renew, freeze, suspend and review every member's plan.</p>
            </header>

            <div class="admin-stats" id="mem-stats" style="display:grid">
              <div class="admin-stat-card"><p class="admin-stat-label">Total Members</p><p class="admin-stat-value accent" id="stat-mem-total"><?= $stats['total'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Active</p><p class="admin-stat-value" id="stat-mem-active"><?= $stats['active'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Suspended</p><p class="admin-stat-value" id="stat-mem-suspended"><?= $stats['suspended'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Expiring ≤ 7 days</p><p class="admin-stat-value" id="stat-mem-expiring"><?= $stats['expiring'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">No Plan</p><p class="admin-stat-value" id="stat-mem-none"><?= $stats['none'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Elite Members</p><p class="admin-stat-value" id="stat-mem-elite"><?= $stats['elite'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Est. Monthly Revenue</p><p class="admin-stat-value accent" id="stat-mem-revenue"><?= money($stats['revenue']) ?></p></div>
            </div>

            <?= flash_box('admin-msg') ?>

            <div class="admin-toolbar">
              <form method="get" style="display:contents">
                <input type="hidden" name="filter" value="<?= e($filter) ?>" />
                <input type="search" id="memberships-search" name="q" class="admin-search" placeholder="Search by name or email..." value="<?= e($q) ?>" />
              </form>
              <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
<?php foreach (['ALL' => 'All', 'ACTIVE' => 'Active', 'EXPIRING' => 'Expiring', 'EXPIRED' => 'Expired', 'FROZEN' => 'Frozen', 'SUSPENDED' => 'Suspended', 'INACTIVE' => 'No Plan', 'ELITE' => 'Elite'] as $key => $label): ?>
                <a class="admin-btn mem-filter-btn<?= $filter === $key ? ' is-active' : '' ?>" href="admin-memberships.php?<?= e(http_build_query(array_filter(['q' => $q, 'filter' => $key !== 'ALL' ? $key : null]))) ?>"><?= $label ?></a>
<?php endforeach; ?>
              </div>
            </div>

            <div class="admin-table-wrap" id="memberships-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr><th>Member</th><th>Plan</th><th>Cost</th><th>Status</th><th>Joined</th><th>Expires</th><th>Visits</th><th>Loyalty Pts</th><th>Actions</th></tr>
                </thead>
                <tbody id="memberships-tbody">
<?php if (!$rowsShown): ?>
                  <tr><td colspan="9" class="admin-empty">No members found.</td></tr>
<?php endif; ?>
<?php foreach ($rowsShown as $r):
    $countdownColor = 'var(--text-muted)';
    if ($r['eff'] === 'ACTIVE') $countdownColor = $r['expired'] ? '#ff5555' : (days_left($r['expiry_date']) <= 7 ? '#ffaa44' : 'var(--text-muted)');
    $rowQs = fn($k) => e(http_build_query(array_filter(['q' => $q, 'filter' => $filter !== 'ALL' ? $filter : null, $k => $r['id']]))); ?>
                  <tr>
                    <td>
                      <div style="display:flex;align-items:center;gap:0.5rem">
                        <span style="width:1.75rem;height:1.75rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:800;flex-shrink:0"><?= e(initial($r['full_name'])) ?></span>
                        <div style="min-width:0">
                          <strong style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px"><?= e($r['full_name']) ?></strong>
                          <span style="font-size:0.7rem;color:var(--text-muted)"><?= e($r['email']) ?></span>
                        </div>
                      </div>
                    </td>
                    <td><?= $r['plan'] ? e(MEMBERSHIP_PLANS[$r['plan']]['name']) : '—' ?></td>
                    <td><?= $r['plan'] ? money(MEMBERSHIP_PLANS[$r['plan']]['price']) . '/mo' : '—' ?></td>
                    <td<?= $r['is_suspended'] ? ' title="Suspended: ' . e($r['suspend_reason'] ?: 'No reason given') . '"' : '' ?>><?= membership_status_pill($r['eff']) ?></td>
                    <td><?= $r['joined_date'] ? fmt_date($r['joined_date']) : '—' ?></td>
                    <td>
<?php if ($r['expiry_date']): ?>
                      <?= fmt_date($r['expiry_date']) ?>
<?php if ($r['eff'] === 'ACTIVE' || $r['expired']): ?>
                      <br/><span style="font-size:0.68rem;color:<?= $countdownColor ?>"><?= e(describe_countdown($r['expiry_date'])) ?></span>
<?php endif; ?>
<?php else: ?>—<?php endif; ?>
                    </td>
                    <td><?= (int) $r['visits'] ?></td>
                    <td><?= (int) $r['loyalty_points'] ?></td>
                    <td>
                      <div class="admin-table-actions">
                        <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-memberships.php?<?= $rowQs('manage') ?>">Manage</a>
<?php if ($r['eff'] === 'SUSPENDED'): ?>
                        <form method="post" class="inline-form" data-confirm="Restore membership for &quot;<?= e($r['full_name']) ?>&quot;?">
                          <?= csrf_field() ?><input type="hidden" name="action" value="unsuspend" /><input type="hidden" name="user_id" value="<?= (int) $r['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
                          <button type="submit" class="admin-btn admin-btn--sm">Unsuspend</button>
                        </form>
<?php elseif ($r['eff'] === 'ACTIVE'): ?>
                        <a class="admin-btn admin-btn--danger admin-btn--sm" href="admin-memberships.php?<?= $rowQs('suspend') ?>">Suspend</a>
<?php endif; ?>
                      </div>
                    </td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
