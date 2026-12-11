<?php
// ============================================
// ONYX GYM — Footer
//   $footer = 'full' | 'system' | 'short' | 'minimal'  (default 'full')
//   $afterSite   = extra HTML printed after </div class="site"> (modals)
//   $needsQr     = true to load the QR code library (dashboard, day pass)
//   $pageScripts = extra <script> tags/HTML at the end
// ============================================
$footer = $footer ?? 'full';
$year = date('Y');
?>
<?php if ($footer === 'full'): ?>
      <footer class="footer">
        <div class="footer-inner">
          <div class="footer-brand-col">
            <h2 class="footer-brand">ONYX<span class="nav-accent">GYM</span></h2>
            <p class="footer-copy">24/7 strength and performance gym in BGC. Coaching, classes and recovery for people who train seriously.</p>
            <div class="footer-socials">
              <a href="https://facebook.com" rel="noopener" target="_blank">Facebook</a>
              <a href="https://instagram.com" rel="noopener" target="_blank">Instagram</a>
              <a href="https://tiktok.com" rel="noopener" target="_blank">TikTok</a>
            </div>
          </div>
          <div class="footer-grid">
            <div class="footer-col">
              <p class="footer-heading">Train</p>
              <div class="footer-links">
                <a href="classes.php">Class schedule</a>
                <a href="trainers.php">Trainers</a>
                <a href="membership.php">Membership</a>
                <a href="day-pass.php">Day pass</a>
                <a href="shop.php">Shop</a>
              </div>
            </div>
            <div class="footer-col">
              <p class="footer-heading">Info</p>
              <div class="footer-links">
                <a href="thelab.php">The facility</a>
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="security.php">Security</a>
              </div>
            </div>
            <div class="footer-col">
              <p class="footer-heading">Visit us</p>
              <p class="footer-links footer-links--address">
                BGC High Ridge Tower, F44<br />
                Taguig City, Metro Manila<br />
                Open 24/7 · Front desk 6 AM – 10 PM<br />
                hello@onyxgym.ph · 0917 000 0001
              </p>
            </div>
          </div>
        </div>
        <p class="footer-legal">© <?= $year ?> ONYX GYM · A project by Jan Emmanuel Dela Cruz, Louis Andrei De Guzman, Lance Laurence Alsagon, Shiraine Marianne Bituin, Sofia Nicole Mesa &amp; Neil Emmiel F. Manaloto</p>
      </footer>
<?php else: ?>
      <footer class="footer">
        <div class="footer-inner">
          <div class="footer-brand-col">
            <h2 class="footer-brand">ONYX<span class="nav-accent">GYM</span></h2>
<?php if ($footer !== 'minimal'): ?>
            <p class="footer-copy">24/7 strength and performance gym in BGC, Taguig.</p>
<?php endif; ?>
          </div>
<?php if ($footer === 'system'): ?>
          <div class="footer-grid">
            <div class="footer-col">
              <p class="footer-heading">Info</p>
              <div class="footer-links">
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="security.php">Security</a>
              </div>
            </div>
          </div>
<?php endif; ?>
        </div>
        <p class="footer-legal">© <?= $year ?> ONYX GYM</p>
      </footer>
<?php endif; ?>
    </div>
<?= $afterSite ?? '' ?>
    <script src="js/site.js"></script>
<?php if (!empty($needsQr)): ?>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<?php endif; ?>
    <script src="js/ui.js"></script>
<?= $pageScripts ?? '' ?>
  </body>
</html>
