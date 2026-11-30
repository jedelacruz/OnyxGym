<?php
// ============================================
// ONYX GYM — Classes & bookings (staff + owner)
//   ?tab=sessions (default) upcoming sessions by day · ?session=ID roster + attendance
//   ?tab=timetable          weekly timetable (owner edits) · ?edit=ID / ?edit=new
//   POST action=attend|noshow (booking_id) · cancel_session (session_id) · save_class · toggle_class
// ============================================
require __DIR__ . '/includes/functions.php';
$me = require_staff();
$isOwner = $me['role'] === 'ADMIN';

$tab = get('tab') === 'timetable' ? 'timetable' : 'sessions';
$formError = '';

if (is_post()) {
    verify_csrf();
    $action = post('action');
    $back = safe_next(post('back'), 'admin-classes.php');

    if (in_array($action, ['attend', 'noshow'], true)) {
        $b = row('SELECT b.*, u.full_name FROM class_bookings b JOIN users u ON u.id = b.user_id WHERE b.id = ?', [(int) post('booking_id')]);
        if ($b && in_array($b['status'], ['BOOKED', 'ATTENDED', 'NO_SHOW'], true)) {
            update('class_bookings', ['status' => $action === 'attend' ? 'ATTENDED' : 'NO_SHOW'], 'id = ?', [$b['id']]);
            flash('success', $b['full_name'] . ' marked ' . ($action === 'attend' ? 'attended' : 'no-show') . '.');
        }
        redirect($back);
    }
    if ($action === 'cancel_session') {
        $s = row('SELECT cs.*, c.name FROM class_sessions cs JOIN classes c ON c.id = cs.class_id WHERE cs.id = ?', [(int) post('session_id')]);
        if ($s && $s['status'] === 'SCHEDULED') {
            update('class_sessions', ['status' => 'CANCELLED'], 'id = ?', [$s['id']]);
            $when = fmt_date($s['starts_at'], 'D, M j · g:i A');
            foreach (rows("SELECT * FROM class_bookings WHERE session_id = ? AND status IN ('BOOKED','WAITLIST')", [$s['id']]) as $b) {
                update('class_bookings', ['status' => 'CANCELLED'], 'id = ?', [$b['id']]);
                notify((int) $b['user_id'], 'SYSTEM', 'Class cancelled', "{$s['name']} on $when was cancelled. Sorry! Pick another class any time.", 'classes.php');
                mail_user((int) $b['user_id'], "Cancelled: {$s['name']} — $when", 'Class cancelled', '<p>' . e($s['name']) . ' on <strong>' . e($when) . '</strong> was cancelled by the gym. Your booking was released.</p>', 'Book another class', 'classes.php');
            }
            audit('CLASS_CANCELLED', "Cancelled session {$s['name']} on $when");
            flash('success', 'Session cancelled and booked members notified.');
        }
        redirect($back);
    }
    if ($action === 'save_class' && $isOwner) {
        $id = (int) post('class_id');
        $f = [
            'name' => post('name'), 'description' => post('description'), 'trainer_id' => (int) post('trainer_id') ?: null,
            'weekday' => (int) post('weekday'), 'start_time' => post('start_time'), 'duration_min' => (int) post('duration_min'),
            'room' => post('room'), 'capacity' => (int) post('capacity'), 'elite_only' => post('elite_only') ? 1 : 0, 'is_active' => post('is_active', '1') ? 1 : 0,
        ];
        if ($f['name'] === '' || $f['room'] === '') $formError = 'Name and room are required.';
        elseif (!isset(WEEKDAYS[$f['weekday']])) $formError = 'Choose a day.';
        elseif (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $f['start_time'])) $formError = 'Enter a start time like 07:00.';
        elseif ($f['duration_min'] < 15 || $f['duration_min'] > 240) $formError = 'Duration must be 15–240 minutes.';
        elseif ($f['capacity'] < 1 || $f['capacity'] > 100) $formError = 'Capacity must be 1–100.';
        if ($formError) {
            $_GET['edit'] = $id ?: 'new';
            $tab = 'timetable';
        } else {
            $f['start_time'] .= ':00';
            if ($id) {
                update('classes', $f, 'id = ?', [$id]);
                // Re-plan future sessions nobody has booked yet
                q("DELETE cs FROM class_sessions cs WHERE cs.class_id = ? AND cs.status = 'SCHEDULED' AND cs.starts_at > NOW()
                   AND NOT EXISTS (SELECT 1 FROM class_bookings b WHERE b.session_id = cs.id AND b.status IN ('BOOKED','WAITLIST'))", [$id]);
                audit('CLASS_UPDATED', "Updated class {$f['name']} (id=$id)");
            } else {
                $id = insert('classes', $f);
                audit('CLASS_CREATED', "Created class {$f['name']} on " . WEEKDAYS[$f['weekday']] . " {$f['start_time']}");
            }
            generate_sessions();
            flash('success', "Class \"{$f['name']}\" saved. Sessions for the next " . SESSIONS_AHEAD_DAYS . ' days were updated.');
            redirect('admin-classes.php?tab=timetable');
        }
    }
}

