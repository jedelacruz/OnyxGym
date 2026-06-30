// ============================================
// ONYX GYM — Create / Edit Product (standalone page)
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;

  const params = new URLSearchParams(window.location.search);
  const editId = params.get('id');

  initImageInputs();

  const form = document.getElementById('product-form');
  if (editId) {
    initEditMode(parseInt(editId, 10));
  } else {
    form.addEventListener('submit', handleProductSubmit);
  }
});

// ── Image inputs (file upload + URL fallback) ──

function initImageInputs() {
  // Typing a URL clears any previously-picked file so we don't submit both
  document.getElementById('product-image')?.addEventListener('input', e => {
    const preview = document.getElementById('product-image-preview');
    const img = ensurePreviewImg(preview);
    const val = e.target.value.trim();
    if (val) {
      img.src = val;
      preview.style.display = 'block';
    } else {
      preview.style.display = 'none';
    }
    document.getElementById('product-image-resolved').value = '';
  });

  // Image upload (file -> base64, stored in the hidden "resolved" field).
  document.getElementById('product-image-file')?.addEventListener('change', e => {
    const file = e.target.files && e.target.files[0];
    const placeholder = document.getElementById('product-upload-placeholder');
    const uploadPreview = document.getElementById('product-upload-preview');
    const previewImg = document.getElementById('product-image-preview-img');
    const filenameEl = document.getElementById('product-upload-filename');
    const msg = document.getElementById('form-msg');
    if (!file) return;

    if (!file.type.startsWith('image/')) {
      showMsg(msg, 'Please choose an image file (JPG, PNG, or WEBP).', 'error');
      e.target.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      showMsg(msg, 'Image is too large — max 5MB.', 'error');
      e.target.value = '';
      return;
    }

    const reader = new FileReader();
    reader.onload = () => {
      const dataUrl = reader.result;
      document.getElementById('product-image-resolved').value = dataUrl;
      document.getElementById('product-image').value = '';
      if (previewImg) previewImg.src = dataUrl;
      if (filenameEl) filenameEl.textContent = file.name;
      if (placeholder) placeholder.style.display = 'none';
      if (uploadPreview) uploadPreview.style.display = 'block';
    };
    reader.onerror = () => {
      showMsg(msg, 'Could not read that image file. Please try another.', 'error');
    };
    reader.readAsDataURL(file);
  });
}

function ensurePreviewImg(container) {
  let img = document.getElementById('product-image-preview-img');
  if (!img) {
    img = document.createElement('img');
    img.id = 'product-image-preview-img';
    img.alt = 'Preview';
    img.style.cssText = 'max-height:140px;border-radius:4px;object-fit:contain';
    container.appendChild(img);
  }
  return img;
}

// ── Edit mode: load existing product into the form ──

async function initEditMode(id) {
  const form = document.getElementById('product-form');
  const loading = document.getElementById('form-loading');
  const error = document.getElementById('form-error');
  const breadcrumb = document.getElementById('form-breadcrumb');
  const title = document.getElementById('form-title');

  form.style.display = 'none';
  loading.style.display = 'block';

  if (!id) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'No product ID specified.';
    return;
  }

  try {
    const product = await getProductAdmin(id);

    document.getElementById('product-id').value = product.id;
    document.getElementById('product-name').value = product.name;
    document.getElementById('product-description').value = product.description || '';
    document.getElementById('product-price').value = product.price;
    document.getElementById('product-stock').value = product.stock;
    document.getElementById('product-category').value = product.category || 'Strength';
    document.getElementById('product-active').value = String(product.isActive !== false);
    document.getElementById('product-image').value = product.imageUrl || '';

    if (product.imageUrl) {
      const preview = document.getElementById('product-image-preview');
      const img = ensurePreviewImg(preview);
      img.src = product.imageUrl;
      preview.style.display = 'block';
    }

    title.textContent = 'EDIT PRODUCT';
    document.title = 'Edit Product — Admin — TITAN / ONYX';
    if (breadcrumb) {
      breadcrumb.innerHTML = `Admin / Inventory / <span>${escHtml(product.name)}</span> / <span>Edit</span>`;
    }

    loading.style.display = 'none';
    form.style.display = 'flex';

    form.addEventListener('submit', handleProductSubmit);
  } catch (err) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load product. ' + (err.message || '');
  }
}

// ── Submit (add or edit) ──

async function handleProductSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('form-msg');
  const id = document.getElementById('product-id').value;

  const name = document.getElementById('product-name').value.trim();
  const priceRaw = document.getElementById('product-price').value;
  const stockRaw = document.getElementById('product-stock').value;
  const price = parseFloat(priceRaw);
  const stock = parseInt(stockRaw, 10);

  if (!name) {
    showMsg(msg, 'Product name is required.', 'error');
    return;
  }
  if (priceRaw === '' || isNaN(price) || price < 0) {
    showMsg(msg, 'Enter a valid price (0 or higher).', 'error');
    return;
  }
  if (stockRaw === '' || isNaN(stock) || stock < 0) {
    showMsg(msg, 'Enter a valid stock quantity (0 or higher).', 'error');
    return;
  }

  const resolvedImage = document.getElementById('product-image-resolved').value.trim();
  const urlImage = document.getElementById('product-image').value.trim();

  const data = {
    name,
    description: document.getElementById('product-description').value.trim(),
    price,
    stock,
    category: document.getElementById('product-category').value,
    isActive: document.getElementById('product-active').value === 'true',
    imageUrl: resolvedImage || urlImage
  };

  const submitBtn = document.getElementById('product-submit-btn');
  if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving...'; }

  try {
    if (id) {
      await updateProduct(id, data);
      showMsg(msg, 'Product updated successfully. Redirecting...', 'success');
    } else {
      await createProduct(data);
      showMsg(msg, 'Product created successfully. Redirecting...', 'success');
    }
    setTimeout(() => { window.location.href = 'admin-inventory.html'; }, 800);
  } catch (err) {
    showMsg(msg, 'Failed to save product. ' + (err.message || ''), 'error');
    if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Product'; }
  }
}
