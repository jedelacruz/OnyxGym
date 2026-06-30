// ============================================
// ONYX GYM - API Connection
// All calls to Spring Boot backend
// ============================================

const API = 'http://localhost:8080/api';
// Origin only (no /api) — used to resolve image paths the backend returns,
// e.g. "/uploads/products/xxx.png". Those paths are written by
// UploadController and only exist on the backend's own disk, so an <img>
// needs them prefixed with the backend's origin to load correctly.
const API_ORIGIN = API.replace(/\/api\/?$/, '');

// Turns a possibly-relative image path from the backend into a URL a
// browser can actually load, regardless of how *this* page was opened
// (served from a dev server, opened directly as a file://, hosted
// elsewhere, etc).
//
// Two kinds of paths show up in product.imageUrl:
//   1. "/uploads/products/xxx.png" — written by UploadController, only
//      exists on the BACKEND's disk (see app.upload-dir). These need the
//      backend origin prefixed or the browser will try (and fail) to load
//      them from wherever the current page is hosted.
//   2. "assets/images/shop/..." — relative paths into the FRONTEND's own
//      assets folder (used by seed data and anything not uploaded through
//      the admin form). These already resolve correctly relative to the
//      current page and must NOT be rewritten to the backend origin.
// Already-absolute URLs (http(s)://..., data:, blob:) are also left
// untouched — those are local product photos chosen via "or use URL" in
// the admin form.
function resolveImageUrl(url) {
  if (!url) return '';
  if (/^(https?:|data:|blob:)/i.test(url)) return url;
  if (url.startsWith('/uploads/')) return API_ORIGIN + url;
  return url;
}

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

// ── Back/forward cache (bfcache) guard ──────────────────
// Browsers can restore a page from memory on back/forward navigation
// without re-running any page scripts. If a user logs out, then hits
// "back", they'd otherwise see the old logged-in page exactly as it
// was rendered — even though localStorage is already cleared — because
// nothing re-checks the session. This forces a real reload whenever a
// page is restored from bfcache, so auth guards (requireMember /
// requireAdmin) always run fresh and immediately bounce to login.html
// if the session is gone.
window.addEventListener('pageshow', (e) => {
  if (e.persisted) {
    window.location.reload();
  }
});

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

async function register(fullName, email, password, phone, securityQuestions = {}) {
  const res = await fetch(`${API}/users/register`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      fullName,
      email,
      password,
      phone,
      role: 'CUSTOMER',
      discountType: 'NONE',
      ...securityQuestions
    })
  });
  if (!res.ok) throw new Error(await res.text());
  return res.json();
}

// ── Forgot password (3-step: get questions -> verify answers -> reset) ──

async function getSecurityQuestions(email) {
  const res = await fetch(`${API}/auth/forgot-password`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email })
  });
  if (!res.ok) throw new Error(await res.text());
  return res.json();
}

async function verifySecurityAnswers(email, answer1, answer2, answer3) {
  const res = await fetch(`${API}/auth/verify-security-answers`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ email, answer1, answer2, answer3 })
  });
  if (!res.ok) throw new Error(await res.text());
  return res.json();
}

async function resetPassword(resetToken, newPassword) {
  const res = await fetch(`${API}/auth/reset-password`, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ resetToken, newPassword })
  });
  if (!res.ok) throw new Error(await res.text());
  return true;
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

