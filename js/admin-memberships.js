// ============================================
// ONYX GYM — Admin Memberships (Detailed CRUD)
// Manage each customer's membership plan, status,
// dates, visits, and loyalty points in one place.
// Membership data lives in localStorage (onyx_member_data)
// with suspension overrides in onyx_membership_overrides —
// see js/member-common.js and js/api.js for the data layer.
// ============================================

let allMembershipCustomers = [];
let currentMembershipFilter = 'ALL';

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadMemberships();

  document.getElementById('memberships-search')?.addEventListener('input', () => renderMemberships());

  document.querySelectorAll('.mem-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.mem-filter-btn').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      currentMembershipFilter = btn.dataset.filter;
      renderMemberships();
    });
  });

  document.getElementById('membership-form')?.addEventListener('submit', handleMembershipSubmit);
  document.getElementById('mem-status')?.addEventListener('change', toggleSuspendReasonField);
  document.getElementById('btn-clear-membership')?.addEventListener('click', handleClearMembership);

  initModalClose();
});

// ---- Load ----

async function loadMemberships() {
  const loading = document.getElementById('memberships-loading');
  const error = document.getElementById('memberships-error');
  const wrap = document.getElementById('memberships-table-wrap');

  try {
    allMembershipCustomers = await getCustomers();
    loading.style.display = 'none';
    wrap.style.display = 'block';
    renderStats();
    renderMemberships();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load members. Is the backend running?';
  }
}

// ---- Derived row data ----

function buildMembershipRow(user) {
  const data = getMemberData(user.id);
  const effectiveStatus = getEffectiveMembershipStatus(user.id);
  const override = getMembershipOverride(user.id);
  const plan = data?.plan || null;
  const daysLeft = data?.expiryDate ? getDaysLeft(data.expiryDate) : 0;
  const isExpired = !!(data?.expiryDate && new Date(data.expiryDate) < new Date());
  return {
    user,
    data,
    plan,
    cost: plan ? MEMBERSHIP_PLANS[plan].price : 0,
    effectiveStatus, // ACTIVE | SUSPENDED | INACTIVE
    override,
    daysLeft,
    isExpired,
    visits: data?.visits ?? 0,
    loyaltyPoints: getLoyaltyPoints(user.id)
  };
}

// Human countdown string, e.g. "Expires in 12 days" / "Expired 3 days ago" / "Expires today"
function describeCountdown(expiryDate) {
  if (!expiryDate) return '';
  const diffMs = new Date(expiryDate) - new Date();
  const days = Math.ceil(diffMs / (1000 * 60 * 60 * 24));
  if (days > 1) return `Expires in ${days} days`;
  if (days === 1) return 'Expires tomorrow';
  if (days === 0) return 'Expires today';
  if (days === -1) return 'Expired yesterday';
  return `Expired ${Math.abs(days)} days ago`;
}

// Human tenure string since joining, e.g. "2 months, 3 days"
function describeTenure(joinedDate) {
  if (!joinedDate) return '—';
  const start = new Date(joinedDate);
  const now = new Date();
  let months = (now.getFullYear() - start.getFullYear()) * 12 + (now.getMonth() - start.getMonth());
  const dayDiff = now.getDate() - start.getDate();
  if (dayDiff < 0) months -= 1;
  const anchor = new Date(start);
  anchor.setMonth(anchor.getMonth() + months);
  const days = Math.max(0, Math.round((now - anchor) / (1000 * 60 * 60 * 24)));
  const parts = [];
  if (months > 0) parts.push(`${months} month${months !== 1 ? 's' : ''}`);
  parts.push(`${days} day${days !== 1 ? 's' : ''}`);
  return parts.join(', ');
}

// ---- Stats ----

function renderStats() {
  const rows = allMembershipCustomers.map(buildMembershipRow);
  const total = rows.filter(r => r.plan).length;
  const active = rows.filter(r => r.effectiveStatus === 'ACTIVE').length;
  const suspended = rows.filter(r => r.effectiveStatus === 'SUSPENDED').length;
  const none = rows.filter(r => !r.plan).length;
  const elite = rows.filter(r => r.plan === 'ELITE').length;
  const revenue = rows.reduce((sum, r) => {
    if (r.plan && r.effectiveStatus === 'ACTIVE') {
      return sum + (MEMBERSHIP_PLANS[r.plan]?.price || 0);
    }
    return sum;
  }, 0);

  document.getElementById('stat-mem-total').textContent = total;
  document.getElementById('stat-mem-active').textContent = active;
  document.getElementById('stat-mem-suspended').textContent = suspended;
  document.getElementById('stat-mem-none').textContent = none;
  document.getElementById('stat-mem-elite').textContent = elite;
  document.getElementById('stat-mem-revenue').textContent = formatMoney(revenue);
  document.getElementById('mem-stats').style.display = 'grid';
}

