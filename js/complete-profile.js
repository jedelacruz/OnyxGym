// ============================================
// ONYX GYM — Complete Your Profile (post-registration)
// Saves address/contact info to the user's account so shop checkout
// and membership activation can prefill it automatically.
// ============================================

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const user = getUser();
  const msg = document.getElementById('complete-msg');

  // If they've already completed their profile, there's nothing to do here.
  try {
    const fullUser = await getUserById(user.id);
    if (fullUser.profileCompleted) {
      window.location.href = getNextDestination();
      return;
    }
    // Prefill phone if it was captured elsewhere already.
    if (fullUser.phone) document.getElementById('cp-phone').value = fullUser.phone;
  } catch (e) {
    console.error('Failed to check profile status:', e);
  }

  document.getElementById('complete-profile-form')?.addEventListener('submit', handleSubmit);
  document.getElementById('btn-skip-profile')?.addEventListener('click', () => {
    window.location.href = getNextDestination();
  });
});

function getNextDestination() {
  const params = new URLSearchParams(window.location.search);
  const target = params.get('next');
  if (target && !target.includes('://') && !target.startsWith('//')) return target;
  return 'dashboard.html';
}

async function handleSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('complete-msg');
  const user = getUser();

  const data = {
    phone: document.getElementById('cp-phone').value.trim(),
    address: document.getElementById('cp-address').value.trim(),
    city: document.getElementById('cp-city').value.trim(),
    province: document.getElementById('cp-province').value.trim(),
    zipCode: document.getElementById('cp-zip').value.trim(),
    dateOfBirth: document.getElementById('cp-dob').value,
    gender: document.getElementById('cp-gender').value,
    emergencyContactName: document.getElementById('cp-ec-name').value.trim(),
    emergencyContactRelationship: document.getElementById('cp-ec-rel').value.trim(),
    emergencyContactPhone: document.getElementById('cp-ec-phone').value.trim()
  };

  if (!data.phone || !data.address || !data.city || !data.province || !data.zipCode) {
    showMemberMsg(msg, 'Please fill in your contact number and complete delivery address.', 'error');
    return;
  }

  try {
    const fullUser = await getUserById(user.id);
    await updateUser(user.id, {
      fullName: fullUser.fullName,
      email: fullUser.email,
      role: fullUser.role,
      discountType: fullUser.discountType || 'NONE',
      password: fullUser.password,
      ...data
    });

    showMemberMsg(msg, 'Profile saved! Redirecting...', 'success');
    setTimeout(() => { window.location.href = getNextDestination(); }, 900);
  } catch (err) {
    showMemberMsg(msg, 'Failed to save profile. ' + (err.message || ''), 'error');
  }
}
