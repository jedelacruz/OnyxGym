// ============================================
// ONYX GYM — Admin Profile Forms (Add / Edit / Self)
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;

  const form = document.getElementById('admin-form');
  if (!form) return;

  const mode = form.dataset.mode;
  initPasswordToggles();

  if (mode === 'add') {
    initAddForm(form);
  } else if (mode === 'edit') {
    initEditForm(form);
  } else if (mode === 'self') {
    initSelfForm(form);
  }
});

function initAddForm(form) {
  const permContainer = document.getElementById('admin-permissions');
  renderPermissionToggles(permContainer, { ...STAFF_DEFAULT_PERMISSIONS });

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const msg = document.getElementById('form-msg');
    const name = document.getElementById('admin-name').value.trim();
    const roleTitle = document.getElementById('admin-role-title').value.trim();
    const email = document.getElementById('admin-email').value.trim();
    const password = document.getElementById('admin-password').value;
    const permissions = readPermissionsFromForm(document.getElementById('admin-permissions'));

    try {
      const created = await createAdminAccount({
        fullName: name,
        email,
        password,
        phone: ''
      });
      saveAdminMeta(created.id, { roleTitle, permissions });
      showMsg(msg, 'Admin account created.', 'success');
      setTimeout(() => { window.location.href = 'admin-profile.html'; }, 800);
    } catch (err) {
      showMsg(msg, 'Failed to add admin. ' + (err.message || ''), 'error');
    }
  });
}

async function initEditForm(form) {
  const params = new URLSearchParams(window.location.search);
  const id = parseInt(params.get('id'), 10);
  const loading = document.getElementById('form-loading');
  const error = document.getElementById('form-error');

  if (!id) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'No admin ID specified.';
    return;
  }

  try {
    const user = await getUserById(id);
    if (user.role !== 'ADMIN') {
      throw new Error('User is not an admin.');
    }

    const meta = getAdminMeta(user.id);
    document.getElementById('admin-id').value = user.id;
    document.getElementById('admin-name').value = user.fullName;
    document.getElementById('admin-role-title').value = meta.roleTitle;
    document.getElementById('admin-email').value = user.email;

    const breadcrumb = document.getElementById('edit-breadcrumb');
    if (breadcrumb) {
      breadcrumb.innerHTML = `Admin / Profile / <span>${escHtml(user.fullName.split(' ')[0])}</span> / <span>Edit</span>`;
    }

    renderPermissionToggles(document.getElementById('admin-permissions'), meta.permissions);

    loading.style.display = 'none';
    form.style.display = 'flex';

    form.addEventListener('submit', e => handleEditSubmit(e, user));
  } catch (err) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load admin. ' + (err.message || '');
  }
}

async function handleEditSubmit(e, existing) {
  e.preventDefault();
  const msg = document.getElementById('form-msg');
  const id = document.getElementById('admin-id').value;
  const password = document.getElementById('admin-password').value;
  const data = {
    fullName: document.getElementById('admin-name').value.trim(),
    email: document.getElementById('admin-email').value.trim(),
    phone: existing.phone || '',
    role: 'ADMIN',
    discountType: existing.discountType || 'NONE',
    password: password || existing.password
  };
  const roleTitle = document.getElementById('admin-role-title').value.trim();
  const permissions = readPermissionsFromForm(document.getElementById('admin-permissions'));

  try {
    await updateUser(id, data);
    saveAdminMeta(id, { roleTitle, permissions });
    showMsg(msg, 'Admin updated successfully.', 'success');
    setTimeout(() => { window.location.href = 'admin-profile.html'; }, 800);
  } catch (err) {
    showMsg(msg, 'Failed to update admin. ' + (err.message || ''), 'error');
  }
}

async function initSelfForm(form) {
  const loading = document.getElementById('form-loading');
  const error = document.getElementById('form-error');
  const session = getUser();

  try {
    const user = await getUserById(session.id);
    document.getElementById('admin-name').value = user.fullName;
    document.getElementById('admin-email').value = user.email;

    loading.style.display = 'none';
    form.style.display = 'flex';

    form.addEventListener('submit', e => handleSelfSubmit(e, user));
    document.getElementById('btn-update-password')?.addEventListener('click', () => handlePasswordChange(user));
  } catch (err) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load profile. ' + (err.message || '');
  }
}

async function handleSelfSubmit(e, existing) {
  e.preventDefault();
  const msg = document.getElementById('form-msg');
  const fullName = document.getElementById('admin-name').value.trim();
  const email = document.getElementById('admin-email').value.trim();

  try {
    await updateUser(existing.id, {
      fullName,
      email,
      phone: existing.phone || '',
      role: existing.role,
      discountType: existing.discountType || 'NONE',
      password: existing.password
    });

    localStorage.setItem('user', JSON.stringify({
      id: existing.id,
      fullName,
      role: existing.role
    }));

    showMsg(msg, 'Profile saved successfully.', 'success');
  } catch (err) {
    showMsg(msg, 'Failed to save profile. ' + (err.message || ''), 'error');
  }
}

async function handlePasswordChange(existing) {
  const msg = document.getElementById('form-msg');
  const current = document.getElementById('current-password').value;
  const newPw = document.getElementById('new-password').value;
  const confirm = document.getElementById('confirm-password').value;

  if (!current || !newPw || !confirm) {
    showMsg(msg, 'Fill in all password fields to change your password.', 'error');
    return;
  }
  if (newPw.length < 6) {
    showMsg(msg, 'New password must be at least 6 characters.', 'error');
    return;
  }
  if (newPw !== confirm) {
    showMsg(msg, 'New passwords do not match.', 'error');
    return;
  }

  try {
    await login(existing.email, current);
  } catch {
    showMsg(msg, 'Current password is incorrect.', 'error');
    return;
  }

  try {
    await updateUser(existing.id, {
      fullName: existing.fullName,
      email: existing.email,
      phone: existing.phone || '',
      role: existing.role,
      discountType: existing.discountType || 'NONE',
      password: newPw
    });
    document.getElementById('current-password').value = '';
    document.getElementById('new-password').value = '';
    document.getElementById('confirm-password').value = '';
    showMsg(msg, 'Password updated successfully.', 'success');
  } catch (err) {
    showMsg(msg, 'Failed to update password. ' + (err.message || ''), 'error');
  }
}
