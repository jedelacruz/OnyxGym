// ============================================
// ONYX GYM - API Connection
// All calls to Spring Boot backend
// ============================================

const API = 'http://localhost:8080/api';

// Helper - get token from storage
function getToken() {
  return localStorage.getItem('token');
}

// Helper - get current user
function getUser() {
  const user = localStorage.getItem('user');
  return user ? JSON.parse(user) : null;
}

// Helper - save login data
function saveSession(data) {
  localStorage.setItem('token', data.token);
  localStorage.setItem('user', JSON.stringify({
    id: data.userId,
    fullName: data.fullName,
    role: data.role
  }));
}

// Helper - clear session
function clearSession() {
  localStorage.removeItem('token');
  localStorage.removeItem('user');
}

// Helper - check if logged in
function isLoggedIn() {
  return !!getToken();
}

// Helper - check if current user is admin
function isAdmin() {
  const user = getUser();
  return user && user.role === 'ADMIN';
}

// Authenticated fetch wrapper
async function apiFetch(path, options = {}) {
  const headers = { 'Content-Type': 'application/json', ...options.headers };
  const token = getToken();
  if (token) headers['Authorization'] = `Bearer ${token}`;
  const res = await fetch(`${API}${path}`, { ...options, headers });
  if (!res.ok) {
    const text = await res.text();
    throw new Error(text || res.statusText);
  }
  if (res.status === 204) return null;
  const ct = res.headers.get('content-type');
  if (ct && ct.includes('application/json')) return res.json();
  return null;
}

// ============================================
// AUTH
// ============================================

async function login(email, password) {
  const res = await fetch(`${API}/auth/login`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, password })
  });
  if (!res.ok) throw new Error(await res.text());
  const data = await res.json();
  saveSession(data);
  if (data.role === 'CUSTOMER') {
    syncCartWithBackend(data.userId).then(() => refreshNavCartCount()).catch(() => {});
  }
  return data;
}

async function register(fullName, email, password, phone) {
  const res = await fetch(`${API}/users/register`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      fullName,
      email,
      password,
      phone,
      role: 'CUSTOMER',
      discountType: 'NONE'
    })
  });
  if (!res.ok) throw new Error(await res.text());
  return res.json();
}

// ============================================
// PRODUCTS
// ============================================

async function getProducts() {
  const res = await fetch(`${API}/products`);
  return res.json();
}

async function getAllProductsAdmin() {
  return apiFetch('/products/admin/all');
}

// ============================================
// CART
// Backend GET /cart/{userId} returns items with productId/qty but no product
// details (circular JSON). We sync item rows from the API and enrich locally
// with product catalog data for display.
// ============================================

const LOCAL_CART_KEY = 'onyx_local_cart';

function getLocalCart(userId) {
  try {
    const all = JSON.parse(localStorage.getItem(LOCAL_CART_KEY) || '{}');
    return all[String(userId)] || [];
  } catch {
    return [];
  }
}

function saveLocalCart(userId, items) {
  const all = JSON.parse(localStorage.getItem(LOCAL_CART_KEY) || '{}');
  all[String(userId)] = items;
  localStorage.setItem(LOCAL_CART_KEY, JSON.stringify(all));
}

function cartAuthHeaders() {
  const headers = { 'Content-Type': 'application/json' };
  const token = getToken();
  if (token) headers['Authorization'] = `Bearer ${token}`;
  return headers;
}

function getLocalCartItemCount(userId) {
  return getLocalCart(userId).reduce((sum, item) => sum + item.quantity, 0);
}

function normalizeBackendCartItem(item) {
  const productId = item.productId ?? item.product?.id;
  if (!productId || !item.quantity) return null;
  return {
    backendItemId: item.id,
    productId: Number(productId),
    quantity: Number(item.quantity)
  };
}

async function fetchBackendCartItems(userId) {
  const res = await fetch(`${API}/cart/${userId}`, { headers: cartAuthHeaders() });
  if (!res.ok) return null;

  const text = await res.text();
  try {
    const cart = JSON.parse(text);
    const rows = (cart.items || [])
      .map(normalizeBackendCartItem)
      .filter(Boolean);
    if (rows.length > 0 || !(cart.items || []).length) return rows;
  } catch {
    /* fall through to regex extraction */
  }

  const productIds = [...text.matchAll(/"productId"\s*:\s*(\d+)/g)].map(m => Number(m[1]));
  const quantities = [...text.matchAll(/"quantity"\s*:\s*(\d+)/g)].map(m => Number(m[1]));
  if (!productIds.length) return null;

  return productIds.map((productId, index) => ({
    backendItemId: null,
    productId,
    quantity: quantities[index] ?? 1
  }));
}

