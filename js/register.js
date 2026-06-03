// ============================================
// ONYX GYM - Register Page
// ============================================

document.addEventListener('DOMContentLoaded', () => {

  const form = document.querySelector('.auth-form');
  const submitBtn = form.querySelector('[type="submit"]');

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const fullName = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const password = document.getElementById('reg-password').value;
    const password2 = document.getElementById('reg-password2').value;

    if (!fullName || !email || !password || !password2) {
      showError(form, 'Please fill in all fields.');
      return;
    }

    if (password !== password2) {
      showError(form, 'Passwords do not match.');
      return;
    }

    if (password.length < 6) {
      showError(form, 'Password must be at least 6 characters.');
      return;
    }

    submitBtn.textContent = 'Creating account...';
    submitBtn.disabled = true;

    try {
      await register(fullName, email, password, '');
      showSuccess(form, 'Account created! Redirecting to login...');
      setTimeout(() => window.location.href = 'login.html', 1500);

    } catch (err) {
      showError(form, err.message || 'Registration failed. Email may already exist.');
      submitBtn.textContent = 'Create account';
      submitBtn.disabled = false;
    }
  });

  function showError(form, msg) {
    let el = form.querySelector('.form-msg');
    if (!el) {
      el = document.createElement('p');
      el.className = 'form-msg';
      el.style.cssText = 'margin-top:8px;font-size:0.875rem;';
      form.appendChild(el);
    }
    el.style.color = '#ff4444';
    el.textContent = msg;
  }

  function showSuccess(form, msg) {
    let el = form.querySelector('.form-msg');
    if (!el) {
      el = document.createElement('p');
      el.className = 'form-msg';
      el.style.cssText = 'margin-top:8px;font-size:0.875rem;';
      form.appendChild(el);
    }
    el.style.color = '#00ff88';
    el.textContent = msg;
  }
});
