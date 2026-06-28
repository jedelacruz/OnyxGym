// ============================================
// ONYX GYM — Order Confirmed
// ============================================

const PAYMENT_LABELS = {
  CREDIT_CARD: 'Credit / Debit Card',
  GCASH: 'GCash',
  COD: 'Cash on Delivery',
  BANK_TRANSFER: 'Bank Transfer'
};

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
    let details = null;
    try {
      details = await getOrderDetails(orderId);
    } catch {
      details = null;
    }

    const orders = await getMyOrders();
    const order = orders.find(o => String(o.id) === String(orderId));

    if (!order && !snapshot && !details) {
      loading.textContent = 'Order not found.';
      return;
    }

    document.getElementById('conf-order-id').textContent = '#' + orderId;
    document.getElementById('conf-total').textContent = formatMoney(
      details?.totalAmount ?? order?.totalAmount ?? snapshot?.totals?.totalAmount ?? 0
    );

    const status = details?.status ?? order?.status ?? 'PENDING';
    document.getElementById('conf-status').innerHTML =
      `<span class="order-status-badge status-${status}">${status}</span>`;

    const shipping = details?.shipping ?? snapshot?.shipping;
    if (shipping) {
      document.getElementById('conf-address').textContent = formatAddressBlock(shipping);
    }

    const payment = details?.payment ?? snapshot?.payment;
    if (payment) {
      const methodKey = payment.method || payment.paymentMethod;
      document.getElementById('conf-payment-method').textContent =
        PAYMENT_LABELS[methodKey] || methodKey || '—';
      document.getElementById('conf-payment-detail').textContent =
        payment.description || payment.method || '—';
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

function formatAddressBlock(address) {
  const name = [address.firstName, address.lastName].filter(Boolean).join(' ')
    || address.fullName || '';
  return `${name}\n${address.address}\n${address.city}, ${address.province} ${address.zip}\n${address.phone}`;
}
