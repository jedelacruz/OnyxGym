// ============================================
// ONYX GYM — Edit Member Profile
// ============================================

let fullUser = null;

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const user = getUser();
  const msg = document.getElementById('edit-msg');

  try {
    fullUser = await getUserById(user.id);
    const meta = getMemberData(user.id) || {};
    const ec = meta.emergencyContact || {};

    document.getElementById('edit-name').value = fullUser.fullName || '';
    document.getElementById('edit-email').value = fullUser.email || '';
    document.getElementById('edit-phone').value = fullUser.phone || '';
    document.getElementById('edit-address').value = meta.address || '';
    document.getElementById('edit-dob').value = meta.dateOfBirth || '';
    document.getElementById('edit-gender').value = meta.gender || '';
    document.getElementById('edit-ec-name').value = ec.name || '';
    document.getElementById('edit-ec-rel').value = ec.relationship || '';
    document.getElementById('edit-ec-phone').value = ec.phone || '';
    document.getElementById('edit-ec-address').value = ec.address || '';
  } catch (e) {
    showMemberMsg(msg, 'Failed to load profile.', 'error');
  }

  document.getElementById('profile-edit-form')?.addEventListener('submit', handleSave);
});

async function handleSave(e) {
  e.preventDefault();
  const msg = document.getElementById('edit-msg');
  const user = getUser();

  if (!fullUser) return;

  const data = {
    fullName: document.getElementById('edit-name').value.trim(),
    email: document.getElementById('edit-email').value.trim(),
    phone: document.getElementById('edit-phone').value.trim(),
    role: fullUser.role,
    discountType: fullUser.discountType || 'NONE',
    password: fullUser.password
  };

  const meta = {
    address: document.getElementById('edit-address').value.trim(),
    dateOfBirth: document.getElementById('edit-dob').value,
    gender: document.getElementById('edit-gender').value,
    emergencyContact: {
      name: document.getElementById('edit-ec-name').value.trim(),
      relationship: document.getElementById('edit-ec-rel').value.trim(),
      phone: document.getElementById('edit-ec-phone').value.trim(),
      address: document.getElementById('edit-ec-address').value.trim()
    }
  };

  try {
    await updateUser(user.id, data);
    saveMemberData(user.id, meta);

    localStorage.setItem('user', JSON.stringify({
      id: user.id,
      fullName: data.fullName,
      role: user.role
    }));

    showMemberMsg(msg, 'Profile updated successfully.', 'success');
    setTimeout(() => { window.location.href = 'profile.html'; }, 900);
  } catch (err) {
    showMemberMsg(msg, 'Failed to save profile. ' + (err.message || ''), 'error');
  }
}
