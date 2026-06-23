// ============================================
// ONYX GYM — Admin Profile Shared Helpers
// Permissions stored locally until backend supports them
// ============================================

const ADMIN_META_KEY = 'onyx_admin_meta';

const ADMIN_PERMISSIONS = [
  { key: 'fullDashboard', label: 'Full Dashboard Access' },
  { key: 'manageMembership', label: 'Manage Membership' },
  { key: 'manageInventory', label: 'Manage Inventory & Products' },
  { key: 'manageCustomers', label: 'Manage Customer Accounts' },
  { key: 'manageOrders', label: 'Manage Orders' },
  { key: 'viewEditLogs', label: 'View Edit Logs' },
  { key: 'deleteRecords', label: 'Delete Records' }
];

const DEFAULT_PERMISSIONS = {
  fullDashboard: true,
  manageMembership: true,
  manageInventory: true,
  manageCustomers: true,
  manageOrders: true,
  viewEditLogs: true,
  deleteRecords: true
};

const STAFF_DEFAULT_PERMISSIONS = {
  fullDashboard: false,
  manageMembership: true,
  manageInventory: true,
  manageCustomers: false,
  manageOrders: true,
  viewEditLogs: false,
  deleteRecords: false
};

function getAllAdminMeta() {
  try {
    return JSON.parse(localStorage.getItem(ADMIN_META_KEY) || '{}');
  } catch {
    return {};
  }
}

function getAdminMeta(userId) {
  const meta = getAllAdminMeta()[String(userId)];
  if (meta) {
    return {
      roleTitle: meta.roleTitle || 'Admin',
      permissions: { ...DEFAULT_PERMISSIONS, ...meta.permissions }
    };
  }
  return { roleTitle: 'Admin', permissions: { ...DEFAULT_PERMISSIONS } };
}

function saveAdminMeta(userId, meta) {
  const all = getAllAdminMeta();
  all[String(userId)] = {
    roleTitle: meta.roleTitle || 'Staff',
    permissions: meta.permissions
  };
  localStorage.setItem(ADMIN_META_KEY, JSON.stringify(all));
}

function removeAdminMeta(userId) {
  const all = getAllAdminMeta();
  delete all[String(userId)];
  localStorage.setItem(ADMIN_META_KEY, JSON.stringify(all));
}

function getAdminInitial(name) {
  return (name || 'A').trim().charAt(0).toUpperCase();
}

function renderPermissionToggles(container, permissions, { disabled = false } = {}) {
  if (!container) return;
  container.innerHTML = ADMIN_PERMISSIONS.map(p => {
    const on = !!permissions[p.key];
    return `
      <div class="admin-permission-row${on ? ' is-active' : ''}" data-perm="${p.key}">
        <span class="admin-permission-label">${p.label}</span>
        <label class="admin-toggle">
          <input type="checkbox" name="perm-${p.key}" data-perm-key="${p.key}"${on ? ' checked' : ''}${disabled ? ' disabled' : ''} />
          <span class="admin-toggle-track" aria-hidden="true"></span>
        </label>
      </div>
    `;
  }).join('');

  container.querySelectorAll('input[data-perm-key]').forEach(input => {
    input.addEventListener('change', () => {
      const row = input.closest('.admin-permission-row');
      row?.classList.toggle('is-active', input.checked);
    });
  });
}

function readPermissionsFromForm(container) {
  const perms = {};
  ADMIN_PERMISSIONS.forEach(p => {
    const input = container.querySelector(`[data-perm-key="${p.key}"]`);
    perms[p.key] = !!input?.checked;
  });
  return perms;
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
