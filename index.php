<?php
require __DIR__ . '/includes/functions.php';
$user = current_user();
$upcoming = session_rows("cs.status = 'SCHEDULED' AND cs.starts_at > NOW() AND cs.starts_at < DATE_ADD(NOW(), INTERVAL 7 DAY)");
$upcoming = array_slice($upcoming, 0, 6);
$trainers = rows('SELECT * FROM trainers WHERE is_active = 1 ORDER BY id LIMIT 4');
$classCount = (int) val('SELECT COUNT(*) FROM classes WHERE is_active = 1');

$pageTitle = 'ONYX GYM — 24/7 Strength & Performance Gym in BGC';
$footer = 'full';
require __DIR__ . '/includes/header.php';
$check = '<svg viewBox="0 0 24 24" fill="none" stroke="%s" stroke-width="2" aria-hidden="true"><polyline points="20 6 9 17 4 12" /></svg>';
?>
      <main id="main">
        <section id="training" class="hero">
          <div class="hero-media">
            <video class="hero-video" width="640" height="360" autoplay muted loop playsinline poster="assets/images/home-shop-banner.jpg">
              <source src="assets/videos/hero-training.mp4" type="video/mp4" />
            </video>
            <div class="hero-overlay"></div>
            <div class="hero-radial"></div>
          </div>
          <div class="hero-content">
            <p class="hero-kicker">BGC, Taguig · Open 24/7</p>
            <h1 class="hero-title">
              TRAIN<br />
              <span class="stagger-text">HARDER.</span><br />
              RECOVER FASTER.
            </h1>
            <p class="hero-desc">
              Strength floor, coached classes, personal training and a full recovery suite — in one gym, open around the clock.
            </p>
            <div class="hero-actions">
              <a href="membership.php" class="cta-neon">See plans</a>
              <a href="classes.php" class="btn-outline">Class schedule</a>
            </div>
          </div>
        </section>

        <section id="thelab" class="section-padding lab-section">
          <div class="lab-grid">
            <div class="lab-visual">
              <div class="lab-card-bg glass-card"></div>
              <img class="lab-video" src="assets/images/facility-01.jpg" width="960" height="540" alt="ONYX GYM lifting floor with racks and platforms" loading="lazy" decoding="async" />
              <div class="lab-glow" aria-hidden="true"></div>
            </div>
            <div class="lab-copy">
              <span class="hero-kicker">The facility</span>
              <h2 class="lab-heading">BUILT FOR TRAINING</h2>
              <p class="lab-desc">
                Competition racks and platforms, a full dumbbell run to 50 kg, cardio deck, two studios, a combat room and a sauna + ice-bath recovery suite.
              </p>
              <div class="lab-stats">
                <div class="lab-stat"><p class="lab-stat-label">Open</p><p class="lab-stat-val">24/7</p></div>
                <div class="lab-stat"><p class="lab-stat-label">Floor space</p><p class="lab-stat-val">2,500 m²</p></div>
                <div class="lab-stat"><p class="lab-stat-label">Weekly classes</p><p class="lab-stat-val"><?= $classCount ?></p></div>
                <div class="lab-stat"><p class="lab-stat-label">Coaches</p><p class="lab-stat-val"><?= count($trainers) ?></p></div>
              </div>
              <a href="thelab.php" class="cta-neon flex-group">
                Tour the facility
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
              </a>
            </div>
          </div>
        </section>

<?php if ($upcoming): ?>
        <section id="classes" class="section-padding">
          <div class="tiers-head">
            <h2 class="tiers-title">THIS WEEK'S CLASSES</h2>
            <p class="tiers-sub">Coached group sessions, free for members. Book online in seconds.</p>
            <a href="classes.php" class="link-arrow">
              Full schedule
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
            </a>
          </div>
          <div class="sched-wrap" style="padding:0">
            <div class="sched-list">
<?php foreach ($upcoming as $s): $left = max(0, (int) $s['capacity'] - (int) $s['booked']); ?>
              <div class="sched-item">
                <p class="sched-time"><?= date('g:i A', strtotime($s['starts_at'])) ?><small><?= date('D, M j', strtotime($s['starts_at'])) ?></small></p>
                <div>
                  <p class="sched-name"><?= e($s['name']) ?> <?= (int) $s['elite_only'] ? '<span class="chip chip--accent">Elite</span>' : '' ?></p>
                  <p class="sched-meta"><?= e($s['trainer_name'] ?? 'TBA') ?> · <?= e($s['room']) ?> · <?= (int) $s['duration_min'] ?> min</p>
                </div>
                <span class="chip <?= $left === 0 ? 'chip--warn' : ($left <= 3 ? 'chip--warn' : 'chip--ok') ?>"><?= $left === 0 ? 'Waitlist' : $left . ' spot' . ($left === 1 ? '' : 's') . ' left' ?></span>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </section>
