// ============================================
// ONYX GYM — Member Cart
// ============================================

let pendingRemoveId = null;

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
    const items = cart?.items || [];
    loading.style.display = 'none';

    if (items.length === 0) {
      empty.style.display = 'block';
      return;
    }

    layout.style.display = 'grid';
    list.innerHTML = items.map(item => {
      const img = item.product.imageUrl || '';
      const subtotal = item.product.price * item.quantity;
      return `
        <div class="shop-cart-item">
          <img class="shop-cart-thumb" src="${memberEscHtml(img)}" alt="${memberEscHtml(item.product.name)}" />
          <div>
            <p class="shop-cart-name">${memberEscHtml(item.product.name)}</p>
            <p class="shop-cart-meta">${memberEscHtml(item.product.category || '')} · Qty ${item.quantity}</p>
            <p class="shop-cart-price">${formatMoney(subtotal)}</p>
          </div>
          <div class="shop-cart-actions">
            <button type="button" class="shop-remove-btn" data-remove-id="${item.id}" data-remove-name="${memberEscHtml(item.product.name)}">Remove</button>
          </div>
        </div>`;
    }).join('');

    list.querySelectorAll('[data-remove-id]').forEach(btn => {
      btn.addEventListener('click', () => {
        openRemoveModal(Number(btn.dataset.removeId), btn.dataset.removeName);
      });
    });

    renderOrderSummaryEl(document.getElementById('cart-summary'), {}, items);
  } catch {
    loading.textContent = 'Failed to load cart.';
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

async function confirmRemove() {
  if (!pendingRemoveId) return;
  try {
    await removeFromCart(pendingRemoveId);
    closeRemoveModal();
    window.location.reload();
  } catch {
    alert('Failed to remove item.');
  }
}
