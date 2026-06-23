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

// ============================================
// CART
// Backend cart GET returns circular JSON (no product data).
// We mirror cart items in localStorage for reliable shop UI.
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

async function getCart() {
  const user = getUser();
  if (!user) return { items: [] };

  const localItems = getLocalCart(user.id);
  if (localItems.length === 0) return { items: [] };

  const products = await getProducts();
  const productMap = Object.fromEntries(products.map(p => [p.id, p]));

  return {
    items: localItems.map(item => ({
      id: item.localId,
      quantity: item.quantity,
      product: productMap[item.productId] || {
        id: item.productId,
        name: 'Product #' + item.productId,
        price: 0,
        category: ''
      }
    }))
  };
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

  // Don't parse response — backend returns circular JSON
  const local = getLocalCart(user.id);
  const existing = local.find(i => i.productId === productId);
  if (existing) {
    existing.quantity += quantity;
  } else {
    local.push({ localId: Date.now(), productId, quantity });
  }
  saveLocalCart(user.id, local);
  refreshNavCartCount();
  return getCart();
}

async function removeFromCart(cartItemId) {
  const user = getUser();
  if (!user) return;
  const local = getLocalCart(user.id);
  saveLocalCart(user.id, local.filter(i => i.localId !== cartItemId));
  refreshNavCartCount();
}

async function refreshNavCartCount() {
  if (typeof document === 'undefined') return;
  const user = getUser();
  if (!user) return;
  const count = getLocalCart(user.id).length;
  const el = document.getElementById('nav-cart-count');
  if (el) el.textContent = count;
}

// ============================================
// ORDERS
// ============================================

async function checkout() {
  const user = getUser();
  const res = await fetch(`${API}/orders/checkout/${user.id}`, {
    method: 'POST',
    headers: cartAuthHeaders()
  });
  if (!res.ok) throw new Error(await res.text() || 'Checkout failed');
  saveLocalCart(user.id, []);
  refreshNavCartCount();
  return res.json();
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
  const res = await fetch(`${API}/users/register`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      fullName: data.fullName,
      email: data.email,
      password: data.password,
      phone: data.phone || '',
      role: 'ADMIN',
      discountType: 'NONE'
    })
  });
  if (!res.ok) throw new Error(await res.text());
  return res.json();
}

// ============================================
// ADMIN — ORDERS
// ============================================

async function getAllOrders() {
  return apiFetch('/orders');
}

async function updateOrderStatus(id, status) {
  return apiFetch(`/orders/${id}/status`, {
    method: 'PATCH',
    body: JSON.stringify({ status })
  });
}

// ============================================
// ADMIN — AUDIT LOGS
// ============================================

async function getAuditLogs() {
  return apiFetch('/audit-logs');
}
