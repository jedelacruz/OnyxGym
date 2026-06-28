// ============================================
// ONYX GYM — Admin Orders (CRUD + Status)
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

function renderOrders(orders) {
  const tbody = document.getElementById('orders-tbody');

  if (orders.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="admin-empty">No orders found.</td></tr>`;
    return;
  }

  tbody.innerHTML = orders.map(o => {
    const customerName = getOrderCustomerName(o);
    const statusOptions = ORDER_STATUSES.map(s =>
      `<option value="${s}"${s === o.status ? ' selected' : ''}>${s}</option>`
    ).join('');

    return `
      <tr>
        <td><strong>#${o.id}</strong></td>
        <td>${escHtml(customerName)}</td>
        <td>${formatDate(o.createdAt).split(',')[0]}</td>
        <td>${formatMoney(o.totalAmount)}</td>
        <td><span class="order-status status-${o.status}">${o.status}</span></td>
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
    await deleteOrderSafe(orderId, order || { id: orderId });
    allOrders = allOrders.filter(o => o.id !== orderId);
    showMsg(msg, `Order #${orderId} moved to Recycle Bin and deleted.`, 'success');
    filterOrders();
  } catch (err) {
    showMsg(msg, 'Failed to delete order. ' + (err.message || ''), 'error');
  }
}
