// ============================================
// ONYX GYM — Member Portal Shared Helpers
// Membership & profile data stored locally until backend supports it
// ============================================

const MEMBER_DATA_KEY = 'onyx_member_data';
const ACTIVATE_PLAN_KEY = 'onyx_activate_plan';

const MEMBERSHIP_PLANS = {
  STANDARD: {
    id: 'STANDARD',
    name: 'Standard',
    price: 3500,
    features: [
      'Full Facility Access',
      'AI Dashboard',
      'Locker Suite',
      '24/7 Protocol Access'
    ],
    access: [
      { label: 'Access Hours', value: '24/7 Protocol' },
      { label: 'Telemetric Monitoring', value: 'Standard' },
      { label: 'Recovery Access', value: 'Basic Zone' },
      { label: 'Nutrient Protocol', value: 'Pay-per-use' },
      { label: 'Private Suites', value: '—' },
      { label: 'Neural Pulse Scans', value: 'Monthly' },
      { label: 'Guest Access', value: '—' }
    ]
  },
  ELITE: {
    id: 'ELITE',
    name: 'Elite',
    price: 15000,
    features: [
      'Everything in Standard',
      'Biometric Scanning',
      'Private Suites',
      'Priority Telemetry',
      'Unlimited Cryo + IR'
    ],
    access: [
      { label: 'Access Hours', value: '24/7 Priority' },
      { label: 'Telemetric Monitoring', value: 'Live 1:1 Coaching' },
      { label: 'Recovery Access', value: 'Unlimited Cryo + IR' },
      { label: 'Nutrient Protocol', value: 'Full Inclusion' },
      { label: 'Private Suites', value: 'Included' },
      { label: 'Neural Pulse Scans', value: 'Weekly Precision' },
      { label: 'Guest Access', value: '2 Passes / Month' }
    ]
  }
};

function getOtherPlanId(planId) {
  return planId === 'ELITE' ? 'STANDARD' : 'ELITE';
}

function upgradeMembership(userId, newPlanId) {
  const current = getMemberData(userId);
  if (!current?.plan || current.plan === newPlanId) return null;
  saveMemberData(userId, { plan: newPlanId, status: 'ACTIVE' });
  return getMemberData(userId);
}

function requireMember() {
  if (!isLoggedIn()) {
    window.location.href = 'login.html';
    return false;
  }
  if (isAdmin()) {
    window.location.href = 'admin.html';
    return false;
  }
  return true;
}

// Gate pages that need a saved address/contact on file (checkout, membership
// activation) so members fill it in once via complete-profile.html instead
// of re-typing it every time. Returns true if profile is complete and the
// caller should proceed; otherwise redirects and returns false.
async function requireCompleteProfile() {
  const user = getUser();
  try {
    const fullUser = await getUserById(user.id);
    if (!fullUser.profileCompleted) {
      const next = encodeURIComponent(window.location.pathname.split('/').pop() + window.location.search);
      window.location.href = `complete-profile.html?next=${next}`;
      return false;
    }
    return true;
  } catch (e) {
    console.error('Failed to verify profile status:', e);
    return true; // don't block the user if the check itself fails
  }
}

function getAllMemberData() {
  try {
    return JSON.parse(localStorage.getItem(MEMBER_DATA_KEY) || '{}');
  } catch {
    return {};
  }
}

function getMemberData(userId) {
  const stored = getAllMemberData()[String(userId)];
  if (!stored) return null;
  return {
    plan: stored.plan || null,
    status: stored.status || 'INACTIVE',
    joinedDate: stored.joinedDate || null,
    expiryDate: stored.expiryDate || null,
    visits: stored.visits ?? 0,
    emailNotifications: stored.emailNotifications !== false,
    loyaltyPoints: stored.loyaltyPoints ?? 0,
    billingAddress: stored.billingAddress || null,
    billingSameAsShipping: stored.billingSameAsShipping ?? false
  };
}

function saveMemberData(userId, data) {
  const all = getAllMemberData();
  // Merge against the RAW stored record, not the normalized getMemberData()
  // whitelist — otherwise fields it doesn't surface (loyaltyPoints,
  // billingAddress, billingSameAsShipping, etc.) get silently dropped
  // every time any membership field is saved.
  const existing = all[String(userId)] || {};
  all[String(userId)] = { ...existing, ...data };
  localStorage.setItem(MEMBER_DATA_KEY, JSON.stringify(all));
}

