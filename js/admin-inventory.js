// ============================================
// ONYX GYM — Admin Inventory (CRUD Products + Enhanced Dashboard)
// ============================================

const LOW_STOCK_THRESHOLD = 5;
let allProducts = [];

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadProducts();
  document.getElementById('btn-add-product')?.addEventListener('click', () => openProductModal());
  document.getElementById('product-form')?.addEventListener('submit', handleProductSubmit);
  document.getElementById('inventory-search')?.addEventListener('input', filterProducts);
  document.getElementById('inventory-category-filter')?.addEventListener('change', filterProducts);
  document.getElementById('inventory-status-filter')?.addEventListener('change', filterProducts);

  // Image preview in modal
  document.getElementById('product-image')?.addEventListener('input', e => {
    const preview = document.getElementById('product-image-preview');
    const img = document.getElementById('product-image-preview-img');
    const val = e.target.value.trim();
    if (val) {
      img.src = val;
      preview.style.display = 'block';
    } else {
      preview.style.display = 'none';
    }
  });

  // Stock quick-adjust modal
  document.getElementById('btn-confirm-stock')?.addEventListener('click', applyStockAdjust);
  document.getElementById('stock-mode')?.addEventListener('change', updateStockPreview);
  document.getElementById('stock-amount')?.addEventListener('input', updateStockPreview);

  initModalClose();
});

async function loadProducts() {
  const loading = document.getElementById('inventory-loading');
  const error = document.getElementById('inventory-error');
  const wrap = document.getElementById('inventory-table-wrap');

  try {
    allProducts = await getAllProductsAdmin();
    loading.style.display = 'none';
    wrap.style.display = 'block';
    renderStats();
    filterProducts();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load products. Is the backend running?';
  }
}

function renderStats() {
  const statsEl = document.getElementById('inventory-stats');
  const lowEl = document.getElementById('low-stock-alert');
  const catEl = document.getElementById('category-breakdown');
  if (!statsEl) return;

  const total = allProducts.length;
  const active = allProducts.filter(p => p.isActive !== false).length;
  const totalUnits = allProducts.reduce((s, p) => s + (p.stock || 0), 0);
  const totalValue = allProducts.reduce((s, p) => s + (p.price || 0) * (p.stock || 0), 0);
  const lowStockItems = allProducts.filter(p => p.isActive !== false && p.stock > 0 && p.stock <= LOW_STOCK_THRESHOLD);
  const outItems = allProducts.filter(p => p.isActive !== false && p.stock === 0);

  document.getElementById('stat-total').textContent = total;
  document.getElementById('stat-active').textContent = active;
  document.getElementById('stat-units').textContent = totalUnits.toLocaleString('en-PH');
  document.getElementById('stat-value').textContent = '₱' + totalValue.toLocaleString('en-PH', { minimumFractionDigits: 2 });
  statsEl.style.display = 'grid';

  // Low stock alert
  const alerts = [];
  if (outItems.length) alerts.push(`${outItems.length} out of stock`);
  if (lowStockItems.length) alerts.push(`${lowStockItems.length} low stock (≤${LOW_STOCK_THRESHOLD} units)`);
  if (alerts.length) {
    document.getElementById('low-stock-text').textContent = alerts.join(' · ');
    lowEl.style.display = 'block';
  } else {
    lowEl.style.display = 'none';
  }

  // Category breakdown
  const categories = {};
  allProducts.forEach(p => {
    const cat = p.category || 'Uncategorized';
    if (!categories[cat]) categories[cat] = { count: 0, stock: 0, value: 0 };
    categories[cat].count++;
    categories[cat].stock += p.stock || 0;
    categories[cat].value += (p.price || 0) * (p.stock || 0);
  });
  const catColors = { Strength: '#ccff00', Cardio: '#55aaff', Supplements: '#ff9944' };
  const maxCount = Math.max(...Object.values(categories).map(c => c.count), 1);
  document.getElementById('category-bars').innerHTML = Object.entries(categories).map(([cat, info]) => {
    const pct = Math.round((info.count / maxCount) * 100);
    const color = catColors[cat] || '#888';
    return `
      <div style="display:flex;align-items:center;gap:0.75rem">
        <span style="font-size:0.7rem;font-weight:700;color:var(--text-muted);width:90px;flex-shrink:0">${escHtml(cat)}</span>
        <div style="flex:1;height:6px;background:rgba(255,255,255,0.06);border-radius:999px;overflow:hidden">
          <div style="height:100%;width:${pct}%;background:${color};border-radius:999px;transition:width 0.4s"></div>
        </div>
        <span style="font-size:0.7rem;color:var(--text-muted);width:60px;text-align:right;flex-shrink:0">${info.count} product${info.count !== 1 ? 's' : ''}</span>
        <span style="font-size:0.7rem;color:var(--text-muted);width:80px;text-align:right;flex-shrink:0">${info.stock} units</span>
      </div>`;
  }).join('');
  catEl.style.display = 'block';
}

