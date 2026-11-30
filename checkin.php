<?php
// ============================================
// ONYX GYM — Front desk check-in (staff + owner)
//   Scan a member QR (camera, via html5-qrcode from a CDN) or type a member ID / name / day-pass code.
//   POST action=checkin  code=...           → check in by QR / ID / day-pass code
//   POST action=checkin  user_id=...        → check in a member picked from the name search
//   ?q=name                                 → search members by name / email / phone
// Rules live in checkin_member() / checkin_day_pass() (includes/gym.php).
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_staff();

$result = null;
if (is_post() && post('action') === 'checkin') {
    verify_csrf();
    $code = trim((string) post('code'));
    if (post('user_id')) {
        $result = checkin_member((int) post('user_id'), 'MANUAL', (int) $me['id']);
    } elseif (preg_match('/^DP-/i', $code)) {
        $result = checkin_day_pass($code, (int) $me['id']);
    } elseif ($code !== '') {
        $uid = parse_member_code($code);
        $result = $uid ? checkin_member($uid, str_starts_with(strtoupper($code), 'ONYX:') ? 'QR' : 'MANUAL', (int) $me['id'])
            : ['ok' => false, 'reason' => 'That code is not a valid member QR, member ID (ONYX-00002) or day-pass code. Try searching by name.', 'user' => null, 'membership' => null];
    } else {
        $result = ['ok' => false, 'reason' => 'Scan a QR code or type a member ID.', 'user' => null, 'membership' => null];
    }
    $_SESSION['checkin_result'] = $result;
    redirect('checkin.php');
}
$result = $_SESSION['checkin_result'] ?? null;
unset($_SESSION['checkin_result']);

$q = get('q');
$matches = $q !== '' ? rows("SELECT u.id, u.full_name, u.email, u.phone, m.plan, m.status, m.expiry_date, m.is_suspended, m.frozen_from, m.frozen_until
    FROM users u LEFT JOIN memberships m ON m.user_id = u.id
    WHERE u.role = 'CUSTOMER' AND (u.full_name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?) ORDER BY u.full_name LIMIT 8",
    ["%$q%", "%$q%", "%$q%"]) : [];

$todayList = rows("SELECT c.*, u.full_name, m.plan, d.guest_name, d.code, s.full_name AS staff_name FROM checkins c
    LEFT JOIN users u ON u.id = c.user_id LEFT JOIN memberships m ON m.user_id = c.user_id
    LEFT JOIN day_passes d ON d.id = c.day_pass_id LEFT JOIN users s ON s.id = c.checked_in_by
    WHERE c.created_at >= ? ORDER BY c.created_at DESC LIMIT 40", [date('Y-m-d 00:00:00')]);
$todayPasses = rows("SELECT * FROM day_passes WHERE visit_date = CURDATE() ORDER BY status, guest_name");

$pageTitle = 'Check-in — Front Desk — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
$pageScripts = <<<'HTML'
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
    <script>
    (function () {
      var btn = document.getElementById('scan-btn');
      var box = document.getElementById('scanner');
      var input = document.getElementById('checkin-code');
      if (!btn || !box) return;
      if (!window.Html5Qrcode) { btn.disabled = true; btn.textContent = 'Camera scan unavailable offline'; return; }
      var scanner = null;
      btn.addEventListener('click', function () {
        if (scanner) { scanner.stop().then(function () { box.hidden = true; scanner = null; btn.textContent = 'Scan with camera'; }); return; }
        box.hidden = false;
        scanner = new Html5Qrcode('scanner');
        btn.textContent = 'Stop camera';
        scanner.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, function (text) {
          scanner.stop().then(function () { input.value = text; input.form.submit(); });
        }).catch(function (err) {
          box.hidden = true; scanner = null; btn.textContent = 'Scan with camera';
          alert('Camera not available: ' + err);
        });
      });
      input.focus();
    })();
    </script>
HTML;
require __DIR__ . '/includes/header.php';
$r = $result;
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Front Desk</span>
              <h1 class="admin-title">CHECK-IN</h1>
              <p class="admin-desc">Scan the member's QR code, type their member ID, or search by name. Day-pass codes (DP-…) work too.</p>
            </header>
            <?= flash_box('admin-msg') ?>

            <div class="desk-layout">
              <section class="ov-panel" aria-labelledby="desk-scan">
                <div class="ov-panel-hd"><h2 id="desk-scan">Check a member in</h2></div>
                <form method="post" class="desk-form" autocomplete="off">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="checkin" />
                  <label for="checkin-code" class="visually-hidden">Member QR, ID or day-pass code</label>
                  <input id="checkin-code" name="code" class="desk-input" placeholder="Scan QR or type ONYX-00002 / DP-XXXXXX" autofocus />
                  <button type="submit" class="admin-btn">Check in</button>
                </form>
                <div style="display:flex;gap:0.5rem;flex-wrap:wrap;margin-top:0.6rem">
                  <button type="button" class="admin-btn admin-btn--ghost admin-btn--sm" id="scan-btn">Scan with camera</button>
                </div>
                <div id="scanner" class="desk-scanner" hidden></div>

