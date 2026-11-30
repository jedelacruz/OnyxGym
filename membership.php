<?php
// ============================================
// ONYX GYM — Membership
// Guest: compare plans | Member: current plan, renew, upgrade, downgrade request
//   ?select=PLAN   opens the plan modal (or the login prompt for guests)
//   ?upgrade=ELITE opens the upgrade modal
// ============================================
require __DIR__ . '/includes/functions.php';
$user = current_user();
if ($user && $user['role'] === 'ADMIN' && get('select')) redirect('admin.php');
$isMember = $user && $user['role'] !== 'ADMIN';

if (is_post() && $isMember) {
    verify_csrf();
    $uid = (int) $user['id'];
    $action = post('action');
    $planId = post('plan');
    $m = get_membership($uid);

    if ($action === 'choose' && isset(MEMBERSHIP_PLANS[$planId])) {
        $_SESSION['activate_plan'] = $planId;
        unset($_SESSION['activate']);
        redirect('membership-activate.php');
    }
    if ($action === 'upgrade' && $planId === 'ELITE' && $m['plan'] === 'STANDARD') {
        save_membership($uid, ['plan' => 'ELITE', 'status' => 'ACTIVE']);
        notify_membership($uid, 'UPGRADED');
        flash('success', 'Upgraded to Elite! Your access has been updated.');
        redirect('membership.php');
    }
    if ($action === 'downgrade' && $m['plan'] === 'ELITE') {
        if (val("SELECT id FROM membership_requests WHERE user_id = ? AND status = 'PENDING'", [$uid])) {
            flash('success', 'You already have a pending downgrade request. Our team will contact you before your next billing cycle.');
        } else {
            insert('membership_requests', ['user_id' => $uid, 'from_plan' => 'ELITE', 'to_plan' => 'STANDARD', 'status' => 'PENDING', 'created_at' => now()]);
            audit('DOWNGRADE_REQUEST', "Member #$uid ({$user['full_name']}) requested downgrade from ELITE to STANDARD");
            flash('success', "Downgrade request submitted! Our team will process it before your next billing cycle. You'll keep your current benefits until then.");
        }
        redirect('membership.php');
    }
    redirect('membership.php');
}

$select = isset(MEMBERSHIP_PLANS[get('select')]) ? get('select') : null;
$upgrade = get('upgrade') === 'ELITE' ? 'ELITE' : null;

if ($isMember) {
    $m = get_membership((int) $user['id']);
    $plan = $m['plan'] ? MEMBERSHIP_PLANS[$m['plan']] : null;
    $daysLeft = days_left($m['expiry_date']);
    $status = membership_status($m);
    $isActive = $plan && $m['status'] === 'ACTIVE' && $daysLeft > 0;
    $pendingDowngrade = (bool) val("SELECT id FROM membership_requests WHERE user_id = ? AND status = 'PENDING'", [$user['id']]);

    // Which plan cards to offer underneath
    if (!$isActive) {
        $otherLabel = $plan ? 'Change Plan' : 'Choose a Plan';
        $otherPlans = $plan ? [$m['plan'] === 'ELITE' ? 'STANDARD' : 'ELITE'] : ['STANDARD', 'ELITE'];
    } else {
        $otherId = $m['plan'] === 'ELITE' ? 'STANDARD' : 'ELITE';
        $otherLabel = $otherId === 'ELITE' ? 'Upgrade Your Plan' : 'Other Plan';
        $otherPlans = [$otherId];
    }
}

// ---- Modals (printed after the page) ----
ob_start();
if ($select && !$user): ?>
    <div id="login-prompt-modal" class="member-modal-overlay is-open" data-close-href="membership.php">
      <div class="member-modal member-modal-wrap">
        <h2 class="member-modal-plan" style="font-size:1.25rem">Access Restricted</h2>
        <p style="color:var(--text-muted);font-size:0.9rem;line-height:1.6;margin:0 0 1.5rem">
          Log in or register to select a membership plan.
        </p>
        <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap">
          <a href="login.php?redirect=membership.php" class="member-btn">Login</a>
          <a href="register.php" class="member-btn member-btn--ghost">Register</a>
          <a href="membership.php" class="member-btn member-btn--ghost">Cancel</a>
        </div>
      </div>
    </div>
