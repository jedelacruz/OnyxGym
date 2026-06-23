// ============================================
// ONYX GYM — Order Confirmed
// ============================================

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const params = new URLSearchParams(window.location.search);
  const orderId = params.get('id') || sessionStorage.getItem('onyx_last_order_id');
  if (!orderId) {
    window.location.href = 'member-orders.html';
    return;
  }

  const snapshot = getOrderSnapshot(orderId);
  const loading = document.getElementById('confirmed-loading');
  const content = document.getElementById('confirmed-content');

  try {
    const orders = await getMyOrders();
    const order = orders.find(o => String(o.id) === String(orderId));

    if (!order && !snapshot) {
      loading.textContent = 'Order not found.';
      return;
    }

    document.getElementById('conf-order-id').textContent = '#' + orderId;
    document.getElementById('conf-total').textContent = formatMoney(
      order?.totalAmount ?? snapshot?.totals?.totalAmount ?? 0
    );
    document.getElementById('conf-status').innerHTML = order
      ? `<span class="order-status-badge status-${order.status}">${order.status}</span>`
      : 'PENDING';

    if (snapshot?.shipping) {
      const s = snapshot.shipping;
      document.getElementById('conf-address').textContent =
        `${s.firstName} ${s.lastName}\n${s.address}\n${s.city}, ${s.province} ${s.zip}\n${s.phone}`;
    }

    const delivery = snapshot?.estimatedDelivery || getEstimatedDelivery().toISOString();
    document.getElementById('conf-delivery').textContent = formatDisplayDate(delivery);

    document.getElementById('conf-details-link').href = `order-detail.html?id=${orderId}`;

    loading.style.display = 'none';
    content.style.display = 'block';
  } catch {
    loading.textContent = 'Failed to load order.';
  }
});
