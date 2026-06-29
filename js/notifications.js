// ============================================
// ONYX GYM — Notifications System
// Backed by the real database via /api/notifications.
// (Previously stored in localStorage only, which meant an
// admin's action never reached the customer on another
// device/browser. Fixed: this now goes through the backend.)
//
// Notification types & icons:
//   order     → order status changes
//   message   → admin replied to a contact message
//   refund    → refund request status change
//   voucher   → voucher issued / expiring
//   membership→ membership activated / suspended
//   report    → facility report status changes
//   system    → general admin announcements
// ============================================

// ── In-memory cache (so synchronous render helpers below keep working) ──
// _notifCache[userId] = array of notifications, most-recent-first.
// Populated by _fetchNotifications() and refreshed on poll / panel open.
const _notifCache = {};

function getNotifications(userId) {
  return _notifCache[userId] || [];
}

async function _fetchNotifications(userId) {
  try {
    const list = await apiFetch(`/notifications/${userId}`);
    _notifCache[userId] = Array.isArray(list) ? list.map(_normalizeNotif) : [];
  } catch (err) {
    console.error('Failed to load notifications:', err);
    if (!_notifCache[userId]) _notifCache[userId] = [];
  }
  return _notifCache[userId];
}

// Backend returns { id, userId, type: 'ORDER', title, description, link, isRead, createdAt, meta }
// Render helpers below expect { desc, type: 'order' } (lowercase) — normalize once here.
function _normalizeNotif(n) {
  return {
    id: n.id,
    userId: n.userId,
    type: (n.type || 'system').toLowerCase(),
    title: n.title,
    desc: n.description,
    link: n.link,
    isRead: !!n.isRead,
    createdAt: n.createdAt,
    meta: n.meta
  };
}

// ── Create a notification (called from admin actions) ─

/**
 * Push a new notification for a specific user. Fire-and-forget by default —
 * callers that are already `async` may `await` this for stronger guarantees,
 * but it never throws, so it's always safe to call without awaiting.
 *
 * @param {string|number} userId   - Recipient user ID
 * @param {'order'|'message'|'refund'|'voucher'|'membership'|'report'|'system'} type
 * @param {string} title           - Short heading
 * @param {string} desc            - Longer detail string
 * @param {string} [link]          - Optional href to navigate to on click
 * @param {object} [meta]          - Extra metadata stored but not shown (e.g. orderId)
 */
async function pushNotification(userId, type, title, desc, link = null, meta = {}) {
  if (!userId) return null;
  try {
    const created = await apiFetch('/notifications', {
      method: 'POST',
      body: JSON.stringify({ userId, type: String(type).toUpperCase(), title, description: desc, link, meta })
    });
    const normalized = _normalizeNotif(created);
    const cached = _notifCache[userId] || (_notifCache[userId] = []);
    cached.unshift(normalized);
    return normalized;
  } catch (err) {
    console.error('Failed to push notification:', err);
    return null;
  }
}

async function markNotifRead(userId, notifId) {
  const cached = getNotifications(userId);
  const n = cached.find(n => String(n.id) === String(notifId));
  if (n) n.isRead = true; // optimistic
  try {
    await apiFetch(`/notifications/${notifId}/read?userId=${encodeURIComponent(userId)}`, { method: 'PATCH' });
  } catch (err) {
    console.error('Failed to mark notification read:', err);
  }
}

async function markAllNotifsRead(userId) {
  getNotifications(userId).forEach(n => { n.isRead = true; }); // optimistic
  try {
    await apiFetch(`/notifications/${userId}/read-all`, { method: 'PATCH' });
  } catch (err) {
    console.error('Failed to mark all notifications read:', err);
  }
}

function getUnreadCount(userId) {
  return getNotifications(userId).filter(n => !n.isRead).length;
}

async function deleteNotif(userId, notifId) {
  _notifCache[userId] = getNotifications(userId).filter(n => String(n.id) !== String(notifId));
  try {
    await apiFetch(`/notifications/${notifId}?userId=${encodeURIComponent(userId)}`, { method: 'DELETE' });
  } catch (err) {
    console.error('Failed to delete notification:', err);
  }
}

