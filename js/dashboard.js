// ============================================
// ONYX GYM — Member Dashboard
// ============================================

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const user = getUser();
  const greeting = document.getElementById('dash-greeting-name');
  if (greeting) greeting.textContent = user.fullName.toUpperCase();

  await renderUserStats(user);
  await loadRecentOrders();

  const memberData = getMemberData(user.id);
  const hasActive = memberData?.status === 'ACTIVE' && memberData?.plan;

  if (hasActive) {
    document.getElementById('membership-dashboard').style.display = 'block';
    renderMembership(memberData);
  } else {
    document.getElementById('no-membership').style.display = 'block';
  }

  document.getElementById('stat-renew')?.addEventListener('click', e => {
    e.preventDefault();
    if (!memberData?.plan) {
      window.location.href = 'membership.html';
      return;
    }
    renewMembership(user.id);
    renderMembership(getMemberData(user.id));
  });
});

async function renderUserStats(user) {
  const meta = getMemberData(user.id);
  const plan = meta?.plan ? MEMBERSHIP_PLANS[meta.plan]?.name.toUpperCase() : 'NONE';
  document.getElementById('dash-stat-membership').textContent = plan;
  document.getElementById('dash-stat-points').textContent = getLoyaltyPoints(user.id).toLocaleString();

  const addrEl = document.getElementById('dash-stat-address');
  try {
    const fullUser = await getUserById(user.id);
    if (fullUser.address) {
      addrEl.textContent = `${fullUser.address}, ${fullUser.city || ''} ${fullUser.province || ''}`.trim();
    } else {
      addrEl.textContent = 'No address saved';
    }
  } catch (e) {
    addrEl.textContent = 'No address saved';
  }
}

async function loadRecentOrders() {
  const wrap = document.getElementById('dash-orders-wrap');
  const empty = document.getElementById('dash-orders-empty');
  const tbody = document.getElementById('dash-orders-tbody');

  try {
    const orders = await getMyOrders();
    if (orders.length === 0) {
      empty.style.display = 'block';
      return;
    }

    const recent = [...orders]
      .sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt))
      .slice(0, 5);

    tbody.innerHTML = recent.map(order => {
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
    empty.style.display = 'block';
    empty.textContent = 'Could not load orders.';
  }
}

function renderMembership(data) {
  const plan = MEMBERSHIP_PLANS[data.plan];
  const tierName = plan ? plan.name.toUpperCase() : data.plan;
  const daysLeft = getDaysLeft(data.expiryDate);
  const isActive = data.status === 'ACTIVE' && daysLeft > 0;

  document.getElementById('stat-tier').textContent = tierName;
  document.getElementById('stat-days').textContent = daysLeft;
  document.getElementById('stat-visits').textContent = data.visits ?? 0;

  document.getElementById('detail-tier').textContent = tierName;
  document.getElementById('detail-status').innerHTML = isActive
    ? '<span class="member-badge member-badge--active">Active</span>'
    : '<span class="member-badge member-badge--inactive">Inactive</span>';
  document.getElementById('detail-joined').textContent = formatDisplayDate(data.joinedDate);
  document.getElementById('detail-expiry').textContent = formatDisplayDate(data.expiryDate);
  document.getElementById('detail-rate').textContent = formatPlanPrice(data.plan);
}
