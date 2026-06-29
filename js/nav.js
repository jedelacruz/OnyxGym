// ============================================
// ONYX GYM — Universal Nav Renderer
// Renders correct nav for: guest / customer / admin
// ============================================

(function () {

  const user = getUser();
  const role = user ? user.role : null;
  const page = window.location.pathname.split('/').pop() || 'index.html';

  function isActive(href) {
    const target = href.split('/').pop().split('#')[0];
    return page === target ? ' class="is-active"' : '';
  }

  const hamburgerSVG = `<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>`;
  const closeSVG = `<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="nav-accent"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>`;
  const cartSVG = `<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>`;

  const brand = `<a href="index.html" class="nav-brand"><span class="nav-brand-mark" aria-hidden="true"></span>TITAN<span class="nav-accent">/</span>ONYX</a>`;
  const menuBtn = `<button type="button" class="nav-menu-btn" data-open-menu aria-label="Open menu">${hamburgerSVG}</button>`;
  const closeBtn = `<button type="button" data-close-menu class="p-2" aria-label="Close menu">${closeSVG}</button>`;

  // ── GUEST ──
  function guestNav() {
    return `
      <nav class="nav glass">
        ${brand}
        <div class="nav-links">
          <a href="index.html#training">Training</a>
          <a href="thelab.html"${isActive('thelab.html')}>The Lab</a>
          <a href="shop.html"${isActive('shop.html')}>Shop</a>
          <a href="membership.html"${isActive('membership.html')}>Members</a>
          <a href="contact.html"${isActive('contact.html')}>Contact</a>
        </div>
        <div class="nav-actions">
          <a href="login.html" class="nav-login${page==='login.html'?' is-active':''}">Login</a>
          <a href="register.html" class="nav-register${page==='register.html'?' is-active':''}">Register</a>
          ${menuBtn}
        </div>
      </nav>
      <div id="mobile-menu" class="mobile-menu" aria-hidden="true"><div>
        <div class="mobile-menu-top"><span class="mobile-menu-title">TITAN</span>${closeBtn}</div>
        <div class="mobile-menu-links">
          <a href="index.html#training">Training</a>
          <a href="thelab.html">The Lab</a>
          <a href="shop.html">Shop</a>
          <a href="membership.html">Members</a>
          <a href="contact.html">Contact</a>
        </div>
        <div class="mobile-menu-auth">
          <a href="login.html" class="mobile-auth-btn">Login</a>
          <a href="register.html" class="mobile-auth-btn mobile-auth-btn--accent">Register</a>
        </div>
      </div></div>`;
  }

  // ── CUSTOMER ──
  function customerNav() {
    const firstName = user.fullName.split(' ')[0];
    const initial = firstName.charAt(0).toUpperCase();
    const avatarStyle = `width:1.75rem;height:1.75rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:800;flex-shrink:0;`;
    return `
      <nav class="nav glass">
        ${brand}
        <div class="nav-links">
          <a href="shop.html"${isActive('shop.html')}>Shop</a>
          <a href="membership.html"${isActive('membership.html')}>Membership</a>
          <a href="dashboard.html"${isActive('dashboard.html')}>Dashboard</a>
          <a href="contact.html"${isActive('contact.html')}>Contact</a>
        </div>
        <div class="nav-actions" style="gap:0.6rem">
          <span id="nav-notif-bell"></span>
          <a href="member-cart.html" id="nav-cart-btn" title="Cart" style="display:inline-flex;align-items:center;gap:0.35rem;color:var(--text-main);text-decoration:none;font-size:0.7rem;font-weight:700;letter-spacing:0.08em;border:1px solid var(--border);border-radius:999px;padding:0.3rem 0.75rem;">
            ${cartSVG}<span id="nav-cart-count">0</span>
          </a>
          <a href="profile.html" class="nav-login is-active" style="display:inline-flex;align-items:center;gap:0.4rem;">
            <span style="${avatarStyle}">${initial}</span><span>${firstName}</span>
          </a>
          <a href="#" class="nav-register" id="nav-logout-btn" style="background:transparent;color:var(--text-muted);border-color:var(--border);">Logout</a>
          ${menuBtn}
        </div>
      </nav>
      <div id="mobile-menu" class="mobile-menu" aria-hidden="true"><div>
        <div class="mobile-menu-top">
          <div style="display:flex;align-items:center;gap:0.75rem;">
            <span style="width:2rem;height:2rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:800;">${initial}</span>
            <span style="font-weight:700;font-size:0.875rem;">${user.fullName}</span>
          </div>
          ${closeBtn}
        </div>
        <div class="mobile-menu-links">
          <a href="shop.html">Shop</a>
          <a href="membership.html">Membership</a>
          <a href="dashboard.html">Dashboard</a>
          <a href="contact.html">Contact</a>
        </div>
        <div class="mobile-menu-auth">
          <a href="dashboard.html" class="mobile-auth-btn">My Dashboard</a>
          <a href="profile.html" class="mobile-auth-btn">My Profile</a>
          <a href="#" class="mobile-auth-btn mobile-auth-btn--accent" id="mobile-logout-btn">Logout</a>
        </div>
      </div></div>`;
  }

  // ── ADMIN ──
  const ADMIN_LINKS = [
    { href: 'admin.html', label: 'Overview' },
    { href: 'admin-inventory.html', label: 'Inventory' },
    { href: 'admin-customers.html', label: 'Customers' },
    { href: 'admin-orders.html', label: 'Orders' },
    { href: 'admin-vouchers.html', label: 'Vouchers' },
    { href: 'admin-audit.html', label: 'Audit' }
  ];

  function adminNav() {
    const firstName = user.fullName.split(' ')[0];
    const initial = firstName.charAt(0).toUpperCase();
    const avatarStyle = `width:1.75rem;height:1.75rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:800;flex-shrink:0;`;
    const adminLinks = ADMIN_LINKS.map(l =>
      `<a href="${l.href}"${isActive(l.href)}>${l.label}</a>`
    ).join('');
    const mobileLinks = ADMIN_LINKS.map(l =>
      `<a href="${l.href}">${l.label}</a>`
    ).join('');
    return `
      <nav class="nav glass">
        ${brand}
        <div class="nav-links">
          ${adminLinks}
        </div>
        <div class="nav-actions" style="gap:0.6rem">
          <span style="font-size:0.65rem;letter-spacing:0.1em;text-transform:uppercase;color:var(--accent);border:1px solid rgba(204,255,0,0.3);padding:0.25rem 0.6rem;border-radius:999px;font-weight:700;">ADMIN</span>
          <a href="admin-profile.html" class="nav-login is-active" style="display:inline-flex;align-items:center;gap:0.4rem;">
            <span style="${avatarStyle}">${initial}</span><span>${firstName}</span>
          </a>
          <a href="#" class="nav-register" id="nav-logout-btn" style="background:transparent;color:var(--text-muted);border-color:var(--border);">Logout</a>
          ${menuBtn}
        </div>
      </nav>
      <div id="mobile-menu" class="mobile-menu" aria-hidden="true"><div>
        <div class="mobile-menu-top">
          <div style="display:flex;align-items:center;gap:0.75rem;">
            <span style="width:2rem;height:2rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:0.8rem;font-weight:800;">${initial}</span>
            <div>
              <p style="font-weight:700;font-size:0.875rem;margin:0;">${user.fullName}</p>
              <p style="font-size:0.65rem;color:var(--accent);letter-spacing:0.08em;margin:0;">ADMINISTRATOR</p>
            </div>
          </div>
          ${closeBtn}
        </div>
        <div class="mobile-menu-links">${mobileLinks}</div>
        <div class="mobile-menu-auth">
          <a href="admin.html" class="mobile-auth-btn">Admin Panel</a>
          <a href="#" class="mobile-auth-btn mobile-auth-btn--accent" id="mobile-logout-btn">Logout</a>
        </div>
      </div></div>`;
  }

  // ── Inject ──
  const target = document.getElementById('main-nav');
  if (!target) return;

  if (!user) target.innerHTML = guestNav();
  else if (role === 'ADMIN') target.innerHTML = adminNav();
  else {
    target.innerHTML = customerNav();
    loadCartCount();
    // Render notification bell for logged-in customer
    const bellContainer = document.getElementById('nav-notif-bell');
    if (bellContainer && typeof renderNotifBell === 'function') {
      renderNotifBell(bellContainer, user.id);
      startNotifPolling(user.id);
    }
  }

  // ── Logout ──
  document.getElementById('nav-logout-btn')?.addEventListener('click', e => { e.preventDefault(); if (typeof stopNotifPolling === 'function') stopNotifPolling(); clearSession(); window.location.href = 'index.html'; });
  document.getElementById('mobile-logout-btn')?.addEventListener('click', e => { e.preventDefault(); if (typeof stopNotifPolling === 'function') stopNotifPolling(); clearSession(); window.location.href = 'index.html'; });

  // ── Mobile menu ──
  const mobileMenu = document.getElementById('mobile-menu');
  document.querySelector('[data-open-menu]')?.addEventListener('click', () => { if(mobileMenu){ mobileMenu.setAttribute('aria-hidden','false'); document.body.style.overflow='hidden'; }});
  document.querySelector('[data-close-menu]')?.addEventListener('click', () => { if(mobileMenu){ mobileMenu.setAttribute('aria-hidden','true'); document.body.style.overflow=''; }});

  // ── Cart count (synced from backend on load) ──
  function loadCartCount() {
    refreshNavCartCount();
  }

})();