async function syncCartWithBackend(userId) {
  const backendItems = await fetchBackendCartItems(userId);
  if (backendItems === null) return false;

  const local = getLocalCart(userId);
  const merged = backendItems.map(item => {
    const existing = local.find(i => i.productId === item.productId);
    return {
      localId: existing?.localId ?? item.backendItemId ?? Date.now() + item.productId,
      backendItemId: item.backendItemId ?? existing?.backendItemId ?? null,
      productId: item.productId,
      quantity: item.quantity
    };
  });

  saveLocalCart(userId, merged);
  return true;
}

async function buildCartFromLocal(userId) {
  const localItems = getLocalCart(userId);
  if (localItems.length === 0) return { items: [] };

  const products = await getProducts();
  const productMap = Object.fromEntries(products.map(p => [p.id, p]));

  return {
    items: localItems.map(item => ({
      id: item.localId,
      backendItemId: item.backendItemId,
      quantity: item.quantity,
      product: productMap[item.productId] || {
        id: item.productId,
        name: 'Product #' + item.productId,
        price: 0,
        category: '',
        stock: 0
      }
    }))
  };
}

async function getCart() {
  const user = getUser();
  if (!user) return { items: [] };

  await syncCartWithBackend(user.id);
  return buildCartFromLocal(user.id);
}

async function addToCart(productId, quantity = 1) {
  const user = getUser();
  if (!user) {
    window.location.href = 'login.html';
    throw new Error('Not logged in');
  }

  const res = await fetch(`${API}/cart/add`, {
    method: 'POST',
    headers: cartAuthHeaders(),
    body: JSON.stringify({ userId: user.id, productId, quantity })
  });

  if (!res.ok) {
    throw new Error(await res.text() || 'Failed to add to cart');
  }

  await syncCartWithBackend(user.id);
  refreshNavCartCount();
  return buildCartFromLocal(user.id);
}

async function setCartItemQuantity(cartItemId, quantity) {
  const user = getUser();
  if (!user) throw new Error('Not logged in');

  quantity = Math.floor(Number(quantity));
  if (quantity <= 0) {
    await removeFromCart(cartItemId);
    return buildCartFromLocal(user.id);
  }

  const local = getLocalCart(user.id);
  const item = local.find(i => i.localId === cartItemId);
  if (!item) throw new Error('Cart item not found');

  const products = await getProducts();
  const product = products.find(p => p.id === item.productId);
  if (product?.stock != null && quantity > product.stock) {
    throw new Error(`Only ${product.stock} available in stock`);
  }

  const delta = quantity - item.quantity;
  if (delta === 0) return buildCartFromLocal(user.id);

  if (delta > 0) {
    const res = await fetch(`${API}/cart/add`, {
      method: 'POST',
      headers: cartAuthHeaders(),
      body: JSON.stringify({ userId: user.id, productId: item.productId, quantity: delta })
    });
    if (!res.ok) throw new Error(await res.text() || 'Failed to update quantity');
  } else if (item.backendItemId) {
    const removeRes = await fetch(`${API}/cart/remove/${item.backendItemId}`, {
      method: 'DELETE',
      headers: cartAuthHeaders()
    });
    if (!removeRes.ok) throw new Error(await removeRes.text() || 'Failed to update quantity');

    const addRes = await fetch(`${API}/cart/add`, {
      method: 'POST',
      headers: cartAuthHeaders(),
      body: JSON.stringify({ userId: user.id, productId: item.productId, quantity })
    });
    if (!addRes.ok) throw new Error(await addRes.text() || 'Failed to update quantity');
  } else {
    item.quantity = quantity;
    saveLocalCart(user.id, local);
    refreshNavCartCount();
    return buildCartFromLocal(user.id);
  }

  await syncCartWithBackend(user.id);
  refreshNavCartCount();
  return buildCartFromLocal(user.id);
}

