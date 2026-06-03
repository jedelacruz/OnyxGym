// ============================================
// ONYX GYM - Member Dashboard
// ============================================



document.addEventListener('DOMContentLoaded', async () => {

  // ── Guard: must be logged in ──
  if (!isLoggedIn()) {
    window.location.href = 'login.html';
    return;
  }

  const user = getUser();

  // ── Nav ──
  document.getElementById('nav-username').textContent = user.fullName.split(' ')[0];
  document.getElementById('nav-logout').addEventListener('click', (e) => {
    e.preventDefault();
    clearSession();
    window.location.href = 'index.html';
  });
  const mobileLogout = document.getElementById('mobile-logout');
  if (mobileLogout) {
    mobileLogout.addEventListener('click', (e) => {
      e.preventDefault();
      clearSession();
      window.location.href = 'index.html';
    });
  }

  // ── Header ──
  document.getElementById('dash-name').textContent = user.fullName.toUpperCase();

  // ── Load full user from API ──
  let fullUser = null;
  try {
    const res = await fetch(`${API}/users/${user.id}`);
    fullUser = await res.json();
    document.getElementById('dash-email').textContent = fullUser.email;
  } catch (e) {
    document.getElementById('dash-email').textContent = '—';
  }

  // ── Tabs ──
  const tabs = document.querySelectorAll('.dash-tab');
  const panels = document.querySelectorAll('.dash-panel');

  tabs.forEach(tab => {
    tab.addEventListener('click', () => {
      tabs.forEach(t => t.classList.remove('is-active'));
      panels.forEach(p => p.classList.remove('is-active'));
      tab.classList.add('is-active');
      document.getElementById(`panel-${tab.dataset.tab}`).classList.add('is-active');
    });
  });

  // ── Load all data ──
  await Promise.all([
    loadCart(),
    loadOrders(),
    loadMembership(fullUser),
    loadSettings(fullUser)
  ]);

});

// ============================================
// CART
// ============================================
async function loadCart() {
  const user = getUser();
  const loadingEl = document.getElementById('cart-loading');
  const contentEl = document.getElementById('cart-content');
  const listEl = document.getElementById('cart-list');
  const totalRow = document.getElementById('cart-total-row');
  const cartActions = document.getElementById('cart-actions');
  const statCart = document.getElementById('stat-cart');

  try {
    const cart = await fetch(`${API}/cart/${user.id}`).then(r => r.json());
    const items = cart.items || [];

    loadingEl.style.display = 'none';
    contentEl.style.display = 'block';
    statCart.textContent = items.length;

    if (items.length === 0) {
      listEl.innerHTML = `
        <div class="dash-empty">
          <div class="dash-empty-icon">🛒</div>
          <p>Your cart is empty. <a href="shop.html">Browse the shop</a></p>
        </div>`;
      return;
    }

    let total = 0;
    listEl.innerHTML = items.map(item => {
      const subtotal = item.product.price * item.quantity;
      total += subtotal;
      return `
        <div class="cart-item" id="cart-item-${item.id}">
          <div style="flex:1">
            <p class="cart-item-name">${item.product.name}</p>
            <p class="cart-item-cat">${item.product.category}</p>
          </div>
          <div style="text-align:right">
            <p class="cart-item-price">₱${subtotal.toLocaleString('en-PH', {minimumFractionDigits:2})}</p>
            <p class="cart-item-qty">Qty: ${item.quantity}</p>
          </div>
          <button class="cart-item-remove" onclick="removeCartItem(${item.id})">Remove</button>
        </div>
      `;
    }).join('');

    document.getElementById('cart-total').textContent =
      '₱' + total.toLocaleString('en-PH', {minimumFractionDigits: 2});
    totalRow.style.display = 'flex';
    cartActions.style.display = 'flex';

    // Checkout button
    document.getElementById('checkout-btn').addEventListener('click', async () => {
      if (confirm('Proceed to checkout?')) {
        try {
          const order = await checkout();
          alert(`Order #${order.id} placed! Total: ₱${Number(order.totalAmount).toLocaleString('en-PH', {minimumFractionDigits:2})}`);
          window.location.reload();
        } catch (e) {
          alert('Checkout failed. Please try again.');
        }
      }
    });

  } catch (e) {
    loadingEl.textContent = 'Failed to load cart.';
    statCart.textContent = '0';
  }
}

async function removeCartItem(cartItemId) {
  try {
    await removeFromCart(cartItemId);
    const el = document.getElementById(`cart-item-${cartItemId}`);
    if (el) el.remove();
    // Reload to update total
    window.location.reload();
  } catch (e) {
    alert('Failed to remove item.');
  }
}