// ── Convenience wrappers for admin actions ────

/** Call when admin changes an order status */
function notifyOrderStatus(userId, orderId, newStatus, adminName) {
  const statusLabels = {
    PENDING:    'Your order has been received.',
    PROCESSING: 'Your order is being prepared.',
    SHIPPED:    'Your order is on its way!',
    DELIVERED:  'Your order has been delivered.',
    CANCELLED:  'Your order has been cancelled.'
  };
  const statusEmojis = {
    PENDING: '📋', PROCESSING: '⚙️', SHIPPED: '🚚', DELIVERED: '✅', CANCELLED: '❌'
  };
  const label = statusLabels[newStatus] || `Status changed to ${newStatus}.`;
  const emoji = statusEmojis[newStatus] || '📦';
  return pushNotification(
    userId, 'order',
    `${emoji} Order #${orderId} — ${newStatus}`,
    label + (adminName ? ` (Updated by ${adminName})` : ''),
    'member-orders.html',
    { orderId, newStatus }
  );
}

/** Call when admin replies to a contact message */
function notifyAdminMessageReply(userId, contactName, adminNote, adminName) {
  return pushNotification(
    userId, 'message',
    '💬 Admin replied to your message',
    `Re: "${contactName.length > 60 ? contactName.slice(0,60)+'…' : contactName}" — ${adminNote || 'Check your inbox for a response.'}`,
    'contact.html',
    { adminName }
  );
}

/** Call when a refund request status changes */
function notifyRefundStatus(userId, refundId, newStatus, adminNote) {
  const labels = {
    APPROVED: '✅ Your refund has been approved.',
    REJECTED: '❌ Your refund request was not approved.',
    PENDING:  '⏳ Your refund request is under review.'
  };
  return pushNotification(
    userId, 'refund',
    `💰 Refund #${refundId} — ${newStatus}`,
    (labels[newStatus] || `Refund status updated to ${newStatus}.`) + (adminNote ? ` Note: ${adminNote}` : ''),
    'member-refunds.html',
    { refundId, newStatus }
  );
}

/** Call when admin issues/updates a voucher for a user */
function notifyVoucherIssued(userId, voucherCode, discount) {
  return pushNotification(
    userId, 'voucher',
    `🎟️ Voucher Issued: ${voucherCode}`,
    `You've received a ${discount} discount voucher. Use it at checkout!`,
    'shop.html',
    { voucherCode }
  );
}

/** Call when admin activates / suspends / updates membership */
function notifyMembershipChange(userId, action, detail) {
  const actions = {
    ACTIVATED:  '🟢 Your membership has been activated.',
    SUSPENDED:  '🔴 Your membership has been suspended.',
    RENEWED:    '🔄 Your membership has been renewed.',
    UPGRADED:   '⬆️ Your membership tier has been upgraded.'
  };
  return pushNotification(
    userId, 'membership',
    `🏋️ Membership ${action}`,
    actions[action] || detail || `Membership status updated.`,
    'membership.html',
    { action, detail }
  );
}

/** Generic system/admin announcement */
function notifySystem(userId, title, desc, link = null) {
  return pushNotification(userId, 'system', `📢 ${title}`, desc, link, {});
}

/** Call when admin updates a facility report's status */
function notifyFacilityReportStatus(userId, reportId, newStatus, adminNote) {
  const labels = {
    OPEN:        '📋 Your facility report is open and awaiting review.',
    IN_PROGRESS: '🛠️ Your facility report is being worked on.',
    RESOLVED:    '✅ Your facility report has been resolved.'
  };
  const STATUS_DISPLAY = { OPEN: 'Open', IN_PROGRESS: 'In Progress', RESOLVED: 'Resolved' };
  return pushNotification(
    userId, 'report',
    `🔧 Facility Report — ${STATUS_DISPLAY[newStatus] || newStatus}`,
    (labels[newStatus] || `Report status updated to ${newStatus}.`) + (adminNote ? ` Note: ${adminNote}` : ''),
    'member-reports.html',
    { reportId, newStatus }
  );
}