<?php elseif ($select && $isMember): $p = MEMBERSHIP_PLANS[$select]; ?>
    <div class="member-modal-overlay is-open" id="plan-modal-overlay" data-close-href="membership.php">
      <div class="member-modal member-modal-wrap" id="plan-modal-content">
        <a href="membership.php" class="member-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        <p class="member-modal-plan"><?= e($p['name']) ?></p>
        <p class="member-modal-price"><?= plan_price_label($select) ?></p>
        <ul class="member-modal-features">
<?php foreach ($p['features'] as $feat): ?>
          <li><?= e($feat) ?></li>
<?php endforeach; ?>
        </ul>
        <form method="post" style="margin:0">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="choose" />
          <input type="hidden" name="plan" value="<?= e($select) ?>" />
          <button type="submit" class="member-btn" style="width:100%" id="plan-modal-select">Activate Plan</button>
        </form>
      </div>
    </div>
<?php elseif ($upgrade && $isMember && $m['plan'] === 'STANDARD'): $p = MEMBERSHIP_PLANS['ELITE']; ?>
    <div class="member-modal-overlay is-open" id="plan-modal-overlay" data-close-href="membership.php">
      <div class="member-modal member-modal-wrap" id="plan-modal-content">
        <a href="membership.php" class="member-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        <p class="member-modal-plan">Upgrade to <?= e($p['name']) ?></p>
        <p class="member-modal-price"><?= plan_price_label('ELITE') ?></p>
        <p style="color:var(--text-muted);font-size:0.85rem;margin:0 0 1rem">
          Your plan will upgrade immediately. New monthly rate: <?= plan_price_label('ELITE') ?>
          (+<?= money(MEMBERSHIP_PLANS['ELITE']['price'] - MEMBERSHIP_PLANS['STANDARD']['price']) ?> vs Standard).
        </p>
        <ul class="member-modal-features">
<?php foreach ($p['features'] as $feat): ?>
          <li><?= e($feat) ?></li>
<?php endforeach; ?>
        </ul>
        <form method="post" style="margin:0">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="upgrade" />
          <input type="hidden" name="plan" value="ELITE" />
          <button type="submit" class="member-btn" style="width:100%" id="plan-modal-upgrade">Confirm Upgrade</button>
        </form>
      </div>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Membership — TITAN / ONYX';
$pageCss = ['css/member.css'];
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
<?php if ($isMember): ?>
        <!-- Member view (logged-in customers) -->
        <div id="membership-member-view">
          <section class="section-padding page-hero text-center">
            <div class="page-intro text-center">
              <span class="page-kicker">Member Portal</span>
              <h1 class="page-title">info</h1>
              <p class="uppercase-wide text-muted">Your current protocol, access rights, and upgrade options.</p>
            </div>
          </section>

          <div class="mem-page-wrap">
            <?= flash_box('member-msg') ?>

<?php if (!$plan): ?>
            <div id="mem-no-plan" class="member-empty-cta">
              <h2>No Active Membership</h2>
              <p>You haven't activated a plan yet. Choose a tier below to join the Circle.</p>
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
<?php if ($status === 'SUSPENDED'): ?>
                  <span class="member-badge member-badge--inactive" id="mem-current-badge">Suspended</span>
<?php else: ?>
                  <span class="member-badge <?= $isActive ? 'member-badge--active' : 'member-badge--inactive' ?>" id="mem-current-badge"><?= $isActive ? 'Active' : 'Inactive' ?></span>
<?php endif; ?>
                </div>
                <div class="mem-plan-meta">
                  <div class="mem-plan-meta-item"><label>Status</label><p id="mem-current-status"><?= $status === 'SUSPENDED' ? 'Suspended' : ($isActive ? 'Active' : 'Inactive') ?></p></div>
                  <div class="mem-plan-meta-item"><label>Member Since</label><p id="mem-current-since"><?= fmt_long($m['joined_date']) ?></p></div>
                  <div class="mem-plan-meta-item"><label>Renewal Date</label><p id="mem-current-expiry"><?= fmt_long($m['expiry_date']) ?></p></div>
                  <div class="mem-plan-meta-item"><label>Days Remaining</label><p id="mem-current-days"><?= $daysLeft ?> days</p></div>
                  <div class="mem-plan-meta-item"><label>Monthly Cost</label><p id="mem-current-cost"><?= plan_price_label($m['plan']) ?></p></div>
                </div>
