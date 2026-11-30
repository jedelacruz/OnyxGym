<?php
// ============================================
// ONYX GYM — Admin contact messages   ?filter=UNREAD|READ   ?reply=ID
// POST action=reply | read | read_all | delete
// ============================================
require __DIR__ . '/includes/functions.php';
$admin = require_staff();

$filter = in_array(get('filter'), ['UNREAD', 'READ'], true) ? get('filter') : 'all';
$listHref = 'admin-messages.php' . ($filter !== 'all' ? '?filter=' . $filter : '');

if (is_post()) {
    verify_csrf();
    $id = (int) post('message_id');
    $m = $id ? row('SELECT * FROM contact_messages WHERE id = ?', [$id]) : null;
    $action = post('action');
    if ($action === 'read_all') {
        q("UPDATE contact_messages SET status = 'READ' WHERE status = 'UNREAD'");
        flash('success', 'All messages marked as read.');
    } elseif ($action === 'read' && $m) {
        update('contact_messages', ['status' => 'READ'], 'id = ?', [$id]);
    } elseif ($action === 'delete' && $m) {
        q('DELETE FROM contact_messages WHERE id = ?', [$id]);
        flash('success', 'Message deleted.');
    } elseif ($action === 'reply' && $m) {
        $note = post('note');
        update('contact_messages', ['admin_note' => $note, 'status' => 'READ'], 'id = ?', [$id]);
        if ($note !== '' && $m['user_id']) {
            $excerpt = mb_strlen($m['message']) > 60 ? mb_substr($m['message'], 0, 60) . '…' : $m['message'];
            notify((int) $m['user_id'], 'MESSAGE', '💬 Admin replied to your message', "Re: \"$excerpt\" — $note", 'contact.php');
        }
        flash('success', $m['user_id'] && $note !== '' ? 'Note saved and the member was notified.' : 'Note saved.');
    }
    redirect('admin-messages.php' . (in_array(post('filter'), ['UNREAD', 'READ'], true) ? '?filter=' . post('filter') : ''));
}

$all = rows('SELECT * FROM contact_messages ORDER BY created_at DESC, id DESC');
$unread = count(array_filter($all, fn($m) => $m['status'] === 'UNREAD'));
$msgs = array_values(array_filter($all, fn($m) => $filter === 'all' || ($filter === 'UNREAD' ? $m['status'] === 'UNREAD' : $m['status'] !== 'UNREAD')));
$reply = null;
foreach ($all as $m) if ((int) $m['id'] === (int) get('reply')) $reply = $m;
$hidden = '<input type="hidden" name="filter" value="' . e($filter) . '" />';

ob_start();
if ($reply): ?>
    <div class="admin-modal-overlay is-open" id="reply-modal" data-close-href="<?= e($listHref) ?>">
      <form class="admin-modal" style="max-width:520px" method="post">
        <?= csrf_field() ?><?= $hidden ?>
        <input type="hidden" name="action" value="reply" />
        <input type="hidden" name="message_id" value="<?= (int) $reply['id'] ?>" />
        <div class="admin-modal-header">
          <h2 id="reply-modal-title">Reply to <?= e($reply['name']) ?></h2>
          <a href="<?= e($listHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">✕</a>
        </div>
        <div class="admin-modal-body">
          <div style="margin-bottom:1rem;padding:0.75rem;background:rgba(255,255,255,0.03);border-radius:var(--radius-sm);border:1px solid var(--border)">
            <p style="margin:0 0 0.25rem;font-size:0.7rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.06em">Original message</p>
            <p id="reply-original-msg" style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap"><?= e($reply['message']) ?></p>
          </div>
          <div class="admin-field">
            <label for="reply-note">Admin Note / Reply</label>
            <textarea id="reply-note" name="note" rows="4" placeholder="Type your reply or internal note here…"><?= e($reply['admin_note']) ?></textarea>
          </div>
<?php if (!$reply['user_id']): ?>
          <p style="margin:0.5rem 0 0;font-size:0.72rem;color:var(--text-muted)">This sender isn't a registered member, so the note is only saved here. Reply to <?= e($reply['email']) ?> by email.</p>
<?php endif; ?>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" id="btn-confirm-reply" class="admin-btn">Save Note</button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Messages — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Messages</span>
              <h1 class="admin-title">CONTACT MESSAGES</h1>
              <p class="admin-desc">Inquiries and messages submitted through the contact form.</p>
            </header>

            <div class="admin-toolbar">
              <div style="display:flex;gap:0.5rem;flex-wrap:wrap">
