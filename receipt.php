<?php
// ============================================
// ONYX GYM — Printable receipt for a membership / day pass / PT payment (?id=)
// Members see their own; staff and the owner can open any. "Print / Save as PDF" uses the browser.
// ============================================
require __DIR__ . '/includes/functions.php';
$user = current_user();
if (!$user) redirect('login.php?redirect=' . urlencode('receipt.php?id=' . (int) get('id')));

$pay = row('SELECT p.*, u.full_name, u.email, u.phone FROM membership_payments p JOIN users u ON u.id = p.user_id WHERE p.id = ?', [(int) get('id')]);
if (!$pay || ($user['role'] === 'CUSTOMER' && (int) $pay['user_id'] !== (int) $user['id'])) {
    flash('error', 'Receipt not found.');
    redirect(home_for($user));
}
$vatable = round((float) $pay['amount'] / 1.12, 2);
$vat = round((float) $pay['amount'] - $vatable, 2);
$what = INTENT_PURPOSE_LABELS[$pay['purpose']] ?? $pay['purpose'];
if ($pay['plan']) $what .= ' — ' . (MEMBERSHIP_PLANS[$pay['plan']]['name'] ?? $pay['plan']) . ' plan';

$pageTitle = 'Receipt #' . $pay['id'] . ' — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'minimal';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap receipt-wrap">
          <div class="receipt-actions no-print">
            <a href="<?= $user['role'] === 'CUSTOMER' ? 'membership.php' : 'admin-payments.php' ?>" class="member-back-link">← Back</a>
            <button type="button" class="member-btn member-btn--ghost" data-print>Print / Save as PDF</button>
          </div>
          <?= flash_box('member-msg') ?>
          <article class="receipt">
            <header class="receipt-head">
              <div>
                <p class="receipt-brand">ONYX GYM</p>
                <p class="receipt-small">BGC High Ridge Tower, Taguig City · hello@onyxgym.ph</p>
              </div>
              <div class="receipt-meta">
                <p class="receipt-title">Official Receipt</p>
                <p class="receipt-small">No. OR-<?= str_pad((string) $pay['id'], 6, '0', STR_PAD_LEFT) ?></p>
                <p class="receipt-small"><?= fmt_datetime($pay['created_at']) ?></p>
              </div>
            </header>

            <section class="receipt-grid">
              <div>
                <p class="receipt-label">Billed to</p>
                <p><?= e($pay['full_name']) ?><br /><?= e($pay['email']) ?><br />Member ID <?= e(member_id($pay['user_id'])) ?></p>
              </div>
              <div>
                <p class="receipt-label">Payment</p>
                <p><?= e(PAY_METHOD_LABELS[$pay['method']] ?? $pay['method']) ?><br /><?= e($pay['details'] ?? '') ?><br />Ref <?= e($pay['reference'] ?? '—') ?></p>
              </div>
            </section>

            <table class="receipt-table">
              <thead><tr><th>Description</th><th class="num">Amount</th></tr></thead>
              <tbody>
                <tr>
                  <td>
                    <?= e($what) ?>
<?php if ($pay['period_start']): ?>
                    <br /><span class="receipt-small">Coverage: <?= fmt_long($pay['period_start']) ?> – <?= fmt_long($pay['period_end']) ?></span>
<?php endif; ?>
                  </td>
                  <td class="num"><?= money($pay['amount']) ?></td>
                </tr>
              </tbody>
              <tfoot>
                <tr><td>VATable sales</td><td class="num"><?= money($vatable) ?></td></tr>
                <tr><td>VAT (12%)</td><td class="num"><?= money($vat) ?></td></tr>
                <tr class="receipt-total"><td>Total</td><td class="num"><?= money($pay['amount']) ?></td></tr>
              </tfoot>
            </table>
            <p class="receipt-status">Status: <strong><?= e($pay['status']) ?></strong></p>
            <p class="receipt-small">Thank you for training with ONYX GYM. This receipt was generated electronically.</p>
          </article>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