<?php if ($status === 'SUSPENDED' && $m['suspend_reason']): ?>
                <p style="font-size:0.8rem;color:#ff8888;margin:0 0 1rem">Suspended: <?= e($m['suspend_reason']) ?> — please contact the front desk.</p>
<?php endif; ?>
                <p class="mem-access-title">Your Access</p>
                <ul class="mem-access-list" id="mem-current-access">
<?php foreach ($plan['access'] as [$label, $value]): ?>
                  <li><span><?= e($label) ?></span><span><?= e($value) ?></span></li>
<?php endforeach; ?>
                </ul>
<?php if (!$isActive): ?>
                <form method="post" id="mem-renew-wrap" style="margin-top:1.5rem">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="choose" />
                  <input type="hidden" name="plan" value="<?= e($m['plan']) ?>" />
                  <button type="submit" class="member-btn" id="mem-renew-btn">Renew Membership</button>
                </form>
<?php endif; ?>
              </div>
            </div>
<?php endif; ?>

            <div id="mem-other-section">
              <p class="mem-section-label" id="mem-other-label"><?= e($otherLabel) ?></p>
              <div class="mem-plans-grid" id="mem-other-grid">
<?php foreach ($otherPlans as $pid):
    $p = MEMBERSHIP_PLANS[$pid];
    $isUpgrade = $m['plan'] === 'STANDARD' && $pid === 'ELITE';
    $isDowngrade = $m['plan'] === 'ELITE' && $pid === 'STANDARD';
    $label = $isUpgrade ? 'Upgrade to Elite' : ($isDowngrade ? 'Request Downgrade' : (!$m['plan'] ? 'Activate ' . $p['name'] : 'Select Plan'));
    if ($isDowngrade && $pendingDowngrade) $label = 'Request Submitted';
?>
                <div class="mem-other-card<?= $pid === 'ELITE' ? ' is-elite' : '' ?>">
                  <h3><?= e(mb_strtoupper($p['name'])) ?></h3>
                  <p class="mem-plan-price"><?= plan_price_label($pid) ?></p>
                  <ul class="mem-other-features">
<?php foreach ($p['access'] as [$a, $b]): ?>
                    <li><?= e("$a: $b") ?></li>
<?php endforeach; ?>
                  </ul>
<?php if ($isUpgrade && $isActive): ?>
                  <a href="membership.php?upgrade=ELITE" class="member-btn" id="plan-btn-<?= $pid ?>"><?= e($label) ?></a>
<?php elseif ($isDowngrade && $isActive): ?>
                  <form method="post" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="downgrade" />
                    <button type="submit" class="member-btn member-btn--ghost" id="plan-btn-<?= $pid ?>"<?= $pendingDowngrade ? ' disabled' : '' ?>><?= e($label) ?></button>
                  </form>
                  <p style="font-size:0.7rem;color:var(--text-muted);margin:0.75rem 0 0;text-align:center" id="downgrade-notice">Downgrades require 30-day notice before next billing cycle.</p>
<?php else: ?>
                  <a href="membership.php?select=<?= $pid ?>" class="member-btn" id="plan-btn-<?= $pid ?>"><?= e($isActive ? $label : ($m['plan'] ? 'Select Plan' : $label)) ?></a>
<?php endif; ?>
                </div>
<?php endforeach; ?>
              </div>
            </div>
          </div>
        </div>
