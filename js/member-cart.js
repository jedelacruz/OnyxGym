// ============================================
// ONYX GYM — Member Cart
// ============================================

let pendingRemoveId = null;
let cartItems = [];
let selectedItemIds = new Set();

document.addEventListener('DOMContentLoaded', () => {
  if (!requireMember()) return;
  loadCart();

  document.getElementById('remove-cancel')?.addEventListener('click', closeRemoveModal);
  document.getElementById('remove-confirm')?.addEventListener('click', confirmRemove);
  document.getElementById('remove-modal')?.addEventListener('click', e => {
    if (e.target.id === 'remove-modal') closeRemoveModal();
  });
});

async function loadCart() {
  const loading = document.getElementById('cart-loading');
  const empty = document.getElementById('cart-empty');
  const layout = document.getElementById('cart-layout');
  const list = document.getElementById('cart-list');

  try {
    const cart = await getCart();
    cartItems = cart?.items || [];
    loading.style.display = 'none';

    if (cartItems.length === 0) {
      empty.style.display = 'block';
      layout.style.display = 'none';
      return;
    }

    // Keep existing selections, default-select all new items
    const prevSelected = new Set(selectedItemIds);
    selectedItemIds = new Set(
      cartItems.map(i => i.id).filter(id => prevSelected.size === 0 || prevSelected.has(id))
    );
    // If no previous selection stored, select all
    if (prevSelected.size === 0) {
      cartItems.forEach(i => selectedItemIds.add(i.id));
    }

    empty.style.display = 'none';
    layout.style.display = 'grid';
    renderCartList(cartItems);

    let discountType = 'NONE';
    try {
      const fullUser = await getUserById(getUser().id);
      discountType = fullUser.discountType || 'NONE';
    } catch {
      /* summary still works without discount */
    }
    updateSummaryAndCheckout(discountType);
  } catch {
    loading.textContent = 'Failed to load cart.';
  }
}

function updateSummaryAndCheckout(discountType) {
  const selectedItems = cartItems.filter(i => selectedItemIds.has(i.id));
  renderOrderSummaryEl(document.getElementById('cart-summary'), { discountType }, selectedItems);

  const checkoutLink = document.getElementById('checkout-link');
  const selectAllWrap = document.getElementById('select-all-wrap');

  if (checkoutLink) {
    if (selectedItems.length === 0) {
      checkoutLink.style.opacity = '0.4';
      checkoutLink.style.pointerEvents = 'none';
      checkoutLink.title = 'Select at least one item to checkout';
    } else {
      checkoutLink.style.opacity = '';
      checkoutLink.style.pointerEvents = '';
      checkoutLink.title = '';
    }
  }

  // Update select-all checkbox state
  const selectAllCb = document.getElementById('cart-select-all');
  if (selectAllCb) {
    selectAllCb.checked = selectedItems.length === cartItems.length;
    selectAllCb.indeterminate = selectedItems.length > 0 && selectedItems.length < cartItems.length;
  }
}

