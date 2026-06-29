// ============================================
// ONYX GYM — Admin Refunds
// Review and resolve member refund requests
// ============================================

let currentFilter = 'all';
let allRefunds = [];
let allUsersMap = {};

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireAdmin()) return;

  await loadRefunds();

  document.querySelectorAll('.refund-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.refund-filter-btn').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      currentFilter = btn.dataset.filter;
      renderRefunds();
    });
  });

  document.getElementById('btn-refresh-refunds')?.addEventListener('click', loadRefunds);

  // Confirm resolve button
  document.getElementById('btn-confirm-resolve')?.addEventListener('click', confirmResolve);

  initModalClose();
});

async function loadRefunds() {
  // Load all refunds from localStorage + build user map for names
  allRefunds = getRefunds();

  try {
    const users = await getAllUsers().catch(() => []);
    allUsersMap = Object.fromEntries(users.map(u => [String(u.id), u]));
  } catch {}

  renderRefunds();
}

function renderRefunds() {
  const list = document.getElementById('refunds-list');
  const empty = document.getElementById('refunds-empty');

  let refunds = [...allRefunds].sort((a, b) => new Date(b.submittedAt) - new Date(a.submittedAt));

  if (currentFilter !== 'all') {
    refunds = refunds.filter(r => r.status === currentFilter);
  }

  if (refunds.length === 0) {
    list.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';

  const STATUS_STYLE = {
    PENDING:  'background:rgba(255,200,0,0.12);color:#ffcc00',
    APPROVED: 'background:rgba(0,255,100,0.12);color:#00cc66',
    REJECTED: 'background:rgba(255,50,50,0.12);color:#ff5555'
  };

  list.innerHTML = refunds.map(r => {
    const user = allUsersMap[String(r.userId)];
    const userName = user ? escHtml(user.fullName) : `User #${r.userId}`;
    const userEmail = user ? `<span style="color:var(--text-muted);font-weight:400"> · ${escHtml(user.email)}</span>` : '';
    const statusStyle = STATUS_STYLE[r.status] || STATUS_STYLE.PENDING;
    const badge = `<span style="font-size:0.65rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;${statusStyle}">${r.status}</span>`;

    const submittedDate = new Date(r.submittedAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
    const resolvedLine = r.resolvedAt
      ? `<p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Resolved: ${new Date(r.resolvedAt).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })}</p>`
      : '';
    const adminNote = r.adminNote
      ? `<div style="margin-top:0.75rem;padding:0.6rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid rgba(204,255,0,0.5);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.78rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Your note:</strong> ${escHtml(r.adminNote)}</div>`
      : '';
    const amountLine = r.orderTotal
      ? `<p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Order total: ₱${Number(r.orderTotal).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</p>`
      : '';

    const actionBtns = r.status === 'PENDING'
      ? `<div style="display:flex;gap:0.5rem;flex-shrink:0">
           <button class="admin-btn admin-btn--sm" style="background:rgba(0,255,100,0.15);color:#00cc66;border-color:rgba(0,255,100,0.3)"
             onclick="openResolveModal('${escJs(r.id)}', 'APPROVED', 'Order #${r.orderId} — ${user ? escJs(user.fullName) : 'User #' + r.userId}')">
             Approve
           </button>
           <button class="admin-btn admin-btn--danger admin-btn--sm"
             onclick="openResolveModal('${escJs(r.id)}', 'REJECTED', 'Order #${r.orderId} — ${user ? escJs(user.fullName) : 'User #' + r.userId}')">
             Reject
           </button>
         </div>`
      : `<div style="flex-shrink:0;font-size:0.72rem;color:var(--text-muted);white-space:nowrap">
           ${r.status === 'APPROVED' ? '✓ Approved' : '✕ Rejected'}
         </div>`;

    return `
      <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
          <div style="flex:1;min-width:220px">
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.3rem;flex-wrap:wrap">
              <strong style="font-size:0.875rem">Order #${r.orderId}</strong>
              ${badge}
            </div>
            <p style="margin:0;font-size:0.8rem">${userName}${userEmail}</p>
            ${amountLine}
            <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Submitted: ${submittedDate}</p>
            ${resolvedLine}
          </div>
          ${actionBtns}
        </div>
        <div style="margin-top:0.85rem;padding:0.7rem 0.9rem;background:rgba(255,255,255,0.025);border-radius:var(--radius-sm)">
          <p style="margin:0;font-size:0.8rem;color:var(--text-muted);margin-bottom:0.2rem;text-transform:uppercase;letter-spacing:0.06em;font-size:0.65rem">Member's reason</p>
          <p style="margin:0;font-size:0.82rem;white-space:pre-wrap">${escHtml(r.reason)}</p>
          ${r.imageDataUrl ? `<div style="margin-top:0.75rem"><p style="margin:0 0 0.35rem;font-size:0.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.06em">Supporting Photo</p><img src="${r.imageDataUrl}" alt="Refund proof" style="max-width:100%;max-height:220px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover;cursor:pointer" onclick="window.open(this.src,'_blank')" title="Click to open full size" /></div>` : `<p style="margin:0.5rem 0 0;font-size:0.72rem;color:#ff5555">⚠ No photo attached</p>`}
        </div>
        ${adminNote}
      </div>`;
  }).join('');
}

function openResolveModal(refundId, action, summary) {
  document.getElementById('resolve-refund-id').value = refundId;
  document.getElementById('resolve-action').value = action;
  document.getElementById('resolve-summary').textContent = summary;
  document.getElementById('resolve-note').value = '';
  document.getElementById('resolve-msg').textContent = '';

  const confirmBtn = document.getElementById('btn-confirm-resolve');
  if (action === 'APPROVED') {
    confirmBtn.textContent = '✓ Approve Refund';
    confirmBtn.style.cssText = 'background:rgba(0,255,100,0.2);color:#00cc66;border-color:rgba(0,255,100,0.4)';
    document.getElementById('resolve-modal-title').textContent = 'Approve Refund';
  } else {
    confirmBtn.textContent = '✕ Reject Refund';
    confirmBtn.style.cssText = '';
    confirmBtn.className = 'admin-btn admin-btn--danger';
    document.getElementById('resolve-modal-title').textContent = 'Reject Refund';
  }

  openModal('refund-resolve-modal');
}

function confirmResolve() {
  const refundId = document.getElementById('resolve-refund-id').value;
  const action = document.getElementById('resolve-action').value;
  const note = document.getElementById('resolve-note').value.trim();
  const msgEl = document.getElementById('resolve-msg');

  const result = updateRefundStatus(refundId, action, note);
  if (!result) {
    msgEl.textContent = 'Failed to update refund. Please try again.';
    msgEl.style.color = '#ff5555';
    return;
  }

  // ── Push notification to the customer ──
  if (result.userId && typeof notifyRefundStatus === 'function') {
    notifyRefundStatus(result.userId, refundId, action, note);
  }

  // Refresh local list
  allRefunds = getRefunds();
  closeModal('refund-resolve-modal');
  renderRefunds();

  const msg = document.getElementById('refunds-msg');
  showMsg(msg, `Refund ${action === 'APPROVED' ? 'approved' : 'rejected'} for Order #${result.orderId}.`, 'success');
}
