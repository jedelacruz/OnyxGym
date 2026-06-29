// ============================================
// ONYX GYM — Member Facility Reports
// ============================================

const REPORT_STATUS_COLORS = {
  OPEN:        { bg: 'rgba(255,200,0,0.12)',  color: '#ffcc00' },
  IN_PROGRESS: { bg: 'rgba(0,170,255,0.12)',  color: '#00aaff' },
  RESOLVED:    { bg: 'rgba(0,255,100,0.12)',  color: '#00cc66' }
};

const REPORT_STATUS_LABELS = {
  OPEN: 'Open',
  IN_PROGRESS: 'In Progress',
  RESOLVED: 'Resolved'
};

let reportImageDataUrl = null;

document.addEventListener('DOMContentLoaded', () => {
  if (!requireMember()) return;

  const user = getUser();

  populateCategorySelect();
  renderReportList(user.id);

  // Image preview
  const imageInput = document.getElementById('report-image');
  const previewWrap = document.getElementById('report-image-preview');
  const thumb = document.getElementById('report-image-thumb');
  const removeBtn = document.getElementById('btn-remove-report-image');

  imageInput?.addEventListener('change', () => {
    const file = imageInput.files[0];
    if (!file) { reportImageDataUrl = null; previewWrap.style.display = 'none'; return; }
    if (!file.type.startsWith('image/')) {
      showReportMsg(document.getElementById('report-submit-msg'), 'Please select a valid image file.', 'error');
      imageInput.value = '';
      return;
    }
    if (file.size > 5 * 1024 * 1024) {
      showReportMsg(document.getElementById('report-submit-msg'), 'Image must be under 5 MB.', 'error');
      imageInput.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = e => {
      reportImageDataUrl = e.target.result;
      thumb.src = reportImageDataUrl;
      previewWrap.style.display = 'block';
    };
    reader.readAsDataURL(file);
  });

  removeBtn?.addEventListener('click', () => {
    reportImageDataUrl = null;
    imageInput.value = '';
    previewWrap.style.display = 'none';
    thumb.src = '';
  });

  document.getElementById('btn-submit-report')?.addEventListener('click', () => {
    handleSubmitReport(user);
  });
});

function populateCategorySelect() {
  const select = document.getElementById('report-category');
  if (!select) return;
  select.innerHTML = FACILITY_REPORT_CATEGORIES.map(c => `<option value="${c.value}">${c.label}</option>`).join('');
}

function handleSubmitReport(user) {
  const msgEl = document.getElementById('report-submit-msg');
  const categorySelect = document.getElementById('report-category');
  const locationEl = document.getElementById('report-location');
  const descriptionEl = document.getElementById('report-description');

  const category = categorySelect.value;
  const location = locationEl.value.trim();
  const description = descriptionEl.value.trim();

  if (!description || description.length < 10) {
    showReportMsg(msgEl, 'Please describe the issue (at least 10 characters).', 'error');
    return;
  }

  submitFacilityReport(user.id, { category, location, description, imageDataUrl: reportImageDataUrl });
  showReportMsg(msgEl, '✓ Report submitted. Facilities staff will follow up.', 'success');

  // Reset form
  locationEl.value = '';
  descriptionEl.value = '';
  reportImageDataUrl = null;
  const imageInput = document.getElementById('report-image');
  if (imageInput) imageInput.value = '';
  const previewWrap = document.getElementById('report-image-preview');
  const thumb = document.getElementById('report-image-thumb');
  if (previewWrap) previewWrap.style.display = 'none';
  if (thumb) thumb.src = '';

  // Re-render list
  renderReportList(user.id);
}

function renderReportList(userId) {
  const container = document.getElementById('report-list');
  if (!container) return;

  const reports = getFacilityReportsForUser(userId);

  if (reports.length === 0) {
    container.innerHTML = `
      <div style="text-align:center;padding:2.5rem 1rem;color:var(--text-muted)">
        <p style="font-size:1.5rem;margin:0 0 0.5rem">🛠️</p>
        <p style="margin:0;font-size:0.875rem">No reports yet.</p>
      </div>`;
    return;
  }

  const sorted = [...reports].sort((a, b) => new Date(b.submittedAt) - new Date(a.submittedAt));
  const categoryLabel = value => (FACILITY_REPORT_CATEGORIES.find(c => c.value === value) || {}).label || value;

  container.innerHTML = sorted.map(r => {
    const sc = REPORT_STATUS_COLORS[r.status] || REPORT_STATUS_COLORS.OPEN;
    const badge = `<span style="background:${sc.bg};color:${sc.color};font-size:0.65rem;font-weight:700;padding:0.15rem 0.55rem;border-radius:999px;text-transform:uppercase;letter-spacing:0.06em">${REPORT_STATUS_LABELS[r.status] || r.status}</span>`;
    const date = new Date(r.submittedAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'
    });
    const resolvedLine = r.resolvedAt
      ? `<p style="margin:0.35rem 0 0;font-size:0.75rem;color:var(--text-muted)">Resolved: ${new Date(r.resolvedAt).toLocaleDateString('en-PH', { year: 'numeric', month: 'short', day: 'numeric' })}</p>`
      : '';
    const adminNote = r.adminNote
      ? `<div style="margin-top:0.75rem;padding:0.65rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid var(--accent);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.8rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Staff note:</strong> ${memberEscHtml(r.adminNote)}</div>`
      : '';
    const locationLine = r.location
      ? `<p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Location: ${memberEscHtml(r.location)}</p>`
      : '';
    const photoLine = r.imageDataUrl
      ? `<div style="margin-top:0.75rem"><img src="${r.imageDataUrl}" alt="Report photo" style="max-width:100%;max-height:200px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover" /></div>`
      : '';

    return `
      <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem;margin-bottom:0.75rem">
        <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0.5rem">
          <div>
            <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.25rem">
              <strong style="font-size:0.875rem">${memberEscHtml(categoryLabel(r.category))}</strong>
              ${badge}
            </div>
            ${locationLine}
            <p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Submitted: ${date}</p>
            ${resolvedLine}
          </div>
        </div>
        <p style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap">${memberEscHtml(r.description)}</p>
        ${photoLine}
        ${adminNote}
      </div>`;
  }).join('');
}

function showReportMsg(el, text, type) {
  if (!el) return;
  el.textContent = text;
  el.style.color = type === 'error' ? '#ff5555' : '#00cc66';
  if (type === 'success') {
    setTimeout(() => { el.textContent = ''; }, 6000);
  }
}
