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
// ============================================

async function getCart() {
  const user = getUser();
  if (!user) return null;
  const res = await fetch(`${API}/cart/${user.id}`);
  return res.json();
}

async function addToCart(productId, quantity = 1) {
  const user = getUser();
  if (!user) { window.location.href = 'login.html'; return; }
  const res = await fetch(`${API}/cart/add`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ userId: user.id, productId, quantity })
  });
  return res.json();
}

async function removeFromCart(cartItemId) {
  await fetch(`${API}/cart/remove/${cartItemId}`, { method: 'DELETE' });
}

// ============================================
// ORDERS
// ============================================

async function checkout() {
  const user = getUser();
  const res = await fetch(`${API}/orders/checkout/${user.id}`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' }
  });
  return res.json();
}

async function getMyOrders() {
  const user = getUser();
  const res = await fetch(`${API}/orders/user/${user.id}`);
  return res.json();
}
