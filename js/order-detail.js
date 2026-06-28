// ============================================
// ONYX GYM — Order Detail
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
    let details = null;
    try {
      details = await getOrderDetails(orderId);
    } catch {
      details = null;
    }

    const orders = await getMyOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    const snapshot = getOrderSnapshot(orderId);

    if (!order && !snapshot && !details) {
      loading.style.display = 'none';
      error.style.display = 'block';
      error.textContent = 'Order not found.';
      return;
    }

    const status = details?.status ?? order?.status ?? 'PENDING';
    renderStepper(status);

    document.getElementById('detail-order-id').textContent = '#' + orderId;
    document.getElementById('detail-status').innerHTML =
      `<span class="order-status-badge status-${status}">${status}</span>`;

    const shipping = details?.shipping ?? snapshot?.shipping;
    if (shipping) {
      document.getElementById('detail-address').textContent = formatAddressBlock(shipping);
    }

    const billing = details?.billing ?? snapshot?.billing ?? (snapshot?.billingSameAsShipping ? shipping : null);
    if (billing) {
      document.getElementById('detail-billing').textContent = formatAddressBlock(billing);
    } else if (shipping) {
      document.getElementById('detail-billing').textContent = formatAddressBlock(shipping) + '\n(Same as shipping)';
    }

    const payment = details?.payment ?? snapshot?.payment;
    if (payment) {
      const methodKey = payment.method || payment.paymentMethod;
      document.getElementById('detail-payment-method').textContent =
        PAYMENT_LABELS[methodKey] || methodKey || '—';
      document.getElementById('detail-payment-detail').textContent =
        payment.description || '—';
    }

    const delivery = snapshot?.estimatedDelivery
      || (details?.createdAt ? getEstimatedDelivery(details.createdAt).toISOString() : null)
      || (order?.createdAt ? getEstimatedDelivery(order.createdAt).toISOString() : null);
    document.getElementById('detail-delivery').textContent = delivery ? formatDisplayDate(delivery) : '—';

    // Fetch product catalog to fill in images (backend OrderItemDto uses productName, not name)
    let productCatalog = [];
    try { productCatalog = await getProducts(); } catch {}
    const productByName = {};
    const productById = {};
    productCatalog.forEach(p => {
      if (p.name) productByName[p.name.toLowerCase()] = p;
      productById[p.id] = p;
    });

    const items = details?.items?.length
      ? details.items.map(item => {
          // Backend returns productName (not name) and productId (no imageUrl)
          const name = item.name || item.productName || '';
          const catalog = productById[item.productId] || productByName[name.toLowerCase()] || null;
          return {
            name,
            price: Number(item.price),
            quantity: item.quantity,
            imageUrl: item.imageUrl || catalog?.imageUrl || '',
            category: item.category || catalog?.category || ''
          };
        })
      : (snapshot?.items || []);

    const itemsEl = document.getElementById('detail-items');
    if (items.length === 0) {
      itemsEl.innerHTML = '<p style="color:var(--text-muted);margin:0">Item details not available for this order.</p>';
    } else {
      itemsEl.innerHTML = items.map(item => `
        <div class="order-line-item">
          ${item.imageUrl
            ? `<img class="order-line-thumb" src="${memberEscHtml(item.imageUrl)}" alt="${memberEscHtml(item.name)}" onerror="this.style.display='none'" />`
            : `<div class="order-line-thumb order-line-thumb--placeholder" aria-hidden="true">📦</div>`}
          <div style="flex:1">
            <p style="margin:0;font-weight:700;font-size:0.85rem">${memberEscHtml(item.name)}</p>
            <p style="margin:0.2rem 0 0;font-size:0.75rem;color:var(--text-muted)">Qty: ${item.quantity}</p>
          </div>
          <p style="margin:0;color:var(--accent);font-weight:700">${formatMoney(item.price * item.quantity)}</p>
        </div>
      `).join('');
    }

    const totals = details ? {
      subtotal: details.subtotal,
      discountAmount: details.discountAmount,
      shippingCost: details.shippingCost,
      taxAmount: details.taxAmount,
      totalAmount: details.totalAmount
    } : (snapshot?.totals || (order ? {
      subtotal: order.subtotal,
      discountAmount: order.discountAmount,
      discountType: snapshot?.totals?.discountType || 'NONE',
      shippingCost: order.shippingCost,
      taxAmount: order.taxAmount,
      totalAmount: order.totalAmount
    } : {}));

    const summaryEl = document.getElementById('detail-summary');
    const discountLabel = getDiscountLabel(totals.discountType !== 'NONE' ? totals.discountType : null);
    const discountRow = totals.discountAmount > 0
      ? `<div class="shop-summary-row shop-summary-discount"><span>${memberEscHtml(discountLabel)}</span><span>-${formatMoney(totals.discountAmount)}</span></div>`
      : '';

    summaryEl.innerHTML = `
      <p class="shop-summary-title">Price Breakdown</p>
      <div class="shop-summary-row"><span>Subtotal</span><span>${formatMoney(totals.subtotal || 0)}</span></div>
      ${discountRow}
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

function formatAddressBlock(address) {
  const name = [address.firstName, address.lastName].filter(Boolean).join(' ')
    || address.fullName || '';
  return `${name}\n${address.address}\n${address.city}, ${address.province} ${address.zip}\n${address.phone}`;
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