// ============================================
// ORDERS
// ============================================
async function loadOrders() {
  const user = getUser();
  const loadingEl = document.getElementById('orders-loading');
  const contentEl = document.getElementById('orders-content');
  const listEl = document.getElementById('order-list');
  const statOrders = document.getElementById('stat-orders');

  try {
    const orders = await fetch(`${API}/orders/user/${user.id}`).then(r => r.json());

    loadingEl.style.display = 'none';
    contentEl.style.display = 'block';
    statOrders.textContent = orders.length;

    if (orders.length === 0) {
      listEl.innerHTML = `
        <div class="dash-empty">
          <div class="dash-empty-icon">📦</div>
          <p>No orders yet. <a href="shop.html">Start shopping</a></p>
        </div>`;
      return;
    }

    listEl.innerHTML = orders.map(order => {
      const date = new Date(order.createdAt).toLocaleDateString('en-PH', {
        year: 'numeric', month: 'short', day: 'numeric'
      });
      return `
        <div class="order-item">
          <div class="order-item-header">
            <div>
              <p class="order-id">Order #${order.id}</p>
              <p class="order-date">${date}</p>
            </div>
            <span class="order-status status-${order.status}">${order.status}</span>
          </div>
          <div class="order-amounts">
            <div class="order-amount-item">Subtotal <span>₱${Number(order.subtotal).toLocaleString('en-PH',{minimumFractionDigits:2})}</span></div>
            <div class="order-amount-item">Discount <span>-₱${Number(order.discountAmount).toLocaleString('en-PH',{minimumFractionDigits:2})}</span></div>
            <div class="order-amount-item">Shipping <span>₱${Number(order.shippingCost).toLocaleString('en-PH',{minimumFractionDigits:2})}</span></div>
            <div class="order-amount-item">Tax <span>₱${Number(order.taxAmount).toLocaleString('en-PH',{minimumFractionDigits:2})}</span></div>
            <div class="order-amount-item" style="color:var(--accent)">Total <span style="color:var(--accent)">₱${Number(order.totalAmount).toLocaleString('en-PH',{minimumFractionDigits:2})}</span></div>
          </div>
        </div>
      `;
    }).join('');

  } catch (e) {
    loadingEl.textContent = 'Failed to load orders.';
    statOrders.textContent = '0';
  }
}

// ============================================
// MEMBERSHIP
// ============================================
function loadMembership(user) {
  if (!user) return;

  const plan = user.role === 'ADMIN' ? 'ADMIN' : 'STANDARD';
  document.getElementById('stat-plan').textContent = plan;
  document.getElementById('stat-plan-sub').textContent = plan === 'ADMIN' ? 'Full access' : '₱3,500/month';
  document.getElementById('mem-plan').textContent = plan;

  const since = user.createdAt
    ? new Date(user.createdAt).toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'})
    : '—';

  // Calculate next billing (30 days from join)
  let nextBilling = '—';
  if (user.createdAt) {
    const next = new Date(user.createdAt);
    next.setDate(next.getDate() + 30);
    nextBilling = next.toLocaleDateString('en-PH', {year:'numeric',month:'long',day:'numeric'});
  }

  document.getElementById('mem-since').textContent = since;
  document.getElementById('mem-next').textContent = nextBilling;
  document.getElementById('mem-role').textContent = user.role || 'CUSTOMER';

  const discount = user.discountType || 'NONE';
  document.getElementById('stat-discount').textContent = discount;
  document.getElementById('mem-discount').textContent =
    discount === 'NONE' ? 'No discount' :
    discount === 'PWD' ? 'PWD — 20% off' :
    'Senior Citizen — 20% off';
}

// ============================================
// SETTINGS
// ============================================
function loadSettings(user) {
  if (!user) return;

  document.getElementById('set-name').value = user.fullName || '';
  document.getElementById('set-email').value = user.email || '';
  document.getElementById('set-phone').value = user.phone || '';
  document.getElementById('set-discount').value = user.discountType || 'NONE';

  // Save profile
  document.getElementById('settings-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const msgEl = document.getElementById('settings-msg');
    msgEl.className = 'dash-msg';

    const updated = {
      fullName: document.getElementById('set-name').value.trim(),
      email: document.getElementById('set-email').value.trim(),
      phone: document.getElementById('set-phone').value.trim(),
      discountType: document.getElementById('set-discount').value,
      role: user.role,
      password: user.password
    };

    try {
      const res = await fetch(`${API}/users/${user.id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(updated)
      });

      if (!res.ok) throw new Error();

      // Update local storage name
      const stored = getUser();
      stored.fullName = updated.fullName;
      localStorage.setItem('user', JSON.stringify(stored));

      msgEl.className = 'dash-msg success';
      msgEl.textContent = '✓ Profile updated successfully.';
      setTimeout(() => msgEl.className = 'dash-msg', 3000);

    } catch {
      msgEl.className = 'dash-msg error';
      msgEl.textContent = '✗ Failed to update profile. Try again.';
    }
  });

  // Change password
  document.getElementById('password-form').addEventListener('submit', async (e) => {
    e.preventDefault();
    const msgEl = document.getElementById('pw-msg');
    const newPw = document.getElementById('set-pw-new').value;
    const confirmPw = document.getElementById('set-pw-confirm').value;

    if (newPw.length < 6) {
      msgEl.className = 'dash-msg error';
      msgEl.textContent = '✗ Password must be at least 6 characters.';
      return;
    }

    if (newPw !== confirmPw) {
      msgEl.className = 'dash-msg error';
      msgEl.textContent = '✗ Passwords do not match.';
      return;
    }

    try {
      const res = await fetch(`${API}/users/${user.id}`, {
        method: 'PUT',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          fullName: user.fullName,
          email: user.email,
          phone: user.phone,
          discountType: user.discountType,
          role: user.role,
          password: newPw
        })
      });

      if (!res.ok) throw new Error();

      msgEl.className = 'dash-msg success';
      msgEl.textContent = '✓ Password updated. Please log in again.';
      setTimeout(() => {
        clearSession();
        window.location.href = 'login.html';
      }, 2000);

    } catch {
      msgEl.className = 'dash-msg error';
      msgEl.textContent = '✗ Failed to update password.';
    }
  });
}
