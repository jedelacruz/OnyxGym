// ============================================
// ONYX GYM — Admin Profile (Account Overview)
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadProfile();
});

async function loadProfile() {
  const loading = document.getElementById('profile-loading');
  const error = document.getElementById('profile-error');
  const content = document.getElementById('profile-content');
  const currentUser = getUser();

  try {
    const admins = await fetchAdminUsers();
    const me = admins.find(a => a.id === currentUser.id) ||
      admins.find(a => a.email === currentUser.email) ||
      await getUserById(currentUser.id).catch(() => null);

    loading.style.display = 'none';

    if (!me) {
      error.style.display = 'block';
      error.textContent = 'Could not load your admin profile.';
      return;
    }

    content.style.display = 'block';
    renderMyProfile(me);
    renderOtherAdmins(admins.filter(a => a.id !== me.id));
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load admin accounts. Is the backend running?';
  }
}

function renderProfileCard(user, { showRole = true } = {}) {
  const meta = getAdminMeta(user.id);
  const roleLabel = meta.roleTitle.toUpperCase();
  return `
    <div class="admin-avatar" aria-hidden="true">${getAdminInitial(user.fullName)}</div>
    <div class="admin-profile-info">
      <h3>${escHtml(user.fullName)}</h3>
      ${showRole ? `<p class="admin-profile-role">${escHtml(roleLabel)}</p>` : ''}
      <p>${escHtml(user.email)}</p>
    </div>
  `;
}

function renderMyProfile(user) {
  document.getElementById('my-profile-card').innerHTML = renderProfileCard(user);
}

function renderOtherAdmins(admins) {
  const list = document.getElementById('other-admins-list');

  if (admins.length === 0) {
    list.innerHTML = '<p class="admin-empty" style="padding:1.5rem 0">No other admin accounts yet.</p>';
    return;
  }

  list.innerHTML = admins.map(user => `
    <div class="admin-staff-row">
      <div class="admin-profile-card">${renderProfileCard(user).trim()}</div>
      <div class="admin-table-actions">
        <a href="admin-profile-edit.html?id=${user.id}" class="admin-btn admin-btn--ghost admin-btn--sm">Edit</a>
        <button type="button" class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeAdmin(${user.id}, '${escJs(user.fullName)}')">Remove</button>
      </div>
    </div>
  `).join('');
}

async function removeAdmin(id, name) {
  if (!confirm(`Remove "${name}" from admin access? This cannot be undone.`)) return;
  const msg = document.getElementById('profile-msg');
  try {
    await deleteUser(id);
    removeAdminMeta(id);
    showMsg(msg, 'Admin removed successfully.', 'success');
    await loadProfile();
  } catch (err) {
    showMsg(msg, 'Failed to remove admin. ' + (err.message || ''), 'error');
  }
}
