// ============================================
// ONYX GYM — Small UI helpers (no data / API logic here)
// Everything that reads or saves data is done in PHP.
// This file only handles things a browser has to do itself:
//   - show / hide password
//   - open the notification bell dropdown
//   - close a modal when clicking the dark background or pressing Esc
//   - show the right payment fields at checkout
//   - preview an image before uploading
//   - auto-submit filters, confirm before deleting
// ============================================
(function () {
  'use strict';

  // Show / hide password (login & register use data-toggle, member/admin forms use data-toggle-password)
  document.querySelectorAll('[data-toggle], [data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.toggle || btn.dataset.togglePassword);
      if (!input) return;
      var hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      var show = btn.querySelector('.eye-show');
      var hide = btn.querySelector('.eye-hide');
      if (show) show.style.display = hidden ? 'none' : '';
      if (hide) hide.style.display = hidden ? '' : 'none';
    });
  });

  // Toggle a dropdown (notification bell, analytics view menu)
  document.querySelectorAll('[data-toggle-open]').forEach(function (btn) {
    var target = document.getElementById(btn.dataset.toggleOpen);
    if (!target) return;
    btn.addEventListener('click', function (e) {
      e.stopPropagation();
      var open = target.classList.toggle('is-open');
      btn.classList.toggle('is-open', open);
      btn.setAttribute('aria-expanded', String(open));
    });
    document.addEventListener('click', function (e) {
      if (!target.contains(e.target)) {
        target.classList.remove('is-open');
        btn.classList.remove('is-open');
        btn.setAttribute('aria-expanded', 'false');
      }
    });
  });

  // Modals are opened by PHP (a ?modal=... link). Clicking the backdrop or Esc goes to the close link.
  document.querySelectorAll('[data-close-href]').forEach(function (overlay) {
    overlay.addEventListener('click', function (e) {
      if (e.target === overlay) window.location.href = overlay.dataset.closeHref;
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    var open = document.querySelector('.is-open[data-close-href]');
    if (open) window.location.href = open.dataset.closeHref;
  });
  if (document.querySelector('.is-open[data-close-href]')) document.body.style.overflow = 'hidden';

  // Checkout: show only the fields for the chosen payment method
  var payRadios = document.querySelectorAll('input[name="pay_method"]');
  function updatePayPanels() {
    var checked = document.querySelector('input[name="pay_method"]:checked');
    var method = checked ? checked.value : 'CREDIT_CARD';
    document.querySelectorAll('[data-pay-panel]').forEach(function (panel) {
      panel.style.display = panel.dataset.payPanel === method ? 'block' : 'none';
    });
  }
  payRadios.forEach(function (r) { r.addEventListener('change', updatePayPanels); });
  if (payRadios.length) updatePayPanels();

  // Checkout: "billing same as shipping" checkbox
  var billingSame = document.getElementById('billing-same');
  var billingFields = document.getElementById('billing-fields');
  function toggleBilling() {
    if (!billingSame || !billingFields) return;
    billingFields.style.display = billingSame.checked ? 'none' : 'block';
    billingFields.querySelectorAll('[data-required]').forEach(function (el) { el.required = !billingSame.checked; });
  }
  if (billingSame) { billingSame.addEventListener('change', toggleBilling); toggleBilling(); }

  // Image preview before upload: <input type="file" data-preview="img-id" data-preview-wrap="wrap-id">
  document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
    input.addEventListener('change', function () {
      var img = document.getElementById(input.dataset.preview);
      var wrap = document.getElementById(input.dataset.previewWrap || '');
      var file = input.files && input.files[0];
      if (!img) return;
      if (!file) { if (wrap) wrap.style.display = 'none'; return; }
      img.src = URL.createObjectURL(file);
      img.style.display = 'block';
      if (wrap) wrap.style.display = 'block';
      var nameEl = document.getElementById(input.dataset.previewName || '');
      if (nameEl) nameEl.textContent = file.name;
    });
  });
  document.querySelectorAll('[data-clear-file]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.dataset.clearFile);
      if (!input) return;
      input.value = '';
      var wrap = document.getElementById(input.dataset.previewWrap || '');
      if (wrap) wrap.style.display = 'none';
    });
  });

  // Submit the form as soon as a filter / checkbox changes
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) el.form.submit(); });
  });

  // Ask before destructive actions: <form data-confirm="Delete this?">
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (!window.confirm(form.dataset.confirm)) e.preventDefault();
    });
  });

  // Inventory stock modal: live "new stock will be" preview
  var stockMode = document.getElementById('stock-mode');
  var stockAmount = document.getElementById('stock-amount');
  var stockPreview = document.getElementById('stock-preview');
  function updateStockPreview() {
    if (!stockMode || !stockAmount || !stockPreview) return;
    var current = parseInt(stockPreview.dataset.current, 10) || 0;
    var amount = parseInt(stockAmount.value, 10) || 0;
    var next = stockMode.value === 'set' ? amount : stockMode.value === 'add' ? current + amount : Math.max(0, current - amount);
    stockPreview.textContent = next;
    stockPreview.style.color = next === 0 ? '#ff5555' : next <= 5 ? '#ffaa00' : '#00cc66';
  }
  if (stockMode) { stockMode.addEventListener('change', updateStockPreview); stockAmount.addEventListener('input', updateStockPreview); updateStockPreview(); }

  // Membership modal: show the reason box only when "Suspended" is picked
  var memStatus = document.getElementById('mem-status');
  var reasonField = document.getElementById('mem-suspend-reason-field');
  function toggleReason() { if (reasonField) reasonField.style.display = memStatus.value === 'SUSPENDED' ? 'block' : 'none'; }
  if (memStatus) { memStatus.addEventListener('change', toggleReason); toggleReason(); }

  // Gateway page: Card / GCash tabs (<input data-pay-tab> + <div data-pay-panel hidden>)
  var tabRadios = document.querySelectorAll('input[data-pay-tab]');
  function updateTabs() {
    var checked = document.querySelector('input[data-pay-tab]:checked');
    document.querySelectorAll('[data-pay-panel]').forEach(function (panel) {
      panel.hidden = !checked || panel.dataset.payPanel !== checked.value;
    });
  }
  tabRadios.forEach(function (r) { r.addEventListener('change', updateTabs); });
  if (tabRadios.length) updateTabs();

  // Card number "4242 4242 ..." and expiry "MM/YY" formatting while typing
  document.querySelectorAll('[data-format="card"]').forEach(function (input) {
    input.addEventListener('input', function () {
      var d = input.value.replace(/\D/g, '').slice(0, 19);
      input.value = d.replace(/(.{4})/g, '$1 ').trim();
    });
  });
  document.querySelectorAll('[data-format="expiry"]').forEach(function (input) {
    input.addEventListener('input', function () {
      var d = input.value.replace(/\D/g, '').slice(0, 4);
      input.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
    });
  });

  // Prevent double submits: <button data-once> is disabled after the first click
  document.querySelectorAll('button[data-once]').forEach(function (btn) {
    if (!btn.form) return;
    btn.form.addEventListener('submit', function () {
      setTimeout(function () { btn.disabled = true; btn.textContent = 'Processing…'; }, 0);
    });
  });

  // Admin / staff sidebar drawer on phones
  var drawerBtn = document.querySelector('[data-open-sidebar]');
  var sidebar = document.getElementById('admin-sidebar');
  if (drawerBtn && sidebar) {
    drawerBtn.addEventListener('click', function () {
      var open = sidebar.classList.toggle('is-open');
      drawerBtn.setAttribute('aria-expanded', String(open));
      document.body.classList.toggle('sidebar-open', open);
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && sidebar.classList.contains('is-open')) drawerBtn.click();
    });
    var scrim = document.querySelector('[data-close-sidebar]');
    if (scrim) scrim.addEventListener('click', function () { if (sidebar.classList.contains('is-open')) drawerBtn.click(); });
  }

  // QR codes: <div data-qr="text"> (uses qrcodejs from the CDN when available; the text is shown underneath anyway)
  var qrEls = document.querySelectorAll('[data-qr]');
  if (qrEls.length && window.QRCode) {
    qrEls.forEach(function (el) {
      el.innerHTML = '';
      new window.QRCode(el, { text: el.dataset.qr, width: parseInt(el.dataset.qrSize || '160', 10), height: parseInt(el.dataset.qrSize || '160', 10), colorDark: '#000000', colorLight: '#ffffff', correctLevel: window.QRCode.CorrectLevel.M });
      // the library draws a canvas + img without a text alternative
      el.setAttribute('role', 'img');
      el.setAttribute('aria-label', el.dataset.qrLabel || 'QR code to show at the front desk');
      el.querySelectorAll('img, canvas').forEach(function (n) { n.setAttribute('alt', ''); n.setAttribute('aria-hidden', 'true'); });
    });
  }

  // Wide tables scroll sideways on phones: make those boxes reachable and scrollable with the keyboard
  document.querySelectorAll('.admin-table-wrap, .member-table-wrap, .order-table-wrap, .compare-scroll').forEach(function (box) {
    if (box.scrollWidth > box.clientWidth + 1 && !box.hasAttribute('tabindex')) {
      box.setAttribute('tabindex', '0');
      box.setAttribute('role', 'region');
      box.setAttribute('aria-label', 'Table (scroll sideways for more columns)');
    }
  });

  // Shop preview gallery: clicking a thumbnail swaps the main image
  document.querySelectorAll('[data-thumb-src]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var main = document.querySelector('[data-shop-modal-main]');
      if (main) main.src = btn.dataset.thumbSrc;
      document.querySelectorAll('[data-thumb-src]').forEach(function (b) { b.classList.toggle('is-active', b === btn); });
    });
  });

  // Print buttons
  document.querySelectorAll('[data-print]').forEach(function (btn) {
    btn.addEventListener('click', function () { window.print(); });
  });
})();
