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
    const addressParts = [fullUser.address, fullUser.city, fullUser.province, fullUser.zipCode].filter(Boolean);

    const fields = [
      { label: 'Full Name', value: fullUser.fullName },
      { label: 'Member ID', value: formatMemberId(fullUser.id) },
      { label: 'Email Address', value: fullUser.email },
      { label: 'Contact Number', value: fullUser.phone || '—' },
      { label: 'Address', value: addressParts.length ? addressParts.join(', ') : '—' },
      { label: 'Gender', value: fullUser.gender || '—' },
      { label: 'Date of Birth', value: fullUser.dateOfBirth ? formatDisplayDate(fullUser.dateOfBirth) : '—' },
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
    await loadProfileOrders();
  } catch (e) {
    loading.textContent = 'Failed to load profile.';
  }
});

async function loadProfileOrders() {
  const loading = document.getElementById('profile-orders-loading');
  const wrap = document.getElementById('profile-orders-wrap');
  const empty = document.getElementById('profile-orders-empty');
  const tbody = document.getElementById('profile-orders-tbody');

  try {
    const orders = await getMyOrders();
    loading.style.display = 'none';

    if (orders.length === 0) {
      empty.style.display = 'block';
      return;
    }

    const sorted = [...orders].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));

    tbody.innerHTML = sorted.map(order => {
      const date = new Date(order.createdAt).toLocaleDateString('en-PH', {
        year: 'numeric', month: 'short', day: 'numeric'
      });
      return `
        <tr>
          <td><strong>#${order.id}</strong></td>
          <td>${date}</td>
          <td><span class="order-status-badge status-${order.status}">${order.status}</span></td>
          <td>${formatMoney(order.shippingCost || 0)}</td>
          <td style="color:var(--accent);font-weight:700">${formatMoney(order.totalAmount)}</td>
          <td><a href="order-detail.html?id=${order.id}" class="order-detail-link">View</a></td>
        </tr>`;
    }).join('');

    wrap.style.display = 'block';
  } catch {
    loading.textContent = 'Failed to load orders.';
  }
}