// ---- Render table ----

function renderMemberships() {
  const tbody = document.getElementById('memberships-tbody');
  const q = (document.getElementById('memberships-search')?.value || '').toLowerCase().trim();

  let rows = allMembershipCustomers.map(buildMembershipRow);

  if (q) {
    rows = rows.filter(r =>
      r.user.fullName.toLowerCase().includes(q) ||
      r.user.email.toLowerCase().includes(q));
  }

  if (currentMembershipFilter === 'ACTIVE' || currentMembershipFilter === 'SUSPENDED' || currentMembershipFilter === 'INACTIVE') {
    rows = rows.filter(r => r.effectiveStatus === currentMembershipFilter);
  } else if (currentMembershipFilter === 'STANDARD' || currentMembershipFilter === 'ELITE') {
    rows = rows.filter(r => r.plan === currentMembershipFilter);
  }

  if (rows.length === 0) {
    tbody.innerHTML = `<tr><td colspan="9" class="admin-empty">No members found.</td></tr>`;
    return;
  }

  const statusStyles = {
    ACTIVE:     'background:rgba(0,255,100,0.12);color:#00cc66',
    SUSPENDED:  'background:rgba(255,50,50,0.12);color:#ff5555',
    INACTIVE:   'background:rgba(255,255,255,0.06);color:var(--text-muted)'
  };

  tbody.innerHTML = rows.map(r => {
    const { user, plan, effectiveStatus, override, daysLeft, isExpired, cost } = r;
    const firstName = user.fullName.split(' ')[0];
    const initial = firstName.charAt(0).toUpperCase();
    const planLabel = plan ? MEMBERSHIP_PLANS[plan].name : '—';
    const costLabel = plan ? `${formatMoney(cost)}/mo` : '—';
    const statusStyle = statusStyles[effectiveStatus] || statusStyles.INACTIVE;
    const suspendTip = override ? ` title="Suspended: ${escHtml(override.reason || 'No reason given')}"` : '';
    const statusBadge = `<span style="font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;${statusStyle}">${effectiveStatus}</span>`;
    const joinedCell = r.data?.joinedDate ? formatDate(r.data.joinedDate).split(',')[0] : '—';

    let expiryCell = '—';
    if (r.data?.expiryDate) {
      const dateLabel = formatDate(r.data.expiryDate).split(',')[0];
      let countdownColor = 'var(--text-muted)';
      if (effectiveStatus === 'ACTIVE') {
        if (isExpired) countdownColor = '#ff5555';
        else if (daysLeft <= 7) countdownColor = '#ffaa44';
      }
      const countdownLabel = effectiveStatus === 'ACTIVE' || isExpired ? describeCountdown(r.data.expiryDate) : '';
      expiryCell = `${dateLabel}${countdownLabel ? `<br/><span style="font-size:0.68rem;color:${countdownColor}">${countdownLabel}</span>` : ''}`;
    }

    const quickAction = effectiveStatus === 'SUSPENDED'
      ? `<button class="admin-btn admin-btn--sm" onclick="quickUnsuspend(${user.id}, '${escJs(user.fullName)}')">Unsuspend</button>`
      : (effectiveStatus === 'ACTIVE'
        ? `<button class="admin-btn admin-btn--danger admin-btn--sm" onclick="quickSuspend(${user.id}, '${escJs(user.fullName)}')">Suspend</button>`
        : '');

    return `
      <tr>
        <td>
          <div style="display:flex;align-items:center;gap:0.5rem">
            <span style="width:1.75rem;height:1.75rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:0.7rem;font-weight:800;flex-shrink:0">${initial}</span>
            <div style="min-width:0">
              <strong style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:160px">${escHtml(user.fullName)}</strong>
              <span style="font-size:0.7rem;color:var(--text-muted)">${escHtml(user.email)}</span>
            </div>
          </div>
        </td>
        <td>${escHtml(planLabel)}</td>
        <td>${costLabel}</td>
        <td${suspendTip}>${statusBadge}</td>
        <td>${joinedCell}</td>
        <td>${expiryCell}</td>
        <td>${r.visits}</td>
        <td>${r.loyaltyPoints}</td>
        <td>
          <div class="admin-table-actions">
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="openMembershipModal(${user.id})">Manage</button>
            ${quickAction}
          </div>
        </td>
      </tr>
    `;
  }).join('');
}