function filterProducts() {
  const query = (document.getElementById('inventory-search')?.value || '').toLowerCase().trim();
  const catFilter = document.getElementById('inventory-category-filter')?.value || '';
  const statusFilter = document.getElementById('inventory-status-filter')?.value || '';

  let filtered = allProducts;

  if (catFilter) filtered = filtered.filter(p => p.category === catFilter);

  if (statusFilter === 'active') filtered = filtered.filter(p => p.isActive !== false);
  else if (statusFilter === 'inactive') filtered = filtered.filter(p => p.isActive === false);
  else if (statusFilter === 'low') filtered = filtered.filter(p => p.stock > 0 && p.stock <= LOW_STOCK_THRESHOLD);
  else if (statusFilter === 'out') filtered = filtered.filter(p => p.stock === 0);

  if (query) {
    filtered = filtered.filter(p =>
      p.name.toLowerCase().includes(query) ||
      (p.category || '').toLowerCase().includes(query) ||
      (p.description || '').toLowerCase().includes(query));
  }

  renderProducts(filtered);
}

function renderProducts(filtered) {
  const tbody = document.getElementById('inventory-tbody');
  const countEl = document.getElementById('inventory-count');

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="8" class="admin-empty">No products match the current filters.</td></tr>`;
    countEl.style.display = 'none';
    return;
  }

  countEl.textContent = `Showing ${filtered.length} of ${allProducts.length} product${allProducts.length !== 1 ? 's' : ''}`;
  countEl.style.display = 'block';

  tbody.innerHTML = filtered.map(p => {
    const stockValue = (p.price || 0) * (p.stock || 0);
    let stockDisplay, stockStyle;
    if (p.stock === 0) {
      stockStyle = 'color:#ff5555;font-weight:700';
      stockDisplay = `<span style="${stockStyle}" title="Out of stock">0 <span style="font-size:0.65rem">OUT</span></span>`;
    } else if (p.stock <= LOW_STOCK_THRESHOLD) {
      stockStyle = 'color:#ffaa00;font-weight:700';
      stockDisplay = `<span style="${stockStyle}" title="Low stock">⚠ ${p.stock}</span>`;
    } else {
      stockDisplay = `<span style="color:#00cc66;font-weight:600">${p.stock}</span>`;
    }

    return `
      <tr>
        <td>
          <div class="admin-product-cell">
            ${p.imageUrl
              ? `<img src="${escHtml(p.imageUrl)}" alt="" class="admin-product-thumb" style="object-fit:cover;border-radius:4px" />`
              : `<div style="width:36px;height:36px;background:rgba(255,255,255,0.05);border-radius:4px;display:flex;align-items:center;justify-content:center;font-size:1rem;flex-shrink:0">📦</div>`}
            <div>
              <span class="admin-product-name">${escHtml(p.name)}</span>
              ${p.description ? `<p style="margin:0.15rem 0 0;font-size:0.7rem;color:var(--text-muted);line-height:1.3;max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${escHtml(p.description)}</p>` : ''}
            </div>
          </div>
        </td>
        <td>
          <span style="font-size:0.7rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:999px;background:rgba(255,255,255,0.06);color:var(--text-muted)">
            ${escHtml(p.category || '—')}
          </span>
        </td>
        <td><strong>${formatMoney(p.price)}</strong></td>
        <td>${stockDisplay}</td>
        <td style="font-size:0.8rem;color:var(--text-muted)">${formatMoney(stockValue)}</td>
        <td>
          <div style="display:flex;align-items:center;gap:0.4rem">
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="openStockModal(${p.id})" title="Adjust stock">📦 Adjust</button>
          </div>
        </td>
        <td>
          <span class="admin-badge ${p.isActive !== false ? 'admin-badge--active' : 'admin-badge--inactive'}">
            ${p.isActive !== false ? 'Active' : 'Inactive'}
          </span>
        </td>
        <td>
          <div class="admin-table-actions">
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="editProduct(${p.id})">Edit</button>
            <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeProduct(${p.id}, '${escJs(p.name)}')">Delete</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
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

  // Handle image preview
  const preview = document.getElementById('product-image-preview');
  const previewImg = document.getElementById('product-image-preview-img');
  if (product?.imageUrl) {
    previewImg.src = product.imageUrl;
    preview.style.display = 'block';
  } else {
    preview.style.display = 'none';
  }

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
    await deleteProduct(id);
    // Only archive once the delete actually succeeded — otherwise a
    // blocked delete (e.g. product has order history) would still leave
    // a "ghost" entry in the Recycle Bin for an item that was never
    // actually removed.
    archiveToRecycleBin('product', product || { id, name }, name);
    showMsg(msg, `"${name}" moved to Recycle Bin and deleted.`, 'success');
    await loadProducts();
  } catch (err) {
    showMsg(msg, 'Failed to delete product. ' + (err.message || ''), 'error');
  }
}

