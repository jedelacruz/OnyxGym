// ============================================
// ONYX GYM — Admin Recycle Bin
// View, restore (info only), or permanently purge archived items
// ============================================

let currentFilter = 'all';

document.addEventListener('DOMContentLoaded', () => {
  if (!requireAdmin()) return;

  renderBin();

  document.querySelectorAll('.bin-filter-btn').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.bin-filter-btn').forEach(b => b.classList.remove('is-active'));
      btn.classList.add('is-active');
      currentFilter = btn.dataset.filter;
      renderBin();
    });
  });

  document.getElementById('btn-empty-bin')?.addEventListener('click', () => {
    const bin = getRecycleBin();
    if (bin.length === 0) { showMsg(document.getElementById('bin-msg'), 'Recycle bin is already empty.', 'success'); return; }
    if (!confirm(`Permanently delete ALL ${bin.length} item(s) in the recycle bin? This cannot be undone.`)) return;
    saveRecycleBin([]);
    renderBin();
    showMsg(document.getElementById('bin-msg'), 'Recycle bin emptied.', 'success');
  });
});

function renderBin() {
  const list = document.getElementById('bin-list');
  const empty = document.getElementById('bin-empty');
  const msg = document.getElementById('bin-msg');

  let bin = getRecycleBin();
  if (currentFilter !== 'all') {
    bin = bin.filter(b => b.type === currentFilter);
  }

  if (bin.length === 0) {
    list.innerHTML = '';
    empty.style.display = 'block';
    return;
  }
  empty.style.display = 'none';

  list.innerHTML = bin.map(item => {
    const typeLabel = { product: '📦 Product', user: '👤 Customer', order: '🛒 Order' }[item.type] || item.type;
    const date = new Date(item.deletedAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });

    // Build a mini summary of the item's data
    let summary = '';
    const d = item.data || {};
    if (item.type === 'product') {
      summary = `Price: ₱${Number(d.price || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })} · Stock: ${d.stock ?? '—'} · Category: ${escHtml(d.category || '—')}`;
    } else if (item.type === 'user') {
      summary = `Email: ${escHtml(d.email || '—')} · Phone: ${escHtml(d.phone || '—')}`;
    } else if (item.type === 'order') {
      summary = `Status: ${escHtml(d.status || '—')} · Total: ₱${Number(d.totalAmount || 0).toLocaleString('en-PH', { minimumFractionDigits: 2 })}`;
    }

    return `
      <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1rem 1.25rem;display:flex;gap:1rem;align-items:flex-start;flex-wrap:wrap">
        <div style="flex:1;min-width:200px">
          <div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.25rem">
            <span style="font-size:0.7rem;background:rgba(255,255,255,0.07);padding:0.15rem 0.5rem;border-radius:999px;color:var(--text-muted)">${typeLabel}</span>
            <strong style="font-size:0.875rem">${escHtml(item.label || '—')}</strong>
          </div>
          ${summary ? `<p style="margin:0;font-size:0.75rem;color:var(--text-muted)">${summary}</p>` : ''}
          <p style="margin:0.35rem 0 0;font-size:0.7rem;color:var(--text-muted)">Archived: ${date}</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-shrink:0">
          <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="viewBinItem('${escJs(item.id)}')">View Data</button>
          <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="purgeBinItem('${escJs(item.id)}', '${escJs(item.label || '')}')">Purge</button>
        </div>
      </div>`;
  }).join('');
}

function viewBinItem(binId) {
  const bin = getRecycleBin();
  const item = bin.find(b => b.id === binId);
  if (!item) return;
  // Show in a simple alert with JSON data
  const pretty = JSON.stringify(item.data || {}, null, 2);
  const win = window.open('', '_blank', 'width=640,height=520,scrollbars=yes');
  if (win) {
    win.document.write(`
      <html><head><title>Archived: ${item.label}</title>
      <style>body{background:#111;color:#eee;font-family:monospace;padding:1.5rem;margin:0}
      pre{white-space:pre-wrap;word-break:break-all;font-size:0.8rem;line-height:1.5}</style></head>
      <body><h2 style="color:#ccff00;margin:0 0 1rem">${item.label}</h2>
      <p style="color:#888;margin:0 0 0.75rem;font-size:0.8rem">Type: ${item.type} · Archived: ${new Date(item.deletedAt).toLocaleString()}</p>
      <pre>${JSON.stringify(item.data || {}, null, 2)}</pre></body></html>`);
    win.document.close();
  }
}

function purgeBinItem(binId, label) {
  if (!confirm(`Permanently delete "${label}" from the recycle bin? This cannot be undone.`)) return;
  removeFromRecycleBin(binId);
  renderBin();
  showMsg(document.getElementById('bin-msg'), `"${label}" permanently deleted.`, 'success');
}
