// ============================================
// ONYX GYM — Admin Audit Logs (View Activity)
// ============================================

let allLogs = [];
let adminMap = {};

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadAuditLogs();
  loadContactMessages();
  document.getElementById('audit-search')?.addEventListener('input', e => renderLogs(e.target.value));
  document.getElementById('btn-refresh-audit')?.addEventListener('click', () => { loadAuditLogs(); loadContactMessages(); });
});

async function loadAuditLogs() {
  const loading = document.getElementById('audit-loading');
  const error = document.getElementById('audit-error');
  const wrap = document.getElementById('audit-table-wrap');

  loading.style.display = 'block';
  error.style.display = 'none';
  wrap.style.display = 'none';

  try {
    const [logs, users] = await Promise.all([
      getAuditLogs(),
      getAllUsers().catch(() => [])
    ]);
    allLogs = Array.isArray(logs) ? logs : [];
    adminMap = Object.fromEntries(
      users.filter(u => u.role === 'ADMIN').map(u => [u.id, u])
    );
    loading.style.display = 'none';
    wrap.style.display = 'block';
    renderLogs();
  } catch (e) {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load audit logs. Is the backend running?';
  }
}

function renderLogs(query = '') {
  const tbody = document.getElementById('audit-tbody');
  const q = query.toLowerCase().trim();
  const sorted = [...allLogs].sort((a, b) => new Date(b.createdAt) - new Date(a.createdAt));
  const filtered = q
    ? sorted.filter(l =>
        (l.action || '').toLowerCase().includes(q) ||
        (l.description || '').toLowerCase().includes(q))
    : sorted;

  if (filtered.length === 0) {
    tbody.innerHTML = `<tr><td colspan="5" class="admin-empty">No audit logs found.</td></tr>`;
    return;
  }

  tbody.innerHTML = filtered.map(l => {
    const admin = adminMap[l.adminId];
    const adminName = admin ? admin.fullName : `Admin #${l.adminId}`;
    return `
      <tr>
        <td>${l.id}</td>
        <td>${escHtml(adminName)}</td>
        <td><span class="admin-badge admin-badge--admin">${escHtml(l.action)}</span></td>
        <td>${escHtml(l.description || '—')}</td>
        <td>${formatDate(l.createdAt)}</td>
      </tr>
    `;
  }).join('');
}

// ── Contact Messages ──
const CONTACT_MSGS_KEY = 'onyx_contact_messages';

function loadContactMessages() {
  const wrap = document.getElementById('contact-msgs-wrap');
  if (!wrap) return;
  try {
    const msgs = JSON.parse(localStorage.getItem(CONTACT_MSGS_KEY) || '[]');
    if (msgs.length === 0) {
      wrap.innerHTML = '<p style="color:var(--text-muted);font-size:0.85rem">No contact messages yet.</p>';
      return;
    }
    wrap.innerHTML = `<div style="display:flex;flex-direction:column;gap:0.75rem">` +
      msgs.map((m, idx) => `
        <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1rem;position:relative">
          <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
            <div>
              <p style="margin:0;font-weight:700;font-size:0.85rem">${escHtml(m.name)} <span style="color:var(--text-muted);font-weight:400">&lt;${escHtml(m.email)}&gt;</span></p>
              <p style="margin:0.25rem 0 0;color:var(--text-muted);font-size:0.75rem">${formatDate(m.sentAt)}</p>
            </div>
            <div style="display:flex;gap:0.5rem;align-items:center">
              ${m.status === 'UNREAD' ? '<span style="background:rgba(204,255,0,0.15);color:var(--accent);font-size:0.65rem;font-weight:700;padding:0.15rem 0.5rem;border-radius:999px;text-transform:uppercase">New</span>' : ''}
              <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="markContactRead(${idx})">Mark Read</button>
              <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="deleteContactMsg(${idx})">Delete</button>
            </div>
          </div>
          <p style="margin:0.75rem 0 0;font-size:0.85rem;color:var(--text-main);white-space:pre-wrap">${escHtml(m.message)}</p>
        </div>`
      ).join('') + '</div>';
  } catch {
    wrap.innerHTML = '<p style="color:var(--text-muted);font-size:0.85rem">Failed to load messages.</p>';
  }
}

function markContactRead(idx) {
  try {
    const msgs = JSON.parse(localStorage.getItem(CONTACT_MSGS_KEY) || '[]');
    if (msgs[idx]) { msgs[idx].status = 'READ'; localStorage.setItem(CONTACT_MSGS_KEY, JSON.stringify(msgs)); }
  } catch {}
  loadContactMessages();
}

function deleteContactMsg(idx) {
  if (!confirm('Delete this contact message?')) return;
  try {
    const msgs = JSON.parse(localStorage.getItem(CONTACT_MSGS_KEY) || '[]');
    msgs.splice(idx, 1);
    localStorage.setItem(CONTACT_MSGS_KEY, JSON.stringify(msgs));
  } catch {}
  loadContactMessages();
}
