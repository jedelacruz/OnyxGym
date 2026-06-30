// ============================================
// ONYX GYM — Checkout (Shipping + Billing + Payment)
// ============================================

let cartItems = [];
let shippingData = null;
let billingData = null;
let billingSameAsShipping = true;
let userDiscountType = 'NONE';
let appliedVoucher = null; // { code, discountAmount }

const PAY_PANELS = {
  CREDIT_CARD: 'pay-details-card',
  GCASH: 'pay-details-gcash',
  COD: 'pay-details-cod',
  BANK_TRANSFER: 'pay-details-bank'
};

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;
  if (!(await requireCompleteProfile())) return;

  const user = getUser();
  const allItems = (await getCart()).items || [];

  // Only checkout items the member selected in cart
  const selectedIds = (() => {
    try {
      const raw = sessionStorage.getItem('onyx_selected_cart_ids');
      return raw ? JSON.parse(raw) : null;
    } catch { return null; }
  })();
  cartItems = selectedIds
    ? allItems.filter(i => selectedIds.includes(i.id))
    : allItems;

  if (cartItems.length === 0) {
    window.location.href = 'member-cart.html';
    return;
  }

  try {
    const fullUser = await getUserById(user.id);
    userDiscountType = fullUser.discountType || 'NONE';
  } catch (e) {
    console.error('Failed to load user discount:', e);
  }

  renderCheckoutSummary();
  await prefillShipping(user);

  document.getElementById('shipping-form')?.addEventListener('submit', handleShipping);
  document.getElementById('billing-form')?.addEventListener('submit', handleBilling);
  document.getElementById('payment-form')?.addEventListener('submit', handlePayment);
  document.getElementById('btn-back-shipping')?.addEventListener('click', () => goStep(1));
  document.getElementById('btn-back-billing')?.addEventListener('click', () => goStep(2));
  document.getElementById('billing-same')?.addEventListener('change', toggleBillingFields);
  document.querySelectorAll('input[name="pay-method"]').forEach(radio => {
    radio.addEventListener('change', updatePaymentPanels);
  });
  document.getElementById('btn-apply-voucher')?.addEventListener('click', handleApplyVoucher);
  document.getElementById('voucher-code')?.addEventListener('keydown', e => {
    if (e.key === 'Enter') { e.preventDefault(); handleApplyVoucher(); }
  });
  // Auto-uppercase as user types
  document.getElementById('voucher-code')?.addEventListener('input', e => {
    const pos = e.target.selectionStart;
    e.target.value = e.target.value.toUpperCase();
    e.target.setSelectionRange(pos, pos);
  });

  toggleBillingFields();
  updatePaymentPanels();
});

function renderCheckoutSummary() {
  renderOrderSummaryEl(
    document.getElementById('checkout-summary'),
    {
      discountType: userDiscountType,
      voucherDiscount: appliedVoucher?.discountAmount ?? 0,
      voucherCode: appliedVoucher?.code ?? null
    },
    cartItems
  );
}

async function handleApplyVoucher() {
  const input = document.getElementById('voucher-code');
  const voucherMsg = document.getElementById('voucher-msg');
  const btn = document.getElementById('btn-apply-voucher');
  const code = input.value.trim().toUpperCase();

  // If a voucher is already applied and user clicks Apply with no new code
  // or the same code — treat as "remove"
  if (!code) {
    if (appliedVoucher) {
      appliedVoucher = null;
      voucherMsg.style.color = 'var(--text-muted)';
      voucherMsg.textContent = 'Voucher removed.';
      btn.textContent = 'Apply';
      renderCheckoutSummary();
    } else {
      voucherMsg.style.color = '#ff4444';
      voucherMsg.textContent = 'Please enter a voucher code.';
    }
    return;
  }

  const subtotal = calculateCartSubtotal(cartItems);
  btn.disabled = true;
  btn.textContent = 'Checking...';

  try {
    const result = await validateVoucher(code, subtotal);
    appliedVoucher = { code: result.code, discountAmount: result.discountAmount };
    voucherMsg.style.color = '#00ff88';
    voucherMsg.textContent = `"${result.code}" applied — you saved ${formatMoney(result.discountAmount)}.`;
    btn.textContent = 'Remove';
    input.value = result.code;
    renderCheckoutSummary();
  } catch (err) {
    appliedVoucher = null;
    voucherMsg.style.color = '#ff4444';
    voucherMsg.textContent = err.message || 'Invalid voucher code.';
    btn.textContent = 'Apply';
    renderCheckoutSummary();
  } finally {
    btn.disabled = false;
  }
}