async function getProductAdmin(id) {
  return apiFetch(`/products/${id}`);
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

// Uploads an image file and returns the URL the server saved it at.
// Bypasses apiFetch because that forces Content-Type: application/json —
// multipart bodies need the browser to set their own boundary header.
// (Previously the form read the file into a base64 data: URL and sent
// that as imageUrl directly on the product JSON. That string is many KB
// to several MB long, which both overflowed products.image_url
// (VARCHAR(500)) and could exceed the server's request size limit —
// causing the "Failed to save product... 500 Internal Server Error".)
async function uploadProductImage(file) {
  const headers = {};
  const token = getToken();
  if (token) headers['Authorization'] = `Bearer ${token}`;
  const formData = new FormData();
  formData.append('file', file);
  const res = await fetch(`${API}/uploads/product-image`, {
    method: 'POST',
    headers,
    body: formData
  });
  if (!res.ok) {
    let message = res.statusText;
    try {
      const errBody = await res.json();
      message = errBody.error || message;
    } catch (_) { /* not JSON, fall back to statusText */ }
    throw new Error(message);
  }
  const { url } = await res.json();
  return url;
}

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
// VOUCHERS
// ============================================

async function getAllVouchers() {
  return apiFetch('/vouchers');
}

async function createVoucher(data) {
  return apiFetch('/vouchers', { method: 'POST', body: JSON.stringify(data) });
}

async function updateVoucher(id, data) {
  return apiFetch(`/vouchers/${id}`, { method: 'PUT', body: JSON.stringify(data) });
}

async function deleteVoucher(id) {
  return apiFetch(`/vouchers/${id}`, { method: 'DELETE' });
}

// Member-facing: preview a voucher's discount for a given subtotal before checkout
async function validateVoucher(code, subtotal) {
  return apiFetch('/vouchers/validate', {
    method: 'POST',
    body: JSON.stringify({ code, subtotal })
  });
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

// Wrapped delete functions that archive first.
// NOTE: archive happens AFTER delete succeeds — if the delete is
// rejected (e.g. a product with order history hits the FK RESTRICT),
// we don't want a "ghost" entry sitting in the Recycle Bin for
// something that was never actually deleted.
async function deleteProductSafe(id, productObj) {
  await deleteProduct(id);
  archiveToRecycleBin('product', productObj, productObj?.name);
}

async function deleteUserSafe(id, userObj) {
  await deleteUser(id);
  archiveToRecycleBin('user', userObj, userObj?.fullName);
}

async function deleteOrderSafe(id, orderObj) {
  await deleteOrder(id);
  archiveToRecycleBin('order', orderObj, `Order #${id}`);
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

function submitRefundRequest(userId, orderId, reason, orderTotal, imageDataUrl) {
  const refunds = getRefunds();
  const req = {
    id: `refund_${Date.now()}`,
    userId,
    orderId,
    reason,
    orderTotal,
    imageDataUrl: imageDataUrl || null,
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

function submitFacilityReport(userId, { category, location, description, imageDataUrl }) {
  const reports = getFacilityReports();
  const report = {
    id: `report_${Date.now()}`,
    userId,
    category,
    location,
    description,
    imageDataUrl: imageDataUrl || null,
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


// ============================================
// ADMIN — MEMBERSHIP MANAGEMENT
// Suspend / unsuspend / read membership status
// ============================================

const MEMBERSHIP_OVERRIDE_KEY = 'onyx_membership_overrides';

function getMembershipOverrides() {
  try { return JSON.parse(localStorage.getItem(MEMBERSHIP_OVERRIDE_KEY) || '{}'); } catch { return {}; }
}

function saveMembershipOverrides(data) {
  localStorage.setItem(MEMBERSHIP_OVERRIDE_KEY, JSON.stringify(data));
}

function getEffectiveMembershipStatus(userId) {
  const overrides = getMembershipOverrides();
  const override = overrides[String(userId)];
  if (override && override.status === 'SUSPENDED') return 'SUSPENDED';
  const all = (() => {
    try { return JSON.parse(localStorage.getItem('onyx_member_data') || '{}'); } catch { return {}; }
  })();
  const stored = all[String(userId)];
  if (!stored || !stored.plan) return 'INACTIVE';
  return stored.status || 'ACTIVE';
}

function suspendMembership(userId, reason) {
  const overrides = getMembershipOverrides();
  overrides[String(userId)] = { status: 'SUSPENDED', reason: reason || '', suspendedAt: new Date().toISOString() };
  saveMembershipOverrides(overrides);
}

function unsuspendMembership(userId) {
  const overrides = getMembershipOverrides();
  delete overrides[String(userId)];
  saveMembershipOverrides(overrides);
}

function getMembershipOverride(userId) {
  return getMembershipOverrides()[String(userId)] || null;
}

// ============================================
// RATINGS & REVIEWS
// Stored in localStorage as: onyx_reviews
// Each review: { id, userId, productId, orderId, rating, comment, imageDataUrl, createdAt }
// Users can only review a product once per delivered order.
// ============================================

const REVIEWS_KEY = 'onyx_reviews';

function getAllReviews() {
  try { return JSON.parse(localStorage.getItem(REVIEWS_KEY) || '[]'); } catch { return []; }
}

function saveAllReviews(reviews) {
  localStorage.setItem(REVIEWS_KEY, JSON.stringify(reviews));
}

/** Get all reviews for a specific product */
function getProductReviews(productId) {
  return getAllReviews().filter(r => String(r.productId) === String(productId));
}

/** Get average rating (1-5) for a product. Returns null if no reviews. */
function getProductAverageRating(productId) {
  const reviews = getProductReviews(productId);
  if (!reviews.length) return null;
  const sum = reviews.reduce((acc, r) => acc + (r.rating || 0), 0);
  return Math.round((sum / reviews.length) * 10) / 10;
}

/** Get rating count for a product */
function getProductRatingCount(productId) {
  return getProductReviews(productId).length;
}

/** Check if a user has already reviewed a product for a given order */
function hasUserReviewedProduct(userId, productId, orderId) {
  return getAllReviews().some(
    r => String(r.userId) === String(userId) &&
         String(r.productId) === String(productId) &&
         String(r.orderId) === String(orderId)
  );
}

/** Submit a review */
function submitProductReview(userId, productId, orderId, { rating, comment, imageDataUrl }) {
  if (hasUserReviewedProduct(userId, productId, orderId)) {
    throw new Error('You have already reviewed this product for this order.');
  }
  if (rating < 1 || rating > 5) throw new Error('Rating must be between 1 and 5.');
  const reviews = getAllReviews();
  const review = {
    id: `review_${Date.now()}_${Math.random().toString(36).slice(2)}`,
    userId: String(userId),
    productId: String(productId),
    orderId: String(orderId),
    rating: Number(rating),
    comment: (comment || '').trim(),
    imageDataUrl: imageDataUrl || null,
    createdAt: new Date().toISOString()
  };
  reviews.unshift(review);
  saveAllReviews(reviews);
  return review;
}

/** Get all reviews by a specific user */
function getUserReviews(userId) {
  return getAllReviews().filter(r => String(r.userId) === String(userId));
}

/** Helper: format a star rating as HTML stars */
function renderStars(rating, size) {
  const full = Math.floor(rating || 0);
  const half = (rating || 0) - full >= 0.5;
  const empty = 5 - full - (half ? 1 : 0);
  const sz = size || '1em';
  const star = (type) => {
    const color = type === 'empty' ? 'rgba(255,255,255,0.2)' : '#ccff00';
    const path = type === 'half'
      ? '<defs><linearGradient id="hg"><stop offset="50%" stop-color="#ccff00"/><stop offset="50%" stop-color="rgba(255,255,255,0.2)"/></linearGradient></defs><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26" fill="url(#hg)" stroke="none"/>'
      : `<polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26" fill="${color}" stroke="none"/>`;
    return `<svg width="${sz}" height="${sz}" viewBox="0 0 24 24" style="display:inline-block;vertical-align:middle">${path}</svg>`;
  };
  return Array(full).fill(star('full')).join('') +
    (half ? star('half') : '') +
    Array(empty).fill(star('empty')).join('');
}
