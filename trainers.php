<?php
// ============================================
// ONYX GYM — Coaches (public)
// ============================================
require __DIR__ . '/includes/functions.php';
$trainers = rows('SELECT * FROM trainers WHERE is_active = 1 ORDER BY id');
$classesBy = [];
foreach (rows('SELECT trainer_id, name, weekday, start_time FROM classes WHERE is_active = 1 ORDER BY weekday, start_time') as $c) {
    $classesBy[(int) $c['trainer_id']][$c['name']][] = mb_substr(WEEKDAYS[(int) $c['weekday']], 0, 3) . ' ' . date('g:i A', strtotime($c['start_time']));
}
$initials = fn($n) => implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $n), 0, 2)));

$pageTitle = 'Coaches — ONYX GYM';
$pageCss = ['css/member.css'];
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="section-padding page-hero text-center page-hero--compact">
          <div class="page-intro text-center">
            <span class="page-kicker">Coaching team</span>
            <h1 class="page-title">OUR COACHES</h1>
            <p class="text-muted page-lead">Book a 1-on-1 session for ₱<?= number_format(PT_SESSION_PRICE) ?>. Elite members get <?= ELITE_FREE_PT_PER_MONTH ?> free sessions every month.</p>
          </div>
        </section>
        <div class="sched-wrap">
          <div class="trainer-grid">
<?php foreach ($trainers as $t): ?>
            <article class="trainer-card">
              <span class="trainer-avatar" aria-hidden="true"><?= e($initials($t['name'])) ?></span>
              <h2 style="margin:0;font-size:1.1rem"><?= e($t['name']) ?></h2>
              <span class="chip chip--accent" style="align-self:flex-start"><?= e($t['specialty']) ?></span>
              <p><?= e($t['bio']) ?></p>
<?php if (!empty($classesBy[(int) $t['id']])): ?>
              <p style="font-size:0.76rem"><strong style="color:var(--text-main)">Classes:</strong>
<?php foreach ($classesBy[(int) $t['id']] as $name => $times): ?>
                <br /><?= e($name) ?> — <?= e(implode(', ', $times)) ?>
<?php endforeach; ?>
              </p>
<?php endif; ?>
              <a href="pt.php?trainer=<?= (int) $t['id'] ?>" class="member-btn" style="margin-top:auto;text-align:center">Book a session</a>
            </article>
<?php endforeach; ?>
          </div>
<?php if (!$trainers): ?>
          <div class="empty-state"><h3>Coaches coming soon</h3></div>
<?php endif; ?>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
