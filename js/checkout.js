// ============================================
// ONYX GYM — Checkout (Shipping + Payment)
// ============================================

let cartItems = [];
let shippingData = null;

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const user = getUser();
  cartItems = (await getCart()).items || [];

  if (cartItems.length === 0) {
    window.location.href = 'member-cart.html';
    return;
  }

  renderOrderSummaryEl(document.getElementById('checkout-summary'), {}, cartItems);
  await prefillShipping(user);

  document.getElementById('shipping-form')?.addEventListener('submit', handleShipping);
  document.getElementById('payment-form')?.addEventListener('submit', handlePayment);
  document.getElementById('btn-back-shipping')?.addEventListener('click', () => goStep(1));
});

async function prefillShipping(user) {
  try {
    const fullUser = await getUserById(user.id);
    const { firstName, lastName } = splitFullName(fullUser.fullName);
    const saved = getShippingAddress(user.id);

    document.getElementById('ship-first').value = saved.firstName || firstName;
    document.getElementById('ship-last').value = saved.lastName || lastName;
    document.getElementById('ship-email').value = saved.email || fullUser.email || '';
    document.getElementById('ship-phone').value = saved.phone || fullUser.phone || '';
    document.getElementById('ship-address').value = saved.address || '';
    document.getElementById('ship-city').value = saved.city || '';
    document.getElementById('ship-province').value = saved.province || '';
    document.getElementById('ship-zip').value = saved.zip || '';
  } catch (e) {
    console.error('Prefill failed:', e);
  }
}

function goStep(step) {
  document.querySelectorAll('.checkout-panel').forEach(p => p.classList.remove('is-active'));
  document.getElementById(step === 1 ? 'panel-shipping' : 'panel-payment')?.classList.add('is-active');

  const s1 = document.getElementById('step-label-1');
  const s2 = document.getElementById('step-label-2');
  s1.classList.toggle('is-active', step === 1);
  s1.classList.toggle('is-done', step === 2);
  s2.classList.toggle('is-active', step === 2);
}

function handleShipping(e) {
  e.preventDefault();
  shippingData = {
    firstName: document.getElementById('ship-first').value.trim(),
    lastName: document.getElementById('ship-last').value.trim(),
    email: document.getElementById('ship-email').value.trim(),
    phone: document.getElementById('ship-phone').value.trim(),
    address: document.getElementById('ship-address').value.trim(),
    city: document.getElementById('ship-city').value.trim(),
    province: document.getElementById('ship-province').value.trim(),
    zip: document.getElementById('ship-zip').value.trim()
  };
  saveShippingAddress(getUser().id, shippingData);
  goStep(2);
}

async function handlePayment(e) {
  e.preventDefault();
  const msg = document.getElementById('checkout-msg');
  const card = document.getElementById('pay-card-number').value.replace(/\s/g, '');

  if (card.length < 13) {
    showMemberMsg(msg, 'Please enter a valid card number.', 'error');
    return;
  }

  const user = getUser();
  const subtotal = calculateCartSubtotal(cartItems);
  const totals = calculateOrderTotals(subtotal);

  try {
    const order = await checkout();
    const snapshot = {
      items: cartItems.map(i => ({
        name: i.product.name,
        price: i.product.price,
        quantity: i.quantity,
        imageUrl: i.product.imageUrl || '',
        category: i.product.category || ''
      })),
      shipping: shippingData,
      estimatedDelivery: getEstimatedDelivery().toISOString(),
      totals
    };
    saveOrderSnapshot(order.id, snapshot);
    addLoyaltyPoints(user.id, Math.floor(totals.totalAmount / 100));
    sessionStorage.setItem('onyx_last_order_id', String(order.id));
    window.location.href = `order-confirmed.html?id=${order.id}`;
  } catch (err) {
    showMemberMsg(msg, 'Payment failed. ' + (err.message || 'Please try again.'), 'error');
  }
}
