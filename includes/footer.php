<?php
// ============================================
// ONYX GYM — Footer
//   $footer = 'full' | 'system' | 'short' | 'minimal'  (default 'full')
//   $afterSite = extra HTML printed after </div class="site"> (modals)
//   $pageScripts = extra <script> tags/HTML at the end
// ============================================
$footer = $footer ?? 'full';
?>
<?php if ($footer === 'full'): ?>
      <footer class="footer">
        <div class="footer-inner">
          <div class="footer-brand-col">
            <h2 class="footer-brand">TITAN<span class="nav-accent">/</span>ONYX</h2>
            <p class="footer-copy">The ultimate performance destination for those who refuse to accept common limitations.</p>
            <div class="footer-socials">
              <a href="#">Facebook</a>
              <a href="#">Instagram</a>
              <a href="#">LinkedIn</a>
            </div>
          </div>
          <div class="footer-grid">
            <div class="footer-col">
              <p class="footer-heading">Account</p>
              <div class="footer-links">
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
              </div>
            </div>
            <div class="footer-col">
              <p class="footer-heading">System</p>
              <div class="footer-links">
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="security.php">Security</a>
              </div>
            </div>
            <div class="footer-col">
              <p class="footer-heading">Contact (PH)</p>
              <p class="footer-links footer-links--address">
                BGC High Ridge Tower, F44<br />
                Taguig, Manila, PH<br />
                titan@onyx.lab.ph
              </p>
            </div>
          </div>
        </div>
        <p class="footer-legal">Obsidian Protocol Enabled © 2026 | TITAN ONYX PH</p>
      </footer>
<?php else: ?>
      <footer class="footer">
        <div class="footer-inner">
          <div class="footer-brand-col">
            <h2 class="footer-brand">TITAN<span class="nav-accent">/</span>ONYX</h2>
<?php if ($footer !== 'minimal'): ?>
            <p class="footer-copy">The ultimate performance destination for those who refuse to accept common limitations.</p>
<?php endif; ?>
          </div>
<?php if ($footer === 'system'): ?>
          <div class="footer-grid">
            <div class="footer-col">
              <p class="footer-heading">System</p>
              <div class="footer-links">
                <a href="privacy.php">Privacy</a>
                <a href="terms.php">Terms</a>
                <a href="security.php">Security</a>
              </div>
            </div>
          </div>
<?php endif; ?>
        </div>
        <p class="footer-legal">Obsidian Protocol Enabled © 2026 | TITAN ONYX PH</p>
      </footer>
<?php endif; ?>
    </div>
<?= $afterSite ?? '' ?>
    <script src="js/site.js"></script>
    <script src="js/ui.js"></script>
<?= $pageScripts ?? '' ?>
  </body>
</html>
