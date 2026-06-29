// ============================================
// ONYX GYM — Admin Facility Reports
// Review and resolve member-submitted facility reports
// ============================================

let currentReportFilter = 'all';
let allReports = [];
let allReportUsersMap = {};

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireAdmin()) return;

  await loadReports();

  document.querySelectorAll('.report-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.report-filter-btn').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      currentReportFilter = btn.dataset.filter;
      renderReports();
    });
  });

  document.getElementById('btn-refresh-reports')?.addEventListener('click', loadReports);
  document.getElementById('btn-confirm-report-update')?.addEventListener('click', confirmReportUpdate);

  initModalClose();
});

async function loadReports() {
  allReports = getFacilityReports();

  try {
    const users = await getAllUsers().catch(() => []);
    allReportUsersMap = Object.fromEntries(users.map(u => [String(u.id), u]));
  } catch {}

  renderReports();
}

function renderReports() {
  const list = document.getElementById('reports-list');
  const empty = document.getElementById('reports-empty');

  let reports = [...allReports].sort((a, b) => new Date(b.submittedAt) - new Date(a.submittedAt));

  if (currentReportFilter !== 'all') {
    reports = reports.filter(r => r.status === currentReportFilter);
  }

  if (reports.length === 0) {
    list.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';

  const STATUS_STYLE = {
    OPEN:        'background:rgba(255,200,0,0.12);color:#ffcc00',
    IN_PROGRESS: 'background:rgba(0,170,255,0.12);color:#00aaff',
    RESOLVED:    'background:rgba(0,255,100,0.12);color:#00cc66'
  };
  const STATUS_LABEL = { OPEN: 'Open', IN_PROGRESS: 'In Progress', RESOLVED: 'Resolved' };
  const categoryLabel = value => (FACILITY_REPORT_CATEGORIES.find(c => c.value === value) || {}).label || value;

  list.innerHTML = reports.map(r => {
    const user = allReportUsersMap[String(r.userId)];
    const userName = user ? escHtml(user.fullName) : `User #${r.userId}`;
    const userEmail = user ? `<span style="color:var(--text-muted);font-weight:400"> · ${escHtml(user.email)}</span>` : '';
    const statusStyle = STATUS_STYLE[r.status] || STATUS_STYLE.OPEN;
    const badge = `<span style="font-size:0.65rem;font-weight:700;padding:0.2rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em;${statusStyle}">${STATUS_LABEL[r.status] || r.status}</span>`;

    const submittedDate = new Date(r.submittedAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
    const resolvedLine = r.resolvedAt
      ? `<p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Resolved: ${new Date(r.resolvedAt).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })}</p>`
      : '';
    const adminNote = r.adminNote
      ? `<div style="margin-top:0.75rem;padding:0.6rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid rgba(204,255,0,0.5);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.78rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Your note:</strong> ${escHtml(r.adminNote)}</div>`
      : '';
    const locationLine = r.location
      ? `<p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Location: ${escHtml(r.location)}</p>`
      : '';

    return `
      <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap">
          <div style="flex:1;min-width:220px">
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.3rem;flex-wrap:wrap">
              <strong style="font-size:0.875rem">${escHtml(categoryLabel(r.category))}</strong>
              ${badge}
            </div>
            <p style="margin:0;font-size:0.8rem">${userName}${userEmail}</p>
            ${locationLine}
            <p style="margin:0.2rem 0 0;font-size:0.72rem;color:var(--text-muted)">Submitted: ${submittedDate}</p>
            ${resolvedLine}
          </div>
          <div style="flex-shrink:0">
            <button class="admin-btn admin-btn--sm" onclick="openReportModal('${escJs(r.id)}', '${escJs(categoryLabel(r.category))} — ${user ? escJs(user.fullName) : 'User #' + r.userId}', '${escJs(r.status)}')">
              Update
            </button>
          </div>
        </div>
        <div style="margin-top:0.85rem;padding:0.7rem 0.9rem;background:rgba(255,255,255,0.025);border-radius:var(--radius-sm)">
          <p style="margin:0;font-size:0.65rem;color:var(--text-muted);margin-bottom:0.2rem;text-transform:uppercase;letter-spacing:0.06em">Member's description</p>
          <p style="margin:0;font-size:0.82rem;white-space:pre-wrap">${escHtml(r.description)}</p>
          ${r.imageDataUrl ? `<div style="margin-top:0.75rem"><p style="margin:0 0 0.35rem;font-size:0.65rem;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.06em">Photo Evidence</p><img src="${r.imageDataUrl}" alt="Report photo" style="max-width:100%;max-height:220px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover;cursor:pointer" onclick="window.open(this.src,'_blank')" title="Click to open full size" /></div>` : ''}
        </div>
        ${adminNote}
      </div>`;
  }).join('');
}

function openReportModal(reportId, summary, currentStatus) {
  document.getElementById('resolve-report-id').value = reportId;
  document.getElementById('report-resolve-summary').textContent = summary;
  document.getElementById('report-status-select').value = currentStatus;
  document.getElementById('report-resolve-note').value = '';
  document.getElementById('report-resolve-msg').textContent = '';
  document.getElementById('report-modal-title').textContent = 'Update Report';

  openModal('report-resolve-modal');
}

function confirmReportUpdate() {
  const reportId = document.getElementById('resolve-report-id').value;
  const status = document.getElementById('report-status-select').value;
  const note = document.getElementById('report-resolve-note').value.trim();
  const msgEl = document.getElementById('report-resolve-msg');

  const result = updateFacilityReportStatus(reportId, status, note);
  if (!result) {
    msgEl.textContent = 'Failed to update report. Please try again.';
    msgEl.style.color = '#ff5555';
    return;
  }

  // ── Push notification to the member who filed the report ──
  if (result.userId && typeof notifyFacilityReportStatus === 'function') {
    notifyFacilityReportStatus(result.userId, reportId, status, note);
  }

  allReports = getFacilityReports();
  closeModal('report-resolve-modal');
  renderReports();

  const msg = document.getElementById('reports-msg');
  showMsg(msg, 'Report updated.', 'success');
}
