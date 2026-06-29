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

    document.getElementById('edit-name').value = fullUser.fullName || '';
    document.getElementById('edit-email').value = fullUser.email || '';
    document.getElementById('edit-phone').value = fullUser.phone || '';
    document.getElementById('edit-address').value = fullUser.address || '';
    document.getElementById('edit-city').value = fullUser.city || '';
    document.getElementById('edit-province').value = fullUser.province || '';
    document.getElementById('edit-zip').value = fullUser.zipCode || '';
    document.getElementById('edit-dob').value = fullUser.dateOfBirth || '';
    document.getElementById('edit-gender').value = fullUser.gender || '';
    document.getElementById('edit-ec-name').value = fullUser.emergencyContactName || '';
    document.getElementById('edit-ec-rel').value = fullUser.emergencyContactRelationship || '';
    document.getElementById('edit-ec-phone').value = fullUser.emergencyContactPhone || '';
    document.getElementById('edit-ec-address').value = fullUser.emergencyContactAddress || '';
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
    password: fullUser.password,
    address: document.getElementById('edit-address').value.trim(),
    city: document.getElementById('edit-city').value.trim(),
    province: document.getElementById('edit-province').value.trim(),
    zipCode: document.getElementById('edit-zip').value.trim(),
    dateOfBirth: document.getElementById('edit-dob').value,
    gender: document.getElementById('edit-gender').value,
    emergencyContactName: document.getElementById('edit-ec-name').value.trim(),
    emergencyContactRelationship: document.getElementById('edit-ec-rel').value.trim(),
    emergencyContactPhone: document.getElementById('edit-ec-phone').value.trim(),
    emergencyContactAddress: document.getElementById('edit-ec-address').value.trim()
  };

  try {
    await updateUser(user.id, data);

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
