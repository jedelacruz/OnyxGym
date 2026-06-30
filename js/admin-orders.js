// ============================================
// ONYX GYM — Admin Orders (CRUD + Status + Item View)
// ============================================

const ORDER_STATUSES = ['PENDING', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'];
let allOrders = [];
let allCustomers = [];
let allProducts = [];
let userMap = {};

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadOrders();
  document.getElementById('btn-add-order')?.addEventListener('click', openOrderModal);
  document.getElementById('order-form')?.addEventListener('submit', handleOrderSubmit);
  document.getElementById('orders-search')?.addEventListener('input', filterOrders);
  document.getElementById('orders-filter')?.addEventListener('change', filterOrders);
  initModalClose();
});

function getOrderUserId(order) {
  return order.userId ?? order.user?.id ?? null;
}

function getOrderCustomerName(order) {
  if (order.user?.fullName) return order.user.fullName;
  const userId = getOrderUserId(order);
  if (userId && userMap[userId]?.fullName) return userMap[userId].fullName;
  if (userId) return `User #${userId}`;
  return 'Unknown';
}

async function loadOrders() {
  const loading = document.getElementById('orders-loading');
  const error = document.getElementById('orders-error');
  const wrap = document.getElementById('orders-table-wrap');

  try {
    const [orders, customers] = await Promise.all([
      getAllOrders(),
      getCustomers().catch(() => [])
    ]);
    allOrders = orders;
    allCustomers = customers;
    userMap = Object.fromEntries(customers.map(u => [u.id, u]));
    orders.forEach(order => {
      const userId = getOrderUserId(order);
      if (userId && order.user?.fullName && !userMap[userId]) {
        userMap[userId] = order.user;
      }
    });
    loading.style.display = 'none';
    wrap.style.display = 'block';
    filterOrders();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load orders. Is the backend running?';
  }
}

function filterOrders() {
  const query = (document.getElementById('orders-search')?.value || '').toLowerCase().trim();
  const statusFilter = document.getElementById('orders-filter')?.value || '';

  let filtered = allOrders;
  if (statusFilter) filtered = filtered.filter(o => o.status === statusFilter);
  if (query) {
    filtered = filtered.filter(o =>
      String(o.id).includes(query) ||
      o.status.toLowerCase().includes(query) ||
      getOrderCustomerName(o).toLowerCase().includes(query));
  }
  renderOrders(filtered);
}

function getOrderItemsSummary(order) {
  const items = order.items || order.orderItems || [];
  if (!items.length) return '—';
  return items.map(item => {
    const name = item.productName || item.product?.name || `Product #${item.productId || item.product?.id || '?'}`;
    return `${escHtml(name)} ×${item.quantity}`;
  }).join(', ');
}