async function removeFromCart(cartItemId) {
  const user = getUser();
  if (!user) return;

  const local = getLocalCart(user.id);
  const item = local.find(i => i.localId === cartItemId);

  if (item?.backendItemId) {
    try {
      const res = await fetch(`${API}/cart/remove/${item.backendItemId}`, {
        method: 'DELETE',
        headers: cartAuthHeaders()
      });
      if (!res.ok) throw new Error(await res.text());
    } catch (err) {
      console.warn('Backend cart remove failed:', err);
    }
  }

  saveLocalCart(user.id, local.filter(i => i.localId !== cartItemId));
  refreshNavCartCount();
}

async function refreshNavCartCount() {
  if (typeof document === 'undefined') return;
  const user = getUser();
  if (!user) return;
  const count = getLocalCartItemCount(user.id);
  const el = document.getElementById('nav-cart-count');
  if (el) el.textContent = count;
}

// ============================================
// ORDERS
// ============================================

async function checkout(checkoutData) {
  const user = getUser();
  const res = await fetch(`${API}/orders/checkout/${user.id}`, {
    method: 'POST',
    headers: cartAuthHeaders(),
    body: JSON.stringify(checkoutData)
  });
  if (!res.ok) throw new Error(await res.text() || 'Checkout failed');
  saveLocalCart(user.id, []);
  refreshNavCartCount();
  return res.json();
}

async function getOrderDetails(orderId) {
  return apiFetch(`/orders/${orderId}`);
}

async function getMyOrders() {
  const user = getUser();
  return apiFetch(`/orders/user/${user.id}`);
}

// ============================================
// ADMIN — PRODUCTS
// ============================================

async function createProduct(data) {
  return apiFetch('/products', { method: 'POST', body: JSON.stringify(data) });
}

async function updateProduct(id, data) {
  return apiFetch(`/products/${id}`, { method: 'PUT', body: JSON.stringify(data) });
}

async function deleteProduct(id) {
  return apiFetch(`/products/${id}`, { method: 'DELETE' });
}

// ============================================
// ADMIN — USERS
// ============================================

async function getAllUsers() {
  return apiFetch('/users');
}

async function getCustomers() {
  return apiFetch('/users/customers');
}

async function getUserById(id) {
  return apiFetch(`/users/${id}`);
}

async function createUser(data) {
  return apiFetch('/users', { method: 'POST', body: JSON.stringify(data) });
}

async function updateUser(id, data) {
  return apiFetch(`/users/${id}`, { method: 'PUT', body: JSON.stringify(data) });
}

async function deleteUser(id) {
  return apiFetch(`/users/${id}`, { method: 'DELETE' });
}

async function createAdminAccount(data) {
  return apiFetch('/users/register', {
    method: 'POST',
    body: JSON.stringify({
      fullName: data.fullName,
      email: data.email,
      password: data.password,
      phone: data.phone || '',
      role: 'ADMIN',
      discountType: 'NONE'
    })
  });
}

// ============================================
// ADMIN — ORDERS
// ============================================

async function getAllOrders() {
  return apiFetch('/orders');
}

async function updateOrderStatus(id, status) {
  return apiFetch(`/orders/${id}/status`, {
    method: 'PUT',
    body: JSON.stringify({ status })
  });
}

async function createAdminOrder(data) {
  return apiFetch('/orders', { method: 'POST', body: JSON.stringify(data) });
}

async function deleteOrder(id) {
  return apiFetch(`/orders/${id}`, { method: 'DELETE' });
}


// ============================================
// ADMIN — AUDIT LOGS
// ============================================

async function getAuditLogs() {
  return apiFetch('/audit-logs');
}

// ============================================
// RECYCLE BIN (archive-before-delete)
// Soft-deletes are stored in localStorage until permanently purged
// ============================================

const RECYCLE_BIN_KEY = 'onyx_recycle_bin';

function getRecycleBin() {
  try { return JSON.parse(localStorage.getItem(RECYCLE_BIN_KEY) || '[]'); } catch { return []; }
}

function saveRecycleBin(items) {
  localStorage.setItem(RECYCLE_BIN_KEY, JSON.stringify(items));
}

