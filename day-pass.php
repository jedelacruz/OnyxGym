<?php
// ============================================
// ONYX GYM — Day pass (₱500, one visit on a chosen date)
//   Guests see the offer; logged-in members buy for themselves or a friend.
//   ?pass=ID shows a pass with its QR / code for the front desk.
// ============================================
require __DIR__ . '/includes/functions.php';
$user = current_user();
if ($user && $user['role'] !== 'CUSTOMER') redirect(home_for($user));
$error = '';
$f = ['guest_name' => $user['full_name'] ?? '', 'visit_date' => date('Y-m-d')];

if (is_post() && $user) {
    verify_csrf();
    $f = ['guest_name' => mb_substr(post('guest_name'), 0, 120), 'visit_date' => post('visit_date')];
    if (mb_strlen($f['guest_name']) < 2) $error = 'Enter the name of the person visiting.';
    elseif ($problem = day_pass_date_problem($f['visit_date'])) $error = $problem;
    else {
        $token = create_intent((int) $user['id'], 'DAY_PASS', 'Day pass · ' . $f['guest_name'] . ' · ' . fmt_long($f['visit_date']), DAY_PASS_PRICE,
            $f + ['back' => 'day-pass.php']);
        go_pay($token);
    }
}

$pass = $user && get('pass') ? row('SELECT * FROM day_passes WHERE id = ? AND user_id = ?', [(int) get('pass'), $user['id']]) : null;
$passes = $user ? rows('SELECT * FROM day_passes WHERE user_id = ? ORDER BY visit_date DESC LIMIT 10', [$user['id']]) : [];

$pageTitle = 'Day Pass — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
$needsQr = (bool) $pass;
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <h1 class="member-greeting" style="font-size:clamp(1.6rem,3.5vw,2.5rem);margin-bottom:0.5rem">DAY PASS</h1>
          <p class="text-muted" style="margin:0 0 1.5rem;max-width:36rem">Full gym access for one day, including the recovery suite — ₱<?= number_format(DAY_PASS_PRICE) ?>. Great for trying us out or bringing a friend.</p>
          <?= $error ? '<div class="member-msg error" role="alert">' . e($error) . '</div>' : flash_box('member-msg') ?>

<?php if ($pass): ?>
          <section class="pass-card" aria-label="Day pass <?= e($pass['code']) ?>">
            <div>
              <p class="mem-section-label" style="margin:0">Show this at the front desk</p>
              <p class="pass-code"><?= e($pass['code']) ?></p>
              <p style="margin:0;font-size:0.9rem"><strong><?= e($pass['guest_name']) ?></strong> · <?= fmt_long($pass['visit_date']) ?></p>
              <p style="margin:0.6rem 0 0"><span class="chip <?= $pass['status'] === 'ACTIVE' ? 'chip--ok' : ($pass['status'] === 'USED' ? 'chip--accent' : 'chip--danger') ?>"><?= e(strtolower($pass['status'])) ?></span>
<?php if ($pass['payment_id']): ?>
                <a href="receipt.php?id=<?= (int) $pass['payment_id'] ?>" class="auth-inline-link" style="margin-left:0.5rem;font-size:0.8rem">Receipt</a>
<?php endif; ?>
              </p>
            </div>
            <div class="qr-box">
              <div data-qr="<?= e($pass['code']) ?>" data-qr-size="132"><?= e($pass['code']) ?></div>
              <span class="qr-caption"><?= e($pass['code']) ?></span>
            </div>
          </section>
<?php endif; ?>

<?php if (!$user): ?>
          <div class="member-empty-cta">
            <h2>Create a free account to buy a pass</h2>
            <p>It takes a minute. You'll get the pass code by email and on your dashboard.</p>
            <a href="register.php" class="member-btn">Create account</a>
            <a href="login.php?redirect=day-pass.php" class="member-btn member-btn--ghost">Log in</a>
          </div>
<?php else: ?>
          <p class="member-section-title" style="margin-top:2rem">Buy a day pass</p>
          <form method="post" class="pt-form">
            <?= csrf_field() ?>
            <div class="pt-row">
              <div>
                <label for="dp-name">Visitor's name</label>
                <input id="dp-name" name="guest_name" required value="<?= e($f['guest_name']) ?>" />
              </div>
              <div>
                <label for="dp-date">Visit date</label>
                <input id="dp-date" type="date" name="visit_date" required value="<?= e($f['visit_date']) ?>" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+30 days')) ?>" />
              </div>
            </div>
            <div><button type="submit" class="member-btn" data-once>Continue to payment · ₱<?= number_format(DAY_PASS_PRICE) ?></button></div>
          </form>

<?php if ($passes): ?>
          <p class="member-section-title" style="margin-top:2.5rem">My passes</p>
          <div class="member-table-wrap">
            <table class="member-table">
              <thead><tr><th>Code</th><th>Visitor</th><th>Date</th><th>Status</th><th></th></tr></thead>
              <tbody>
<?php foreach ($passes as $p): ?>
                <tr>
                  <td><strong><?= e($p['code']) ?></strong></td>
                  <td><?= e($p['guest_name']) ?></td>
                  <td><?= fmt_long($p['visit_date']) ?></td>
                  <td><span class="chip <?= $p['status'] === 'ACTIVE' ? 'chip--ok' : ($p['status'] === 'USED' ? 'chip--accent' : 'chip--danger') ?>"><?= e(strtolower($p['status'])) ?></span></td>
                  <td><a href="day-pass.php?pass=<?= (int) $p['id'] ?>" class="order-detail-link">Show</a></td>
                </tr>
<?php endforeach; ?>
              </tbody>
            </table>
          </div>
<?php endif; ?>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