<?php else: ?>
        <!-- Guest view (not logged in) -->
        <div id="membership-guest-view">
        <section class="section-padding page-hero text-center">
          <div class="page-intro text-center">
            <span class="page-kicker">Protocol Selection</span>
            <h1 class="page-title">JOIN THE<br />CIRCLE</h1>
            <p class="uppercase-wide text-muted">
              Select your level of biological commitment. All tiers grant access to the Onyx core infrastructure.
            </p>
          </div>
        </section>

        <section class="section-padding section--tight-bottom">
          <div class="compare-scroll">
          <div class="compare-table glass-card">
            <div class="compare-head">
              <div class="compare-head-label">Feature Matrix</div>
              <div class="compare-head-tier">
                <p class="compare-tier-name">STANDARD</p>
                <p class="compare-tier-price uppercase-wide text-muted">₱3,500/MO</p>
              </div>
              <div class="compare-head-tier elite">
                <p class="compare-tier-name">ELITE</p>
                <p class="compare-tier-price uppercase-wide text-muted">₱15,000/MO</p>
              </div>
            </div>
            <div>
              <div class="compare-row">
                <div class="compare-feature">Access Hours</div>
                <div class="compare-cell">24/7 Protocol</div>
                <div class="compare-cell elite">24/7 Priority</div>
              </div>
              <div class="compare-row">
                <div class="compare-feature">Telemetric Monitoring</div>
                <div class="compare-cell">Standard</div>
                <div class="compare-cell elite">Live 1:1 Coaching</div>
              </div>
              <div class="compare-row">
                <div class="compare-feature">Recovery Access</div>
                <div class="compare-cell">Basic Zone</div>
                <div class="compare-cell elite">Unlimited Cryo + IR</div>
              </div>
              <div class="compare-row">
                <div class="compare-feature">Nutrient Protocol</div>
                <div class="compare-cell">Pay-per-use</div>
                <div class="compare-cell elite">Full Inclusion</div>
              </div>
              <div class="compare-row">
                <div class="compare-feature">Private Suites</div>
                <div class="compare-cell">—</div>
                <div class="compare-cell elite compare-check">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="20 6 9 17 4 12" />
                  </svg>
                  <span class="sr-only">Included</span>
                </div>
              </div>
              <div class="compare-row">
                <div class="compare-feature">Neural Pulse Scans</div>
                <div class="compare-cell">Monthly</div>
                <div class="compare-cell elite">Weekly Precision</div>
              </div>
              <div class="compare-row">
                <div class="compare-feature">Guest Access</div>
                <div class="compare-cell">—</div>
                <div class="compare-cell elite">2 Passes / Moon</div>
              </div>
            </div>
            <div class="compare-foot">
              <div></div>
              <div>
                <form action="membership.php" method="get" style="margin:0"><input type="hidden" name="select" value="STANDARD" /><button type="submit" class="btn-std">Select Standard</button></form>
              </div>
              <div>
                <form action="membership.php" method="get" style="margin:0"><input type="hidden" name="select" value="ELITE" /><button type="submit" class="btn-elite">Select Elite</button></form>
              </div>
            </div>
          </div>
          </div>
        </section>
        </div><!-- /membership-guest-view -->
<?php endif; ?>

        <section class="section-padding faq-section">
          <div class="faq-wrap">
            <div class="faq-title-block">
              <h2>FREQUENTLY ASKED PROTOCOLS</h2>
              <div class="faq-title-bar" aria-hidden="true"></div>
            </div>
            <div class="faq-list">
              <details class="faq-item">
                <summary>
                  How do I secure an initial scan?
                  <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                  </svg>
                </summary>
                <p class="faq-answer">
                  All memberships begin with a mandatory Neural Scan Protocol to calibrate our systems to your biology. You can schedule this immediately after successful transmission of your membership payment.
                </p>
              </details>
              <details class="faq-item">
                <summary>
                  What is the Obsidian Grade security?
                  <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                  </svg>
                </summary>
                <p class="faq-answer">
                  Our BGC facility is built with privacy-first architecture. Elite members enjoy localized biometric locks and dedicated private training suites to ensure zero interference.
                </p>
              </details>
              <details class="faq-item">
                <summary>
                  Can I switch tiers mid-cycle?
                  <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                  </svg>
                </summary>
                <p class="faq-answer">
                  Upgrades to the Elite Circle are processed instantly. Downgrades to Standard Circle require a 30-day signal notice before the next billing telemetry cycle.
                </p>
              </details>
              <details class="faq-item">
                <summary>
                  Is there a trial protocol?
                  <svg class="faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                  </svg>
                </summary>
                <p class="faq-answer">
                  We do not offer 'day passes'. Our environment is optimized for long-term physiological shifts. High-intent individuals can request a facility tour via the Lab page.
                </p>
              </details>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
