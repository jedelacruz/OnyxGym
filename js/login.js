// ============================================
// ONYX GYM - Login Page
// ============================================

document.addEventListener('DOMContentLoaded', () => {

  // If already logged in, redirect
  if (isLoggedIn()) {
    window.location.href = isAdmin() ? 'admin.html' : (getRedirect() || 'dashboard.html');
    return;
  }

  const form = document.querySelector('.auth-form');
  const submitBtn = form.querySelector('[type="submit"]');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const email = document.getElementById('login-email').value.trim();
    const password = document.getElementById('login-password').value;

    if (!email || !password) {
      showError(form, 'Please fill in all fields.');
      return;
    }

    submitBtn.textContent = 'Authenticating...';
    submitBtn.disabled = true;

    try {
      const data = await login(email, password);

      // Redirect based on role
      if (data.role === 'ADMIN') {
        window.location.href = 'admin.html';
      } else {
        const target = getRedirect() || 'dashboard.html';
        try {
          const fullUser = await getUserById(data.userId);
          if (!fullUser.profileCompleted) {
            window.location.href = `complete-profile.html?next=${encodeURIComponent(target)}`;
            return;
          }
        } catch (e) {
          console.error('Failed to check profile status:', e);
        }
        window.location.href = target;
      }

    } catch (err) {
      showError(form, 'Invalid email or password.');
      submitBtn.textContent = 'Access Lab';
      submitBtn.disabled = false;
    }
  });

  function getRedirect() {
    const params = new URLSearchParams(window.location.search);
    const target = params.get('redirect');
    if (!target || target.includes('://') || target.startsWith('//')) return null;
    return target;
  }

  function showError(form, msg) {
    let el = form.querySelector('.form-error');
    if (!el) {
      el = document.createElement('p');
      el.className = 'form-error';
      el.style.cssText = 'color:#ff4444;margin-top:8px;font-size:0.875rem;';
      form.appendChild(el);
    }
    el.textContent = msg;
  }
});
