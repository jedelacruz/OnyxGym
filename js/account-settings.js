// ============================================
// ONYX GYM — Account Settings
// ============================================

let fullUser = null;

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  initMemberPasswordToggles();

  const user = getUser();
  const meta = getMemberData(user.id) || {};
  const toggle = document.getElementById('email-notifications');
  if (toggle) toggle.checked = meta.emailNotifications !== false;

  try {
    fullUser = await getUserById(user.id);
  } catch (e) {
    console.error('Failed to load user:', e);
  }

  document.getElementById('password-form')?.addEventListener('submit', handlePasswordChange);
  toggle?.addEventListener('change', () => {
    saveMemberData(user.id, { emailNotifications: toggle.checked });
    showMemberMsg(document.getElementById('settings-msg'), 'Preferences saved.', 'success');
  });
});

async function handlePasswordChange(e) {
  e.preventDefault();
  const msg = document.getElementById('settings-msg');
  const current = document.getElementById('current-pw').value;
  const newPw = document.getElementById('new-pw').value;
  const confirm = document.getElementById('confirm-pw').value;

  if (!fullUser) {
    showMemberMsg(msg, 'Could not load account.', 'error');
    return;
  }
  if (!current || !newPw || !confirm) {
    showMemberMsg(msg, 'Fill in all password fields.', 'error');
    return;
  }
  if (newPw.length < 6) {
    showMemberMsg(msg, 'New password must be at least 6 characters.', 'error');
    return;
  }
  if (newPw !== confirm) {
    showMemberMsg(msg, 'New passwords do not match.', 'error');
    return;
  }

  try {
    await login(fullUser.email, current);
  } catch {
    showMemberMsg(msg, 'Current password is incorrect.', 'error');
    return;
  }

  try {
    await updateUser(fullUser.id, {
      fullName: fullUser.fullName,
      email: fullUser.email,
      phone: fullUser.phone || '',
      role: fullUser.role,
      discountType: fullUser.discountType || 'NONE',
      password: newPw
    });
    document.getElementById('current-pw').value = '';
    document.getElementById('new-pw').value = '';
    document.getElementById('confirm-pw').value = '';
    showMemberMsg(msg, 'Password updated successfully.', 'success');
  } catch (err) {
    showMemberMsg(msg, 'Failed to update password.', 'error');
  }
}
