// ============================================
// ONYX GYM — Admin Audit Logs (View Activity)
// ============================================

let allLogs = [];
let adminMap = {};

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;
  loadAuditLogs();
  document.getElementById('audit-search')?.addEventListener('input', e => renderLogs(e.target.value));
  document.getElementById('btn-refresh-audit')?.addEventListener('click', () => { loadAuditLogs(); });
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


