// ============================================
// ONYX GYM — Forgot Password (3-step recovery)
// Step 1: email -> get security questions
// Step 2: answer questions -> get reset token
// Step 3: set new password using reset token
// After 3 failed answer attempts, offer a "Notify Admin" fallback.
// ============================================

const CONTACT_MSGS_KEY = 'onyx_contact_messages';
const MAX_ATTEMPTS = 3;

let fpEmail = '';
let fpResetToken = '';
let failedAttempts = 0;

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('fp-email-form')?.addEventListener('submit', handleEmailSubmit);
  document.getElementById('fp-questions-form')?.addEventListener('submit', handleAnswersSubmit);
  document.getElementById('fp-reset-form')?.addEventListener('submit', handleResetSubmit);
  document.getElementById('fp-notify-btn')?.addEventListener('click', handleNotifyAdmin);
});

function showMsg(text, type) {
  const el = document.getElementById('fp-msg');
  if (!el) return;
  el.style.color = type === 'error' ? '#ff4444' : type === 'success' ? '#00ff88' : 'var(--text-muted)';
  el.textContent = text;
}

function setLead(text) {
  const el = document.getElementById('fp-lead');
  if (el) el.textContent = text;
}

async function handleEmailSubmit(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('[type="submit"]');
  const email = document.getElementById('fp-email').value.trim();

  if (!email) {
    showMsg('Please enter your email address.', 'error');
    return;
  }

  btn.disabled = true;
  btn.textContent = 'Checking...';
  showMsg('', '');

  try {
    const questions = await getSecurityQuestions(email);
    fpEmail = email;

    document.getElementById('fp-q1-label').textContent = questions.question1;
    document.getElementById('fp-q2-label').textContent = questions.question2;
    document.getElementById('fp-q3-label').textContent = questions.question3;

    form.style.display = 'none';
    document.getElementById('fp-questions-form').style.display = 'block';
    setLead('Answer your 3 security questions to continue.');
  } catch (err) {
    showMsg(err.message || 'No account found with that email.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Continue';
  }
}

async function handleAnswersSubmit(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('[type="submit"]');

  const a1 = document.getElementById('fp-a1').value.trim();
  const a2 = document.getElementById('fp-a2').value.trim();
  const a3 = document.getElementById('fp-a3').value.trim();

  btn.disabled = true;
  btn.textContent = 'Verifying...';
  showMsg('', '');

  try {
    const result = await verifySecurityAnswers(fpEmail, a1, a2, a3);
    fpResetToken = result.resetToken;

    form.style.display = 'none';
    document.getElementById('fp-notify-block').style.display = 'none';
    document.getElementById('fp-reset-form').style.display = 'block';
    setLead('Verified! Set a new password for your account.');
    showMsg('', '');
  } catch (err) {
    failedAttempts++;
    showMsg(err.message || 'One or more answers were incorrect.', 'error');

    if (failedAttempts >= MAX_ATTEMPTS) {
      document.getElementById('fp-notify-block').style.display = 'block';
    }
  } finally {
    btn.disabled = false;
    btn.textContent = 'Verify Answers';
  }
}

async function handleResetSubmit(e) {
  e.preventDefault();
  const form = e.target;
  const btn = form.querySelector('[type="submit"]');

  const pw1 = document.getElementById('fp-new-password').value;
  const pw2 = document.getElementById('fp-new-password2').value;

  if (pw1.length < 6) {
    showMsg('Password must be at least 6 characters.', 'error');
    return;
  }
  if (pw1 !== pw2) {
    showMsg('Passwords do not match.', 'error');
    return;
  }

  btn.disabled = true;
  btn.textContent = 'Resetting...';
  showMsg('', '');

  try {
    await resetPassword(fpResetToken, pw1);
    form.style.display = 'none';
    document.getElementById('fp-success').style.display = 'block';
    setLead('All set.');
  } catch (err) {
    showMsg(err.message || 'Failed to reset password. Please start over.', 'error');
  } finally {
    btn.disabled = false;
    btn.textContent = 'Reset Password';
  }
}

function handleNotifyAdmin() {
  const btn = document.getElementById('fp-notify-btn');
  const alert = {
    id: Date.now(),
    name: 'Security Alert — Account Recovery',
    email: fpEmail || 'unknown',
    message: `A user at ${fpEmail || 'an unknown email'} failed their security questions ${failedAttempts} time(s) while trying to recover their password. They may need manual identity verification and a password reset.`,
    sentAt: new Date().toISOString(),
    status: 'UNREAD',
    userId: null,
    isSecurityAlert: true
  };

  try {
    const all = JSON.parse(localStorage.getItem(CONTACT_MSGS_KEY) || '[]');
    all.unshift(alert);
    localStorage.setItem(CONTACT_MSGS_KEY, JSON.stringify(all));
    btn.disabled = true;
    btn.textContent = 'Admin Notified ✓';
    showMsg('An admin has been notified and will help verify your identity.', 'success');
  } catch (err) {
    showMsg('Failed to notify admin. Please try contacting support directly.', 'error');
  }
}
