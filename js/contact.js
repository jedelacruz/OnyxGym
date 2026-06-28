// ============================================
// ONYX GYM — Contact Form
// Saves messages locally and to backend
// ============================================

const CONTACT_MSGS_KEY = 'onyx_contact_messages';

document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('.contact-form');
  if (!form) return;

  // Pre-fill name and email if member is logged in; hide email field
  const user = typeof getUser === 'function' ? getUser() : null;
  const emailField = document.getElementById('email');
  const emailWrapper = emailField?.closest('.form-field');

  if (user) {
    const nameInput = document.getElementById('name');
    if (nameInput && !nameInput.value) nameInput.value = user.fullName || '';

    // Pre-fill email and hide the field (they're already identified)
    if (emailField) {
      // Try to get full email from backend; fall back to session data
      if (typeof getUserById === 'function') {
        getUserById(user.id)
          .then(fullUser => { if (fullUser?.email) emailField.value = fullUser.email; })
          .catch(() => {});
      }
      // Hide the email row for logged-in users
      if (emailWrapper) emailWrapper.style.display = 'none';
      emailField.required = false;
    }
  }

  form.addEventListener('submit', async e => {
    e.preventDefault();
    const btn = form.querySelector('[type="submit"]');
    const name = (document.getElementById('name')?.value || '').trim();
    const msg = (document.getElementById('msg')?.value || '').trim();

    // Use session email if logged in, otherwise read from (visible) field
    let email = '';
    if (user) {
      email = emailField?.value?.trim() || user.email || '';
      // If we still don't have it, try fetching again
      if (!email && typeof getUserById === 'function') {
        try {
          const fullUser = await getUserById(user.id);
          email = fullUser?.email || '';
        } catch {}
      }
    } else {
      email = emailField?.value?.trim() || '';
    }

    if (!name || !email || !msg) {
      showFormError(form, 'Please fill in all fields.');
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      showFormError(form, 'Please enter a valid email address.');
      return;
    }

    btn.disabled = true;
    btn.textContent = 'Sending…';
    clearFormMsg(form);

    const message = {
      id: Date.now(),
      name,
      email,
      message: msg,
      sentAt: new Date().toISOString(),
      status: 'UNREAD',
      userId: user?.id || null
    };

    // Save to localStorage (admin can read this)
    try {
      const all = JSON.parse(localStorage.getItem(CONTACT_MSGS_KEY) || '[]');
      all.unshift(message);
      localStorage.setItem(CONTACT_MSGS_KEY, JSON.stringify(all));
    } catch {}

    // Also try to post to backend audit log so admin sees it
    try {
      if (typeof apiFetch === 'function') {
        await apiFetch('/audit-logs', {
          method: 'POST',
          body: JSON.stringify({
            action: 'CONTACT_MESSAGE',
            description: `Contact from ${name} <${email}>: ${msg.substring(0, 200)}`
          })
        });
      }
    } catch {}

    // Show success
    form.innerHTML = `
      <div class="contact-success">
        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="var(--accent)" stroke-width="2" aria-hidden="true" style="margin-bottom:1rem">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
          <polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        <h3 style="color:var(--text-main);margin:0 0 0.5rem">Message Sent!</h3>
        <p style="color:var(--text-muted);font-size:0.9rem;margin:0">Thanks, <strong>${escHtmlBasic(name)}</strong>. Your message has been received.</p>
      </div>`;
  });
});

function showFormError(form, msg) {
  let errEl = form.querySelector('.contact-form-error');
  if (!errEl) {
    errEl = document.createElement('p');
    errEl.className = 'contact-form-error';
    errEl.style.cssText = 'color:#ff5555;font-size:0.85rem;margin:0.75rem 0 0;text-align:center';
    form.appendChild(errEl);
  }
  errEl.textContent = msg;
}

function clearFormMsg(form) {
  form.querySelector('.contact-form-error')?.remove();
}

function escHtmlBasic(str) {
  return String(str).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}