function activateMembership(userId, planId) {
  const plan = MEMBERSHIP_PLANS[planId];
  if (!plan) return null;

  const now = new Date();
  const expiry = new Date(now);
  expiry.setDate(expiry.getDate() + 30);

  const data = {
    plan: planId,
    status: 'ACTIVE',
    joinedDate: now.toISOString(),
    expiryDate: expiry.toISOString(),
    visits: 0,
    emailNotifications: true
  };

  saveMemberData(userId, data);
  return data;
}

function renewMembership(userId) {
  const current = getMemberData(userId);
  if (!current?.plan) return null;

  const base = current.expiryDate ? new Date(current.expiryDate) : new Date();
  const start = base > new Date() ? base : new Date();
  const expiry = new Date(start);
  expiry.setDate(expiry.getDate() + 30);

  saveMemberData(userId, {
    status: 'ACTIVE',
    expiryDate: expiry.toISOString()
  });
  return getMemberData(userId);
}

function getDaysLeft(expiryDate) {
  if (!expiryDate) return 0;
  const diff = new Date(expiryDate) - new Date();
  return Math.max(0, Math.ceil(diff / (1000 * 60 * 60 * 24)));
}

function formatMemberId(userId) {
  return `ONYX-${String(userId).padStart(5, '0')}`;
}

function formatPlanPrice(planId) {
  const plan = MEMBERSHIP_PLANS[planId];
  if (!plan) return '—';
  return '₱' + plan.price.toLocaleString('en-PH') + '/mo';
}

function formatDisplayDate(dateStr) {
  if (!dateStr) return '—';
  return new Date(dateStr).toLocaleDateString('en-PH', {
    year: 'numeric', month: 'long', day: 'numeric'
  });
}

function memberEscHtml(str) {
  const div = document.createElement('div');
  div.textContent = str ?? '';
  return div.innerHTML;
}

function setActivatePlan(planId) {
  sessionStorage.setItem(ACTIVATE_PLAN_KEY, planId);
}

function getActivatePlan() {
  return sessionStorage.getItem(ACTIVATE_PLAN_KEY) || 'STANDARD';
}

function clearActivatePlan() {
  sessionStorage.removeItem(ACTIVATE_PLAN_KEY);
}

function initMemberPasswordToggles(root = document) {
  root.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      input.type = input.type === 'password' ? 'text' : 'password';
    });
  });
}

function showMemberMsg(el, text, type) {
  if (!el) return;
  el.textContent = text;
  el.className = `member-msg ${type}`;
  if (type === 'success') {
    setTimeout(() => { el.className = 'member-msg'; }, 4000);
  }
}

function splitFullName(fullName) {
  const parts = (fullName || '').trim().split(/\s+/);
  if (parts.length <= 1) return { firstName: parts[0] || '', lastName: '' };
  return { firstName: parts[0], lastName: parts.slice(1).join(' ') };
}

function joinFullName(firstName, lastName) {
  return [firstName, lastName].map(s => s.trim()).filter(Boolean).join(' ');
}

// ── Shop / checkout helpers ──
const ORDER_SNAPSHOT_KEY = 'onyx_order_snapshots';
const SHIPPING_COST = 150;
const TAX_RATE = 0.12;
const DISCOUNT_RATES = { PWD: 0.20, SENIOR: 0.20 };

function formatMoney(amount) {
  return '₱' + Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 2 });
}

function getDiscountRate(discountType) {
  return DISCOUNT_RATES[discountType] || 0;
}

function getDiscountLabel(discountType) {
  if (discountType === 'PWD') return 'PWD Discount (20%)';
  if (discountType === 'SENIOR') return 'Senior Discount (20%)';
  return 'Discount';
}

function calculateDiscountAmount(subtotal, discountType) {
  const rate = getDiscountRate(discountType);
  return rate > 0 ? subtotal * rate : 0;
}

function calculateOrderTotals(subtotal, discountAmount = 0, discountType = null, voucherDiscount = 0) {
  let personalAmount = Number(discountAmount) || 0;
  if (!personalAmount && discountType) {
    personalAmount = calculateDiscountAmount(subtotal, discountType);
  }
  const voucherAmount = Math.min(Number(voucherDiscount) || 0, subtotal - personalAmount > 0 ? subtotal - personalAmount : 0);
  const totalDiscount = Math.min(personalAmount + voucherAmount, subtotal);
  const afterDiscount = Math.max(0, subtotal - totalDiscount);
  const taxAmount = afterDiscount * TAX_RATE;
  const totalAmount = afterDiscount + SHIPPING_COST + taxAmount;
  return {
    subtotal,
    discountAmount: personalAmount,
    discountType: discountType || 'NONE',
    voucherDiscount: voucherAmount,
    totalDiscount,
    shippingCost: SHIPPING_COST,
    taxAmount,
    totalAmount
  };
}