function renderCartList(items) {
  const list = document.getElementById('cart-list');

  // Select-all header
  const selectAllHtml = `
    <div class="cart-select-all-row" id="select-all-wrap">
      <label class="cart-checkbox-label">
        <input type="checkbox" id="cart-select-all" class="cart-checkbox" />
        <span>Select All (${items.length} items)</span>
      </label>
    </div>`;

  list.innerHTML = selectAllHtml + items.map(item => {
    const img = resolveImageUrl(item.product.imageUrl || '');
    const subtotal = item.product.price * item.quantity;
    const maxQty = item.product.stock > 0 ? item.product.stock : 99;
    const atMax = item.quantity >= maxQty;
    const isChecked = selectedItemIds.has(item.id);
    return `
      <div class="shop-cart-item${isChecked ? '' : ' cart-item--deselected'}" data-cart-item-id="${item.id}">
        <label class="cart-item-checkbox-wrap" aria-label="Select ${memberEscHtml(item.product.name)}">
          <input type="checkbox" class="cart-checkbox cart-item-checkbox" data-item-id="${item.id}" ${isChecked ? 'checked' : ''} />
        </label>
        <img class="shop-cart-thumb" src="${memberEscHtml(img)}" alt="${memberEscHtml(item.product.name)}" />
        <div>
          <p class="shop-cart-name">${memberEscHtml(item.product.name)}</p>
          <p class="shop-cart-meta">${memberEscHtml(item.product.category || '')}</p>
          <div class="shop-qty-control" aria-label="Quantity for ${memberEscHtml(item.product.name)}">
            <button type="button" class="shop-qty-btn" data-qty-action="decrease" data-item-id="${item.id}" aria-label="Decrease quantity">−</button>
            <input type="number" class="shop-qty-input" value="${item.quantity}" min="1" max="${maxQty}"
              data-item-id="${item.id}" aria-label="Quantity" />
            <button type="button" class="shop-qty-btn" data-qty-action="increase" data-item-id="${item.id}"
              ${atMax ? 'disabled' : ''} aria-label="Increase quantity">+</button>
          </div>
          ${item.product.stock > 0 ? `<p class="shop-cart-stock">${item.product.stock} in stock</p>` : ''}
          <p class="shop-cart-price">${formatMoney(subtotal)}</p>
        </div>
        <div class="shop-cart-actions">
          <button type="button" class="shop-remove-btn" data-remove-id="${item.id}" data-remove-name="${memberEscHtml(item.product.name)}">Remove</button>
        </div>
      </div>`;
  }).join('');

  // Select-all toggle
  const selectAllCb = document.getElementById('cart-select-all');
  if (selectAllCb) {
    selectAllCb.checked = selectedItemIds.size === items.length;
    selectAllCb.indeterminate = selectedItemIds.size > 0 && selectedItemIds.size < items.length;
    selectAllCb.addEventListener('change', async () => {
      if (selectAllCb.checked) {
        items.forEach(i => selectedItemIds.add(i.id));
      } else {
        selectedItemIds.clear();
      }
      // Re-render checkmarks without full reload
      list.querySelectorAll('.cart-item-checkbox').forEach(cb => {
        const id = Number(cb.dataset.itemId);
        cb.checked = selectedItemIds.has(id);
        cb.closest('.shop-cart-item')?.classList.toggle('cart-item--deselected', !selectedItemIds.has(id));
      });
      let discountType = 'NONE';
      try { const fu = await getUserById(getUser().id); discountType = fu.discountType || 'NONE'; } catch {}
      updateSummaryAndCheckout(discountType);
    });
  }

  // Per-item checkboxes
  list.querySelectorAll('.cart-item-checkbox').forEach(cb => {
    cb.addEventListener('change', async () => {
      const id = Number(cb.dataset.itemId);
      if (cb.checked) {
        selectedItemIds.add(id);
      } else {
        selectedItemIds.delete(id);
      }
      cb.closest('.shop-cart-item')?.classList.toggle('cart-item--deselected', !cb.checked);
      let discountType = 'NONE';
      try { const fu = await getUserById(getUser().id); discountType = fu.discountType || 'NONE'; } catch {}
      updateSummaryAndCheckout(discountType);
    });
  });

  list.querySelectorAll('[data-qty-action]').forEach(btn => {
    btn.addEventListener('click', () => {
      const itemId = Number(btn.dataset.itemId);
      const item = cartItems.find(i => i.id === itemId);
      if (!item) return;
      const delta = btn.dataset.qtyAction === 'increase' ? 1 : -1;
      updateItemQuantity(itemId, item.quantity + delta, btn);
    });
  });

  list.querySelectorAll('.shop-qty-input').forEach(input => {
    input.addEventListener('change', () => {
      const itemId = Number(input.dataset.itemId);
      updateItemQuantity(itemId, Number(input.value), input);
    });
  });

  list.querySelectorAll('[data-remove-id]').forEach(btn => {
    btn.addEventListener('click', () => {
      openRemoveModal(Number(btn.dataset.removeId), btn.dataset.removeName);
    });
  });
}

async function updateItemQuantity(itemId, quantity, triggerEl) {
  const row = triggerEl?.closest('.shop-cart-item');
  if (row) row.classList.add('is-updating');

  try {
    if (quantity < 1) {
      const item = cartItems.find(i => i.id === itemId);
      openRemoveModal(itemId, item?.product?.name || 'this item');
      return;
    }
    await setCartItemQuantity(itemId, quantity);
    await loadCart();
  } catch (err) {
    alert(err.message || 'Failed to update quantity.');
    await loadCart();
  } finally {
    if (row) row.classList.remove('is-updating');
  }
}

function openRemoveModal(id, name) {
  pendingRemoveId = id;
  document.getElementById('remove-modal-text').textContent = `Remove "${name}" from your cart?`;
  document.getElementById('remove-modal')?.classList.add('is-open');
}

function closeRemoveModal() {
  pendingRemoveId = null;
  document.getElementById('remove-modal')?.classList.remove('is-open');
}

function proceedToCheckout(e) {
  e.preventDefault();
  const selectedItems = cartItems.filter(i => selectedItemIds.has(i.id));
  if (selectedItems.length === 0) {
    alert('Please select at least one item to checkout.');
    return;
  }
  sessionStorage.setItem('onyx_selected_cart_ids', JSON.stringify(selectedItems.map(i => i.id)));
  window.location.href = 'checkout.html';
}

async function confirmRemove() {
  if (!pendingRemoveId) return;
  try {
    selectedItemIds.delete(pendingRemoveId);
    await removeFromCart(pendingRemoveId);
    closeRemoveModal();
    await loadCart();
  } catch {
    alert('Failed to remove item.');
  }
}
