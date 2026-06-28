// ============================================
// ONYX GYM — Admin Customers (CRUD Users)
// ============================================

let allCustomers = [];

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadCustomers();
  document.getElementById('btn-add-customer')?.addEventListener('click', () => openCustomerModal());
  document.getElementById('customer-form')?.addEventListener('submit', handleCustomerSubmit);
  document.getElementById('customers-search')?.addEventListener('input', e => renderCustomers(e.target.value));
});

async function loadCustomers() {
  const loading = document.getElementById('customers-loading');
  const error = document.getElementById('customers-error');
  const wrap = document.getElementById('customers-table-wrap');

  try {
    allCustomers = await getCustomers();
    loading.style.display = 'none';
    wrap.style.display = 'block';
    renderCustomers();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load customers. Is the backend running?';
  }
}

function renderCustomers(query = '') {
  const tbody = document.getElementById('customers-tbody');
  const q = query.toLowerCase().trim();
  const filtered = q
    ? allCustomers.filter(u =>
        u.fullName.toLowerCase().includes(q) ||
        u.email.toLowerCase().includes(q))
    : allCustomers;

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="admin-empty">No customers found.</td></tr>`;
    return;
  }

  tbody.innerHTML = filtered.map(u => `
    <tr>
      <td><strong>${escHtml(u.fullName)}</strong></td>
      <td>${escHtml(u.email)}</td>
      <td>${escHtml(u.phone || '—')}</td>
      <td>${escHtml(u.discountType || 'NONE')}</td>
      <td>${formatDate(u.createdAt).split(',')[0]}</td>
      <td>
        <div class="admin-table-actions">
          <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="editCustomer(${u.id})">Edit</button>
          <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeCustomer(${u.id}, '${escJs(u.fullName)}')">Delete</button>
        </div>
      </td>
    </tr>
  `).join('');
}

function openCustomerModal(user = null) {
  const title = document.getElementById('customer-modal-title');
  const pwField = document.getElementById('customer-password-field');
  const pwInput = document.getElementById('customer-password');

  document.getElementById('customer-id').value = user ? user.id : '';
  document.getElementById('customer-name').value = user ? user.fullName : '';
  document.getElementById('customer-email').value = user ? user.email : '';
  document.getElementById('customer-phone').value = user ? (user.phone || '') : '';
  document.getElementById('customer-discount').value = user ? (user.discountType || 'NONE') : 'NONE';
  pwInput.value = '';
  pwInput.required = !user;
  pwField.querySelector('label').textContent = user ? 'New Password (leave blank to keep)' : 'Password';
  title.textContent = user ? 'Edit Customer' : 'Add Customer';
  openModal('customer-modal');
}

function editCustomer(id) {
  const user = allCustomers.find(u => u.id === id);
  if (user) openCustomerModal(user);
}

async function handleCustomerSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('customers-msg');
  const id = document.getElementById('customer-id').value;
  const password = document.getElementById('customer-password').value;
  const data = {
    fullName: document.getElementById('customer-name').value.trim(),
    email: document.getElementById('customer-email').value.trim(),
    phone: document.getElementById('customer-phone').value.trim(),
    role: 'CUSTOMER',
    discountType: document.getElementById('customer-discount').value
  };

  if (!id && !password) {
    showMsg(msg, 'Password is required for new customers.', 'error');
    return;
  }
  if (password) data.password = password;

  try {
    if (id) {
      await updateUser(id, data);
      showMsg(msg, 'Customer updated successfully.', 'success');
    } else {
      await createUser({ ...data, discountType: data.discountType || 'NONE' });
      showMsg(msg, 'Customer created successfully.', 'success');
    }
    closeModal('customer-modal');
    await loadCustomers();
  } catch (err) {
    showMsg(msg, 'Failed to save customer. ' + (err.message || ''), 'error');
  }
}

async function removeCustomer(id, name) {
  if (!confirm(`Archive and delete "${name}"? They will be moved to the Recycle Bin first.`)) return;
  const msg = document.getElementById('customers-msg');
  try {
    const user = allCustomers.find(u => u.id === id);
    await deleteUserSafe(id, user || { id, fullName: name });
    showMsg(msg, `"${name}" moved to Recycle Bin and deleted.`, 'success');
    await loadCustomers();
  } catch (err) {
    showMsg(msg, 'Failed to delete customer. ' + (err.message || ''), 'error');
  }
}
