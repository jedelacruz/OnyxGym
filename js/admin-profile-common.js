// ============================================
// ONYX GYM — Admin Profile Shared Helpers
// ============================================

function getAdminInitial(name) {
  return (name || 'A').trim().charAt(0).toUpperCase();
}

function initPasswordToggles(root = document) {
  root.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  });
}

const EYE_OPEN = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>`;

function passwordFieldHtml(id, label, opts = {}) {
  const { required = false, placeholder = '', autocomplete = 'off' } = opts;
  return `
    <div class="admin-field">
      <label for="${id}">${label}</label>
      <div class="admin-password-wrap">
        <input type="password" id="${id}" ${required ? 'required' : ''} placeholder="${placeholder}" autocomplete="${autocomplete}" />
        <button type="button" class="admin-password-toggle" data-toggle-password="${id}" aria-label="Show password">${EYE_OPEN}</button>
      </div>
    </div>
  `;
}

async function fetchAdminUsers() {
  const users = await getAllUsers();
  return users.filter(u => u.role === 'ADMIN');
}