async function prefillShipping(user) {
  try {
    const fullUser = await getUserById(user.id);
    const { firstName, lastName } = splitFullName(fullUser.fullName);
    const savedBilling = getBillingAddress(user.id);

    setAddressFields('ship', {
      firstName,
      lastName,
      email: fullUser.email || '',
      phone: fullUser.phone || '',
      address: fullUser.address || '',
      city: fullUser.city || '',
      province: fullUser.province || '',
      zip: fullUser.zipCode || ''
    });

    if (savedBilling.address) {
      document.getElementById('billing-same').checked = false;
      billingSameAsShipping = false;
      setAddressFields('bill', savedBilling);
      toggleBillingFields();
    }
  } catch (e) {
    console.error('Prefill failed:', e);
  }
}

function setAddressFields(prefix, data) {
  const map = {
    first: data.firstName,
    last: data.lastName,
    email: data.email,
    phone: data.phone,
    address: data.address,
    city: data.city,
    province: data.province,
    zip: data.zip
  };
  Object.entries(map).forEach(([key, value]) => {
    const el = document.getElementById(`${prefix}-${key}`);
    if (el && value != null) el.value = value;
  });
}

function readAddressFields(prefix) {
  return {
    firstName: document.getElementById(`${prefix}-first`).value.trim(),
    lastName: document.getElementById(`${prefix}-last`).value.trim(),
    email: document.getElementById(`${prefix}-email`)?.value.trim() || '',
    phone: document.getElementById(`${prefix}-phone`).value.trim(),
    address: document.getElementById(`${prefix}-address`).value.trim(),
    city: document.getElementById(`${prefix}-city`).value.trim(),
    province: document.getElementById(`${prefix}-province`).value.trim(),
    zip: document.getElementById(`${prefix}-zip`).value.trim()
  };
}

function isAddressComplete(address) {
  return address.firstName && address.lastName && address.phone
    && address.address && address.city && address.province && address.zip;
}

function toggleBillingFields() {
  const same = document.getElementById('billing-same')?.checked ?? true;
  billingSameAsShipping = same;
  const fields = document.getElementById('billing-fields');
  if (fields) fields.style.display = same ? 'none' : 'block';

  ['bill-first', 'bill-last', 'bill-phone', 'bill-address', 'bill-city', 'bill-province', 'bill-zip'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.required = !same;
  });
}

function updatePaymentPanels() {
  const method = document.querySelector('input[name="pay-method"]:checked')?.value || 'CREDIT_CARD';
  Object.entries(PAY_PANELS).forEach(([key, panelId]) => {
    const panel = document.getElementById(panelId);
    if (panel) panel.style.display = key === method ? 'block' : 'none';
  });
}

function goStep(step) {
  const panels = ['panel-shipping', 'panel-billing', 'panel-payment'];
  panels.forEach((id, index) => {
    document.getElementById(id)?.classList.toggle('is-active', index + 1 === step);
  });

  ['step-label-1', 'step-label-2', 'step-label-3'].forEach((id, index) => {
    const el = document.getElementById(id);
    if (!el) return;
    const stepNum = index + 1;
    el.classList.toggle('is-active', stepNum === step);
    el.classList.toggle('is-done', stepNum < step);
  });
}

function handleShipping(e) {
  e.preventDefault();
  const msg = document.getElementById('checkout-msg');
  shippingData = readAddressFields('ship');

  if (!shippingData.email) {
    showMemberMsg(msg, 'Email is required for shipping.', 'error');
    return;
  }
  if (!isAddressComplete(shippingData)) {
    showMemberMsg(msg, 'Please complete all shipping fields.', 'error');
    return;
  }

  showMemberMsg(msg, '', '');
  goStep(2);
}

function handleBilling(e) {
  e.preventDefault();
  const msg = document.getElementById('checkout-msg');
  billingSameAsShipping = document.getElementById('billing-same')?.checked ?? true;

  if (billingSameAsShipping) {
    billingData = { ...shippingData };
  } else {
    billingData = readAddressFields('bill');
    if (!isAddressComplete(billingData)) {
      showMemberMsg(msg, 'Please complete all billing fields.', 'error');
      return;
    }
  }

  saveBillingAddress(getUser().id, billingData, billingSameAsShipping);
  showMemberMsg(msg, '', '');
  goStep(3);
}