$trainers = rows('SELECT id, name FROM trainers WHERE is_active = 1 ORDER BY name');
$sessions = session_rows("cs.starts_at >= ? AND cs.starts_at < ?", [date('Y-m-d 00:00:00'), date('Y-m-d 00:00:00', strtotime('+8 days'))]);
$byDay = [];
foreach ($sessions as $s) $byDay[substr($s['starts_at'], 0, 10)][] = $s;
$roster = null;
if (get('session')) {
    $rs = session_rows('cs.id = ?', [(int) get('session')]);
    if ($rs) {
        $roster = $rs[0];
        $roster['bookings'] = rows("SELECT b.*, u.full_name, u.phone, m.plan FROM class_bookings b JOIN users u ON u.id = b.user_id LEFT JOIN memberships m ON m.user_id = b.user_id
            WHERE b.session_id = ? AND b.status <> 'CANCELLED' ORDER BY FIELD(b.status,'BOOKED','ATTENDED','NO_SHOW','WAITLIST'), b.created_at", [$roster['id']]);
    }
}
$classes = rows('SELECT c.*, t.name AS trainer_name FROM classes c LEFT JOIN trainers t ON t.id = c.trainer_id ORDER BY c.is_active DESC, c.weekday, c.start_time');
$edit = null;
if ($isOwner && get('edit')) {
    $edit = get('edit') === 'new' ? ['id' => 0, 'name' => '', 'description' => '', 'trainer_id' => null, 'weekday' => 1, 'start_time' => '07:00:00', 'duration_min' => 60, 'room' => 'Studio A', 'capacity' => 12, 'elite_only' => 0, 'is_active' => 1]
        : row('SELECT * FROM classes WHERE id = ?', [(int) get('edit')]);
    if ($edit && is_post()) $edit = array_merge($edit, $_POST);
}

ob_start();
if ($roster): $close = 'admin-classes.php'; $selfQ = 'admin-classes.php?session=' . (int) $roster['id']; ?>
    <div class="admin-modal-overlay is-open" data-close-href="<?= $close ?>">
      <div class="admin-modal" style="max-width:640px" role="dialog" aria-modal="true" aria-labelledby="roster-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="roster-title"><?= e($roster['name']) ?> · <?= fmt_date($roster['starts_at'], 'D M j, g:i A') ?></h2>
          <a href="<?= $close ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <p class="text-muted" style="margin:0 0 1rem;font-size:0.82rem"><?= e($roster['trainer_name'] ?? 'TBA') ?> · <?= e($roster['room']) ?> · <?= (int) $roster['booked'] ?>/<?= (int) $roster['capacity'] ?> booked · <?= (int) $roster['waitlist'] ?> on waitlist · <?= e(strtolower($roster['status'])) ?></p>
<?php if (!$roster['bookings']): ?>
        <p class="ov-empty">No bookings yet.</p>
<?php else: ?>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead><tr><th>Member</th><th>Plan</th><th>Status</th><th>Attendance</th></tr></thead>
            <tbody>
<?php foreach ($roster['bookings'] as $b): ?>
              <tr>
                <td><strong><?= e($b['full_name']) ?></strong><br /><span style="font-size:0.7rem;color:var(--text-muted)"><?= e(member_id($b['user_id'])) ?></span></td>
                <td><?= $b['plan'] ? e(MEMBERSHIP_PLANS[$b['plan']]['name']) : '—' ?></td>
                <td><span class="chip <?= ['BOOKED' => 'chip--ok', 'ATTENDED' => 'chip--accent', 'NO_SHOW' => 'chip--danger', 'WAITLIST' => 'chip--warn'][$b['status']] ?? '' ?>"><?= e(str_replace('_', '-', $b['status'])) ?></span></td>
                <td>
<?php if ($b['status'] !== 'WAITLIST'): ?>
                  <div class="admin-table-actions">
<?php foreach (['attend' => 'Attended', 'noshow' => 'No-show'] as $act => $label): ?>
                    <form method="post" class="inline-form">
                      <?= csrf_field() ?><input type="hidden" name="action" value="<?= $act ?>" /><input type="hidden" name="booking_id" value="<?= (int) $b['id'] ?>" /><input type="hidden" name="back" value="<?= e($selfQ) ?>" />
                      <button type="submit" class="admin-btn admin-btn--sm<?= $act === 'noshow' ? ' admin-btn--ghost' : '' ?>"><?= $label ?></button>
                    </form>
<?php endforeach; ?>
                  </div>
<?php else: ?>—<?php endif; ?>
                </td>
              </tr>
<?php endforeach; ?>
            </tbody>
          </table>
        </div>
<?php endif; ?>
<?php if ($roster['status'] === 'SCHEDULED' && strtotime($roster['starts_at']) > time()): ?>
        <form method="post" style="margin-top:1rem" data-confirm="Cancel this session? Everyone booked or waitlisted will be notified.">
          <?= csrf_field() ?><input type="hidden" name="action" value="cancel_session" /><input type="hidden" name="session_id" value="<?= (int) $roster['id'] ?>" />
          <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Cancel this session</button>
        </form>
<?php endif; ?>
      </div>
    </div>
<?php elseif ($edit): $close = 'admin-classes.php?tab=timetable'; ?>
    <div class="admin-modal-overlay is-open" data-close-href="<?= $close ?>">
      <form class="admin-modal" style="max-width:560px" method="post" role="dialog" aria-modal="true" aria-labelledby="class-form-title">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_class" />
        <input type="hidden" name="class_id" value="<?= (int) $edit['id'] ?>" />
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="class-form-title"><?= $edit['id'] ? 'Edit class' : 'New class' ?></h2>
          <a href="<?= $close ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-form">
          <div class="admin-field"><label for="c-name">Name</label><input id="c-name" name="name" required value="<?= e($edit['name']) ?>" /></div>
          <div class="admin-field"><label for="c-desc">Description</label><textarea id="c-desc" name="description" rows="2"><?= e($edit['description']) ?></textarea></div>
          <div class="admin-field-row">
            <div class="admin-field"><label for="c-trainer">Coach</label><select id="c-trainer" name="trainer_id"><?= select_options(['' => 'TBA'] + array_column($trainers, 'name', 'id'), $edit['trainer_id']) ?></select></div>
            <div class="admin-field"><label for="c-room">Room</label><input id="c-room" name="room" required value="<?= e($edit['room']) ?>" /></div>
          </div>
          <div class="admin-field-row">
            <div class="admin-field"><label for="c-day">Day</label><select id="c-day" name="weekday"><?= select_options(WEEKDAYS, $edit['weekday']) ?></select></div>
            <div class="admin-field"><label for="c-time">Start</label><input id="c-time" type="time" name="start_time" required value="<?= e(substr((string) $edit['start_time'], 0, 5)) ?>" /></div>
          </div>
          <div class="admin-field-row">
            <div class="admin-field"><label for="c-dur">Minutes</label><input id="c-dur" type="number" name="duration_min" min="15" max="240" value="<?= (int) $edit['duration_min'] ?>" /></div>
            <div class="admin-field"><label for="c-cap">Capacity</label><input id="c-cap" type="number" name="capacity" min="1" max="100" value="<?= (int) $edit['capacity'] ?>" /></div>
          </div>
          <label class="checkout-same-as"><input type="checkbox" name="elite_only" value="1"<?= (int) $edit['elite_only'] ? ' checked' : '' ?> /> <span>Elite members only</span></label>
          <input type="hidden" name="is_active" value="0" />
          <label class="checkout-same-as"><input type="checkbox" name="is_active" value="1"<?= (int) $edit['is_active'] ? ' checked' : '' ?> /> <span>Active (shown on the schedule)</span></label>
          <div class="admin-msg<?= $formError ? ' error' : '' ?>"><?= e($formError) ?></div>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= $close ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" class="admin-btn">Save class</button>
        </div>
      </form>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Classes — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Front Desk / Classes</span>
              <h1 class="admin-title">CLASSES &amp; BOOKINGS</h1>
              <p class="admin-desc">Rosters, attendance and the weekly timetable. Sessions are created automatically <?= SESSIONS_AHEAD_DAYS ?> days ahead.</p>
            </header>
            <?= flash_box('admin-msg') ?>
            <div class="admin-toolbar">
              <div class="sched-tabs">
                <a href="admin-classes.php"<?= $tab === 'sessions' ? ' class="is-active"' : '' ?>>Upcoming sessions</a>
                <a href="admin-classes.php?tab=timetable"<?= $tab === 'timetable' ? ' class="is-active"' : '' ?>>Weekly timetable</a>
              </div>
<?php if ($isOwner && $tab === 'timetable'): ?>
              <a href="admin-classes.php?tab=timetable&amp;edit=new" class="admin-btn">+ New class</a>
<?php endif; ?>
            </div>

<?php if ($tab === 'sessions'): ?>
<?php if (!$byDay): ?>
            <p class="admin-empty">No sessions in the next 7 days. Add classes in the weekly timetable.</p>
<?php endif; ?>
<?php foreach ($byDay as $date => $list): ?>
            <section class="admin-section">
              <h2 class="admin-section-title"><?= $date === date('Y-m-d') ? 'Today' : e(date('l', strtotime($date))) ?> · <?= e(date('M j', strtotime($date))) ?></h2>
              <div class="admin-table-wrap">
                <table class="admin-table">
                  <thead><tr><th>Time</th><th>Class</th><th>Coach</th><th>Room</th><th>Booked</th><th>Status</th><th></th></tr></thead>
                  <tbody>
<?php foreach ($list as $s): ?>
                    <tr>
                      <td><strong><?= date('g:i A', strtotime($s['starts_at'])) ?></strong></td>
                      <td><?= e($s['name']) ?> <?= (int) $s['elite_only'] ? '<span class="chip chip--accent">Elite</span>' : '' ?></td>
                      <td><?= e($s['trainer_name'] ?? 'TBA') ?></td>
                      <td><?= e($s['room']) ?></td>
                      <td><?= (int) $s['booked'] ?>/<?= (int) $s['capacity'] ?><?= (int) $s['waitlist'] ? ' <span class="chip chip--warn">+' . (int) $s['waitlist'] . ' waiting</span>' : '' ?></td>
                      <td><span class="chip <?= $s['status'] === 'CANCELLED' ? 'chip--danger' : ($s['status'] === 'COMPLETED' ? '' : 'chip--ok') ?>"><?= e(strtolower($s['status'])) ?></span></td>
                      <td><a href="admin-classes.php?session=<?= (int) $s['id'] ?>" class="admin-btn admin-btn--ghost admin-btn--sm">Roster</a></td>
                    </tr>
<?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </section>
<?php endforeach; ?>
<?php else: ?>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead><tr><th>Day</th><th>Time</th><th>Class</th><th>Coach</th><th>Room</th><th>Capacity</th><th>Status</th><?= $isOwner ? '<th></th>' : '' ?></tr></thead>
                <tbody>
<?php foreach ($classes as $c): ?>
                  <tr<?= (int) $c['is_active'] ? '' : ' style="opacity:0.5"' ?>>
                    <td><?= e(WEEKDAYS[(int) $c['weekday']]) ?></td>
                    <td><?= date('g:i A', strtotime($c['start_time'])) ?> · <?= (int) $c['duration_min'] ?>m</td>
                    <td><strong><?= e($c['name']) ?></strong> <?= (int) $c['elite_only'] ? '<span class="chip chip--accent">Elite</span>' : '' ?></td>
                    <td><?= e($c['trainer_name'] ?? 'TBA') ?></td>
                    <td><?= e($c['room']) ?></td>
                    <td><?= (int) $c['capacity'] ?></td>
                    <td><?= (int) $c['is_active'] ? '<span class="chip chip--ok">active</span>' : '<span class="chip">hidden</span>' ?></td>
<?php if ($isOwner): ?>
                    <td><a href="admin-classes.php?tab=timetable&amp;edit=<?= (int) $c['id'] ?>" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a></td>
<?php endif; ?>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
<?php endif; ?>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
