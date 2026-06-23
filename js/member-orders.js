// ============================================
// ONYX GYM — Member Orders (History Table)
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  if (!requireMember()) return;
  loadOrders();
});

async function loadOrders() {
  const loading = document.getElementById('orders-loading');
  const wrap = document.getElementById('orders-table-wrap');
  const empty = document.getElementById('orders-empty');
  const tbody = document.getElementById('orders-tbody');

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