<?php endif; ?>

        <section id="plans" class="section-padding">
          <div class="tiers-head">
            <h2 class="tiers-title">MEMBERSHIP</h2>
            <p class="tiers-sub">Month to month. No sign-up fee. Freeze once per term.</p>
            <a href="membership.php" class="link-arrow">
              Compare plans
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
            </a>
          </div>
          <div class="tiers-grid">
            <div class="tier-wrap-muted">
              <article class="glass-card membership-card">
                <h3>Standard</h3>
                <div class="price-row"><span class="price-main"><?= money(plan_price('STANDARD'), 0) ?></span><span class="price-suffix">/ month</span></div>
                <ul class="feature-list">
<?php foreach (MEMBERSHIP_PLANS['STANDARD']['features'] as $f): ?>
                  <li><?= sprintf($check, 'rgba(255,255,255,0.4)') ?><?= e($f) ?></li>
<?php endforeach; ?>
                </ul>
                <a href="membership.php?select=STANDARD" class="btn-tier" style="display:block;text-align:center">Join Standard</a>
              </article>
            </div>
            <article class="glass-card membership-card featured neon-border">
              <div class="featured-bar" aria-hidden="true"></div>
              <span class="badge-exclusive">Best results</span>
              <h3>Elite</h3>
              <div class="price-row"><span class="price-main"><?= money(plan_price('ELITE'), 0) ?></span><span class="price-suffix">/ month</span></div>
              <ul class="feature-list">
<?php foreach (MEMBERSHIP_PLANS['ELITE']['features'] as $f): ?>
                <li><?= sprintf($check, 'var(--accent)') ?><?= e($f) ?></li>
<?php endforeach; ?>
              </ul>
              <a href="membership.php?select=ELITE" class="cta-neon cta-neon--block" style="display:block;text-align:center">Join Elite</a>
            </article>
          </div>
          <p class="text-center text-muted" style="margin-top:1.5rem">Not ready to commit? <a href="day-pass.php" class="auth-inline-link">Try a ₱<?= number_format(DAY_PASS_PRICE) ?> day pass</a>.</p>
        </section>

<?php if ($trainers): ?>
        <section id="coaches" class="section-padding">
          <div class="tiers-head">
            <h2 class="tiers-title">OUR COACHES</h2>
            <p class="tiers-sub">Book a 1-on-1 session. Elite members get <?= ELITE_FREE_PT_PER_MONTH ?> free every month.</p>
            <a href="trainers.php" class="link-arrow">
              Meet the team
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
            </a>
          </div>
          <div class="sched-wrap" style="padding:0">
            <div class="trainer-grid">
<?php foreach ($trainers as $t): ?>
              <article class="trainer-card">
                <span class="trainer-avatar" aria-hidden="true"><?= e(implode('', array_map(fn($w) => mb_substr($w, 0, 1), array_slice(explode(' ', $t['name']), 0, 2)))) ?></span>
                <h3><?= e($t['name']) ?></h3>
                <span class="chip chip--accent" style="align-self:flex-start"><?= e($t['specialty']) ?></span>
                <p><?= e(mb_strimwidth((string) $t['bio'], 0, 120, '…')) ?></p>
              </article>
<?php endforeach; ?>
            </div>
          </div>
        </section>
<?php endif; ?>

        <section id="shop" class="section-padding">
          <div class="shop-banner">
            <div class="shop-banner-media hero-media">
              <img class="shop-banner-img" src="assets/images/home-shop-banner.jpg" alt="Home gym equipment from the ONYX GYM shop" width="1920" height="1080" loading="lazy" decoding="async" />
              <div class="hero-overlay"></div>
            </div>
            <div class="shop-banner-inner">
              <span class="hero-kicker">Train at home too</span>
              <h2 class="shop-banner-title">ONYX GYM<br />SHOP</h2>
              <a href="shop.php" class="cta-neon cta-neon--icon flex-group">
                Shop equipment &amp; supplements
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
              </a>
            </div>
            <p class="tech-label tech-label-left">Members earn 1 point per ₱100</p>
            <p class="tech-label tech-label-right">Delivery across Metro Manila</p>
          </div>
        </section>

        <section id="contact" class="contact-cta-section">
          <div class="contact-cta-card glass-card">
            <div class="contact-cta-blob" aria-hidden="true"></div>
            <div class="contact-cta-inner">
              <div class="contact-cta-copy">
                <h2 class="contact-cta-title">Ready to<br />start?</h2>
                <p class="uppercase-wide text-muted">
                  Create a free account, pick a plan and get your check-in QR code in under two minutes.
                </p>
              </div>
              <div class="contact-cta-aside">
                <a href="<?= $user ? 'membership.php' : 'register.php' ?>" class="cta-neon cta-neon--icon cta-neon--lg flex-group">
                  <?= $user ? 'Choose a plan' : 'Create my account' ?>
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12" /><polyline points="12 5 19 12 12 19" /></svg>
                </a>
                <div class="contact-cta-stats">
                  <div>
                    <p class="uppercase-wide label-accent contact-cta-stat-label">Questions?</p>
                    <p class="contact-cta-stat-value"><a href="contact.php">Message us</a></p>
                  </div>
                  <div>
                    <p class="uppercase-wide label-accent contact-cta-stat-label">Reply time</p>
                    <p class="contact-cta-stat-value">&lt; 4h</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
