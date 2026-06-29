// ============================================
// ONYX GYM — Admin Shared Utilities
// Auth guard, sidebar, helpers
// ============================================

const ADMIN_PAGES = [
  { href: 'admin.html', label: 'Overview', icon: '◈' },
  { href: 'admin-analytics.html', label: 'Analytics', icon: '📊' },
  { href: 'admin-inventory.html', label: 'Inventory', icon: '📦' },
  { href: 'admin-customers.html', label: 'Customers', icon: '👥' },
  { href: 'admin-orders.html', label: 'Orders', icon: '🛒' },
  { href: 'admin-refunds.html', label: 'Refunds', icon: '↩️' },
  { href: 'admin-reports.html', label: 'Facility Reports', icon: '🛠️' },
  { href: 'admin-audit.html', label: 'Audit Logs', icon: '📋' },
  { href: 'admin-recycle-bin.html', label: 'Recycle Bin', icon: '🗑️' },
  { href: 'admin-profile.html', label: 'Admin Account', icon: '👤' }
];

function requireAdmin() {
  if (!isLoggedIn() || !isAdmin()) {
    window.location.href = 'login.html';
    return false;
  }
  return true;
}

function initAdminSidebar() {
  const sidebar = document.getElementById('admin-sidebar');
  if (!sidebar) return;

  const page = window.location.pathname.split('/').pop() || 'admin.html';
  const user = getUser();
  const profilePages = ['admin-profile.html', 'admin-profile-add.html', 'admin-profile-edit.html', 'admin-profile-self.html'];

  sidebar.innerHTML = `
    <p class="admin-sidebar-label">Admin Panel</p>
    <nav class="admin-nav" aria-label="Admin sections">
      ${ADMIN_PAGES.map(p => {
        const isActive = page === p.href || (p.href === 'admin-profile.html' && profilePages.includes(page));
        return `
        <a href="${p.href}" class="admin-nav-link${isActive ? ' is-active' : ''}">
          <span class="admin-nav-icon" aria-hidden="true">${p.icon}</span>
          ${p.label}
        </a>
      `}).join('')}
    </nav>
    ${user ? `<p style="margin-top:1.25rem;padding:0.5rem 0.75rem;font-size:0.7rem;color:var(--text-muted);border-top:1px solid var(--border);">${escHtml(user.fullName)}</p>` : ''}
  `;
}

function escHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function escJs(str) {
  return String(str ?? '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
}

function formatMoney(amount) {
  return '₱' + Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2 });
}

function formatDate(dateStr) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleDateString('en-PH', {
    year: 'numeric', month: 'short', day: 'numeric',
    hour: '2-digit', minute: '2-digit'
  });
}

function showMsg(el, text, type) {
  if (!el) return;
  el.textContent = text;
  el.className = `admin-msg ${type}`;
  if (type === 'success') {
    setTimeout(() => { el.className = 'admin-msg'; }, 4000);
  }
}

function openModal(id) {
  document.getElementById(id)?.classList.add('is-open');
  document.body.style.overflow = 'hidden';
}

function closeModal(id) {
  document.getElementById(id)?.classList.remove('is-open');
  document.body.style.overflow = '';
}

function initModalClose() {
  document.querySelectorAll('[data-close-modal]').forEach(btn => {
    btn.addEventListener('click', () => closeModal(btn.dataset.closeModal));
  });
  document.querySelectorAll('.admin-modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', e => {
      if (e.target === overlay) closeModal(overlay.id);
    });
  });
}

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  initAdminSidebar();
  initModalClose();
});