// ── Quick Stock Adjust ──

function openStockModal(productId) {
  const product = allProducts.find(p => p.id === productId);
  if (!product) return;
  document.getElementById('stock-product-id').value = productId;
  document.getElementById('stock-product-name').textContent = product.name;
  document.getElementById('stock-current').textContent = product.stock;
  document.getElementById('stock-amount').value = 0;
  document.getElementById('stock-mode').value = 'set';
  updateStockPreview();
  openModal('stock-modal');
}

function updateStockPreview() {
  const productId = parseInt(document.getElementById('stock-product-id').value, 10);
  const product = allProducts.find(p => p.id === productId);
  if (!product) return;

  const mode = document.getElementById('stock-mode').value;
  const amount = parseInt(document.getElementById('stock-amount').value, 10) || 0;
  let newStock;
  if (mode === 'set') newStock = amount;
  else if (mode === 'add') newStock = (product.stock || 0) + amount;
  else newStock = Math.max(0, (product.stock || 0) - amount);

  const preview = document.getElementById('stock-preview');
  preview.textContent = newStock;
  preview.style.color = newStock === 0 ? '#ff5555' : newStock <= LOW_STOCK_THRESHOLD ? '#ffaa00' : '#00cc66';
}

async function applyStockAdjust() {
  const msg = document.getElementById('inventory-msg');
  const productId = parseInt(document.getElementById('stock-product-id').value, 10);
  const product = allProducts.find(p => p.id === productId);
  if (!product) return;

  const mode = document.getElementById('stock-mode').value;
  const amount = parseInt(document.getElementById('stock-amount').value, 10) || 0;
  let newStock;
  if (mode === 'set') newStock = amount;
  else if (mode === 'add') newStock = (product.stock || 0) + amount;
  else newStock = Math.max(0, (product.stock || 0) - amount);

  try {
    await updateProduct(productId, { ...product, stock: newStock });
    product.stock = newStock;
    closeModal('stock-modal');
    renderStats();
    filterProducts();
    showMsg(msg, `Stock for "${product.name}" updated to ${newStock}.`, 'success');
  } catch (err) {
    showMsg(msg, 'Failed to update stock. ' + (err.message || ''), 'error');
  }
}
