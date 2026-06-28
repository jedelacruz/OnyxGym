// ============================================
// ONYX GYM — Admin Inventory (CRUD Products)
// ============================================

let allProducts = [];

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadProducts();
  document.getElementById('btn-add-product')?.addEventListener('click', () => openProductModal());
  document.getElementById('product-form')?.addEventListener('submit', handleProductSubmit);
  document.getElementById('inventory-search')?.addEventListener('input', e => renderProducts(e.target.value));
});

async function loadProducts() {
  const loading = document.getElementById('inventory-loading');
  const error = document.getElementById('inventory-error');
  const wrap = document.getElementById('inventory-table-wrap');

  try {
    allProducts = await getAllProductsAdmin();
    loading.style.display = 'none';
    wrap.style.display = 'block';
    renderProducts();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load products. Is the backend running?';
  }
}

function renderProducts(query = '') {
  const tbody = document.getElementById('inventory-tbody');
  const q = query.toLowerCase().trim();
  const filtered = q
    ? allProducts.filter(p =>
        p.name.toLowerCase().includes(q) ||
        (p.category || '').toLowerCase().includes(q))
    : allProducts;

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="admin-empty">No products found.</td></tr>`;
    return;
  }

  tbody.innerHTML = filtered.map(p => `
    <tr>
      <td>
        <div class="admin-product-cell">
          ${p.imageUrl ? `<img src="${escHtml(p.imageUrl)}" alt="" class="admin-product-thumb" />` : ''}
          <span class="admin-product-name">${escHtml(p.name)}</span>
        </div>
      </td>
      <td>${escHtml(p.category)}</td>
      <td>${formatMoney(p.price)}</td>
      <td>${p.stock}</td>
      <td>
        <span class="admin-badge ${p.isActive ? 'admin-badge--active' : 'admin-badge--inactive'}">
          ${p.isActive ? 'Active' : 'Inactive'}
        </span>
      </td>
      <td>
        <div class="admin-table-actions">
          <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="editProduct(${p.id})">Edit</button>
          <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeProduct(${p.id}, '${escJs(p.name)}')">Delete</button>
        </div>
      </td>
    </tr>
  `).join('');
}

function openProductModal(product = null) {
  const title = document.getElementById('product-modal-title');
  document.getElementById('product-id').value = product ? product.id : '';
  document.getElementById('product-name').value = product ? product.name : '';
  document.getElementById('product-description').value = product ? (product.description || '') : '';
  document.getElementById('product-price').value = product ? product.price : '';
  document.getElementById('product-stock').value = product ? product.stock : '';
  document.getElementById('product-category').value = product ? product.category : 'Strength';
  document.getElementById('product-active').value = product ? String(product.isActive) : 'true';
  document.getElementById('product-image').value = product ? (product.imageUrl || '') : '';
  title.textContent = product ? 'Edit Product' : 'Add Product';
  openModal('product-modal');
}

function editProduct(id) {
  const product = allProducts.find(p => p.id === id);
  if (product) openProductModal(product);
}

async function handleProductSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('inventory-msg');
  const id = document.getElementById('product-id').value;
  const data = {
    name: document.getElementById('product-name').value.trim(),
    description: document.getElementById('product-description').value.trim(),
    price: parseFloat(document.getElementById('product-price').value),
    stock: parseInt(document.getElementById('product-stock').value, 10),
    category: document.getElementById('product-category').value,
    isActive: document.getElementById('product-active').value === 'true',
    imageUrl: document.getElementById('product-image').value.trim()
  };

  try {
    if (id) {
      await updateProduct(id, data);
      showMsg(msg, 'Product updated successfully.', 'success');
    } else {
      await createProduct(data);
      showMsg(msg, 'Product created successfully.', 'success');
    }
    closeModal('product-modal');
    await loadProducts();
  } catch (err) {
    showMsg(msg, 'Failed to save product. ' + (err.message || ''), 'error');
  }
}

async function removeProduct(id, name) {
  if (!confirm(`Archive and delete "${name}"? The item will be moved to the Recycle Bin first.`)) return;
  const msg = document.getElementById('inventory-msg');
  try {
    const product = allProducts.find(p => p.id === id);
    await deleteProductSafe(id, product || { id, name });
    showMsg(msg, `"${name}" moved to Recycle Bin and deleted.`, 'success');
    await loadProducts();
  } catch (err) {
    showMsg(msg, 'Failed to delete product. ' + (err.message || ''), 'error');
  }
}
