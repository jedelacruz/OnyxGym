// ============================================
// ONYX GYM — Admin Customers (CRUD Users)
// ============================================

let allUsers = [];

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
    allUsers = await getAllUsers();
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
    ? allUsers.filter(u =>
        u.fullName.toLowerCase().includes(q) ||
        u.email.toLowerCase().includes(q))
    : allUsers;

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="admin-empty">No customers found.</td></tr>`;
    return;
  }

  const currentUser = getUser();

  tbody.innerHTML = filtered.map(u => `
    <tr>
      <td><strong>${escHtml(u.fullName)}</strong></td>
      <td>${escHtml(u.email)}</td>
      <td>${escHtml(u.phone || '—')}</td>
      <td>
        <span class="admin-badge ${u.role === 'ADMIN' ? 'admin-badge--admin' : 'admin-badge--customer'}">
          ${u.role}
        </span>
      </td>
      <td>${escHtml(u.discountType || 'NONE')}</td>
      <td>${formatDate(u.createdAt).split(',')[0]}</td>
      <td>
        <div class="admin-table-actions">
          <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="editCustomer(${u.id})">Edit</button>
          ${u.id !== currentUser.id ? `<button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeCustomer(${u.id}, '${escJs(u.fullName)}')">Delete</button>` : ''}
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
  document.getElementById('customer-role').value = user ? user.role : 'CUSTOMER';
  document.getElementById('customer-discount').value = user ? (user.discountType || 'NONE') : 'NONE';
  pwInput.value = '';
  pwInput.required = !user;
  pwField.querySelector('label').textContent = user ? 'New Password (leave blank to keep)' : 'Password';
  title.textContent = user ? 'Edit Customer' : 'Add Customer';
  openModal('customer-modal');
}

function editCustomer(id) {
  const user = allUsers.find(u => u.id === id);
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
    role: document.getElementById('customer-role').value,
    discountType: document.getElementById('customer-discount').value
  };

  if (!id && !password) {
    showMsg(msg, 'Password is required for new customers.', 'error');
    return;
  }
  if (password) data.password = password;

  try {
    if (id) {
      const existing = allUsers.find(u => u.id === parseInt(id, 10));
      if (existing && !password) data.password = existing.password;
      await updateUser(id, data);
      showMsg(msg, 'Customer updated successfully.', 'success');
    } else {
      await createUser({ ...data, role: data.role || 'CUSTOMER', discountType: data.discountType || 'NONE' });
      showMsg(msg, 'Customer created successfully.', 'success');
    }
    closeModal('customer-modal');
    await loadCustomers();
  } catch (err) {
    showMsg(msg, 'Failed to save customer. ' + (err.message || ''), 'error');
  }
}

async function removeCustomer(id, name) {
  if (!confirm(`Delete "${name}"? This cannot be undone.`)) return;
  const msg = document.getElementById('customers-msg');
  try {
    await deleteUser(id);
    showMsg(msg, 'Customer deleted.', 'success');
    await loadCustomers();
  } catch (err) {
    showMsg(msg, 'Failed to delete customer. ' + (err.message || ''), 'error');
  }
}
