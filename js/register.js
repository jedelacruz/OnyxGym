// ============================================
// ONYX GYM - Register Page
// ============================================

const SECURITY_QUESTIONS = [
  'What was the name of your first pet?',
  'What is your mother\'s maiden name?',
  'What was the name of your elementary school?',
  'What city were you born in?',
  'What was your childhood nickname?',
  'What is the name of your favorite teacher?',
  'What was the make of your first car?',
  'What is your favorite food?',
  'What street did you grow up on?',
  'Who is your childhood best friend?'
];

document.addEventListener('DOMContentLoaded', () => {

  const form = document.querySelector('.auth-form');
  const submitBtn = form.querySelector('[type="submit"]');
  const sqSelects = ['reg-sq1', 'reg-sq2', 'reg-sq3'].map(id => document.getElementById(id));

  function populateQuestionSelects() {
    const chosen = sqSelects.map(sel => sel.value);
    sqSelects.forEach((sel, idx) => {
      const current = sel.value;
      sel.innerHTML = '<option value="">Select a question</option>' +
        SECURITY_QUESTIONS
          .filter(q => !chosen.includes(q) || q === current)
          .map(q => `<option value="${q}"${q === current ? ' selected' : ''}>${q}</option>`)
          .join('');
    });
  }

  populateQuestionSelects();
  sqSelects.forEach(sel => sel.addEventListener('change', populateQuestionSelects));

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const fullName = document.getElementById('reg-name').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const password = document.getElementById('reg-password').value;
    const password2 = document.getElementById('reg-password2').value;

    const sq1 = document.getElementById('reg-sq1').value;
    const sq2 = document.getElementById('reg-sq2').value;
    const sq3 = document.getElementById('reg-sq3').value;
    const sa1 = document.getElementById('reg-sa1').value.trim();
    const sa2 = document.getElementById('reg-sa2').value.trim();
    const sa3 = document.getElementById('reg-sa3').value.trim();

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

    if (!sq1 || !sq2 || !sq3 || !sa1 || !sa2 || !sa3) {
      showError(form, 'Please select and answer all 3 security questions.');
      return;
    }

    if (sq1 === sq2 || sq1 === sq3 || sq2 === sq3) {
      showError(form, 'Please choose 3 different security questions.');
      return;
    }

    submitBtn.textContent = 'Creating account...';
    submitBtn.disabled = true;

    try {
      await register(fullName, email, password, '', {
        securityQuestion1: sq1, securityAnswer1: sa1,
        securityQuestion2: sq2, securityAnswer2: sa2,
        securityQuestion3: sq3, securityAnswer3: sa3
      });
      showSuccess(form, 'Account created! Setting up your profile...');
      await login(email, password);
      setTimeout(() => window.location.href = 'complete-profile.html', 900);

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