// ---- Quick suspend / unsuspend from table row ----

function quickSuspend(userId, fullName) {
  const reason = prompt(`Reason for suspending ${fullName}'s membership (optional):`, '');
  if (reason === null) return; // cancelled
  suspendMembership(userId, reason);
  logMembershipAudit('SUSPEND_MEMBERSHIP', `Suspended membership for ${fullName} (#${userId}).`);
  showMsg(document.getElementById('memberships-msg'), `Membership for "${fullName}" has been suspended.`, 'success');
  renderStats();
  renderMemberships();
}

function quickUnsuspend(userId, fullName) {
  if (!confirm(`Restore membership for "${fullName}"?`)) return;
  unsuspendMembership(userId);
  logMembershipAudit('UNSUSPEND_MEMBERSHIP', `Restored membership for ${fullName} (#${userId}).`);
  showMsg(document.getElementById('memberships-msg'), `Membership for "${fullName}" has been restored.`, 'success');
  renderStats();
  renderMemberships();
}

// ---- Detailed Manage modal ----

function openMembershipModal(userId) {
  const user = allMembershipCustomers.find(u => u.id === userId);
  if (!user) return;
  const data = getMemberData(userId) || {};
  const override = getMembershipOverride(userId);
  const effectiveStatus = getEffectiveMembershipStatus(userId);

  const firstName = user.fullName.split(' ')[0];
  document.getElementById('mem-modal-avatar').textContent = firstName.charAt(0).toUpperCase();
  document.getElementById('mem-modal-name').textContent = user.fullName;
  document.getElementById('mem-modal-email').textContent = user.email;
  document.getElementById('mem-modal-id').textContent = formatMemberId(user.id);

  // ── Read-only detail grid ──
  const grid = document.getElementById('mem-detail-grid');
  if (data.plan) {
    const plan = MEMBERSHIP_PLANS[data.plan];
    const isExpired = data.expiryDate && new Date(data.expiryDate) < new Date();
    const daysLeft = data.expiryDate ? getDaysLeft(data.expiryDate) : 0;
    let countdownColor = 'var(--text-main)';
    if (effectiveStatus === 'ACTIVE') {
      if (isExpired) countdownColor = '#ff5555';
      else if (daysLeft <= 7) countdownColor = '#ffaa44';
      else countdownColor = '#00cc66';
    }

    grid.innerHTML = [
      detailCard('Plan', plan.name.toUpperCase(), null),
      detailCard('Monthly Cost', formatMoney(plan.price), null),
      detailCard('Member Since', formatDisplayDate(data.joinedDate), describeTenure(data.joinedDate) + ' as a member'),
      detailCard('Renews / Expires', formatDisplayDate(data.expiryDate), effectiveStatus === 'ACTIVE' || isExpired ? describeCountdown(data.expiryDate) : null, countdownColor),
      detailCard('Visit Count', String(data.visits ?? 0), 'lifetime check-ins'),
      detailCard('Loyalty Points', String(getLoyaltyPoints(userId)), 'earned to date')
    ].join('');
  } else {
    grid.innerHTML = `
      <div style="grid-column:1/-1;font-size:0.82rem;color:var(--text-muted);padding:0.85rem 1rem;background:rgba(255,255,255,0.02);border:1px dashed var(--border);border-radius:var(--radius-sm)">
        This member hasn't activated a plan yet. Choose a plan below to create one — the join date defaults to today and the expiry to 30 days out, both of which you can override.
      </div>`;
  }

  const suspendNotice = document.getElementById('mem-suspend-notice');
  if (override) {
    suspendNotice.style.display = 'block';
    suspendNotice.innerHTML = `<strong>Suspended</strong> on ${formatDisplayDate(override.suspendedAt)}${override.reason ? ` — "${escHtml(override.reason)}"` : ' (no reason given)'}.`;
  } else {
    suspendNotice.style.display = 'none';
    suspendNotice.innerHTML = '';
  }

  // ── Editable fields ──
  document.getElementById('mem-user-id').value = userId;
  document.getElementById('mem-plan').value = data.plan || '';
  document.getElementById('mem-status').value = effectiveStatus === 'SUSPENDED' ? 'SUSPENDED' : (data.status || 'INACTIVE');
  document.getElementById('mem-joined').value = toDateInputValue(data.joinedDate);
  document.getElementById('mem-expiry').value = toDateInputValue(data.expiryDate);
  document.getElementById('mem-visits').value = data.visits ?? 0;
  document.getElementById('mem-loyalty').value = getLoyaltyPoints(userId);
  document.getElementById('mem-suspend-reason').value = override?.reason || '';

  document.getElementById('membership-modal-msg').textContent = '';
  document.getElementById('membership-modal-msg').className = 'admin-msg';

  toggleSuspendReasonField();
  document.getElementById('membership-modal-title').textContent = `Manage Membership — ${firstName}`;
  openModal('membership-modal');
}

