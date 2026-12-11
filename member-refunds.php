<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];

const REFUND_STATUS_STYLE = [
    'PENDING' => 'background:rgba(255,200,0,0.12);color:#ffcc00',
    'APPROVED' => 'background:rgba(0,255,100,0.12);color:#00cc66',
    'REJECTED' => 'background:rgba(255,50,50,0.12);color:#ff5555',
];

$msg = null;
$form = ['order_id' => '', 'reason' => ''];
if (is_post()) {
    verify_csrf();
    $form = ['order_id' => (int) post('order_id'), 'reason' => post('reason')];
    $order = row('SELECT * FROM orders WHERE id = ? AND user_id = ?', [$form['order_id'], $uid]);
    if (!$order) {
        $msg = ['error', 'Please select an order.'];
    } elseif (mb_strlen($form['reason']) < 10) {
        $msg = ['error', 'Please provide a reason (at least 10 characters).'];
    } elseif ($existing = row('SELECT status FROM refunds WHERE order_id = ?', [$order['id']])) {
        $msg = ['error', 'A refund request for Order #' . $order['id'] . ' already exists (' . $existing['status'] . ').'];
    } else {
        try {
            $image = upload_image('refund_image', 'refunds');
            if (!$image) {
                $msg = ['error', 'Please attach a supporting photo as proof (e.g. damaged item, wrong shipment).'];
            } else {
                insert('refunds', [
                    'user_id' => $uid, 'order_id' => $order['id'], 'reason' => $form['reason'],
                    'order_total' => $order['total_amount'], 'image_url' => $image, 'status' => 'PENDING', 'created_at' => now(),
                ]);
                flash('success', '✓ Refund request for Order #' . $order['id'] . " submitted. We'll review it within 2–3 business days.");
                redirect('member-refunds.php');
            }
        } catch (RuntimeException $ex) {
            $msg = ['error', $ex->getMessage()];
        }
    }
}
$flashMsg = $msg ? ['type' => $msg[0], 'message' => $msg[1]] : take_flash();

$orders = rows('SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$uid]);
$refunds = rows('SELECT * FROM refunds WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$uid]);
$inputStyle = 'width:100%;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:var(--radius-sm);color:var(--text-main);font-family:var(--font-sans);font-size:0.875rem;padding:0.65rem 0.85rem;outline:none;box-sizing:border-box';

$pageTitle = 'Refund Requests — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="section-padding">
          <div class="content-wide">
            <div class="page-hero-intro text-center" style="margin-bottom:2.5rem">
              <span class="page-kicker">Member Portal</span>
              <h1 class="page-title">REFUND REQUESTS</h1>
              <p class="uppercase-wide text-muted">Submit and track refund requests for your orders.</p>
            </div>

            <!-- Submit new refund -->
            <form class="glass-card" style="padding:1.75rem;margin-bottom:2rem" method="post" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <h2 style="font-size:0.9rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--accent);margin:0 0 1.25rem">Request a Refund</h2>

              <div class="form-field" style="margin-bottom:1rem">
                <label for="refund-order-id">Order ID</label>
                <select id="refund-order-id" name="order_id" style="<?= $inputStyle ?>;color-scheme:dark">
<?php if (!$orders): ?>
                  <option value="">No orders found</option>
<?php else: ?>
                  <option value="">— Select an order —</option>
<?php foreach ($orders as $o): ?>
                  <option value="<?= (int) $o['id'] ?>"<?= (int) $form['order_id'] === (int) $o['id'] ? ' selected' : '' ?>>#<?= (int) $o['id'] ?> — <?= fmt_date($o['created_at']) ?> — <?= money($o['total_amount']) ?> (<?= e($o['status']) ?>)</option>
<?php endforeach; endif; ?>
                </select>
              </div>

              <div class="form-field" style="margin-bottom:1rem">
                <label for="refund-reason">Reason for Refund</label>
                <textarea id="refund-reason" name="reason" rows="4" placeholder="Describe why you are requesting a refund…" style="<?= $inputStyle ?>;resize:vertical"><?= e($form['reason']) ?></textarea>
              </div>

              <div class="form-field" style="margin-bottom:1rem">
                <label for="refund-image">Supporting Photo <span style="color:var(--text-muted);font-weight:400;font-size:0.75rem">(required — attach proof e.g. damaged item, wrong shipment)</span></label>
                <input type="file" id="refund-image" name="refund_image" accept="image/*" data-preview="refund-image-thumb" data-preview-wrap="refund-image-preview" style="<?= $inputStyle ?>;cursor:pointer" />
                <div id="refund-image-preview" style="margin-top:0.5rem;display:none">
                  <img id="refund-image-thumb" alt="Preview of the photo you chose" style="max-width:100%;max-height:180px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover" />
                  <button type="button" data-clear-file="refund-image" style="display:block;margin-top:0.35rem;background:none;border:none;color:#ff5555;font-size:0.75rem;cursor:pointer;padding:0">✕ Remove photo</button>
                </div>
              </div>

              <div id="refund-submit-msg" style="font-size:0.82rem;margin-bottom:0.75rem;min-height:1.2em;color:<?= ($flashMsg['type'] ?? '') === 'error' ? '#ff5555' : '#00cc66' ?>"><?= e($flashMsg['message'] ?? '') ?></div>
              <button type="submit" id="btn-submit-refund" class="cta-neon">Submit Refund Request</button>
            </form>

            <!-- Existing refunds -->
            <h2 style="font-size:0.9rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--accent);margin:0 0 1rem">My Refund History</h2>
            <div id="refund-list">
<?php if (!$refunds): ?>
              <div style="text-align:center;padding:2.5rem 1rem;color:var(--text-muted)">
                <p style="font-size:1.5rem;margin:0 0 0.5rem">↩️</p>
                <p style="margin:0;font-size:0.875rem">No refund requests yet.</p>
              </div>
<?php endif; ?>
<?php foreach ($refunds as $r): ?>
              <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem;margin-bottom:0.75rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0.5rem">
                  <div>
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.25rem">
                      <strong style="font-size:0.875rem">Order #<?= (int) $r['order_id'] ?></strong>
                      <?= pill($r['status'], REFUND_STATUS_STYLE[$r['status']] ?? REFUND_STATUS_STYLE['PENDING']) ?>
                    </div>
                    <p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Submitted: <?= fmt_datetime($r['created_at']) ?></p>
<?php if ($r['resolved_at']): ?>
                    <p style="margin:0.35rem 0 0;font-size:0.75rem;color:var(--text-muted)">Resolved: <?= fmt_date($r['resolved_at']) ?></p>
<?php endif; ?>
<?php if ((float) $r['order_total']): ?>
                    <p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Order total: <?= money($r['order_total']) ?></p>
<?php endif; ?>
                  </div>
                </div>
                <p style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap"><?= e($r['reason']) ?></p>
<?php if ($r['image_url']): ?>
                <div style="margin-top:0.75rem"><p style="margin:0 0 0.35rem;font-size:0.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.06em">Supporting Photo</p><a href="<?= e($r['image_url']) ?>" target="_blank" rel="noopener" title="Click to view full size"><img src="<?= e($r['image_url']) ?>" alt="Refund proof photo" style="max-width:100%;max-height:200px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover;cursor:pointer" /></a></div>
<?php endif; ?>
<?php if ($r['admin_note']): ?>
                <div style="margin-top:0.75rem;padding:0.65rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid var(--accent);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.8rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Admin note:</strong> <?= e($r['admin_note']) ?></div>
<?php endif; ?>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