function calculateCartSubtotal(items) {
  return items.reduce((sum, item) => sum + (item.product.price * item.quantity), 0);
}

function getBillingAddress(userId) {
  const meta = getMemberData(userId) || {};
  return meta.billingAddress || {
    firstName: '',
    lastName: '',
    email: '',
    phone: '',
    address: '',
    city: '',
    province: '',
    zip: ''
  };
}

function saveBillingAddress(userId, address, sameAsShipping = false) {
  saveMemberData(userId, {
    billingAddress: address,
    billingSameAsShipping: sameAsShipping
  });
}

function saveOrderSnapshot(orderId, snapshot) {
  const all = JSON.parse(localStorage.getItem(ORDER_SNAPSHOT_KEY) || '{}');
  all[String(orderId)] = snapshot;
  localStorage.setItem(ORDER_SNAPSHOT_KEY, JSON.stringify(all));
}

function getOrderSnapshot(orderId) {
  const all = JSON.parse(localStorage.getItem(ORDER_SNAPSHOT_KEY) || '{}');
  return all[String(orderId)] || null;
}

function getEstimatedDelivery(fromDate = new Date()) {
  const d = new Date(fromDate);
  d.setDate(d.getDate() + 7);
  return d;
}

function formatShortDate(date) {
  return new Date(date).toLocaleDateString('en-PH', {
    year: 'numeric', month: '2-digit', day: '2-digit'
  });
}

function getLoyaltyPoints(userId) {
  const meta = getMemberData(userId) || {};
  return meta.loyaltyPoints ?? 0;
}

function addLoyaltyPoints(userId, points) {
  const current = getLoyaltyPoints(userId);
  saveMemberData(userId, { loyaltyPoints: current + points });
}

function getOrderStep(status) {
  const labels = ['Order Placed', 'Order Paid', 'Out for Delivery', 'Order Delivered'];
  const idxMap = { PENDING: 0, PROCESSING: 1, SHIPPED: 2, DELIVERED: 3 };
  const current = idxMap[status] ?? 0;
  return labels.map((label, i) => ({
    label,
    done: status !== 'CANCELLED' && i < current,
    active: status !== 'CANCELLED' && i === current,
    cancelled: status === 'CANCELLED'
  }));
}

function renderOrderSummaryEl(container, totals, items) {
  if (!container) return;
  const subtotal = totals.subtotal ?? calculateCartSubtotal(items);
  const calc = calculateOrderTotals(subtotal, totals.discountAmount ?? 0, totals.discountType || null, totals.voucherDiscount ?? 0);
  const discountLabel = getDiscountLabel(calc.discountType !== 'NONE' ? calc.discountType : null);
  const discountRow = calc.discountAmount > 0
    ? `<div class="shop-summary-row shop-summary-discount"><span>${memberEscHtml(discountLabel)}</span><span>-${formatMoney(calc.discountAmount)}</span></div>`
    : '';
  const voucherRow = calc.voucherDiscount > 0
    ? `<div class="shop-summary-row shop-summary-discount"><span>Voucher${totals.voucherCode ? ' (' + memberEscHtml(totals.voucherCode) + ')' : ''}</span><span>-${formatMoney(calc.voucherDiscount)}</span></div>`
    : '';
  container.innerHTML = `
    <p class="shop-summary-title">Order Summary</p>
    <div class="shop-summary-lines">
      ${items.map(item => `
        <div class="shop-summary-item">
          <span>${memberEscHtml(item.product.name)} × ${item.quantity}</span>
          <span>${formatMoney(item.product.price * item.quantity)}</span>
        </div>
      `).join('')}
    </div>
    <div class="shop-summary-divider"></div>
    <div class="shop-summary-row"><span>Subtotal</span><span>${formatMoney(calc.subtotal)}</span></div>
    ${discountRow}
    ${voucherRow}
    <div class="shop-summary-row"><span>Shipping</span><span>${formatMoney(calc.shippingCost)}</span></div>
    <div class="shop-summary-row"><span>Tax (12%)</span><span>${formatMoney(calc.taxAmount)}</span></div>
    <div class="shop-summary-row shop-summary-total"><span>Total</span><span>${formatMoney(calc.totalAmount)}</span></div>
  `;
  return calc;
}