function archiveToRecycleBin(type, item, label) {
  const bin = getRecycleBin();
  bin.unshift({
    id: `${type}_${item.id}_${Date.now()}`,
    type,
    label: label || item.name || item.fullName || `#${item.id}`,
    data: item,
    deletedAt: new Date().toISOString()
  });
  saveRecycleBin(bin);
}

function removeFromRecycleBin(binId) {
  const bin = getRecycleBin().filter(b => b.id !== binId);
  saveRecycleBin(bin);
}

// Wrapped delete functions that archive first
async function deleteProductSafe(id, productObj) {
  archiveToRecycleBin('product', productObj, productObj?.name);
  return deleteProduct(id);
}

async function deleteUserSafe(id, userObj) {
  archiveToRecycleBin('user', userObj, userObj?.fullName);
  return deleteUser(id);
}

async function deleteOrderSafe(id, orderObj) {
  archiveToRecycleBin('order', orderObj, `Order #${id}`);
  return deleteOrder(id);
}

// ============================================
// REFUNDS
// ============================================

const REFUND_KEY = 'onyx_refunds';

function getRefunds() {
  try { return JSON.parse(localStorage.getItem(REFUND_KEY) || '[]'); } catch { return []; }
}

function saveRefunds(items) {
  localStorage.setItem(REFUND_KEY, JSON.stringify(items));
}

function submitRefundRequest(userId, orderId, reason, orderTotal) {
  const refunds = getRefunds();
  const req = {
    id: `refund_${Date.now()}`,
    userId,
    orderId,
    reason,
    orderTotal,
    status: 'PENDING', // PENDING | APPROVED | REJECTED
    submittedAt: new Date().toISOString(),
    resolvedAt: null,
    adminNote: ''
  };
  refunds.unshift(req);
  saveRefunds(refunds);
  return req;
}

function updateRefundStatus(refundId, status, adminNote = '') {
  const refunds = getRefunds();
  const idx = refunds.findIndex(r => r.id === refundId);
  if (idx === -1) return null;
  refunds[idx].status = status;
  refunds[idx].adminNote = adminNote;
  refunds[idx].resolvedAt = new Date().toISOString();
  saveRefunds(refunds);
  return refunds[idx];
}

function getRefundsForUser(userId) {
  return getRefunds().filter(r => String(r.userId) === String(userId));
}

// ============================================
// FACILITY REPORTS
// Members report broken equipment, cleanliness issues, etc.
// ============================================

const FACILITY_REPORT_KEY = 'onyx_facility_reports';

const FACILITY_REPORT_CATEGORIES = [
  { value: 'EQUIPMENT', label: 'Broken / Faulty Equipment' },
  { value: 'CLEANLINESS', label: 'Cleanliness Issue' },
  { value: 'FACILITY', label: 'Facility / Maintenance Issue' },
  { value: 'SAFETY', label: 'Safety Concern' },
  { value: 'OTHER', label: 'Other' }
];

function getFacilityReports() {
  try { return JSON.parse(localStorage.getItem(FACILITY_REPORT_KEY) || '[]'); } catch { return []; }
}

function saveFacilityReports(items) {
  localStorage.setItem(FACILITY_REPORT_KEY, JSON.stringify(items));
}

function submitFacilityReport(userId, { category, location, description }) {
  const reports = getFacilityReports();
  const report = {
    id: `report_${Date.now()}`,
    userId,
    category,
    location,
    description,
    status: 'OPEN', // OPEN | IN_PROGRESS | RESOLVED
    submittedAt: new Date().toISOString(),
    resolvedAt: null,
    adminNote: ''
  };
  reports.unshift(report);
  saveFacilityReports(reports);
  return report;
}

function updateFacilityReportStatus(reportId, status, adminNote = '') {
  const reports = getFacilityReports();
  const idx = reports.findIndex(r => r.id === reportId);
  if (idx === -1) return null;
  reports[idx].status = status;
  reports[idx].adminNote = adminNote;
  reports[idx].resolvedAt = status === 'RESOLVED' ? new Date().toISOString() : reports[idx].resolvedAt;
  saveFacilityReports(reports);
  return reports[idx];
}

function getFacilityReportsForUser(userId) {
  return getFacilityReports().filter(r => String(r.userId) === String(userId));
}