<?php if ($r): $u = $r['user']; $m = $r['membership']; ?>
                <div class="desk-result <?= $r['ok'] ? 'desk-result--ok' : 'desk-result--no' ?>" role="status" aria-live="polite">
                  <p class="desk-verdict"><?= $r['ok'] ? 'ALLOWED' : 'DENIED' ?></p>
                  <p style="margin:0;font-size:0.95rem"><?= e($r['reason']) ?></p>
<?php if ($u): ?>
                  <div class="desk-person">
                    <span class="nav-avatar" style="width:2.75rem;height:2.75rem;font-size:1rem"><?= e(initial($u['full_name'])) ?></span>
                    <div>
                      <p><strong><?= e($u['full_name']) ?></strong> · <?= e(member_id($u['id'])) ?></p>
                      <p class="text-muted"><?= $m && $m['plan'] ? e(MEMBERSHIP_PLANS[$m['plan']]['name']) . ' · valid until ' . fmt_long($m['expiry_date']) : 'No plan' ?></p>
                    </div>
                  </div>
<?php if (!$r['ok'] && $m): ?>
                  <p style="margin:0.85rem 0 0;font-size:0.8rem"><a href="admin-memberships.php?manage=<?= (int) $u['id'] ?>" class="auth-inline-link">Open membership →</a> to take a front-desk payment or lift a suspension.</p>
<?php endif; ?>
<?php elseif (!empty($r['pass'])): ?>
                  <p class="text-muted" style="margin:0.6rem 0 0;font-size:0.82rem">Pass <?= e($r['pass']['code']) ?> · <?= e($r['pass']['guest_name']) ?> · <?= fmt_long($r['pass']['visit_date']) ?></p>
<?php endif; ?>
                </div>
<?php endif; ?>

                <form method="get" class="desk-form" style="margin-top:1.5rem">
                  <label for="desk-search" class="visually-hidden">Search members</label>
                  <input id="desk-search" type="search" name="q" class="desk-input" placeholder="Search name, email or phone" value="<?= e($q) ?>" style="font-size:0.9rem !important" />
                  <button type="submit" class="admin-btn admin-btn--ghost">Search</button>
                </form>
<?php if ($q !== ''): ?>
<?php if (!$matches): ?>
                <p class="ov-empty" style="margin-top:0.75rem">No members match "<?= e($q) ?>".</p>
<?php else: ?>
                <ul class="desk-matches">
<?php foreach ($matches as $mm): $st = membership_status(array_merge($mm, ['status' => $mm['status'] ?: 'INACTIVE', 'is_suspended' => (int) $mm['is_suspended']])); ?>
                  <li>
                    <span><strong><?= e($mm['full_name']) ?></strong> <span class="text-muted" style="font-size:0.75rem"><?= e(member_id($mm['id'])) ?></span><br /><span style="font-size:0.75rem"><?= membership_status_pill($st) ?> <?= $mm['plan'] ? e(MEMBERSHIP_PLANS[$mm['plan']]['name']) : '' ?></span></span>
                    <form method="post">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="checkin" />
                      <input type="hidden" name="user_id" value="<?= (int) $mm['id'] ?>" />
                      <button type="submit" class="admin-btn admin-btn--sm">Check in</button>
                    </form>
                  </li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
<?php endif; ?>
              </section>

              <section class="ov-panel" aria-labelledby="desk-today">
                <div class="ov-panel-hd"><h2 id="desk-today">Today · <?= count($todayList) ?> check-in<?= count($todayList) === 1 ? '' : 's' ?></h2></div>
<?php if (!$todayList): ?>
                <p class="ov-empty">No one has checked in yet today.</p>
<?php else: ?>
                <ul class="ov-list">
<?php foreach ($todayList as $c): ?>
                  <li>
                    <span><?= e($c['full_name'] ?? $c['guest_name']) ?> <?= $c['day_pass_id'] ? '<span class="chip chip--info">Day pass</span>' : ($c['plan'] ? '<span class="chip">' . e(MEMBERSHIP_PLANS[$c['plan']]['name'] ?? '') . '</span>' : '') ?><br /><span class="muted"><?= e(strtolower($c['method'])) ?><?= $c['staff_name'] ? ' · by ' . e(first_name($c['staff_name'])) : '' ?></span></span>
                    <span class="muted"><?= date('g:i A', strtotime($c['created_at'])) ?></span>
                  </li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
<?php if ($todayPasses): ?>
                <div class="ov-panel-hd" style="margin-top:1.25rem"><h2>Day passes for today</h2></div>
                <ul class="ov-list">
<?php foreach ($todayPasses as $p): ?>
                  <li><span><?= e($p['guest_name']) ?> <span class="muted"><?= e($p['code']) ?></span></span><span class="chip <?= $p['status'] === 'USED' ? 'chip--ok' : 'chip--warn' ?>"><?= e($p['status'] === 'USED' ? 'Arrived' : 'Expected') ?></span></li>
<?php endforeach; ?>
                </ul>
<?php endif; ?>
              </section>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
