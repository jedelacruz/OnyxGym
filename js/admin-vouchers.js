// ============================================
// ONYX GYM — Admin Vouchers (CRUD Discount Codes)
// ============================================

let allVouchers = [];

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadVouchers();
  document.getElementById('btn-add-voucher')?.addEventListener('click', () => openVoucherModal());
  document.getElementById('voucher-form')?.addEventListener('submit', handleVoucherSubmit);
  document.getElementById('voucher-search')?.addEventListener('input', filterVouchers);
  document.getElementById('voucher-status-filter')?.addEventListener('change', filterVouchers);
  document.getElementById('voucher-code-input')?.addEventListener('input', e => {
    e.target.value = e.target.value.toUpperCase();
  });
  initModalClose();
});

async function loadVouchers() {
  const loading = document.getElementById('voucher-loading');
  const error = document.getElementById('voucher-error');
  const wrap = document.getElementById('voucher-table-wrap');

  try {
    allVouchers = await getAllVouchers();
    loading.style.display = 'none';
    wrap.style.display = 'block';
    renderStats();
    filterVouchers();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load vouchers. Is the backend running?';
  }
}

function voucherStatus(v) {
  if (v.isActive === false) return 'inactive';
  if (v.expiresAt && new Date(v.expiresAt) < new Date()) return 'expired';
  if (v.usageLimit != null && (v.timesUsed ?? 0) >= v.usageLimit) return 'exhausted';
  return 'active';
}

function renderStats() {
  const statsEl = document.getElementById('voucher-stats');
  if (!statsEl) return;

  const total = allVouchers.length;
  const active = allVouchers.filter(v => voucherStatus(v) === 'active').length;
  const inactive = total - active;
  const redemptions = allVouchers.reduce((sum, v) => sum + (v.timesUsed || 0), 0);

  document.getElementById('stat-total').textContent = total;
  document.getElementById('stat-active').textContent = active;
  document.getElementById('stat-inactive').textContent = inactive;
  document.getElementById('stat-redemptions').textContent = redemptions.toLocaleString('en-PH');
  statsEl.style.display = 'grid';
}

function filterVouchers() {
  const query = (document.getElementById('voucher-search')?.value || '').toLowerCase().trim();
  const statusFilter = document.getElementById('voucher-status-filter')?.value || '';

  let filtered = allVouchers;

  if (statusFilter) filtered = filtered.filter(v => voucherStatus(v) === statusFilter);

  if (query) {
    filtered = filtered.filter(v =>
      v.code.toLowerCase().includes(query) ||
      (v.description || '').toLowerCase().includes(query));
  }

  renderVouchers(filtered);
}

function formatDiscount(v) {
  return v.discountType === 'PERCENT' ? `${v.value}%` : formatMoney(v.value);
}

function statusBadge(status) {
  const map = {
    active: { cls: 'admin-badge--active', label: 'Active' },
    inactive: { cls: 'admin-badge--inactive', label: 'Inactive' },
    expired: { cls: 'admin-badge--inactive', label: 'Expired' },
    exhausted: { cls: 'admin-badge--inactive', label: 'Limit Reached' }
  };
  const info = map[status] || map.inactive;
  return `<span class="admin-badge ${info.cls}">${info.label}</span>`;
}

