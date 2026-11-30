<?php
require __DIR__ . '/includes/functions.php';

$user = current_user();
$error = '';
$sentName = null;
$f = ['name' => $user['full_name'] ?? '', 'email' => '', 'message' => ''];

if (is_post()) {
    verify_csrf();
    $f['name'] = post('name');
    $f['message'] = post('message');
    $f['email'] = $user ? $user['email'] : post('email');

    if ($f['name'] === '' || $f['email'] === '' || $f['message'] === '') {
        $error = 'Please fill in all fields.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        insert('contact_messages', [
            'user_id' => $user['id'] ?? null,
            'name' => $f['name'],
            'email' => $f['email'],
            'message' => $f['message'],
            'status' => 'UNREAD',
            'created_at' => now(),
        ]);
        audit('CONTACT_MESSAGE', 'Contact from ' . $f['name'] . ' <' . $f['email'] . '>: ' . mb_substr($f['message'], 0, 200));
        $sentName = $f['name'];
    }
}

$pageTitle = 'Contact — ONYX GYM';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="section-padding">
          <div class="content-wide">
            <div class="page-hero-intro text-center">
              <span class="page-kicker">Signal Command</span>
              <h1 class="page-title">GET IN TOUCH</h1>
              <p class="uppercase-wide text-muted">
                Questions about memberships, classes or an order? We usually reply within 4 hours.
              </p>
            </div>

            <div class="contact-grid">
              <div class="contact-form-panel">
                <form class="contact-form" action="contact.php" method="post">
                  <?= csrf_field() ?>
<?php if ($sentName !== null): ?>
                  <div class="contact-success">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true" style="margin-bottom:1rem">
                      <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                      <polyline points="22 4 12 14.01 9 11.01"/>
                    </svg>
                    <h3 style="color:var(--text-main);margin:0 0 0.5rem">Message Sent!</h3>
                    <p style="color:var(--text-muted);font-size:0.9rem;margin:0">Thanks, <strong><?= e($sentName) ?></strong>. Your message has been received.</p>
                  </div>
<?php else: ?>
                  <div class="form-row">
                    <div class="form-field">
                      <label for="name">Full Name</label>
                      <input id="name" name="name" type="text" autocomplete="name" value="<?= e($f['name']) ?>" />
                    </div>
<?php if (!$user): ?>
                    <div class="form-field">
                      <label for="email">Email Address</label>
                      <input id="email" name="email" type="email" autocomplete="email" value="<?= e($f['email']) ?>" />
                    </div>
<?php endif; ?>
                  </div>
                  <div class="form-field form-field--message">
                    <label for="msg">Message</label>
                    <textarea id="msg" name="message" rows="5"><?= e($f['message']) ?></textarea>
                  </div>
                  <button type="submit" class="cta-neon cta-neon--submit flex-group">
                    Send Message
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                      <line x1="5" y1="12" x2="19" y2="12" />
                      <polyline points="12 5 19 12 12 19" />
                    </svg>
                  </button>
<?php if ($error): ?>
                  <p class="contact-form-error" style="color:#ff5555;font-size:0.85rem;margin:0.75rem 0 0;text-align:center"><?= e($error) ?></p>
<?php endif; ?>
<?php endif; ?>
                </form>
              </div>
              <div class="contact-sidebar">
                <div class="glass-card info-card">
                  <div class="info-card-row">
                    <div class="info-icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true">
                        <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                        <polyline points="22,6 12,13 2,6" />
                      </svg>
                    </div>
                    <div>
                      <p class="uppercase-wide label-accent">Email</p>
                      <p class="info-value">hello@onyxgym.ph</p>
                    </div>
                  </div>
                  <div class="info-card-row">
                    <div class="info-icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z" />
                      </svg>
                    </div>
                    <div>
                      <p class="uppercase-wide label-accent">Phone</p>
                      <p class="info-value">+63 2 8888 1234</p>
                    </div>
                  </div>
                  <div class="info-card-row">
                    <div class="info-icon">
                      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                        <circle cx="12" cy="10" r="3" />
                      </svg>
                    </div>
                    <div>
                      <p class="uppercase-wide label-accent">Location</p>
                      <p class="info-value info-value--caps">
                        BGC High Ridge Tower, F44<br />
                        Taguig, Manila
                      </p>
                    </div>
                  </div>
                </div>

                <div class="glass-card info-card">
                  <p class="uppercase-wide label-accent info-card-heading">Follow Synchronization</p>
                  <div class="social-row">
                    <a href="#" class="social-chip">Instagram</a>
                    <a href="#" class="social-chip">Twitter</a>
                    <a href="#" class="social-chip">LinkedIn</a>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
