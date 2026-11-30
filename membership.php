<?php
// ============================================
// ONYX GYM — Membership
//   Guest : compare plans
//   Member: current plan, renew (early or after expiry), prorated upgrade,
//           downgrade at next renewal, freeze / unfreeze, payment history
//   ?select=PLAN opens the plan modal · ?upgrade=ELITE opens the upgrade modal
// ============================================
require __DIR__ . '/includes/functions.php';
$user = current_user();
if ($user && $user['role'] !== 'CUSTOMER' && get('select')) redirect(home_for($user));
$isMember = $user && $user['role'] === 'CUSTOMER';

if (is_post() && $isMember) {
    verify_csrf();
    $uid = (int) $user['id'];
    $action = post('action');
    $planId = post('plan');
    $m = get_membership($uid);

    try {
        if ($action === 'choose' && isset(MEMBERSHIP_PLANS[$planId])) {
            if ((int) $m['is_suspended']) throw new RuntimeException('Your membership is suspended. Please visit the front desk.');
            $_SESSION['activate_plan'] = $planId;
            unset($_SESSION['activate']);
            redirect('membership-activate.php');
        }
        if ($action === 'renew' && $m['plan']) {
            if ((int) $m['is_suspended']) throw new RuntimeException('Your membership is suspended. Please visit the front desk.');
            $next = $m['pending_plan'] ?: $m['plan'];
            $token = create_intent($uid, 'RENEW', MEMBERSHIP_PLANS[$next]['name'] . ' membership · 30 days', plan_price($next),
                ['plan' => $next, 'back' => 'membership.php']);
            go_pay($token);
        }
        if ($action === 'upgrade' && $m['plan'] === 'STANDARD') {
            if (!membership_is_active($m)) throw new RuntimeException('Renew your plan first, then you can upgrade.');
            $price = upgrade_price($m);
            $token = create_intent($uid, 'UPGRADE', 'Upgrade to Elite · ' . days_left($m['expiry_date']) . ' days left in your term', $price,
                ['plan' => 'ELITE', 'back' => 'membership.php']);
            go_pay($token);
        }
        if ($action === 'downgrade' && $m['plan'] === 'ELITE') {
            if ($m['pending_plan'] === 'STANDARD') throw new RuntimeException('Your downgrade is already scheduled for your next renewal.');
            save_membership($uid, ['pending_plan' => 'STANDARD']);
            insert('membership_requests', ['user_id' => $uid, 'from_plan' => 'ELITE', 'to_plan' => 'STANDARD', 'status' => 'PENDING', 'created_at' => now()]);
            audit('DOWNGRADE_REQUEST', "Member #$uid ({$user['full_name']}) scheduled a downgrade from ELITE to STANDARD at next renewal");
            flash('success', 'Done. You keep Elite until ' . fmt_long($m['expiry_date']) . ', then renew as Standard (' . plan_price_label('STANDARD') . ').');
            redirect('membership.php');
        }
        if ($action === 'cancel_downgrade' && $m['pending_plan']) {
            save_membership($uid, ['pending_plan' => null]);
            q("UPDATE membership_requests SET status = 'CANCELLED' WHERE user_id = ? AND status = 'PENDING'", [$uid]);
            flash('success', 'Downgrade cancelled. You will renew as Elite.');
            redirect('membership.php');
        }
        if ($action === 'freeze') {
            freeze_membership($uid, (int) post('days'));
            audit('MEMBERSHIP_FROZEN', "Member #$uid froze membership for " . (int) post('days') . ' days');
            flash('success', 'Membership frozen for ' . (int) post('days') . ' days. Your expiry date moved back by the same amount.');
            redirect('membership.php');
        }
        if ($action === 'unfreeze') {
            unfreeze_membership($uid);
            flash('success', 'Welcome back! Your membership is active again.');
            redirect('membership.php');
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('membership.php');
}

$select = isset(MEMBERSHIP_PLANS[get('select')]) ? get('select') : null;
$upgrade = get('upgrade') === 'ELITE';

if ($isMember) {
    $m = get_membership((int) $user['id']);
    $plan = $m['plan'] ? MEMBERSHIP_PLANS[$m['plan']] : null;
    $daysLeft = days_left($m['expiry_date']);
    $status = membership_status($m);
    $isActive = $plan && membership_is_active($m);
    $payments = rows('SELECT * FROM membership_payments WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 12', [$user['id']]);
    $upgradePrice = $plan && $m['plan'] === 'STANDARD' && $isActive ? upgrade_price($m) : null;
    $otherPlans = $plan ? [$m['plan'] === 'ELITE' ? 'STANDARD' : 'ELITE'] : ['STANDARD', 'ELITE'];
}

// ---- Modals ----
ob_start();
if ($select && !$user): ?>
    <div id="login-prompt-modal" class="member-modal-overlay is-open" data-close-href="membership.php">
      <div class="member-modal member-modal-wrap" role="dialog" aria-modal="true" aria-labelledby="lp-title">
        <h2 class="member-modal-plan" id="lp-title" style="font-size:1.25rem">Log in to join</h2>
        <p style="color:var(--text-muted);font-size:0.9rem;line-height:1.6;margin:0 0 1.5rem">
          Create a free account or log in to choose a membership plan.
        </p>
        <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap">
          <a href="login.php?redirect=<?= urlencode('membership.php?select=' . $select) ?>" class="member-btn">Log in</a>
          <a href="register.php" class="member-btn member-btn--ghost">Register</a>
          <a href="membership.php" class="member-btn member-btn--ghost">Cancel</a>
        </div>
      </div>
    </div>
<?php elseif ($select && $isMember): $p = MEMBERSHIP_PLANS[$select]; ?>
    <div class="member-modal-overlay is-open" id="plan-modal-overlay" data-close-href="membership.php">
      <div class="member-modal member-modal-wrap" role="dialog" aria-modal="true" aria-labelledby="pm-title">
        <a href="membership.php" class="member-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        <p class="member-modal-plan" id="pm-title"><?= e($p['name']) ?></p>
        <p class="member-modal-price"><?= plan_price_label($select) ?></p>
        <p style="color:var(--text-muted);font-size:0.85rem;margin:0 0 1rem"><?= e($p['tagline']) ?></p>
        <ul class="member-modal-features">
<?php foreach ($p['features'] as $feat): ?>
          <li><?= e($feat) ?></li>
<?php endforeach; ?>
        </ul>
        <form method="post" style="margin:0">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="choose" />
          <input type="hidden" name="plan" value="<?= e($select) ?>" />
          <button type="submit" class="member-btn" style="width:100%" id="plan-modal-select">Continue · <?= plan_price_label($select) ?></button>
        </form>
      </div>
    </div>
<?php elseif ($upgrade && $isMember && $upgradePrice !== null): $p = MEMBERSHIP_PLANS['ELITE']; ?>
    <div class="member-modal-overlay is-open" id="plan-modal-overlay" data-close-href="membership.php">
      <div class="member-modal member-modal-wrap" role="dialog" aria-modal="true" aria-labelledby="up-title">
        <a href="membership.php" class="member-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        <p class="member-modal-plan" id="up-title">Upgrade to Elite</p>
        <p class="member-modal-price"><?= money($upgradePrice) ?> <span style="font-size:0.9rem;color:var(--text-muted)">today</span></p>
        <p style="color:var(--text-muted);font-size:0.85rem;line-height:1.6;margin:0 0 1rem">
          You only pay the difference for the <?= $daysLeft ?> day<?= $daysLeft === 1 ? '' : 's' ?> left in your current term
          (<?= money(plan_price('ELITE') - plan_price('STANDARD')) ?> × <?= $daysLeft ?>/30). Elite starts right away;
          from your next renewal on <?= fmt_long($m['expiry_date']) ?> you pay <?= plan_price_label('ELITE') ?>.
        </p>
        <ul class="member-modal-features">
<?php foreach ($p['features'] as $feat): ?>
          <li><?= e($feat) ?></li>
<?php endforeach; ?>
        </ul>
        <form method="post" style="margin:0">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="upgrade" />
          <button type="submit" class="member-btn" style="width:100%" id="plan-modal-upgrade">Pay <?= money($upgradePrice) ?> and upgrade</button>
        </form>
      </div>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Membership — ONYX GYM';
$pageCss = ['css/member.css'];
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
<?php if ($isMember): ?>
        <div id="membership-member-view">
          <section class="section-padding page-hero text-center page-hero--compact">
            <div class="page-intro text-center">
              <span class="page-kicker">Membership</span>
              <h1 class="page-title">My Plan</h1>
              <p class="text-muted">Renew, upgrade, freeze and see your receipts.</p>
            </div>
          </section>

          <div class="mem-page-wrap">
            <?= flash_box('member-msg') ?>

<?php if (!$plan): ?>
            <div id="mem-no-plan" class="member-empty-cta">
              <h2>No membership yet</h2>
              <p>Pick a plan below to get 24/7 access and book classes. Just visiting? <a href="day-pass.php">Buy a ₱<?= number_format(DAY_PASS_PRICE) ?> day pass</a>.</p>
            </div>
<?php else: ?>
            <div id="mem-current-section">
              <p class="mem-section-label">Current Plan</p>
              <div class="mem-current-card<?= $isActive ? '' : ' is-inactive' ?>" id="mem-current-card">
                <div class="mem-plan-header">
                  <div>
                    <p class="mem-plan-name" id="mem-current-name"><?= e(mb_strtoupper($plan['name'])) ?></p>
                    <p class="mem-plan-price" id="mem-current-price"><?= plan_price_label($m['plan']) ?></p>
                  </div>
                  <?= membership_status_pill($status) ?>
                </div>
                <div class="mem-plan-meta">
                  <div class="mem-plan-meta-item"><label>Member since</label><p><?= fmt_long($m['joined_date']) ?></p></div>
                  <div class="mem-plan-meta-item"><label><?= $status === 'EXPIRED' ? 'Expired on' : 'Valid until' ?></label><p id="mem-current-expiry"><?= fmt_long($m['expiry_date']) ?></p></div>
                  <div class="mem-plan-meta-item"><label>Days left</label><p id="mem-current-days"><?= $daysLeft ?></p></div>
                  <div class="mem-plan-meta-item"><label>Visits</label><p><?= (int) $m['visits'] ?></p></div>
                  <div class="mem-plan-meta-item"><label>Next renewal</label><p><?= plan_price_label($m['pending_plan'] ?: $m['plan']) ?><?= $m['pending_plan'] ? ' (Standard)' : '' ?></p></div>
                </div>
<?php if ($status === 'SUSPENDED'): ?>
                <p class="mem-alert mem-alert--danger">Suspended<?= $m['suspend_reason'] ? ': ' . e($m['suspend_reason']) : '' ?>. Please visit the front desk to sort it out.</p>
<?php elseif ($status === 'FROZEN'): ?>
                <p class="mem-alert mem-alert--info">Frozen until <?= fmt_long($m['frozen_until']) ?>. Check-in and class booking are paused; your expiry already moved back.</p>
<?php elseif ($status === 'EXPIRED'): ?>
                <p class="mem-alert mem-alert--warn">Your plan expired on <?= fmt_long($m['expiry_date']) ?>. Renew to get back in.</p>
<?php elseif ($daysLeft <= 3): ?>
                <p class="mem-alert mem-alert--warn"><?= e(describe_countdown($m['expiry_date'])) ?>. Renew now to avoid a gap.</p>
<?php endif; ?>
<?php if ($m['pending_plan']): ?>
                <p class="mem-alert mem-alert--info">Scheduled: you'll switch to <strong>Standard</strong> at your next renewal.</p>
<?php endif; ?>

                <div class="mem-actions">
<?php if ($status !== 'SUSPENDED'): ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="renew" />
                    <button type="submit" class="member-btn"><?= $isActive ? 'Renew early' : 'Renew now' ?> · <?= plan_price_label($m['pending_plan'] ?: $m['plan']) ?></button>
                  </form>
<?php endif; ?>
<?php if ($upgradePrice !== null && $status !== 'FROZEN'): ?>
                  <a href="membership.php?upgrade=ELITE" class="member-btn member-btn--ghost">Upgrade to Elite · <?= money($upgradePrice) ?></a>
<?php endif; ?>
<?php if ($m['plan'] === 'ELITE' && $isActive && !$m['pending_plan']): ?>
                  <form method="post" data-confirm="Switch to Standard at your next renewal? You keep Elite until <?= e(fmt_long($m['expiry_date'])) ?>.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="downgrade" />
                    <button type="submit" class="member-btn member-btn--ghost">Downgrade at renewal</button>
                  </form>
<?php elseif ($m['pending_plan']): ?>
                  <form method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="cancel_downgrade" />
                    <button type="submit" class="member-btn member-btn--ghost">Keep Elite</button>
                  </form>
<?php endif; ?>
                </div>

                <p class="mem-access-title">What's included</p>
                <ul class="mem-access-list" id="mem-current-access">
<?php foreach ($plan['access'] as [$label, $value]): ?>
                  <li><span><?= e($label) ?></span><span><?= e($value) ?></span></li>
<?php endforeach; ?>
                </ul>
              </div>
            </div>

<?php if ($isActive && $status !== 'SUSPENDED'): ?>
            <div class="mem-freeze-card">
<?php if ($status === 'FROZEN'): ?>
              <div>
                <h3>Membership frozen</h3>
                <p class="text-muted">Back early? Unfreezing gives back the unused frozen days.</p>
              </div>
              <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="unfreeze" />
                <button type="submit" class="member-btn">Unfreeze now</button>
              </form>
<?php elseif ((int) $m['freeze_used']): ?>
              <div>
                <h3>Freeze used</h3>
                <p class="text-muted">You've used this term's freeze. You can freeze again after your next renewal.</p>
              </div>
<?php else: ?>
              <div>
                <h3>Travelling or injured?</h3>
                <p class="text-muted">Freeze your plan for <?= FREEZE_MIN_DAYS ?>–<?= FREEZE_MAX_DAYS ?> days once per term. Your expiry moves back by the same number of days.</p>
              </div>
              <form method="post" class="mem-freeze-form" data-confirm="Freeze your membership? Check-in and class booking pause until it ends.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="freeze" />
                <label for="freeze-days" class="visually-hidden">Days</label>
                <select id="freeze-days" name="days">
<?php foreach ([7, 14, 21, 30] as $d): ?>
                  <option value="<?= $d ?>"><?= $d ?> days</option>
<?php endforeach; ?>
                </select>
                <button type="submit" class="member-btn member-btn--ghost">Freeze</button>
              </form>
<?php endif; ?>
            </div>
<?php endif; ?>
<?php endif; ?>

<?php if (!$plan || !$isActive): ?>
            <div id="mem-other-section">
              <p class="mem-section-label"><?= $plan ? 'Or choose a different plan' : 'Choose a plan' ?></p>
              <div class="mem-plans-grid" id="mem-other-grid">
<?php foreach ($otherPlans as $pid): $p = MEMBERSHIP_PLANS[$pid]; ?>
                <div class="mem-other-card<?= $pid === 'ELITE' ? ' is-elite' : '' ?>">
                  <h3><?= e(mb_strtoupper($p['name'])) ?></h3>
                  <p class="mem-plan-price"><?= plan_price_label($pid) ?></p>
                  <p class="text-muted" style="font-size:0.85rem"><?= e($p['tagline']) ?></p>
                  <ul class="mem-other-features">
<?php foreach ($p['features'] as $f): ?>
                    <li><?= e($f) ?></li>
<?php endforeach; ?>
                  </ul>
                  <a href="membership.php?select=<?= $pid ?>" class="member-btn" id="plan-btn-<?= $pid ?>">Choose <?= e($p['name']) ?></a>
                </div>
<?php endforeach; ?>
              </div>
            </div>
<?php endif; ?>

<?php if ($payments): ?>
            <div class="mem-history">
              <p class="mem-section-label">Payment history</p>
              <div class="member-table-wrap">
                <table class="member-table">
                  <thead><tr><th>Date</th><th>For</th><th>Amount</th><th>Paid with</th><th>Status</th><th></th></tr></thead>
                  <tbody>
<?php foreach ($payments as $pay): ?>
                    <tr>
                      <td><?= fmt_date($pay['created_at']) ?></td>
                      <td><?= e(INTENT_PURPOSE_LABELS[$pay['purpose']] ?? $pay['purpose']) ?><?= $pay['plan'] ? ' · ' . e(MEMBERSHIP_PLANS[$pay['plan']]['name'] ?? $pay['plan']) : '' ?></td>
                      <td><?= money($pay['amount']) ?></td>
                      <td><?= e($pay['details'] ?: (PAY_METHOD_LABELS[$pay['method']] ?? $pay['method'])) ?></td>
                      <td><span class="order-status-badge status-<?= e($pay['status'] === 'PAID' ? 'DELIVERED' : ($pay['status'] === 'REFUNDED' ? 'CANCELLED' : 'PENDING')) ?>"><?= e($pay['status']) ?></span></td>
                      <td><a href="receipt.php?id=<?= (int) $pay['id'] ?>" class="order-detail-link">Receipt</a></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
<?php endif; ?>
          </div>
        </div>
<?php else: ?>
        <div id="membership-guest-view">
        <section class="section-padding page-hero text-center">
          <div class="page-intro text-center">
            <span class="page-kicker">Membership</span>
            <h1 class="page-title">CHOOSE<br />YOUR PLAN</h1>
            <p class="text-muted page-lead">Month-to-month. No sign-up fee. Freeze once per term. Cancel any time by simply not renewing.</p>
          </div>
        </section>

        <section class="section-padding section--tight-bottom">
          <div class="compare-scroll">
          <div class="compare-table glass-card">
            <div class="compare-head">
              <div class="compare-head-label">What you get</div>
<?php foreach (MEMBERSHIP_PLANS as $pid => $p): ?>
              <div class="compare-head-tier<?= $pid === 'ELITE' ? ' elite' : '' ?>">
                <p class="compare-tier-name"><?= e(mb_strtoupper($p['name'])) ?></p>
                <p class="compare-tier-price uppercase-wide text-muted"><?= plan_price_label($pid) ?></p>
              </div>
<?php endforeach; ?>
            </div>
            <div>
<?php foreach (MEMBERSHIP_PLANS['STANDARD']['access'] as $i => [$label, $std]): $eli = MEMBERSHIP_PLANS['ELITE']['access'][$i][1]; ?>
              <div class="compare-row">
                <div class="compare-feature"><?= e($label) ?></div>
                <div class="compare-cell"><?= e($std) ?></div>
                <div class="compare-cell elite"><?= e($eli) ?></div>
              </div>
<?php endforeach; ?>
            </div>
            <div class="compare-foot">
              <div></div>
              <div><a href="membership.php?select=STANDARD" class="btn-std">Choose Standard</a></div>
              <div><a href="membership.php?select=ELITE" class="btn-elite">Choose Elite</a></div>
            </div>
          </div>
          </div>
          <p class="text-center text-muted" style="margin-top:1.5rem">Just visiting? <a href="day-pass.php">Buy a ₱<?= number_format(DAY_PASS_PRICE) ?> day pass</a> · <a href="classes.php">See the class schedule</a></p>
        </section>
        </div>
<?php endif; ?>

        <section class="section-padding faq-section">
          <div class="faq-wrap">
            <div class="faq-title-block">
              <h2>FREQUENTLY ASKED QUESTIONS</h2>
              <div class="faq-title-bar" aria-hidden="true"></div>
            </div>
            <div class="faq-list">
<?php
$faqs = [
    ['How do I get started?', 'Create an account, complete your profile, pick a plan and pay with card or GCash. Your membership starts right away and your check-in QR code appears on your dashboard.'],
    ['How do I check in?', 'Show the QR code on your dashboard at the front desk (or tell staff your member ID). One check-in counts as one visit.'],
    ['Can I switch plans mid-month?', 'Upgrading to Elite happens instantly and you only pay the difference for the days left in your term. Downgrades take effect at your next renewal, so you keep Elite until then.'],
    ['Can I pause my membership?', 'Yes. Freeze for 7 to 30 days once per term — your expiry date moves back by the same number of days. You can unfreeze early any time.'],
    ['Do you have day passes?', 'Yes — ₱' . number_format(DAY_PASS_PRICE) . ' for one visit on a date you choose. Buy it online and show the code at the front desk.'],
    ['Is personal training included?', 'Elite includes ' . ELITE_FREE_PT_PER_MONTH . ' free personal training sessions every month. Extra sessions (and Standard members) pay ₱' . number_format(PT_SESSION_PRICE) . ' per session.'],
];
foreach ($faqs as [$q, $a]): ?>
              <details class="faq-item">
                <summary>
                  <?= e($q) ?>
                  <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9" /></svg>
                </summary>
                <p class="faq-answer"><?= e($a) ?></p>
              </details>
<?php endforeach; ?>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