function collectPaymentPayload() {
  const method = document.querySelector('input[name="pay-method"]:checked')?.value || 'CREDIT_CARD';
  const payload = { method };

  if (method === 'CREDIT_CARD') {
    const cardNumber = document.getElementById('pay-card-number').value.replace(/\s/g, '');
    payload.cardName = document.getElementById('pay-card-name').value.trim();
    payload.cardLast4 = cardNumber.slice(-4);
    payload.cardExpiry = document.getElementById('pay-expiry').value.trim();
    return { payload, cardNumber };
  }

  if (method === 'GCASH') {
    payload.gcashName = document.getElementById('pay-gcash-name').value.trim();
    payload.gcashNumber = document.getElementById('pay-gcash-number').value.trim();
    return { payload };
  }

  if (method === 'BANK_TRANSFER') {
    payload.bankName = document.getElementById('pay-bank-name').value.trim();
    payload.accountName = document.getElementById('pay-account-name').value.trim();
    return { payload };
  }

  return { payload };
}

function validatePayment(method, cardNumber) {
  if (method === 'CREDIT_CARD') {
    const name = document.getElementById('pay-card-name').value.trim();
    const cvv = document.getElementById('pay-cvv').value.trim();
    const expiry = document.getElementById('pay-expiry').value.trim();
    if (!name || !cardNumber || cardNumber.length < 13 || !expiry || !cvv) {
      return 'Please complete all credit card fields.';
    }
  }
  if (method === 'GCASH') {
    const gcashName = document.getElementById('pay-gcash-name').value.trim();
    const gcashNumber = document.getElementById('pay-gcash-number').value.trim();
    if (!gcashName || !gcashNumber || gcashNumber.length < 10) {
      return 'Please enter a valid GCash account name and mobile number.';
    }
  }
  if (method === 'BANK_TRANSFER') {
    const bankName = document.getElementById('pay-bank-name').value.trim();
    const accountName = document.getElementById('pay-account-name').value.trim();
    if (!bankName || !accountName) {
      return 'Please enter bank name and account name.';
    }
  }
  return null;
}

async function handlePayment(e) {
  e.preventDefault();
  const msg = document.getElementById('checkout-msg');
  const submitBtn = document.getElementById('btn-place-order');
  const { payload: payment, cardNumber } = collectPaymentPayload();

  const paymentError = validatePayment(payment.method, cardNumber);
  if (paymentError) {
    showMemberMsg(msg, paymentError, 'error');
    return;
  }

  if (!shippingData) {
    showMemberMsg(msg, 'Please complete shipping information first.', 'error');
    goStep(1);
    return;
  }

  const user = getUser();
  const subtotal = calculateCartSubtotal(cartItems);
  const totals = calculateOrderTotals(subtotal, 0, userDiscountType, appliedVoucher?.discountAmount ?? 0);
  const checkoutPayload = {
    shipping: shippingData,
    billing: billingSameAsShipping ? shippingData : billingData,
    billingSameAsShipping,
    payment,
    voucherCode: appliedVoucher?.code || null
  };

  submitBtn.disabled = true;
  submitBtn.textContent = 'Processing...';

  try {
    const order = await checkout(checkoutPayload);
    const snapshotTotals = {
      subtotal: order.subtotal ?? totals.subtotal,
      discountAmount: order.discountAmount ?? totals.totalDiscount,
      discountType: userDiscountType,
      voucherCode: order.voucherCode ?? appliedVoucher?.code ?? null,
      shippingCost: order.shippingCost ?? totals.shippingCost,
      taxAmount: order.taxAmount ?? totals.taxAmount,
      totalAmount: order.totalAmount ?? totals.totalAmount
    };
    const snapshot = {
      items: cartItems.map(i => ({
        name: i.product.name,
        price: i.product.price,
        quantity: i.quantity,
        imageUrl: i.product.imageUrl || '',
        category: i.product.category || ''
      })),
      shipping: shippingData,
      billing: billingSameAsShipping ? shippingData : billingData,
      billingSameAsShipping,
      payment,
      estimatedDelivery: getEstimatedDelivery().toISOString(),
      totals: snapshotTotals
    };
    saveOrderSnapshot(order.id, snapshot);
    addLoyaltyPoints(user.id, Math.floor(snapshotTotals.totalAmount / 100));
    sessionStorage.setItem('onyx_last_order_id', String(order.id));
    window.location.href = `order-confirmed.html?id=${order.id}`;
  } catch (err) {
    showMemberMsg(msg, 'Checkout failed. ' + (err.message || 'Please try again.'), 'error');
    submitBtn.disabled = false;
    submitBtn.textContent = 'Place Order';
  }
}
