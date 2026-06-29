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
    const cancelBtn = (order.status === 'PENDING' || order.status === 'PROCESSING')
        ? `<button type="button" class="order-cancel-btn" data-order-id="${order.id}">Cancel</button>`
        : (order.status === 'SHIPPED' || order.status === 'DELIVERED')
          ? `<span style="font-size:0.72rem;color:var(--text-muted)" title="${order.status === 'SHIPPED' ? 'Item is already shipped and cannot be cancelled' : 'Order delivered'}">Cannot cancel</span>`
          : '';
      return `
        <tr>
          <td><strong>#${order.id}</strong></td>
          <td>${date}</td>
          <td><span class="order-status-badge status-${order.status}">${order.status}</span></td>
          <td>${formatMoney(order.shippingCost || 0)}</td>
          <td style="color:var(--accent);font-weight:700">${formatMoney(order.totalAmount)}</td>
          <td><a href="order-detail.html?id=${order.id}" class="order-detail-link">View</a> ${cancelBtn}</td>
        </tr>`;
    }).join('');

    wrap.style.display = 'block';

    // Cancel order buttons
    tbody.addEventListener('click', async e => {
      const btn = e.target.closest('.order-cancel-btn');
      if (!btn) return;
      const orderId = btn.dataset.orderId;
      if (!confirm(`Cancel order #${orderId}? This cannot be undone.`)) return;
      btn.disabled = true;
      btn.textContent = 'Cancelling…';
      try {
        await updateOrderStatus(Number(orderId), 'CANCELLED');
        await loadOrders();
      } catch (err) {
        alert('Failed to cancel order. ' + (err.message || 'Please try again.'));
        btn.disabled = false;
        btn.textContent = 'Cancel';
      }
    });
  } catch {
    loading.textContent = 'Failed to load orders.';
  }
}
