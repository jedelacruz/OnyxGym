// ============================================
// ONYX GYM — Membership Activation Flow
// ============================================

let pendingDetails = null;

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const planId = getActivatePlan();
  const plan = MEMBERSHIP_PLANS[planId] || MEMBERSHIP_PLANS.STANDARD;
  renderSummary(plan);

  const user = getUser();
  try {
    const fullUser = await getUserById(user.id);
    const { firstName, lastName } = splitFullName(fullUser.fullName);
    document.getElementById('act-first').value = firstName;
    document.getElementById('act-last').value = lastName;
    document.getElementById('act-email').value = fullUser.email || '';
    document.getElementById('act-phone').value = fullUser.phone || '';

    const meta = getMemberData(user.id);
    if (meta) {
      document.getElementById('act-gender').value = meta.gender || '';
      document.getElementById('act-dob').value = meta.dateOfBirth || '';
    }
  } catch (e) {
    console.error('Failed to prefill user:', e);
  }

  document.getElementById('details-form')?.addEventListener('submit', handleDetailsSubmit);
  document.getElementById('payment-form')?.addEventListener('submit', handlePaymentSubmit);
  document.getElementById('btn-back-details')?.addEventListener('click', () => goToStep(1));
  document.getElementById('btn-success-proceed')?.addEventListener('click', () => {
    clearActivatePlan();
    window.location.href = 'dashboard.html';
  });
});

function renderSummary(plan) {
  document.getElementById('summary-plan').textContent = plan.name;
  document.getElementById('summary-price').textContent = formatPlanPrice(plan.id);
  document.getElementById('summary-features').innerHTML =
    plan.features.map(f => `<li>${memberEscHtml(f)}</li>`).join('');
}

function goToStep(step) {
  document.querySelectorAll('.activate-panel').forEach(p => p.classList.remove('is-active'));
  document.getElementById(step === 1 ? 'panel-details' : 'panel-payment')?.classList.add('is-active');

  const s1 = document.getElementById('step-indicator-1');
  const s2 = document.getElementById('step-indicator-2');
  s1.classList.toggle('is-active', step === 1);
  s1.classList.toggle('is-done', step === 2);
  s2.classList.toggle('is-active', step === 2);
  s2.classList.toggle('is-done', false);
}

function handleDetailsSubmit(e) {
  e.preventDefault();
  pendingDetails = {
    firstName: document.getElementById('act-first').value.trim(),
    lastName: document.getElementById('act-last').value.trim(),
    email: document.getElementById('act-email').value.trim(),
    phone: document.getElementById('act-phone').value.trim(),
    gender: document.getElementById('act-gender').value,
    dateOfBirth: document.getElementById('act-dob').value
  };
  goToStep(2);
}

async function handlePaymentSubmit(e) {
  e.preventDefault();
  const msg = document.getElementById('activate-msg');
  const user = getUser();
  const planId = getActivatePlan();

  const card = document.getElementById('act-card-number').value.replace(/\s/g, '');
  if (card.length < 13) {
    showMemberMsg(msg, 'Please enter a valid card number.', 'error');
    return;
  }

  try {
    if (pendingDetails) {
      const fullUser = await getUserById(user.id);
      await updateUser(user.id, {
        fullName: joinFullName(pendingDetails.firstName, pendingDetails.lastName),
        email: pendingDetails.email,
        phone: pendingDetails.phone,
        role: fullUser.role,
        discountType: fullUser.discountType || 'NONE',
        password: fullUser.password
      });

      localStorage.setItem('user', JSON.stringify({
        id: user.id,
        fullName: joinFullName(pendingDetails.firstName, pendingDetails.lastName),
        role: user.role
      }));
    }

    activateMembership(user.id, planId, {
      gender: pendingDetails?.gender,
      dateOfBirth: pendingDetails?.dateOfBirth
    });

    document.getElementById('success-modal')?.classList.add('is-open');
  } catch (err) {
    showMemberMsg(msg, 'Activation failed. ' + (err.message || ''), 'error');
  }
}