// ── Time formatting ───────────────────────────

function _timeAgo(isoString) {
  const diff = Date.now() - new Date(isoString).getTime();
  const s = Math.floor(diff / 1000);
  if (s < 60)   return 'just now';
  const m = Math.floor(s / 60);
  if (m < 60)   return `${m}m ago`;
  const h = Math.floor(m / 60);
  if (h < 24)   return `${h}h ago`;
  const d = Math.floor(h / 24);
  if (d < 7)    return `${d}d ago`;
  return new Date(isoString).toLocaleDateString('en-PH', { month: 'short', day: 'numeric' });
}

// ── Icon SVG by type ─────────────────────────

function _notifIconSVG(type) {
  const icons = {
    order:      `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>`,
    message:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>`,
    refund:     `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>`,
    voucher:    `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>`,
    membership: `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>`,
    report:     `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>`,
    system:     `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>`
  };
  return icons[type] || icons.system;
}

// ── Render the bell + dropdown ────────────────

/**
 * Inject a notification bell into a container element.
 * @param {HTMLElement} container   - Where to put the bell
 * @param {string|number} userId    - Current user ID
 */
async function renderNotifBell(container, userId) {
  if (!container || !userId) return;

  const notifs  = await _fetchNotifications(userId);
  const unread  = notifs.filter(n => !n.isRead).length;

  container.innerHTML = `
    <div class="notif-bell-wrap" id="notif-bell-wrap">
      <button type="button" class="notif-bell-btn" id="notif-bell-btn" aria-label="Notifications${unread ? ` (${unread} unread)` : ''}">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true">
          <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
          <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <span class="notif-badge${unread === 0 ? ' hidden' : ''}" id="notif-badge">${unread > 9 ? '9+' : unread}</span>
      </button>

      <div class="notif-dropdown" id="notif-dropdown" role="dialog" aria-label="Notifications">
        <div class="notif-dropdown-header">
          <h3>Notifications${unread > 0 ? ` <span style="color:var(--accent);font-size:0.65rem">(${unread})</span>` : ''}</h3>
          <button type="button" class="notif-mark-all-btn" id="notif-mark-all">Mark all read</button>
        </div>
        <div class="notif-list" id="notif-list">
          ${_renderNotifItems(notifs, userId)}
        </div>
        <div class="notif-dropdown-footer">
          <a href="member-orders.html" class="notif-view-all">View all activity →</a>
        </div>
      </div>
    </div>
  `;

  // Toggle open/close
  const bellBtn = container.querySelector('#notif-bell-btn');
  const dropdown = container.querySelector('#notif-dropdown');

  bellBtn.addEventListener('click', (e) => {
    e.stopPropagation();
    const isOpen = dropdown.classList.toggle('is-open');
    bellBtn.setAttribute('aria-expanded', String(isOpen));
    if (isOpen) _refreshNotifPanel(userId);
  });

  // Close on outside click
  document.addEventListener('click', (e) => {
    if (!container.contains(e.target)) {
      dropdown.classList.remove('is-open');
      bellBtn.setAttribute('aria-expanded', 'false');
    }
  });

  // Mark all read
  container.querySelector('#notif-mark-all')?.addEventListener('click', async () => {
    await markAllNotifsRead(userId);
    _refreshNotifPanel(userId);
  });
}

function _renderNotifItems(notifs, userId) {
  if (!notifs.length) {
    return `<div class="notif-empty">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
      </svg>
      No notifications yet
    </div>`;
  }

  return notifs.slice(0, 20).map(n => {
    const cls = `notif-item${n.isRead ? '' : ' is-unread'}`;
    const iconCls = `notif-icon notif-icon--${n.type}`;
    const tag = n.link ? `a href="${n.link}"` : 'div';
    const closeTag = n.link ? 'a' : 'div';

    return `
      <${tag} class="${cls}" data-notif-id="${n.id}" data-user-id="${userId}" onclick="handleNotifClick(event, '${n.id}', '${userId}')">
        <div class="${iconCls}">${_notifIconSVG(n.type)}</div>
        <div class="notif-body">
          <p class="notif-title">${escHtml ? escHtml(n.title) : _escHtml(n.title)}</p>
          <p class="notif-desc">${escHtml ? escHtml(n.desc) : _escHtml(n.desc)}</p>
          <span class="notif-time">${_timeAgo(n.createdAt)}</span>
        </div>
      </${closeTag}>`;
  }).join('');
}

// Fallback escHtml if global one isn't defined yet
function _escHtml(str) {
  if (typeof escHtml === 'function') return escHtml(str);
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

async function _refreshNotifPanel(userId) {
  const listEl   = document.getElementById('notif-list');
  const badgeEl  = document.getElementById('notif-badge');
  const headerEl = document.querySelector('.notif-dropdown-header h3');

  const notifs = await _fetchNotifications(userId);
  const unread = notifs.filter(n => !n.isRead).length;

  if (listEl) {
    listEl.innerHTML = _renderNotifItems(notifs, userId);
  }

  if (badgeEl) {
    badgeEl.textContent = unread > 9 ? '9+' : String(unread);
    badgeEl.classList.toggle('hidden', unread === 0);
  }

  if (headerEl) {
    headerEl.innerHTML = `Notifications${unread > 0 ? ` <span style="color:var(--accent);font-size:0.65rem">(${unread})</span>` : ''}`;
  }
}

async function handleNotifClick(e, notifId, userId) {
  await markNotifRead(userId, notifId);
  // Re-render badge count but let navigation proceed naturally
  setTimeout(() => _refreshNotifPanel(userId), 50);
}

// ── Toast popup ──────────────────────────────

/**
 * Show a brief toast popup at the bottom-right.
 * Auto-dismisses after 5s.
 */
function showNotifToast(type, title, desc) {
  const iconCls = `notif-toast-icon notif-icon--${type}`;
  const toast = document.createElement('div');
  toast.className = 'notif-toast';
  toast.innerHTML = `
    <div class="${iconCls}">${_notifIconSVG(type)}</div>
    <div class="notif-toast-body">
      <p class="notif-toast-title">${_escHtml(title)}</p>
      <p class="notif-toast-desc">${_escHtml(desc)}</p>
    </div>
  `;
  document.body.appendChild(toast);

  const dismiss = () => {
    toast.classList.add('is-hiding');
    toast.addEventListener('animationend', () => toast.remove(), { once: true });
  };
  toast.addEventListener('click', dismiss);
  setTimeout(dismiss, 5000);
}

// ── Poll for new notifications (lightweight) ──

let _notifPollInterval = null;

/**
 * Poll the backend every N seconds and refresh the bell badge / open panel.
 * This is what makes notifications actually cross-device: previously this
 * just re-read localStorage on the same browser, so an admin action on a
 * different device/browser never showed up here at all.
 */
function startNotifPolling(userId, intervalMs = 8000) {
  if (!userId) return;
  if (_notifPollInterval) clearInterval(_notifPollInterval);

  _notifPollInterval = setInterval(() => {
    _refreshNotifPanel(userId);
  }, intervalMs);
}

function stopNotifPolling() {
  if (_notifPollInterval) { clearInterval(_notifPollInterval); _notifPollInterval = null; }
}

// ── Auth password toggle (login / register) ──

/**
 * Initialise all [data-toggle] eye buttons on the page.
 * Call after DOMContentLoaded.
 */
function initPasswordToggles() {
  document.querySelectorAll('[data-toggle]').forEach(btn => {
    btn.addEventListener('click', () => {
      const inputId = btn.dataset.toggle;
      const input   = document.getElementById(inputId);
      if (!input) return;

      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';

      const showIcon = btn.querySelector('.eye-show');
      const hideIcon = btn.querySelector('.eye-hide');
      if (showIcon) showIcon.style.display = isHidden ? 'none'  : '';
      if (hideIcon) hideIcon.style.display = isHidden ? ''      : 'none';

      btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
    });
  });
}

// Auto-init password toggles on load
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initPasswordToggles);
} else {
  initPasswordToggles();
}
