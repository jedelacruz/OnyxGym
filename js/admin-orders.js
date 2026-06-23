// ============================================
// ONYX GYM — Admin Orders (Update Status)
// ============================================

const ORDER_STATUSES = ['PENDING', 'PROCESSING', 'SHIPPED', 'DELIVERED', 'CANCELLED'];
let allOrders = [];
let userMap = {};

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadOrders();
  document.getElementById('orders-search')?.addEventListener('input', filterOrders);
  document.getElementById('orders-filter')?.addEventListener('change', filterOrders);
});

async function loadOrders() {
  const loading = document.getElementById('orders-loading');
  const error = document.getElementById('orders-error');
  const wrap = document.getElementById('orders-table-wrap');

  try {
    const [orders, users] = await Promise.all([
      getAllOrders(),
      getAllUsers().catch(() => [])
    ]);
    allOrders = orders;
    userMap = Object.fromEntries(users.map(u => [u.id, u]));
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
      (userMap[o.userId]?.fullName || '').toLowerCase().includes(query));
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
    const customer = userMap[o.userId];
    const customerName = customer ? customer.fullName : `User #${o.userId}`;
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
          </div>
        </td>
      </tr>
    `;
  }).join('');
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
