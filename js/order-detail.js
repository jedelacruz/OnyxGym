// ============================================
// ONYX GYM — Order Detail
// ============================================

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const params = new URLSearchParams(window.location.search);
  const orderId = params.get('id');
  if (!orderId) {
    window.location.href = 'member-orders.html';
    return;
  }

  await loadOrderDetail(orderId);
});

async function loadOrderDetail(orderId) {
  const loading = document.getElementById('detail-loading');
  const content = document.getElementById('detail-content');
  const error = document.getElementById('detail-error');

  try {
    const orders = await getMyOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    const snapshot = getOrderSnapshot(orderId);

    if (!order && !snapshot) {
      loading.style.display = 'none';
      error.style.display = 'block';
      error.textContent = 'Order not found.';
      return;
    }

    const status = order?.status || 'PENDING';
    renderStepper(status);

    document.getElementById('detail-order-id').textContent = '#' + orderId;
    document.getElementById('detail-status').innerHTML =
      `<span class="order-status-badge status-${status}">${status}</span>`;

    if (snapshot?.shipping) {
      const s = snapshot.shipping;
      document.getElementById('detail-address').textContent =
        `${s.firstName} ${s.lastName}\n${s.address}\n${s.city}, ${s.province} ${s.zip}\n${s.phone}`;
    }

    const delivery = snapshot?.estimatedDelivery || (order?.createdAt ? getEstimatedDelivery(order.createdAt).toISOString() : null);
    document.getElementById('detail-delivery').textContent = delivery ? formatDisplayDate(delivery) : '—';

    const items = snapshot?.items || [];
    const itemsEl = document.getElementById('detail-items');

    if (items.length === 0) {
      itemsEl.innerHTML = '<p style="color:var(--text-muted);margin:0">Item details not available for this order.</p>';
    } else {
      itemsEl.innerHTML = items.map(item => `
        <div class="order-line-item">
          <img class="order-line-thumb" src="${memberEscHtml(item.imageUrl || '')}" alt="" />
          <div style="flex:1">
            <p style="margin:0;font-weight:700;font-size:0.85rem">${memberEscHtml(item.name)}</p>
            <p style="margin:0.2rem 0 0;font-size:0.75rem;color:var(--text-muted)">Qty: ${item.quantity}</p>
          </div>
          <p style="margin:0;color:var(--accent);font-weight:700">${formatMoney(item.price * item.quantity)}</p>
        </div>
      `).join('');
    }

    const totals = snapshot?.totals || (order ? {
      subtotal: order.subtotal,
      discountAmount: order.discountAmount,
      shippingCost: order.shippingCost,
      taxAmount: order.taxAmount,
      totalAmount: order.totalAmount
    } : {});

    const summaryEl = document.getElementById('detail-summary');
    summaryEl.innerHTML = `
      <p class="shop-summary-title">Price Breakdown</p>
      <div class="shop-summary-row"><span>Subtotal</span><span>${formatMoney(totals.subtotal || 0)}</span></div>
      <div class="shop-summary-row"><span>Shipping</span><span>${formatMoney(totals.shippingCost || 0)}</span></div>
      <div class="shop-summary-row"><span>Tax</span><span>${formatMoney(totals.taxAmount || 0)}</span></div>
      <div class="shop-summary-row shop-summary-total"><span>Total</span><span>${formatMoney(totals.totalAmount || order?.totalAmount || 0)}</span></div>
    `;

    loading.style.display = 'none';
    content.style.display = 'block';
  } catch {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load order details.';
  }
}

function renderStepper(status) {
  const steps = getOrderStep(status);
  document.getElementById('order-stepper').innerHTML = steps.map((step, i) => `
    <div class="order-step${step.done ? ' is-done' : ''}${step.active ? ' is-active' : ''}">
      <div class="order-step-dot">${step.done ? '✓' : i + 1}</div>
      <p class="order-step-label">${step.label}</p>
    </div>
  `).join('');
}
