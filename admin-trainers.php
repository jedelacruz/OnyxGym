<?php
// ============================================
// ONYX GYM — Trainers (owner)
//   ?edit=ID | ?edit=new · POST action=save | toggle
// ============================================
require __DIR__ . '/includes/functions.php';
require_admin();
$error = '';

if (is_post()) {
    verify_csrf();
    $id = (int) post('trainer_id');
    if (post('action') === 'toggle' && $id) {
        q('UPDATE trainers SET is_active = 1 - is_active WHERE id = ?', [$id]);
        audit('TRAINER_TOGGLED', "Trainer #$id shown/hidden");
        flash('success', 'Trainer updated.');
        redirect('admin-trainers.php');
    }
    if (post('action') === 'save') {
        $f = ['name' => post('name'), 'specialty' => post('specialty'), 'bio' => post('bio')];
        if ($f['name'] === '' || $f['specialty'] === '') {
            $error = 'Name and specialty are required.';
            $_GET['edit'] = $id ?: 'new';
        } else {
            if ($id) { update('trainers', $f, 'id = ?', [$id]); audit('TRAINER_UPDATED', "Updated trainer {$f['name']}"); }
            else { $id = insert('trainers', $f + ['is_active' => 1, 'created_at' => now()]); audit('TRAINER_CREATED', "Added trainer {$f['name']}"); }
            flash('success', "Saved {$f['name']}.");
            redirect('admin-trainers.php');
        }
    }
}

$trainers = rows("SELECT t.*, (SELECT COUNT(*) FROM classes c WHERE c.trainer_id = t.id AND c.is_active = 1) AS classes,
    (SELECT COUNT(*) FROM pt_sessions p WHERE p.trainer_id = t.id AND p.status = 'COMPLETED' AND p.starts_at >= ?) AS pt_month
    FROM trainers t ORDER BY t.is_active DESC, t.name", [date('Y-m-01 00:00:00')]);
$edit = null;
if (get('edit')) {
    $edit = get('edit') === 'new' ? ['id' => 0, 'name' => '', 'specialty' => '', 'bio' => ''] : row('SELECT * FROM trainers WHERE id = ?', [(int) get('edit')]);
    if ($edit && is_post()) $edit = array_merge($edit, ['name' => post('name'), 'specialty' => post('specialty'), 'bio' => post('bio')]);
}

ob_start();
if ($edit): ?>
    <div class="admin-modal-overlay is-open" data-close-href="admin-trainers.php">
      <form class="admin-modal" style="max-width:520px" method="post" role="dialog" aria-modal="true" aria-labelledby="t-title">
        <?= csrf_field() ?><input type="hidden" name="action" value="save" /><input type="hidden" name="trainer_id" value="<?= (int) $edit['id'] ?>" />
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="t-title"><?= $edit['id'] ? 'Edit trainer' : 'Add trainer' ?></h2>
          <a href="admin-trainers.php" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-form">
          <div class="admin-field"><label for="t-name">Name</label><input id="t-name" name="name" required value="<?= e($edit['name']) ?>" /></div>
          <div class="admin-field"><label for="t-spec">Specialty</label><input id="t-spec" name="specialty" required value="<?= e($edit['specialty']) ?>" placeholder="e.g. Strength & Powerlifting" /></div>
          <div class="admin-field"><label for="t-bio">Short bio</label><textarea id="t-bio" name="bio" rows="4"><?= e($edit['bio']) ?></textarea></div>
          <div class="admin-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>
        </div>
        <div class="admin-modal-footer">
          <a href="admin-trainers.php" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" class="admin-btn">Save</button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Trainers — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Members / Trainers</span>
              <h1 class="admin-title">TRAINERS</h1>
              <p class="admin-desc">Coach profiles shown on the website and used for classes and personal training.</p>
            </header>
            <?= flash_box('admin-msg') ?>
            <div class="admin-toolbar"><span></span><a href="admin-trainers.php?edit=new" class="admin-btn">+ Add trainer</a></div>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Name</th><th>Specialty</th><th>Weekly classes</th><th>PT done this month</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
<?php foreach ($trainers as $t): ?>
                  <tr<?= (int) $t['is_active'] ? '' : ' style="opacity:0.5"' ?>>
                    <td><strong><?= e($t['name']) ?></strong></td>
                    <td><?= e($t['specialty']) ?></td>
                    <td><?= (int) $t['classes'] ?></td>
                    <td><?= (int) $t['pt_month'] ?></td>
                    <td><?= (int) $t['is_active'] ? '<span class="chip chip--ok">active</span>' : '<span class="chip">hidden</span>' ?></td>
                    <td>
                      <div class="admin-table-actions">
                        <a href="admin-trainers.php?edit=<?= (int) $t['id'] ?>" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a>
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="toggle" /><input type="hidden" name="trainer_id" value="<?= (int) $t['id'] ?>" />
                          <button type="submit" class="admin-btn admin-btn--sm admin-btn--ghost"><?= (int) $t['is_active'] ? 'Hide' : 'Show' ?></button></form>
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
