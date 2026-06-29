// ============================================
// ONYX GYM — Member Refund Requests
// ============================================

const STATUS_COLORS = {
  PENDING:  { bg: 'rgba(255,200,0,0.12)',  color: '#ffcc00' },
  APPROVED: { bg: 'rgba(0,255,100,0.12)',  color: '#00cc66' },
  REJECTED: { bg: 'rgba(255,50,50,0.12)',  color: '#ff5555' }
};

let refundImageDataUrl = null;

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const user = getUser();

  // Load user's orders into the select
  await loadOrderSelect(user);

  // Render existing refund requests
  renderRefundList(user.id);

  // Image upload preview
  const imageInput = document.getElementById('refund-image');
  const previewWrap = document.getElementById('refund-image-preview');
  const thumb = document.getElementById('refund-image-thumb');
  const removeBtn = document.getElementById('btn-remove-refund-image');

  imageInput?.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (!file) { refundImageDataUrl = null; previewWrap.style.display = 'none'; return; }
    if (!file.type.startsWith('image/')) {
      showRefundMsg(document.getElementById('refund-submit-msg'), 'Please select a valid image file.', 'error');
      imageInput.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      showRefundMsg(document.getElementById('refund-submit-msg'), 'Image must be under 5 MB.', 'error');
      imageInput.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      refundImageDataUrl = e.target.result;
      thumb.src = refundImageDataUrl;
      previewWrap.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });

  removeBtn?.addEventListener('click', () => {
    refundImageDataUrl = null;
    imageInput.value = '';
    previewWrap.style.display = 'none';
    thumb.src = '';
  });

  document.getElementById('btn-submit-refund')?.addEventListener('click', () => {
    handleSubmitRefund(user);
  });
});

async function loadOrderSelect(user) {
  const select = document.getElementById('refund-order-id');
  if (!select) return;

  try {
    const orders = await getMyOrders();
    if (!orders || orders.length === 0) {
      select.innerHTML = '<option value="">No orders found</option>';
      return;
    }
    const sorted = [...orders].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
    select.innerHTML = '<option value="">— Select an order —</option>' +
      sorted.map(o => {
        const date = new Date(o.createdAt).toLocaleDateString('en-PH', {
          year: 'numeric', month: 'short', day: 'numeric'
        });
        const amount = '₱' + Number(o.totalAmount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 });
        return `<option value="${o.id}" data-total="${o.totalAmount || 0}" data-status="${o.status}">#${o.id} — ${date} — ${amount} (${o.status})</option>`;
      }).join('');
  } catch (e) {
    select.innerHTML = '<option value="">Failed to load orders</option>';
  }
}

function handleSubmitRefund(user) {
  const msgEl = document.getElementById('refund-submit-msg');
  const select = document.getElementById('refund-order-id');
  const reasonEl = document.getElementById('refund-reason');
  const orderId = select.value;
  const reason = reasonEl.value.trim();

  if (!orderId) {
    showRefundMsg(msgEl, 'Please select an order.', 'error');
    return;
  }
  if (!reason || reason.length < 10) {
    showRefundMsg(msgEl, 'Please provide a reason (at least 10 characters).', 'error');
    return;
  }

  // Require photo proof
  if (!refundImageDataUrl) {
    showRefundMsg(msgEl, 'Please attach a supporting photo as proof (e.g. damaged item, wrong shipment).', 'error');
    return;
  }

  // Check if a refund already exists for this order
  const existing = getRefundsForUser(user.id).find(r => String(r.orderId) === String(orderId));
  if (existing) {
    showRefundMsg(msgEl, `A refund request for Order #${orderId} already exists (${existing.status}).`, 'error');
    return;
  }

  const selectedOption = select.options[select.selectedIndex];
  const orderTotal = parseFloat(selectedOption?.dataset?.total || 0);

  submitRefundRequest(user.id, orderId, reason, orderTotal, refundImageDataUrl);
  showRefundMsg(msgEl, `✓ Refund request for Order #${orderId} submitted. We'll review it within 2–3 business days.`, 'success');

  // Reset form
  select.value = '';
  reasonEl.value = '';
  refundImageDataUrl = null;
  const imageInput = document.getElementById('refund-image');
  if (imageInput) imageInput.value = '';
  const previewWrap = document.getElementById('refund-image-preview');
  const thumb = document.getElementById('refund-image-thumb');
  if (previewWrap) previewWrap.style.display = 'none';
  if (thumb) thumb.src = '';

  // Re-render list
  renderRefundList(user.id);
}

function renderRefundList(userId) {
  const container = document.getElementById('refund-list');
  if (!container) return;

  const refunds = getRefundsForUser(userId);

  if (refunds.length === 0) {
    container.innerHTML = `
      <div style="text-align:center;padding:2.5rem 1rem;color:var(--text-muted)">
        <p style="font-size:1.5rem;margin:0 0 0.5rem">↩️</p>
        <p style="margin:0;font-size:0.875rem">No refund requests yet.</p>
      </div>`;
    return;
  }

  container.innerHTML = refunds.map(r => {
    const sc = STATUS_COLORS[r.status] || STATUS_COLORS.PENDING;
    const badge = `<span style="background:${sc.bg};color:${sc.color};font-size:0.65rem;font-weight:700;padding:0.15rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">${r.status}</span>`;
    const date = new Date(r.submittedAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
    const resolvedLine = r.resolvedAt
      ? `<p style="margin:0.35rem 0 0;font-size:0.75rem;color:var(--text-muted)">Resolved: ${new Date(r.resolvedAt).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })}</p>`
      : '';
    const adminNote = r.adminNote
      ? `<div style="margin-top:0.75rem;padding:0.65rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid var(--accent);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.8rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Admin note:</strong> ${memberEscHtml(r.adminNote)}</div>`
      : '';
    const amount = r.orderTotal
      ? `<p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Order total: ₱${Number(r.orderTotal).toLocaleString('en-PH', { minimumFractionDigits: 2 })}</p>`
      : '';
    const photoLine = r.imageDataUrl
      ? `<div style="margin-top:0.75rem"><p style="margin:0 0 0.35rem;font-size:0.72rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.06em">Supporting Photo</p><img src="${r.imageDataUrl}" alt="Refund proof photo" style="max-width:100%;max-height:200px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover;cursor:pointer" onclick="window.open(this.src,'_blank')" title="Click to view full size" /></div>`
      : '';

    return `
      <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem;margin-bottom:0.75rem">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0.5rem">
          <div>
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.25rem">
              <strong style="font-size:0.875rem">Order #${r.orderId}</strong>
              ${badge}
            </div>
            <p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Submitted: ${date}</p>
            ${resolvedLine}
            ${amount}
          </div>
        </div>
        <p style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap">${memberEscHtml(r.reason)}</p>
        ${photoLine}
        ${adminNote}
      </div>`;
  }).join('');
}

function showRefundMsg(el, text, type) {
  if (!el) return;
  el.textContent = text;
  el.style.color = type === 'error' ? '#ff5555' : '#00cc66';
  if (type === 'success') {
    setTimeout(() => { el.textContent = ''; }, 6000);
  }
}