function renderOrders(orders) {
  const tbody = document.getElementById('orders-tbody');

  if (orders.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="admin-empty">No orders found.</td></tr>`;
    return;
  }

  tbody.innerHTML = orders.map(o => {
    const customerName = getOrderCustomerName(o);
    const statusOptions = ORDER_STATUSES.map(s =>
      `<option value="${s}"${s === o.status ? ' selected' : ''}>${s}</option>`
    ).join('');
    const items = o.items || o.orderItems || [];
    const itemCount = items.length;
    const itemBadge = itemCount > 0
      ? `<button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="viewOrderItems(${o.id})" title="View ${itemCount} item(s)">📦 ${itemCount} item${itemCount !== 1 ? 's' : ''}</button>`
      : `<span style="font-size:0.75rem;color:var(--text-muted)">No items</span>`;

    return `
      <tr>
        <td><strong>#${o.id}</strong></td>
        <td>${escHtml(customerName)}</td>
        <td>${formatDate(o.createdAt).split(',')[0]}</td>
        <td>${formatMoney(o.totalAmount)}</td>
        <td><span class="order-status status-${o.status}">${o.status}</span></td>
        <td>${itemBadge}</td>
        <td>
          <div class="admin-table-actions">
            <select class="admin-status-select" id="status-${o.id}" aria-label="Status for order ${o.id}">
              ${statusOptions}
            </select>
            <button class="admin-btn admin-btn--sm" onclick="saveOrderStatus(${o.id})">Update</button>
            <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeOrder(${o.id})">Delete</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function viewOrderItems(orderId) {
  const order = allOrders.find(o => o.id === orderId);
  if (!order) return;
  const items = order.items || order.orderItems || [];
  const customerName = getOrderCustomerName(order);

  // Populate the order items modal
  document.getElementById('order-items-title').textContent = `Order #${orderId} — Items`;
  document.getElementById('order-items-customer').textContent = customerName;
  document.getElementById('order-items-date').textContent = formatDate(order.createdAt);
  document.getElementById('order-items-total').textContent = formatMoney(order.totalAmount);
  document.getElementById('order-items-status').textContent = order.status;

  const tbody = document.getElementById('order-items-tbody');
  if (!items.length) {
    tbody.innerHTML = `<tr><td colspan="4" class="admin-empty" style="padding:1.5rem;text-align:center;color:var(--text-muted)">No items found for this order.</td></tr>`;
  } else {
    tbody.innerHTML = items.map(item => {
      const name = item.productName || item.product?.name || `Product #${item.productId || item.product?.id || '?'}`;
      const price = item.unitPrice ?? item.price ?? item.product?.price ?? 0;
      const qty = item.quantity ?? 1;
      const subtotal = price * qty;
      const category = item.product?.category || item.category || '—';
      return `
        <tr>
          <td>
            ${item.product?.imageUrl ? `<img src="${escHtml(resolveImageUrl(item.product.imageUrl))}" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:4px;margin-right:0.5rem;vertical-align:middle">` : ''}
            <strong>${escHtml(name)}</strong>
          </td>
          <td style="color:var(--text-muted);font-size:0.8rem">${escHtml(category)}</td>
          <td style="text-align:center">${qty}</td>
          <td style="text-align:right">${formatMoney(price)} <span style="color:var(--text-muted);font-size:0.75rem">× ${qty} = ${formatMoney(subtotal)}</span></td>
        </tr>
      `;
    }).join('');
  }

  openModal('order-items-modal');
}

async function openOrderModal() {
  const customerSelect = document.getElementById('order-customer');
  const productSelect = document.getElementById('order-product');

  try {
    if (allCustomers.length === 0) {
      allCustomers = await getCustomers();
    }
    if (allProducts.length === 0) {
      allProducts = await getAllProductsAdmin();
    }
  } catch {
    showMsg(document.getElementById('orders-msg'), 'Failed to load customers or products.', 'error');
    return;
  }

  if (allCustomers.length === 0) {
    showMsg(document.getElementById('orders-msg'), 'Add a customer before creating an order.', 'error');
    return;
  }
  if (allProducts.length === 0) {
    showMsg(document.getElementById('orders-msg'), 'Add a product before creating an order.', 'error');
    return;
  }

  customerSelect.innerHTML = allCustomers.map(c =>
    `<option value="${c.id}">${escHtml(c.fullName)} (${escHtml(c.email)})</option>`
  ).join('');

  productSelect.innerHTML = allProducts
    .filter(p => p.isActive !== false)
    .map(p =>
      `<option value="${p.id}">${escHtml(p.name)} — ${formatMoney(p.price)} (stock: ${p.stock})</option>`
    ).join('');

  if (!productSelect.options.length) {
    showMsg(document.getElementById('orders-msg'), 'No active products available.', 'error');
    return;
  }

  document.getElementById('order-quantity').value = '1';
  document.getElementById('order-status').value = 'PENDING';
  openModal('order-modal');
}

async function handleOrderSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('orders-msg');
  const productId = Number(document.getElementById('order-product').value);
  const quantity = Number(document.getElementById('order-quantity').value);

  if (quantity < 1) {
    showMsg(msg, 'Quantity must be at least 1.', 'error');
    return;
  }

  const payload = {
    userId: Number(document.getElementById('order-customer').value),
    status: document.getElementById('order-status').value,
    items: [{ productId, quantity }]
  };

  try {
    await createAdminOrder(payload);
    closeModal('order-modal');
    showMsg(msg, 'Order created successfully.', 'success');
    await loadOrders();
  } catch (err) {
    showMsg(msg, 'Failed to create order. ' + (err.message || ''), 'error');
  }
}

async function saveOrderStatus(orderId) {
  const msg = document.getElementById('orders-msg');
  const select = document.getElementById(`status-${orderId}`);
  const status = select.value;

  try {
    await updateOrderStatus(orderId, status);
    const order = allOrders.find(o => o.id === orderId);
    if (order) order.status = status;
    showMsg(msg, `Order #${orderId} updated to ${status}.`, 'success');

    // ── Push notification to the customer ──
    const orderUserId = order ? (order.userId ?? order.user?.id) : null;
    if (orderUserId && typeof notifyOrderStatus === 'function') {
      const adminUser = getUser();
      const adminName = adminUser ? adminUser.fullName : 'Admin';
      await notifyOrderStatus(orderUserId, orderId, status, adminName);
    }

    filterOrders();
  } catch (err) {
    showMsg(msg, 'Failed to update order. ' + (err.message || ''), 'error');
  }
}

async function removeOrder(orderId) {
  if (!confirm(`Archive and delete order #${orderId}? It will be moved to the Recycle Bin first.`)) return;
  const msg = document.getElementById('orders-msg');

  try {
    const order = allOrders.find(o => o.id === orderId);
    // Delete from backend first, then archive to recycle bin — if the
    // delete is rejected, we don't want a ghost entry for an order that
    // was never actually removed.
    await deleteOrder(orderId);
    archiveToRecycleBin('order', order || { id: orderId }, `Order #${orderId}`);
    allOrders = allOrders.filter(o => o.id !== orderId);
    showMsg(msg, `Order #${orderId} moved to Recycle Bin and deleted.`, 'success');
    filterOrders();
  } catch (err) {
    showMsg(msg, 'Failed to delete order. ' + (err.message || ''), 'error');
  }
}
