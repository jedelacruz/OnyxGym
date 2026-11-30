<?php
// ============================================
// ONYX GYM — Email outbox (owner)
//   Every email the system sends is stored here. Without SMTP configured they stay QUEUED,
//   which is handy for demos: open one to see exactly what the member would receive.
//   ?view=ID preview · POST action=resend (id) when SMTP is configured
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();

if (is_post() && post('action') === 'resend') {
    verify_csrf();
    $m = row('SELECT * FROM email_outbox WHERE id = ?', [(int) post('id')]);
    if ($m && SMTP_HOST !== '') {
        try {
            smtp_send($m['to_email'], $m['subject'], $m['body_html']);
            update('email_outbox', ['status' => 'SENT', 'sent_at' => now(), 'error' => null], 'id = ?', [$m['id']]);
            flash('success', 'Email sent.');
        } catch (Throwable $ex) {
            update('email_outbox', ['status' => 'FAILED', 'error' => mb_substr($ex->getMessage(), 0, 500)], 'id = ?', [$m['id']]);
            flash('error', 'Send failed: ' . $ex->getMessage());
        }
    }
    redirect('admin-outbox.php' . ($m ? '?view=' . (int) $m['id'] : ''));
}

$q = get('q');
$list = rows('SELECT id, to_email, subject, status, created_at, sent_at FROM email_outbox' . ($q !== '' ? ' WHERE to_email LIKE ? OR subject LIKE ?' : '') . ' ORDER BY created_at DESC, id DESC LIMIT 100',
    $q !== '' ? ["%$q%", "%$q%"] : []);
$view = get('view') ? row('SELECT * FROM email_outbox WHERE id = ?', [(int) get('view')]) : null;

$pageTitle = 'Email Outbox — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">System / Email</span>
              <h1 class="admin-title">EMAIL OUTBOX</h1>
              <p class="admin-desc"><?= SMTP_HOST === ''
                  ? 'No mail server is configured, so emails are kept here (status QUEUED). Add SMTP details in includes/config.php to send them for real.'
                  : 'Emails are sent through ' . e(SMTP_HOST) . ' and logged here.' ?></p>
            </header>
            <?= flash_box('admin-msg') ?>
            <form method="get" class="admin-toolbar">
              <input type="search" name="q" class="admin-search" placeholder="Search recipient or subject" value="<?= e($q) ?>" />
            </form>
            <div class="ov-cols" style="grid-template-columns:<?= $view ? 'minmax(0,1fr) minmax(0,1.2fr)' : '1fr' ?>">
              <div class="admin-table-wrap">
                <table class="admin-table">
                  <thead><tr><th>When</th><th>To</th><th>Subject</th><th>Status</th></tr></thead>
                  <tbody>
<?php if (!$list): ?>
                    <tr><td colspan="4" class="admin-empty">No emails yet.</td></tr>
<?php endif; ?>
<?php foreach ($list as $m): ?>
                    <tr<?= $view && (int) $view['id'] === (int) $m['id'] ? ' style="background:rgba(204,255,0,0.05)"' : '' ?>>
                      <td style="font-size:0.75rem"><?= e(time_ago($m['created_at'])) ?></td>
                      <td style="font-size:0.78rem"><?= e($m['to_email']) ?></td>
                      <td><a href="admin-outbox.php?view=<?= (int) $m['id'] ?><?= $q !== '' ? '&amp;q=' . urlencode($q) : '' ?>"><?= e($m['subject']) ?></a></td>
                      <td><span class="chip <?= $m['status'] === 'SENT' ? 'chip--ok' : ($m['status'] === 'FAILED' ? 'chip--danger' : 'chip--info') ?>"><?= e(strtolower($m['status'])) ?></span></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
<?php if ($view): ?>
              <section class="ov-panel">
                <div class="ov-panel-hd"><h2><?= e($view['subject']) ?></h2><a href="admin-outbox.php">Close</a></div>
                <p class="text-muted" style="font-size:0.78rem;margin:0 0 0.75rem">To <?= e($view['to_email']) ?> · <?= fmt_datetime($view['created_at']) ?><?= $view['error'] ? ' · ' . e($view['error']) : '' ?></p>
                <iframe class="outbox-frame" sandbox="allow-popups allow-popups-to-escape-sandbox" title="Email preview" srcdoc="<?= e('<base target="_blank">' . $view['body_html']) ?>"></iframe>
<?php if (SMTP_HOST !== ''): ?>
                <form method="post" style="margin-top:0.75rem"><?= csrf_field() ?><input type="hidden" name="action" value="resend" /><input type="hidden" name="id" value="<?= (int) $view['id'] ?>" /><button type="submit" class="admin-btn admin-btn--sm">Send again</button></form>
<?php endif; ?>
              </section>
<?php endif; ?>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
