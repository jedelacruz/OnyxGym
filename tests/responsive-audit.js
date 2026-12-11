// ============================================
// ONYX GYM — Responsive / device audit (Playwright)
// Opens every page as guest, member, staff and owner at phone (375), tablet (768) and laptop (1366) widths.
// Reports: horizontal overflow (and which elements cause it), broken images, JS errors,
// and tap targets smaller than 32px on phones.
// Run with the Playwright MCP tool "browser_run_code" (filename: tests/responsive-audit.js),
// or adapt it to @playwright/test. Needs the site at http://127.0.0.1:8090 and a freshly imported database.
// ============================================
async (page) => {
  const BASE = 'http://127.0.0.1:8090/';
  const widths = [375, 768, 1366];
  const pages = {
    guest: ['index.php', 'classes.php', 'trainers.php', 'membership.php', 'shop.php', 'shop.php?view=2', 'thelab.php', 'contact.php',
      'day-pass.php', 'login.php', 'register.php', 'forgot-password.php', 'forgot-password.php?mode=questions', 'privacy.php', 'terms.php', 'security.php'],
    member: ['dashboard.php', 'classes.php', 'classes.php?view=mine', 'membership.php', 'membership.php?upgrade=ELITE', 'membership.php?select=STANDARD',
      'shop.php', 'shop.php?view=1', 'member-cart.php', 'wishlist.php', 'pt.php', 'day-pass.php', 'day-pass.php?pass=1', 'profile.php', 'profile-edit.php',
      'account-settings.php', 'member-orders.php', 'order-detail.php?id=1', 'member-refunds.php', 'member-reports.php', 'receipt.php?id=1', 'contact.php', 'index.php'],
    staff: ['checkin.php', 'checkin.php?q=maria', 'admin.php', 'admin-classes.php', 'admin-classes.php?tab=timetable', 'admin-pt.php', 'admin-memberships.php',
      'admin-memberships.php?manage=2', 'admin-payments.php', 'admin-orders.php', 'admin-messages.php', 'admin-reports.php', 'admin-profile-self.php'],
    owner: ['admin.php', 'admin-analytics.php', 'admin-analytics.php?view=revenue', 'admin-customers.php', 'admin-inventory.php', 'create-product.php',
      'admin-vouchers.php', 'admin-refunds.php', 'admin-recycle-bin.php', 'admin-audit.php', 'admin-outbox.php', 'admin-outbox.php?view=1', 'admin-exports.php',
      'admin-exports.php?type=orders', 'admin-trainers.php', 'admin-trainers.php?edit=1', 'admin-classes.php?tab=timetable&edit=1', 'admin-profile.php',
      'admin-profile-add.php', 'admin-profile-edit.php?id=7', 'admin-orders.php?modal=create', 'admin-classes.php?session=1', 'receipt.php?id=3'],
  };
  const logins = { member: 'maria.santos@gmail.com', staff: 'staff@onyxgym.ph', owner: 'admin@onyxgym.ph' };
  const issues = [];
  let checked = 0;
  const browser = page.context().browser();

  for (const role of Object.keys(pages)) {
    // a fresh browser session per role, so nothing carries over between logins
    const ctx = await browser.newContext();
    page = await ctx.newPage();
    page.on('pageerror', (e) => issues.push({ type: 'js-error', page: page.url(), detail: String(e.message).slice(0, 160) }));
    if (logins[role]) {
      await page.goto(BASE + 'login.php');
      await page.fill('#login-email', logins[role]);
      await page.fill('#login-password', 'password123');
      await Promise.all([page.waitForURL((u) => !u.toString().endsWith('/login.php'), { timeout: 10000 }), page.click('form.auth-form button[type=submit]')]);
    }
    for (const w of widths) {
      await page.setViewportSize({ width: w, height: w < 500 ? 812 : 900 });
      for (const p of pages[role]) {
        await page.goto(BASE + p, { waitUntil: 'load' });
        checked++;
        const r = await page.evaluate(() => {
          const vw = document.documentElement.clientWidth;
          const out = { overflow: document.documentElement.scrollWidth - vw, culprits: [], broken: [], small: 0, smallList: [] };
          if (out.overflow > 1) {
            const seen = new Set();
            for (const el of document.querySelectorAll('body *')) {
              const s = getComputedStyle(el);
              if (s.position === 'fixed' || s.display === 'none' || s.visibility === 'hidden') continue;
              const rc = el.getBoundingClientRect();
              if (rc.width === 0 || rc.right <= vw + 1) continue;
              // skip children of a horizontally scrollable box (they are allowed to overflow)
              let p = el.parentElement, inScroller = false;
              while (p && p !== document.body) {
                const ps = getComputedStyle(p);
                if (['auto', 'scroll', 'hidden'].includes(ps.overflowX) && p.getBoundingClientRect().right <= vw + 1) { inScroller = true; break; }
                p = p.parentElement;
              }
              if (inScroller) continue;
              const key = el.tagName.toLowerCase() + (el.id ? '#' + el.id : '') + (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/).slice(0, 2).join('.') : '');
              if (!seen.has(key)) { seen.add(key); out.culprits.push(key + ' (right ' + Math.round(rc.right) + ')'); }
              if (out.culprits.length >= 4) break;
            }
          }
          for (const img of document.images) if (img.complete && img.naturalWidth === 0 && img.src) out.broken.push(img.src.split('/').slice(-2).join('/'));
          if (vw < 500) {
            for (const el of document.querySelectorAll('a, button, input[type=submit], select')) {
              const rc = el.getBoundingClientRect();
              const s = getComputedStyle(el);
              if (rc.width && rc.height && rc.height < 32 && s.display !== 'inline' && s.visibility !== 'hidden' && !el.closest('.footer, .notif-dropdown, .nav-account-menu, .mobile-menu, p, li, td')) {
                out.small++;
                const label = (el.className && typeof el.className === 'string' ? '.' + el.className.trim().split(/\s+/)[0] : el.tagName.toLowerCase()) + '[' + Math.round(rc.height) + ']';
                if (!out.smallList.includes(label) && out.smallList.length < 6) out.smallList.push(label);
              }
            }
          }
          return out;
        });
        const landed = page.url().replace(BASE, '');
        const where = role + ' ' + w + 'px ' + p + (landed === p ? '' : ' -> ' + landed);
        if (landed.startsWith('login.php')) issues.push({ type: 'unexpected-login', page: where, detail: 'session lost or page refused this role' });
        if (r.overflow > 1) issues.push({ type: 'overflow', page: where, detail: r.overflow + 'px: ' + r.culprits.join(', ') });
        if (r.broken.length) issues.push({ type: 'broken-img', page: where, detail: r.broken.join(', ') });
        if (r.small > 0) issues.push({ type: 'small-tap', page: where, detail: r.small + ' targets < 32px tall: ' + r.smallList.join(', ') });
      }
    }
    await ctx.close();
  }
  const byType = {};
  for (const i of issues) byType[i.type] = (byType[i.type] || 0) + 1;
  return { checked, byType, issues: issues.slice(0, 120) };
}