function renderVouchers(filtered) {
  const tbody = document.getElementById('voucher-tbody');
  const countEl = document.getElementById('voucher-count');

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="7" class="admin-empty">No vouchers match the current filters.</td></tr>`;
    countEl.style.display = 'none';
    return;
  }

  countEl.textContent = `Showing ${filtered.length} of ${allVouchers.length} voucher${allVouchers.length !== 1 ? 's' : ''}`;
  countEl.style.display = 'block';

  tbody.innerHTML = filtered.map(v => {
    const status = voucherStatus(v);
    const usageText = v.usageLimit != null
      ? `${v.timesUsed ?? 0} / ${v.usageLimit}`
      : `${v.timesUsed ?? 0} (unlimited)`;

    return `
      <tr>
        <td>
          <strong style="letter-spacing:0.05em">${escHtml(v.code)}</strong>
          ${v.description ? `<p style="margin:0.15rem 0 0;font-size:0.7rem;color:var(--text-muted);max-width:220px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">${escHtml(v.description)}</p>` : ''}
        </td>
        <td><strong>${formatDiscount(v)}</strong>${v.maxDiscount ? `<p style="margin:0.15rem 0 0;font-size:0.7rem;color:var(--text-muted)">Cap: ${formatMoney(v.maxDiscount)}</p>` : ''}</td>
        <td style="font-size:0.8rem;color:var(--text-muted)">${v.minOrderAmount ? formatMoney(v.minOrderAmount) : '—'}</td>
        <td style="font-size:0.8rem">${usageText}</td>
        <td style="font-size:0.8rem;color:var(--text-muted)">${v.expiresAt ? formatDate(v.expiresAt).split(',')[0] : 'No expiry'}</td>
        <td>${statusBadge(status)}</td>
        <td>
          <div class="admin-table-actions">
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="editVoucher(${v.id})">Edit</button>
            <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="removeVoucher(${v.id}, '${escJs(v.code)}')">Delete</button>
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

function openVoucherModal(voucher = null) {
  const title = document.getElementById('voucher-modal-title');
  document.getElementById('voucher-id').value = voucher ? voucher.id : '';
  document.getElementById('voucher-code-input').value = voucher ? voucher.code : '';
  document.getElementById('voucher-description').value = voucher ? (voucher.description || '') : '';
  document.getElementById('voucher-discount-type').value = voucher ? voucher.discountType : 'PERCENT';
  document.getElementById('voucher-value').value = voucher ? voucher.value : '';
  document.getElementById('voucher-max-discount').value = voucher?.maxDiscount ?? '';
  document.getElementById('voucher-min-order').value = voucher?.minOrderAmount ?? '';
  document.getElementById('voucher-usage-limit').value = voucher?.usageLimit ?? '';
  document.getElementById('voucher-expires').value = voucher?.expiresAt ? voucher.expiresAt.split('T')[0] : '';
  document.getElementById('voucher-active').value = voucher ? String(voucher.isActive) : 'true';

  // Code can only be set on create; editing it on an in-use voucher could orphan the code on past orders.
  document.getElementById('voucher-code-input').disabled = !!voucher;

  title.textContent = voucher ? 'Edit Voucher' : 'Create Voucher';
  openModal('voucher-modal');
}

function editVoucher(id) {
  const voucher = allVouchers.find(v => v.id === id);
  if (voucher) openVoucherModal(voucher);
}

async function handleVoucherSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('voucher-msg');
  const id = document.getElementById('voucher-id').value;

  const expiresDate = document.getElementById('voucher-expires').value;
  const data = {
    code: document.getElementById('voucher-code-input').value.trim().toUpperCase(),
    description: document.getElementById('voucher-description').value.trim(),
    discountType: document.getElementById('voucher-discount-type').value,
    value: parseFloat(document.getElementById('voucher-value').value),
    maxDiscount: document.getElementById('voucher-max-discount').value
      ? parseFloat(document.getElementById('voucher-max-discount').value) : null,
    minOrderAmount: document.getElementById('voucher-min-order').value
      ? parseFloat(document.getElementById('voucher-min-order').value) : null,
    usageLimit: document.getElementById('voucher-usage-limit').value
      ? parseInt(document.getElementById('voucher-usage-limit').value, 10) : null,
    expiresAt: expiresDate ? new Date(expiresDate + 'T23:59:59').toISOString() : null,
    isActive: document.getElementById('voucher-active').value === 'true'
  };

  if (data.discountType === 'PERCENT' && data.value > 100) {
    showMsg(msg, 'Percent discount cannot exceed 100.', 'error');
    return;
  }

  try {
    if (id) {
      await updateVoucher(id, data);
      showMsg(msg, 'Voucher updated successfully.', 'success');
    } else {
      await createVoucher(data);
      showMsg(msg, 'Voucher created successfully.', 'success');
    }
    closeModal('voucher-modal');
    await loadVouchers();
  } catch (err) {
    showMsg(msg, 'Failed to save voucher. ' + (err.message || ''), 'error');
  }
}

async function removeVoucher(id, code) {
  if (!confirm(`Delete voucher "${code}"? This cannot be undone.`)) return;
  const msg = document.getElementById('voucher-msg');
  try {
    await deleteVoucher(id);
    showMsg(msg, `Voucher "${code}" deleted.`, 'success');
    await loadVouchers();
  } catch (err) {
    showMsg(msg, 'Failed to delete voucher. ' + (err.message || ''), 'error');
  }
}
