// ============================================
// ONYX GYM — Member Profile (Read-only)
// ============================================

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const user = getUser();
  const loading = document.getElementById('profile-loading');
  const content = document.getElementById('profile-content');
  const grid = document.getElementById('profile-grid');

  try {
    const fullUser = await getUserById(user.id);
    const meta = getMemberData(user.id) || {};
    const plan = meta.plan ? MEMBERSHIP_PLANS[meta.plan] : null;

    const fields = [
      { label: 'Full Name', value: fullUser.fullName },
      { label: 'Member ID', value: formatMemberId(fullUser.id) },
      { label: 'Email Address', value: fullUser.email },
      { label: 'Contact Number', value: fullUser.phone || '—' },
      { label: 'Gender', value: meta.gender || '—' },
      { label: 'Date of Birth', value: meta.dateOfBirth ? formatDisplayDate(meta.dateOfBirth) : '—' },
      { label: 'Membership Type', value: plan ? plan.name : 'None' },
      { label: 'Joined Date', value: meta.joinedDate ? formatDisplayDate(meta.joinedDate) : formatDisplayDate(fullUser.createdAt) },
      {
        label: 'Membership Status',
        value: meta.status === 'ACTIVE'
          ? '<span class="member-badge member-badge--active">Active</span>'
          : '<span class="member-badge member-badge--inactive">Inactive</span>'
      }
    ];

    grid.innerHTML = fields.map(f => `
      <div class="member-profile-field">
        <label>${memberEscHtml(f.label)}</label>
        <p>${f.label === 'Membership Status' ? f.value : memberEscHtml(String(f.value))}</p>
      </div>
    `).join('');

    loading.style.display = 'none';
    content.style.display = 'block';
  } catch (e) {
    loading.textContent = 'Failed to load profile.';
  }
});
