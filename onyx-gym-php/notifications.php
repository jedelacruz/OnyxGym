<?php
// ============================================
// ONYX GYM — Notification actions (bell dropdown)
//   GET  ?open=ID          mark one read, then go to its link
//   POST action=read_all   mark all read, go back
// ============================================
require __DIR__ . '/includes/functions.php';
$user = require_member();

if (is_post()) {
    verify_csrf();
    if (post('action') === 'read_all') {
        q('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$user['id']]);
    }
    redirect(safe_next(post('back'), 'dashboard.php'));
}

$id = (int) get('open');
$n = row('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $user['id']]);
if ($n) {
    q('UPDATE notifications SET is_read = 1 WHERE id = ?', [$id]);
    redirect(safe_next($n['link'], 'dashboard.php'));
}
redirect('dashboard.php');
