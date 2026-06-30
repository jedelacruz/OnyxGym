// ============================================
// ONYX GYM — Admin Recycle Bin
// View, restore, or permanently purge archived items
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
    const typeColor = { product: '#ccff00', user: '#55aaff', order: '#ff9944' }[item.type] || '#ccc';
    const date = new Date(item.deletedAt).toLocaleDateString('en-PH', {
      year: 'numeric', month: 'short', day: 'numeric',
      hour: '2-digit', minute: '2-digit'
    });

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
            <span style="font-size:0.7rem;background:rgba(255,255,255,0.07);padding:0.15rem 0.5rem;border-radius:999px;color:${typeColor}">${typeLabel}</span>
            <strong style="font-size:0.875rem">${escHtml(item.label || '—')}</strong>
          </div>
          ${summary ? `<p style="margin:0;font-size:0.75rem;color:var(--text-muted)">${summary}</p>` : ''}
          <p style="margin:0.35rem 0 0;font-size:0.7rem;color:var(--text-muted)">Archived: ${date}</p>
        </div>
        <div style="display:flex;gap:0.5rem;align-items:center;flex-shrink:0;flex-wrap:wrap">
          <button class="admin-btn admin-btn--ghost admin-btn--sm" onclick="viewBinItem('${escJs(item.id)}')">View Data</button>
          <button class="admin-btn admin-btn--sm" data-bin-id="${escJs(item.id)}" data-restore-btn onclick="restoreBinItem('${escJs(item.id)}', '${escJs(item.label || '')}', '${escJs(item.type)}')" style="background:rgba(0,200,100,0.15);color:#00cc66;border:1px solid rgba(0,200,100,0.3)">↩ Restore</button>
          <button class="admin-btn admin-btn--danger admin-btn--sm" onclick="purgeBinItem('${escJs(item.id)}', '${escJs(item.label || '')}')">Purge</button>
        </div>
      </div>`;
  }).join('');
}

function viewBinItem(binId) {
  const bin = getRecycleBin();
  const item = bin.find(b => b.id === binId);
  if (!item) return;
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

// Tracks bin IDs currently being restored, so a stray double-click (or a
// second click landing right as the network call resolves) can't fire
// createProduct/createUser twice and leave a duplicate behind.
const _restoreInFlight = new Set();

async function restoreBinItem(binId, label, type) {
  if (_restoreInFlight.has(binId)) return;
  if (!confirm(`Restore "${label}"? This will re-create it in the system.`)) return;

  const msg = document.getElementById('bin-msg');
  const bin = getRecycleBin();
  const item = bin.find(b => b.id === binId);
  if (!item) {
    showMsg(msg, 'Item not found in bin.', 'error');
    return;
  }

  const data = item.data || {};
  const btn = document.querySelector(`[data-restore-btn][data-bin-id="${CSS.escape(binId)}"]`);

  _restoreInFlight.add(binId);
  if (btn) { btn.disabled = true; btn.textContent = 'Restoring...'; }

  try {
    if (type === 'product') {
      // Guard against the product already being back in the catalog —
      // e.g. it was restored once already (bin item removal failed) or
      // an admin re-added it manually before restoring. Without this,
      // confirming Restore again recreates a second row with the same
      // name, which is exactly what shows up as a duplicate in the shop.
      let existing = [];
      try { existing = await getAllProductsAdmin(); } catch { /* fall through, backend will still be source of truth */ }
      const dupe = existing.find(p => p.isActive !== false && p.name?.trim().toLowerCase() === (data.name || '').trim().toLowerCase());
      if (dupe) {
        showMsg(msg, `"${label}" is already active in the shop (ID ${dupe.id}). Removing it from the Recycle Bin without creating a duplicate.`, 'success');
        removeFromRecycleBin(binId);
        renderBin();
        return;
      }

      // Remove id so backend assigns a new one
      const { id: _id, ...productData } = data;
      await createProduct({
        name: productData.name,
        description: productData.description || '',
        price: productData.price,
        stock: productData.stock,
        category: productData.category,
        isActive: productData.isActive ?? true,
        imageUrl: productData.imageUrl || ''
      });
      removeFromRecycleBin(binId);
      renderBin();
      showMsg(msg, `Product "${label}" restored successfully.`, 'success');

    } else if (type === 'user') {
      const { id: _id, ...userData } = data;
      // Re-create user with a temp password if needed — backend requires password
      const tempPassword = 'Onyx@' + Math.random().toString(36).slice(2, 8);
      await createUser({
        fullName: userData.fullName,
        email: userData.email,
        phone: userData.phone || '',
        role: userData.role || 'CUSTOMER',
        discountType: userData.discountType || 'NONE',
        password: tempPassword
      });
      removeFromRecycleBin(binId);
      renderBin();
      showMsg(msg, `Customer "${label}" restored. Temp password: ${tempPassword} — please update it.`, 'success');

    } else if (type === 'order') {
      // Orders are complex — just remove from bin and show info
      // We can attempt to re-create via admin order endpoint if items data exists
      const items = data.items || data.orderItems || [];
      if (items.length === 0) {
        showMsg(msg, `Cannot restore Order "${label}" — no items data. Use View Data to see the archived info.`, 'error');
      } else {
        const userId = data.userId || data.user?.id;
        if (!userId) {
          showMsg(msg, `Cannot restore Order "${label}" — no customer data found.`, 'error');
        } else {
          await createAdminOrder({
            userId: userId,
            status: data.status || 'PENDING',
            items: items.map(i => ({
              productId: i.productId || i.product?.id,
              quantity: i.quantity
            })).filter(i => i.productId)
          });
          removeFromRecycleBin(binId);
          renderBin();
          showMsg(msg, `Order "${label}" restored successfully.`, 'success');
        }
      }

    } else {
      showMsg(msg, `Unknown item type "${type}" — cannot restore.`, 'error');
    }
  } catch (err) {
    showMsg(msg, `Failed to restore "${label}": ${err.message || 'Backend error'}`, 'error');
  } finally {
    _restoreInFlight.delete(binId);
    // renderBin() may have already replaced this node on success; only
    // reset it if it's still attached (i.e. the restore failed/was skipped).
    if (btn && btn.isConnected) { btn.disabled = false; btn.textContent = '↩ Restore'; }
  }
}

function purgeBinItem(binId, label) {
  if (!confirm(`Permanently delete "${label}" from the recycle bin? This cannot be undone.`)) return;
  removeFromRecycleBin(binId);
  renderBin();
  showMsg(document.getElementById('bin-msg'), `"${label}" permanently deleted.`, 'success');
}
