<?php
require __DIR__ . '/includes/functions.php';
$pageTitle = 'TITAN / ONYX — Performance Lab';
$footer = 'full';
require __DIR__ . '/includes/header.php';
?>
      <main>
        <section id="training" class="hero">
          <div class="hero-media">
            <video class="hero-video" width="640" height="360" autoplay muted loop playsinline poster="assets/images/home-shop-banner.jpg">
              <source src="assets/videos/hero-training.mp4" type="video/mp4" />
            </video>
            <div class="hero-overlay"></div>
            <div class="hero-radial"></div>
          </div>
          <div class="hero-content">
            <p class="hero-kicker">PH's Leading Obsidian Lab</p>
            <h1 class="hero-title">
              UNLEASH<br />
              <span class="stagger-text">THE ELITE</span><br />
              WITHIN
            </h1>
            <p class="hero-desc">
              Bespoke biomechanical training and premium hyper-recovery protocols. Now in BGC, Manila.
            </p>
            <div class="hero-actions">
              <a href="membership.php" class="cta-neon">Join the Elite</a>
              <a href="shop.php" class="btn-outline">Explore Shop</a>
            </div>
          </div>
        </section>

        <section id="shop" class="section-padding">
          <div class="shop-banner">
            <div class="shop-banner-media hero-media">
              <img
                class="shop-banner-img"
                src="assets/images/home-shop-banner.jpg"
                alt="Titan Gear Shop"
                width="1920"
                height="1080"
                loading="lazy"
                decoding="async"
              />
              <div class="hero-overlay"></div>
            </div>
            <div class="shop-banner-inner">
              <span class="hero-kicker">The Pro Series Gear</span>
              <h2 class="shop-banner-title">TITAN<br />CORE SHOP</h2>
              <a href="shop.php" class="cta-neon cta-neon--icon flex-group">
                Browse All Collections
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <line x1="5" y1="12" x2="19" y2="12" />
                  <polyline points="12 5 19 12 12 19" />
                </svg>
              </a>
            </div>
            <p class="tech-label tech-label-left">Signal: Online / Inventory: Full</p>
            <p class="tech-label tech-label-right">BGC Node 01 / Gear Protocol</p>
          </div>
        </section>

        <section id="thelab" class="section-padding lab-section">
          <div class="lab-grid">
            <div class="lab-visual">
              <div class="lab-card-bg glass-card"></div>
              <video class="lab-video" width="960" height="540" autoplay muted loop playsinline poster="assets/images/facility-01.jpg">
                <source src="assets/videos/lab-training.mp4" type="video/mp4" />
              </video>
              <div class="lab-glow" aria-hidden="true"></div>
            </div>
            <div class="lab-copy">
              <span class="hero-kicker">BGC Node 01</span>
              <h2 class="lab-heading">PERFORMANCE LAB</h2>
              <p class="lab-desc">
                Our obsidian-grade laboratory in Taguig utilizes real-time biometric telemetry to adjust your training loads mid-set. Efficiency is not an option; it's a protocol.
              </p>
              <div class="lab-stats">
                <div class="lab-stat">
                  <p class="lab-stat-label">Neural Scan</p>
                  <p class="lab-stat-val">Active</p>
                </div>
                <div class="lab-stat">
                  <p class="lab-stat-label">Muscle Sync</p>
                  <p class="lab-stat-val">98.2%</p>
                </div>
                <div class="lab-stat">
                  <p class="lab-stat-label">Humidity Comp</p>
                  <p class="lab-stat-val">Sync</p>
                </div>
                <div class="lab-stat">
                  <p class="lab-stat-label">Recovery</p>
                  <p class="lab-stat-val">Hyper</p>
                </div>
              </div>
              <a href="thelab.php" class="cta-neon flex-group">
                Enter The Lab
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <line x1="5" y1="12" x2="19" y2="12" />
                  <polyline points="12 5 19 12 12 19" />
                </svg>
              </a>
            </div>
          </div>
        </section>

        <section id="foundercircle" class="section-padding">
          <div class="tiers-head">
            <h2 class="tiers-title">TITAN CIRCLE</h2>
            <p class="tiers-sub">
              Access limited to 250 members in Manila.<br />
              Only 15 Founder memberships remaining.
            </p>
            <a href="membership.php" class="link-arrow">
              Compare Tiers in Detail
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <line x1="5" y1="12" x2="19" y2="12" />
                <polyline points="12 5 19 12 12 19" />
              </svg>
            </a>
          </div>
          <div class="tiers-grid">
            <div class="tier-wrap-muted">
              <article class="glass-card membership-card">
                <h3>Standard</h3>
                <div class="price-row">
                  <span class="price-main">₱3,500</span>
                  <span class="price-suffix">/ Month</span>
                </div>
                <ul class="feature-list">
                  <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                    Full Facility Access
                  </li>
                  <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                    AI Training Dashboard
                  </li>
                  <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                    Advanced Locker Suite
                  </li>
                  <li>
                    <svg viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,0.4)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                    Nutrition Planning
                  </li>
                </ul>
                <form action="membership.php" method="get" style="margin:0"><input type="hidden" name="select" value="STANDARD" /><button type="submit" class="btn-tier">Join Standard</button></form>
              </article>
            </div>
            <article class="glass-card membership-card featured neon-border">
              <div class="featured-bar" aria-hidden="true"></div>
              <span class="badge-exclusive">Most Exclusive</span>
              <h3>Elite</h3>
              <div class="price-row">
                <span class="price-main">₱15,000</span>
                <span class="price-suffix">/ Month</span>
              </div>
              <ul class="feature-list">
                <li>
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                  Weekly Biometric Scanning
                </li>
                <li>
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                  Personal Performance Coach
                </li>
                <li>
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                  Nutrient Bar Inclusion
                </li>
                <li>
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                  Cryotherapy Unlimited
                </li>
                <li>
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                  Private Suite Access
                </li>
                <li>
                  <svg viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>
                  Priority Lab Telemetry
                </li>
              </ul>
              <form action="membership.php" method="get" style="margin:0"><input type="hidden" name="select" value="ELITE" /><button type="submit" class="cta-neon cta-neon--block">Join Elite</button></form>
            </article>
          </div>
        </section>

        <section id="contact" class="contact-cta-section">
          <div class="contact-cta-card glass-card">
            <div class="contact-cta-blob" aria-hidden="true"></div>
            <div class="contact-cta-inner">
              <div class="contact-cta-copy">
                <h2 class="contact-cta-title">Ready to<br />Optimize?</h2>
                <p class="uppercase-wide text-muted">
                  Join the highest density of elite performers in the Philippines. Start your biological encryption now.
                </p>
              </div>
              <div class="contact-cta-aside">
                <a href="contact.php" class="cta-neon cta-neon--icon cta-neon--lg flex-group">
                  Initiate Onboarding
                  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12" />
                    <polyline points="12 5 19 12 12 19" />
                  </svg>
                </a>
                <div class="contact-cta-stats">
                  <div>
                    <p class="uppercase-wide label-accent contact-cta-stat-label">Response</p>
                    <p class="contact-cta-stat-value">&lt; 4h</p>
                  </div>
                  <div>
                    <p class="uppercase-wide label-accent contact-cta-stat-label">Status</p>
                    <p class="contact-cta-stat-value">PRIORITY</p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