<?php foreach (['all' => 'All', 'UNREAD' => 'Unread', 'READ' => 'Read'] as $k => $label): ?>
                <a class="admin-btn msg-filter-btn<?= $filter === $k ? ' is-active' : '' ?>" href="admin-messages.php<?= $k !== 'all' ? '?filter=' . $k : '' ?>"><?= $label ?></a>
<?php endforeach; ?>
              </div>
              <div style="display:flex;gap:0.5rem">
                <form method="post" class="inline-form"><?= csrf_field() ?><?= $hidden ?><input type="hidden" name="action" value="read_all" />
                  <button type="submit" class="admin-btn admin-btn--ghost" id="btn-mark-all-read">Mark All Read</button>
                </form>
                <a href="<?= e($listHref) ?>" class="admin-btn admin-btn--ghost" id="btn-refresh-msgs">Refresh</a>
              </div>
            </div>

            <div id="msgs-summary" style="margin-bottom:1rem;font-size:0.8rem;color:var(--text-muted)"><?= count($all) ?> total message<?= count($all) !== 1 ? 's' : '' ?> · <?= $unread ?> unread</div>
            <?= flash_box('admin-msg') ?>

<?php if (!$msgs): ?>
            <div id="msgs-empty" style="text-align:center;padding:3rem 1rem;color:var(--text-muted)">
              <p style="font-size:1.5rem;margin:0 0 0.5rem">✉️</p>
              <p style="margin:0;font-size:0.875rem">No messages found.</p>
            </div>
<?php endif; ?>
            <div id="msgs-list" style="display:flex;flex-direction:column;gap:0.75rem">
<?php foreach ($msgs as $m):
    $isUnread = $m['status'] === 'UNREAD';
    $isAlert = (int) $m['is_security_alert'] === 1;
    $bg = 'rgba(' . ($isAlert ? '255,80,80' : '255,255,255') . ',' . ($isUnread ? ($isAlert ? '0.06' : '0.04') : '0.02') . ')';
    $border = $isAlert ? 'rgba(255,80,80,0.3)' : ($isUnread ? 'rgba(204,255,0,0.25)' : 'var(--border)'); ?>
              <div style="background:<?= $bg ?>;border:1px solid <?= $border ?>;border-radius:var(--radius-sm);padding:1.25rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
                  <div style="flex:1;min-width:200px">
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.3rem;flex-wrap:wrap">
                      <strong style="font-size:0.875rem"><?= e($m['name']) ?></strong>
<?php if ($isAlert): ?>
                      <span style="background:rgba(255,80,80,0.15);color:#ff8080;font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">⚠ Security Alert</span>
<?php endif; ?>
<?php if ($isUnread): ?>
                      <span style="background:rgba(204,255,0,0.15);color:var(--accent);font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">New</span>
<?php endif; ?>
                    </div>
                    <p style="margin:0;font-size:0.78rem;color:var(--text-muted)"><?= e($m['email']) ?><?= $m['user_id'] ? ' · Member #' . (int) $m['user_id'] : '' ?></p>
                    <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)"><?= fmt_datetime($m['created_at']) ?></p>
                  </div>
                  <div style="display:flex;gap:0.5rem;flex-shrink:0;flex-wrap:wrap">
                    <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-messages.php?<?= e(http_build_query(array_filter(['filter' => $filter !== 'all' ? $filter : null, 'reply' => $m['id']]))) ?>">Note / Reply</a>
<?php if ($isUnread): ?>
                    <form method="post" class="inline-form"><?= csrf_field() ?><?= $hidden ?><input type="hidden" name="action" value="read" /><input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>" />
                      <button type="submit" class="admin-btn admin-btn--ghost admin-btn--sm">Mark Read</button>
                    </form>
<?php endif; ?>
                    <form method="post" class="inline-form" data-confirm="Delete this message? This cannot be undone."><?= csrf_field() ?><?= $hidden ?><input type="hidden" name="action" value="delete" /><input type="hidden" name="message_id" value="<?= (int) $m['id'] ?>" />
                      <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                    </form>
                  </div>
                </div>
                <div style="margin-top:0.85rem;padding:0.7rem 0.9rem;background:rgba(255,255,255,0.025);border-radius:var(--radius-sm)">
                  <p style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap"><?= e($m['message']) ?></p>
                </div>
<?php if ($m['admin_note']): ?>
                <div style="margin-top:0.75rem;padding:0.6rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid rgba(204,255,0,0.5);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.78rem;color:var(--text-muted)">
                  <strong style="color:var(--text-main)">Admin note:</strong> <?= e($m['admin_note']) ?>
                </div>
<?php endif; ?>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
