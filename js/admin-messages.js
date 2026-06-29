// ============================================
// ONYX GYM — Admin Contact Messages
// Dedicated page for contact form submissions
// ============================================

const CONTACT_MSGS_KEY = 'onyx_contact_messages';
let currentFilter = 'all';

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;

  renderMessages();

  // Filter pills
  document.querySelectorAll('.msg-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.msg-filter-btn').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      currentFilter = btn.dataset.filter;
      renderMessages();
    });
  });

  document.getElementById('btn-refresh-msgs')?.addEventListener('click', renderMessages);
  document.getElementById('btn-mark-all-read')?.addEventListener('click', markAllRead);
  document.getElementById('btn-confirm-reply')?.addEventListener('click', confirmReply);

  initModalClose();
});

function getMessages() {
  try { return JSON.parse(localStorage.getItem(CONTACT_MSGS_KEY) || '[]'); } catch { return []; }
}

function saveMessages(msgs) {
  localStorage.setItem(CONTACT_MSGS_KEY, JSON.stringify(msgs));
}

function renderMessages() {
  const list = document.getElementById('msgs-list');
  const empty = document.getElementById('msgs-empty');
  const summary = document.getElementById('msgs-summary');

  const all = getMessages();
  const unreadCount = all.filter(m => m.status === 'UNREAD').length;

  summary.textContent = `${all.length} total message${all.length !== 1 ? 's' : ''} · ${unreadCount} unread`;

  let msgs = [...all];
  if (currentFilter === 'UNREAD') msgs = msgs.filter(m => m.status === 'UNREAD');
  if (currentFilter === 'READ')   msgs = msgs.filter(m => m.status !== 'UNREAD');

  if (msgs.length === 0) {
    list.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';

  list.innerHTML = msgs.map((m, filteredIdx) => {
    // We need the real index in the full array for mutations
    const realIdx = all.indexOf(m);
    const isUnread = m.status === 'UNREAD';
    const isAlert = !!m.isSecurityAlert;
    const date = new Date(m.sentAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });

    const unreadBadge = isUnread
      ? `<span style="background:rgba(204,255,0,0.15);color:var(--accent);font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">New</span>`
      : '';

    const alertBadge = isAlert
      ? `<span style="background:rgba(255,80,80,0.15);color:#ff8080;font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">⚠ Security Alert</span>`
      : '';

    const adminNote = m.adminNote
      ? `<div style="margin-top:0.75rem;padding:0.6rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid rgba(204,255,0,0.5);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.78rem;color:var(--text-muted)">
           <strong style="color:var(--text-main)">Admin note:</strong> ${escHtml(m.adminNote)}
         </div>`
      : '';

    return `
      <div style="background:rgba(${isAlert ? '255,80,80' : '255,255,255'},${isUnread ? (isAlert ? '0.06' : '0.04') : '0.02'});border:1px solid ${isAlert ? 'rgba(255,80,80,0.3)' : (isUnread ? 'rgba(204,255,0,0.25)' : 'var(--border)')};border-radius:var(--radius-sm);padding:1.25rem">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
          <div style="flex:1;min-width:200px">
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.3rem;flex-wrap:wrap">
              <strong style="font-size:0.875rem">${escHtml(m.name)}</strong>
              ${alertBadge}
              ${unreadBadge}
            </div>
            <p style="margin:0;font-size:0.78rem;color:var(--text-muted)">${escHtml(m.email)}</p>
            <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">${date}</p>
          </div>
          <div style="display:flex;gap:0.5rem;flex-shrink:0;flex-wrap:wrap">
            <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="openReplyModal(${realIdx})">Note / Reply</button>
            ${isUnread ? `<button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="markRead(${realIdx})">Mark Read</button>` : ''}
            <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="deleteMsg(${realIdx})">Delete</button>
          </div>
        </div>
        <div style="margin-top:0.85rem;padding:0.7rem 0.9rem;background:rgba(255,255,255,0.025);border-radius:var(--radius-sm)">
          <p style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap">${escHtml(m.message)}</p>
        </div>
        ${adminNote}
      </div>`;
  }).join('');
}

function markRead(idx) {
  const msgs = getMessages();
  if (msgs[idx]) {
    msgs[idx].status = 'READ';
    saveMessages(msgs);
  }
  renderMessages();
}

function markAllRead() {
  const msgs = getMessages().map(m => ({ ...m, status: 'READ' }));
  saveMessages(msgs);
  const globalMsg = document.getElementById('msgs-global-msg');
  showMsg(globalMsg, 'All messages marked as read.', 'success');
  renderMessages();
}

function deleteMsg(idx) {
  if (!confirm('Delete this message? This cannot be undone.')) return;
  const msgs = getMessages();
  msgs.splice(idx, 1);
  saveMessages(msgs);
  const globalMsg = document.getElementById('msgs-global-msg');
  showMsg(globalMsg, 'Message deleted.', 'success');
  renderMessages();
}

// ── Reply / Note Modal ──

function openReplyModal(idx) {
  const msgs = getMessages();
  const m = msgs[idx];
  if (!m) return;

  document.getElementById('reply-msg-idx').value = idx;
  document.getElementById('reply-modal-title').textContent = `Message from ${m.name}`;
  document.getElementById('reply-original-msg').textContent = m.message;
  document.getElementById('reply-note').value = m.adminNote || '';
  document.getElementById('reply-modal-msg').textContent = '';

  openModal('reply-modal');
}

function confirmReply() {
  const idx = parseInt(document.getElementById('reply-msg-idx').value, 10);
  const note = document.getElementById('reply-note').value.trim();
  const msgEl = document.getElementById('reply-modal-msg');

  const msgs = getMessages();
  if (!msgs[idx]) {
    msgEl.textContent = 'Message not found.';
    msgEl.style.color = '#ff5555';
    return;
  }

  msgs[idx].adminNote = note;
  msgs[idx].status = 'READ';
  saveMessages(msgs);

  // ── Push notification to the user who sent the message ──
  if (note && msgs[idx].userId && typeof notifyAdminMessageReply === 'function') {
    const adminUser = typeof getUser === 'function' ? getUser() : null;
    const adminName = adminUser ? adminUser.fullName : 'Admin';
    notifyAdminMessageReply(msgs[idx].userId, msgs[idx].message.slice(0, 80), note, adminName);
  }

  closeModal('reply-modal');
  renderMessages();

  const globalMsg = document.getElementById('msgs-global-msg');
  showMsg(globalMsg, 'Note saved and message marked as read.', 'success');
}
