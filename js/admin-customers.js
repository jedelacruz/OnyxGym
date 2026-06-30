// ============================================
// ONYX GYM — Admin Customers (CRUD Users + Membership Management)
// ============================================

let allCustomers = [];

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadCustomers();
  document.getElementById('btn-add-customer')?.addEventListener('click', () => openCustomerModal());
  document.getElementById('customer-form')?.addEventListener('submit', handleCustomerSubmit);
  document.getElementById('customers-search')?.addEventListener('input', e => renderCustomers(e.target.value));

  // Suspend modal confirm
  document.getElementById('btn-confirm-suspend')?.addEventListener('click', handleConfirmSuspend);

  initModalClose();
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
    tbody.innerHTML = `<tr><td colspan="7" class="admin-empty">No customers found.</td></tr>`;
    return;
  }

  tbody.innerHTML = filtered.map(u => {
    const memStatus = getEffectiveMembershipStatus(u.id);
    const override = getMembershipOverride(u.id);

    const statusStyles = {
      ACTIVE:     'background:rgba(0,255,100,0.12);color:#00cc66',
      SUSPENDED:  'background:rgba(255,50,50,0.12);color:#ff5555',
      INACTIVE:   'background:rgba(255,255,255,0.06);color:var(--text-muted)',
    };
    const statusStyle = statusStyles[memStatus] || statusStyles.INACTIVE;
    const statusBadge = `<span style="font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;${statusStyle}">${memStatus}</span>`;
    const suspendTip = override ? ` title="Suspended: ${escHtml(override.reason || 'No reason given')}"` : '';

    const suspendBtn = memStatus === 'SUSPENDED'
      ? `<button class="admin-btn admin-btn--sm" onclick="unsuspendCustomer(${u.id}, '${escJs(u.fullName)}')">Unsuspend</button>`
      : (memStatus === 'ACTIVE'
        ? `<button class="admin-btn admin-btn--danger admin-btn--sm" onclick="openSuspendModal(${u.id}, '${escJs(u.fullName)}')">Suspend</button>`
        : '');

    return `
      <tr>
        <td><strong>${escHtml(u.fullName)}</strong></td>
        <td>${escHtml(u.email)}</td>
        <td>${escHtml(u.phone || '—')}</td>
        <td>${escHtml(u.discountType || 'NONE')}</td>
        <td${suspendTip}>${statusBadge}</td>
        <td>${formatDate(u.createdAt).split(',')[0]}</td>
        <td>
          <div class="admin-table-actions">
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="viewCustomerDetails(${u.id})">View</button>
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="editCustomer(${u.id})">Edit</button>
            ${suspendBtn}
            <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeCustomer(${u.id}, '${escJs(u.fullName)}')">Delete</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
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
    // Delete from backend first, then archive to recycle bin — if the
    // delete is rejected (e.g. the user has order history), we don't
    // want a ghost entry for someone who was never actually removed.
    await deleteUser(id);
    archiveToRecycleBin('user', user || { id, fullName: name }, name);
    showMsg(msg, `"${name}" moved to Recycle Bin and deleted.`, 'success');
    await loadCustomers();
  } catch (err) {
    showMsg(msg, 'Failed to delete customer. ' + (err.message || ''), 'error');
  }
}

// ---- Membership Suspend / Unsuspend ----

function openSuspendModal(userId, fullName) {
  document.getElementById('suspend-user-id').value = userId;
  document.getElementById('suspend-user-name').textContent = `Suspend membership for: ${fullName}`;
  document.getElementById('suspend-reason').value = '';
  document.getElementById('suspend-msg').textContent = '';
  openModal('suspend-modal');
}

function handleConfirmSuspend() {
  const userId = document.getElementById('suspend-user-id').value;
  const reason = document.getElementById('suspend-reason').value.trim();
  const msgEl = document.getElementById('suspend-msg');

  suspendMembership(userId, reason);
  closeModal('suspend-modal');

  const msg = document.getElementById('customers-msg');
  const user = allCustomers.find(u => String(u.id) === String(userId));
  showMsg(msg, `Membership for "${user?.fullName || 'User #' + userId}" has been suspended.`, 'success');
  renderCustomers(document.getElementById('customers-search')?.value || '');
}

function unsuspendCustomer(userId, fullName) {
  if (!confirm(`Restore membership for "${fullName}"?`)) return;
  unsuspendMembership(userId);
  const msg = document.getElementById('customers-msg');
  showMsg(msg, `Membership for "${fullName}" has been restored.`, 'success');
  renderCustomers(document.getElementById('customers-search')?.value || '');
}

// ---- Customer Details (read-only, full profile) ----
// Shows everything on the User record EXCEPT payment information —
// there is none on this entity to begin with (password and security
// answers are write-only and never sent to the frontend in the first
// place; billing/payment data lives on separate order-scoped records
// this page never touches).

function viewCustomerDetails(id) {
  const user = allCustomers.find(u => u.id === id);
  if (!user) return;

  const firstName = (user.fullName || '').split(' ')[0] || '?';
  document.getElementById('cd-avatar').textContent = firstName.charAt(0).toUpperCase();
  document.getElementById('cd-name').textContent = user.fullName || '—';
  document.getElementById('cd-email').textContent = user.email || '—';
  document.getElementById('cd-id').textContent = `Customer #${user.id}`;

  const memStatus = getEffectiveMembershipStatus(user.id);
  const memOverride = getMembershipOverride(user.id);
  const memData = (typeof getMemberData === 'function') ? getMemberData(user.id) : null;

  const hasAddress = user.address || user.city || user.province || user.zipCode;
  const hasEmergency = user.emergencyContactName || user.emergencyContactPhone
    || user.emergencyContactRelationship || user.emergencyContactAddress;

  document.getElementById('cd-body').innerHTML = [

    cdSection('Account', [
      cdRow('Full Name', user.fullName),
      cdRow('Email', user.email),
      cdRow('Phone', user.phone),
      cdRow('Role', user.role),
      cdRow('Discount Type', user.discountType || 'NONE'),
      cdRow('Account Created', user.createdAt ? formatDate(user.createdAt) : null),
      cdRow('Profile Completed', user.profileCompleted ? 'Yes' : 'No')
    ]),

    cdSection('Personal Details', [
      cdRow('Gender', user.gender),
      cdRow('Date of Birth', user.dateOfBirth)
    ]),

    cdSection('Address', hasAddress ? [
      cdRow('Street Address', user.address),
      cdRow('City', user.city),
      cdRow('Province', user.province),
      cdRow('Zip Code', user.zipCode)
    ] : null, 'No address on file.'),

    cdSection('Emergency Contact', hasEmergency ? [
      cdRow('Name', user.emergencyContactName),
      cdRow('Relationship', user.emergencyContactRelationship),
      cdRow('Phone', user.emergencyContactPhone),
      cdRow('Address', user.emergencyContactAddress)
    ] : null, 'No emergency contact on file.'),

    cdSection('Security Questions', (user.securityQuestion1 || user.securityQuestion2 || user.securityQuestion3) ? [
      cdRow('Question 1', user.securityQuestion1),
      cdRow('Question 2', user.securityQuestion2),
      cdRow('Question 3', user.securityQuestion3)
    ] : null, 'Not set up. Answers are never shown here even when set, by design.'),

    cdSection('Membership', [
      cdRow('Status', memStatus),
      cdRow('Plan', memData?.plan ? MEMBERSHIP_PLANS[memData.plan]?.name : 'No plan'),
      cdRow('Joined Plan', memData?.joinedDate ? formatDate(memData.joinedDate) : null),
      cdRow('Plan Expires', memData?.expiryDate ? formatDate(memData.expiryDate) : null),
      cdRow('Suspension Reason', memOverride?.reason || null)
    ])

  ].join('');

  document.getElementById('btn-cd-edit').onclick = () => {
    closeModal('customer-details-modal');
    openCustomerModal(user);
  };

  document.getElementById('customer-details-title').textContent = `Customer Details — ${firstName}`;
  openModal('customer-details-modal');
}

// Builds one labeled section of the details view. If `rows` is falsy
// (e.g. no address on file), shows `emptyText` instead of an empty box.
function cdSection(title, rows, emptyText) {
  const visibleRows = (rows || []).filter(Boolean);
  const body = visibleRows.length
    ? `<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:0.6rem 1rem">${visibleRows.join('')}</div>`
    : `<p style="margin:0;font-size:0.8rem;color:var(--text-muted);font-style:italic">${escHtml(emptyText || 'Not provided.')}</p>`;

  return `
    <div>
      <p class="admin-subsection-title" style="margin-bottom:0.6rem">${escHtml(title)}</p>
      ${body}
    </div>`;
}

// A single label/value pair within a section. Returns '' (so it gets
// filtered out by cdSection) when there's genuinely nothing to show.
function cdRow(label, value) {
  if (value === null || value === undefined || value === '') return '';
  return `
    <div>
      <p style="margin:0 0 0.15rem;font-size:0.62rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--text-muted)">${escHtml(label)}</p>
      <p style="margin:0;font-size:0.85rem;color:var(--text-main);word-break:break-word">${escHtml(String(value))}</p>
    </div>`;
}

