<?php
// ============================================
// ONYX GYM — Admin memberships
//   ?q=&filter=ALL|ACTIVE|SUSPENDED|INACTIVE|STANDARD|ELITE
//   ?manage=USER_ID  (detail + edit modal)     ?suspend=USER_ID (reason modal)
//   POST action=save | clear | suspend | unsuspend | downgrade
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

const MEM_STYLE = [
    'ACTIVE' => 'background:rgba(0,255,100,0.12);color:#00cc66',
    'SUSPENDED' => 'background:rgba(255,50,50,0.12);color:#ff5555',
    'INACTIVE' => 'background:rgba(255,255,255,0.06);color:var(--text-muted)',
];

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

    if ($action === 'save') {
        $planId = isset(MEMBERSHIP_PLANS[post('plan')]) ? post('plan') : null;
        $status = in_array(post('status'), ['ACTIVE', 'INACTIVE', 'SUSPENDED'], true) ? post('status') : 'INACTIVE';
        $joined = post('joined');
        $expiry = post('expiry');
        $visits = max(0, (int) post('visits'));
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
                'visits' => $visits,
            ] : ['plan' => null, 'status' => 'INACTIVE', 'visits' => $visits];
            $data['loyalty_points'] = $loyalty;
            if ($status === 'SUSPENDED') {
                $data += ['is_suspended' => 1, 'suspend_reason' => $reason, 'suspended_at' => $before['is_suspended'] ? $before['suspended_at'] : now()];
            } else {
                $data += ['is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null];
            }
            save_membership($uid, $data);
            audit('UPDATE_MEMBERSHIP', "Updated membership for $name: plan=" . ($planId ?: 'NONE') . ", status=$status, visits=$visits, loyalty=$loyalty.");
            if ($status === 'SUSPENDED' && !$before['is_suspended']) notify_membership($uid, 'SUSPENDED');
            elseif ($planId && !$before['plan']) notify_membership($uid, 'ACTIVATED');
            elseif ($before['is_suspended'] && $status !== 'SUSPENDED') notify_membership($uid, 'RESTORED');
            else notify_membership($uid, 'UPDATED');
            flash('success', "Membership for \"$name\" saved.");
            redirect($back);
        }
    } elseif ($action === 'clear') {
        save_membership($uid, ['plan' => null, 'status' => 'INACTIVE', 'joined_date' => null, 'expiry_date' => null, 'visits' => 0,
            'is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null]);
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
        save_membership($uid, ['plan' => 'STANDARD']);
        q("UPDATE membership_requests SET status = 'DONE' WHERE user_id = ? AND status = 'PENDING'", [$uid]);
        audit('UPDATE_MEMBERSHIP', "Applied downgrade request for $name: ELITE → STANDARD.");
        notify($uid, 'MEMBERSHIP', '🏋️ Membership DOWNGRADED', 'Your downgrade to Standard has been processed.', 'membership.php');
        flash('success', "\"$name\" moved to the Standard plan.");
        redirect($back);
    }
}

$members = rows("SELECT u.id, u.full_name, u.email, m.plan, m.status, m.joined_date, m.expiry_date, m.visits, m.loyalty_points,
                        m.is_suspended, m.suspend_reason, m.suspended_at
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
    'none' => count($members) - count($withPlan),
    'elite' => count(array_filter($members, fn($r) => $r['plan'] === 'ELITE')),
    'revenue' => array_sum(array_map(fn($r) => $r['plan'] && $r['eff'] === 'ACTIVE' ? MEMBERSHIP_PLANS[$r['plan']]['price'] : 0, $members)),
];

$rowsShown = array_values(array_filter($members, function ($r) use ($q, $filter) {
    if ($q !== '' && !str_contains(mb_strtolower($r['full_name']), mb_strtolower($q)) && !str_contains(mb_strtolower($r['email']), mb_strtolower($q))) return false;
    if (in_array($filter, ['ACTIVE', 'SUSPENDED', 'INACTIVE'], true)) return $r['eff'] === $filter;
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
            <?= $detailCard('Visit Count', (string) (int) $m['visits'], 'lifetime check-ins') ?>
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
<?php if ($pendingDowngrade): ?>
          <form method="post" style="font-size:0.8rem;line-height:1.6;padding:0.75rem 1rem;background:rgba(255,170,68,0.08);border:1px solid rgba(255,170,68,0.3);border-radius:var(--radius-sm);color:#ffcc88;margin-bottom:0.5rem;display:flex;justify-content:space-between;align-items:center;gap:0.75rem;flex-wrap:wrap">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="downgrade" /><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
            <span>Downgrade to Standard requested on <?= fmt_long($pendingDowngrade['created_at']) ?>.</span>
            <button type="submit" class="admin-btn admin-btn--sm">Apply Downgrade</button>
          </form>
<?php endif; ?>
        </div>

        <p class="admin-subsection-title" style="margin-bottom:0.85rem">Edit Membership</p>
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
              <select id="mem-status" name="status"><?= select_options(['ACTIVE' => 'Active', 'INACTIVE' => 'Inactive', 'SUSPENDED' => 'Suspended'], $m['eff'] === 'SUSPENDED' ? 'SUSPENDED' : ($m['plan'] ? $m['status'] : 'ACTIVE')) ?></select>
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
          <div class="admin-field-row">
            <div class="admin-field">
              <label for="mem-visits">Visit Count</label>
              <input type="number" id="mem-visits" name="visits" min="0" step="1" value="<?= (int) $m['visits'] ?>" />
            </div>
            <div class="admin-field">
              <label for="mem-loyalty">Loyalty Points</label>
              <input type="number" id="mem-loyalty" name="loyalty" min="0" step="1" value="<?= (int) $m['loyalty_points'] ?>" />
            </div>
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
        <form id="clear-membership-form" method="post" style="display:none" data-confirm="Remove <?= e($m['full_name']) ?>'s membership entirely? This clears their plan, dates, and visit history (loyalty points are kept). This cannot be undone.">
          <?= csrf_field() ?><input type="hidden" name="action" value="clear" /><input type="hidden" name="user_id" value="<?= (int) $m['id'] ?>" /><input type="hidden" name="back" value="<?= e($listQs) ?>" />
        </form>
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

$pageTitle = 'Memberships — Admin — TITAN / ONYX';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Memberships</span>
              <h1 class="admin-title">MEMBERSHIP MANAGEMENT</h1>
              <p class="admin-desc">View, activate, edit, renew, suspend, and remove each member's plan in detail.</p>
            </header>

            <div class="admin-stats" id="mem-stats" style="display:grid">
              <div class="admin-stat-card"><p class="admin-stat-label">Total Members</p><p class="admin-stat-value accent" id="stat-mem-total"><?= $stats['total'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Active</p><p class="admin-stat-value" id="stat-mem-active"><?= $stats['active'] ?></p></div>
              <div class="admin-stat-card"><p class="admin-stat-label">Suspended</p><p class="admin-stat-value" id="stat-mem-suspended"><?= $stats['suspended'] ?></p></div>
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
<?php foreach (['ALL' => 'All', 'ACTIVE' => 'Active', 'SUSPENDED' => 'Suspended', 'INACTIVE' => 'No Plan', 'STANDARD' => 'Standard', 'ELITE' => 'Elite'] as $key => $label): ?>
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
                    <td<?= $r['is_suspended'] ? ' title="Suspended: ' . e($r['suspend_reason'] ?: 'No reason given') . '"' : '' ?>><?= pill($r['eff'], MEM_STYLE[$r['eff']]) ?></td>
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