// Small read-only stat tile for the detail grid.
function detailCard(label, value, sublabel, valueColor) {
  return `
    <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-sm);padding:0.7rem 0.85rem">
      <p style="margin:0 0 0.3rem;font-size:0.62rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--text-muted)">${escHtml(label)}</p>
      <p style="margin:0;font-size:0.92rem;font-weight:700;${valueColor ? `color:${valueColor}` : ''}">${escHtml(value)}</p>
      ${sublabel ? `<p style="margin:0.2rem 0 0;font-size:0.68rem;color:var(--text-muted)">${escHtml(sublabel)}</p>` : ''}
    </div>`;
}

function toggleSuspendReasonField() {
  const isSuspended = document.getElementById('mem-status').value === 'SUSPENDED';
  document.getElementById('mem-suspend-reason-field').style.display = isSuspended ? 'block' : 'none';
}

function handleMembershipSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('membership-modal-msg');
  const userId = document.getElementById('mem-user-id').value;
  const user = allMembershipCustomers.find(u => String(u.id) === String(userId));
  const planId = document.getElementById('mem-plan').value || null;
  const status = document.getElementById('mem-status').value;
  const joined = document.getElementById('mem-joined').value;
  const expiry = document.getElementById('mem-expiry').value;
  const visits = Math.max(0, parseInt(document.getElementById('mem-visits').value, 10) || 0);
  const loyalty = Math.max(0, parseInt(document.getElementById('mem-loyalty').value, 10) || 0);
  const reason = document.getElementById('mem-suspend-reason').value.trim();

  if (planId && !expiry) {
    showMsg(msg, 'Please set an expiry date for an active plan.', 'error');
    return;
  }

  const existing = getMemberData(userId) || {};

  if (planId) {
    saveMemberData(userId, {
      plan: planId,
      status: status === 'SUSPENDED' ? 'ACTIVE' : status, // underlying plan status; suspension is tracked via override
      joinedDate: joined ? new Date(joined).toISOString() : (existing.joinedDate || new Date().toISOString()),
      expiryDate: expiry ? new Date(expiry).toISOString() : existing.expiryDate,
      visits
    });
  } else {
    // No plan selected — clear plan but keep the record tidy.
    saveMemberData(userId, {
      plan: null,
      status: 'INACTIVE',
      visits
    });
  }

  saveMemberData(userId, { loyaltyPoints: loyalty });

  if (status === 'SUSPENDED') {
    suspendMembership(userId, reason);
  } else {
    unsuspendMembership(userId);
  }

  logMembershipAudit('UPDATE_MEMBERSHIP', `Updated membership for ${user?.fullName || '#' + userId}: plan=${planId || 'NONE'}, status=${status}, visits=${visits}, loyalty=${loyalty}.`);

  closeModal('membership-modal');
  showMsg(document.getElementById('memberships-msg'), `Membership for "${user?.fullName || 'member'}" saved.`, 'success');
  renderStats();
  renderMemberships();
}

function handleClearMembership() {
  const userId = document.getElementById('mem-user-id').value;
  const user = allMembershipCustomers.find(u => String(u.id) === String(userId));
  const name = user?.fullName || `Member #${userId}`;
  if (!confirm(`Remove ${name}'s membership entirely? This clears their plan, dates, and visit history (loyalty points are kept). This cannot be undone.`)) return;

  saveMemberData(userId, {
    plan: null,
    status: 'INACTIVE',
    joinedDate: null,
    expiryDate: null,
    visits: 0
  });
  unsuspendMembership(userId);

  logMembershipAudit('DELETE_MEMBERSHIP', `Removed membership for ${name} (#${userId}).`);

  closeModal('membership-modal');
  showMsg(document.getElementById('memberships-msg'), `Membership for "${name}" has been removed.`, 'success');
  renderStats();
  renderMemberships();
}

// ---- Helpers ----

function toDateInputValue(isoString) {
  if (!isoString) return '';
  const d = new Date(isoString);
  if (isNaN(d.getTime())) return '';
  const pad = n => String(n).padStart(2, '0');
  return `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
}

function logMembershipAudit(action, description) {
  apiFetch('/audit-logs', {
    method: 'POST',
    body: JSON.stringify({ action, description })
  }).catch(() => {});
}
