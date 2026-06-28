// ============================================
// ONYX GYM - Membership Page
// Guest: plan selection | Member: current plan + upgrade
// ============================================

document.addEventListener('DOMContentLoaded', () => {
  injectPlanModals();

  const user = getUser();
  const isMember = user && user.role !== 'ADMIN';

  if (isMember) {
    document.getElementById('membership-guest-view').style.display = 'none';
    document.getElementById('membership-member-view').style.display = 'block';
    renderMemberMembership(user);
  } else {
    bindGuestPlanButtons();
  }
});

function bindGuestPlanButtons() {
  document.querySelector('.btn-std')?.addEventListener('click', e => {
    e.preventDefault();
    handlePlanSelect('STANDARD');
  });
  document.querySelector('.btn-elite')?.addEventListener('click', e => {
    e.preventDefault();
    handlePlanSelect('ELITE');
  });
}

function renderMemberMembership(user) {
  const data = getMemberData(user.id);
  const hasPlan = !!data?.plan;
  const hasActive = hasPlan && data.status === 'ACTIVE' && getDaysLeft(data.expiryDate) > 0;
  const noPlanEl = document.getElementById('mem-no-plan');
  const currentSection = document.getElementById('mem-current-section');
  const otherSection = document.getElementById('mem-other-section');

  if (hasPlan) {
    renderCurrentPlan(data);
    currentSection.style.display = 'block';
    noPlanEl.style.display = 'none';
  } else {
    noPlanEl.style.display = 'block';
    currentSection.style.display = 'none';
  }

  renderOtherPlans(user.id, data?.plan || null, hasActive);
  otherSection.style.display = 'block';
}

function renderCurrentPlan(data) {
  const plan = MEMBERSHIP_PLANS[data.plan];
  if (!plan) return;

  const daysLeft = getDaysLeft(data.expiryDate);
  const isActive = data.status === 'ACTIVE' && daysLeft > 0;
  const card = document.getElementById('mem-current-card');
  const badge = document.getElementById('mem-current-badge');

  document.getElementById('mem-current-name').textContent = plan.name.toUpperCase();
  document.getElementById('mem-current-price').textContent = formatPlanPrice(data.plan);
  document.getElementById('mem-current-status').textContent = isActive ? 'Active' : 'Inactive';
  document.getElementById('mem-current-since').textContent = formatDisplayDate(data.joinedDate);
  document.getElementById('mem-current-expiry').textContent = formatDisplayDate(data.expiryDate);
  document.getElementById('mem-current-days').textContent = daysLeft + ' days';
  document.getElementById('mem-current-cost').textContent = formatPlanPrice(data.plan);

  badge.textContent = isActive ? 'Active' : 'Inactive';
  badge.className = 'member-badge ' + (isActive ? 'member-badge--active' : 'member-badge--inactive');
  card.classList.toggle('is-inactive', !isActive);

  document.getElementById('mem-current-access').innerHTML = (plan.access || []).map(row => `
    <li>
      <span>${memberEscHtml(row.label)}</span>
      <span>${memberEscHtml(row.value)}</span>
    </li>
  `).join('');

  const renewWrap = document.getElementById('mem-renew-wrap');
  const renewBtn = document.getElementById('mem-renew-btn');
  if (!isActive && renewWrap) {
    renewWrap.style.display = 'block';
    renewBtn?.replaceWith(renewBtn.cloneNode(true));
    document.getElementById('mem-renew-btn')?.addEventListener('click', () => {
      setActivatePlan(data.plan);
      window.location.href = 'membership-activate.html';
    });
  } else if (renewWrap) {
    renewWrap.style.display = 'none';
  }
}

function renderOtherPlans(userId, currentPlanId, hasActive) {
  const label = document.getElementById('mem-other-label');
  const grid = document.getElementById('mem-other-grid');

  if (!hasActive) {
    label.textContent = currentPlanId ? 'Change Plan' : 'Choose a Plan';
    if (currentPlanId) {
      grid.innerHTML = buildPlanCard(getOtherPlanId(currentPlanId), currentPlanId);
      bindPlanCardButtons(currentPlanId);
    } else {
      grid.innerHTML = ['STANDARD', 'ELITE'].map(planId => buildPlanCard(planId, null)).join('');
      bindPlanCardButtons(null);
    }
    return;
  }

  const otherId = getOtherPlanId(currentPlanId);
  const isUpgrade = otherId === 'ELITE';
  label.textContent = isUpgrade ? 'Upgrade Your Plan' : 'Other Plan';

  grid.innerHTML = buildPlanCard(otherId, currentPlanId);
  bindPlanCardButtons(currentPlanId);
}

function buildPlanCard(planId, currentPlanId) {
  const plan = MEMBERSHIP_PLANS[planId];
  if (!plan) return '';

  const isCurrent = planId === currentPlanId;
  const isUpgrade = currentPlanId === 'STANDARD' && planId === 'ELITE';
  const isDowngrade = currentPlanId === 'ELITE' && planId === 'STANDARD';

  let btnLabel = 'Select Plan';
  let btnDisabled = false;
  if (isCurrent) {
    btnLabel = 'Current Plan';
    btnDisabled = true;
  } else if (isUpgrade) {
    btnLabel = 'Upgrade to Elite';
  } else if (isDowngrade) {
    btnLabel = 'Request Downgrade';
  } else if (!currentPlanId) {
    btnLabel = 'Activate ' + plan.name;
  }

  return `
    <div class="mem-other-card${planId === 'ELITE' ? ' is-elite' : ''}">
      <h3>${memberEscHtml(plan.name.toUpperCase())}</h3>
      <p class="mem-plan-price">${formatPlanPrice(planId)}</p>
      <ul class="mem-other-features">
        ${(plan.access || plan.features).map(item => {
          const text = typeof item === 'string' ? item : `${item.label}: ${item.value}`;
          return `<li>${memberEscHtml(text)}</li>`;
        }).join('')}
      </ul>
      <button type="button" class="member-btn${isDowngrade ? ' member-btn--ghost' : ''}"
        data-plan-select="${planId}"
        data-is-upgrade="${isUpgrade}"
        data-is-downgrade="${isDowngrade}"
        ${btnDisabled ? 'disabled' : ''}
        id="plan-btn-${planId}">${btnLabel}</button>
      ${isDowngrade ? '<p style="font-size:0.7rem;color:var(--text-muted);margin:0.75rem 0 0;text-align:center" id="downgrade-notice">Downgrades require 30-day notice before next billing cycle.</p>' : ''}
    </div>`;
}

function bindPlanCardButtons(currentPlanId) {
  const user = getUser();
  // Restore submitted state if already requested
  if (user) {
    const reqKey = `onyx_downgrade_req_${user.id}`;
    if (localStorage.getItem(reqKey)) {
      const btn = document.querySelector('[data-is-downgrade="true"]');
      if (btn) { btn.disabled = true; btn.textContent = 'Request Submitted'; }
    }
  }
  document.querySelectorAll('[data-plan-select]').forEach(btn => {
    btn.addEventListener('click', () => {
      const planId = btn.dataset.planSelect;
      if (btn.dataset.isUpgrade === 'true') {
        openUpgradeModal(planId);
      } else if (btn.dataset.isDowngrade === 'true') {
        handleDowngradeRequest(btn, currentPlanId, planId);
      } else {
        handlePlanSelect(planId);
      }
    });
  });
}

function handleDowngradeRequest(btn, fromPlanId, toPlanId) {
  const user = getUser();
  if (!user) { showLoginPrompt(); return; }

  // Check if already requested
  const reqKey = `onyx_downgrade_req_${user.id}`;
  const existing = localStorage.getItem(reqKey);
  if (existing) {
    showMemberMsg(document.getElementById('mem-msg'),
      'You already have a pending downgrade request. Our team will contact you before your next billing cycle.', 'success');
    return;
  }

  // Store the request locally and log it
  const request = {
    userId: user.id,
    fromPlan: fromPlanId,
    toPlan: toPlanId,
    requestedAt: new Date().toISOString(),
    status: 'PENDING'
  };
  localStorage.setItem(reqKey, JSON.stringify(request));

  // Log to backend audit (best-effort)
  apiFetch('/audit-logs', {
    method: 'POST',
    body: JSON.stringify({
      action: 'DOWNGRADE_REQUEST',
      description: `Member #${user.id} (${user.fullName}) requested downgrade from ${fromPlanId} to ${toPlanId}`
    })
  }).catch(() => {});

  // Update button state
  btn.disabled = true;
  btn.textContent = 'Request Submitted';

  showMemberMsg(document.getElementById('mem-msg'),
    'Downgrade request submitted! Our team will process it before your next billing cycle. You\'ll keep your current benefits until then.', 'success');
}

function openUpgradeModal(planId) {
  const plan = MEMBERSHIP_PLANS[planId];
  const current = MEMBERSHIP_PLANS.STANDARD;
  const diff = plan.price - current.price;

  const content = document.getElementById('plan-modal-content');
  content.innerHTML = `
    <button type="button" class="member-modal-close" onclick="closePlanModal()" aria-label="Close">&times;</button>
    <p class="member-modal-plan">Upgrade to ${memberEscHtml(plan.name)}</p>
    <p class="member-modal-price">${formatPlanPrice(planId)}</p>
    <p style="color:var(--text-muted);font-size:0.85rem;margin:0 0 1rem">
      Your plan will upgrade immediately. New monthly rate: ${formatPlanPrice(planId)}
      (+${formatMoney(diff)} vs Standard).
    </p>
    <ul class="member-modal-features">
      ${plan.features.map(f => `<li>${memberEscHtml(f)}</li>`).join('')}
    </ul>
    <button type="button" class="member-btn" style="width:100%" id="plan-modal-upgrade">Confirm Upgrade</button>
  `;

  document.getElementById('plan-modal-upgrade')?.addEventListener('click', () => {
    const user = getUser();
    upgradeMembership(user.id, planId);
    closePlanModal();
    showMemberMsg(document.getElementById('mem-msg'), `Upgraded to ${plan.name}! Your access has been updated.`, 'success');
    renderMemberMembership(user);
  });

  document.getElementById('plan-modal-overlay')?.classList.add('is-open');
}

function handlePlanSelect(planId) {
  if (!isLoggedIn()) {
    showLoginPrompt();
    return;
  }
  if (isAdmin()) {
    window.location.href = 'admin.html';
    return;
  }
  openPlanModal(planId);
}

function injectPlanModals() {
  if (document.getElementById('plan-modal-overlay')) return;

  const overlay = document.createElement('div');
  overlay.className = 'member-modal-overlay';
  overlay.id = 'plan-modal-overlay';
  overlay.innerHTML = `<div class="member-modal member-modal-wrap" id="plan-modal-content"></div>`;
  document.body.appendChild(overlay);

  overlay.addEventListener('click', e => {
    if (e.target === overlay) closePlanModal();
  });
}

function openPlanModal(planId) {
  const plan = MEMBERSHIP_PLANS[planId];
  if (!plan) return;

  const content = document.getElementById('plan-modal-content');
  content.innerHTML = `
    <button type="button" class="member-modal-close" onclick="closePlanModal()" aria-label="Close">&times;</button>
    <p class="member-modal-plan">${memberEscHtml(plan.name)}</p>
    <p class="member-modal-price">${formatPlanPrice(planId)}</p>
    <ul class="member-modal-features">
      ${plan.features.map(f => `<li>${memberEscHtml(f)}</li>`).join('')}
    </ul>
    <button type="button" class="member-btn" style="width:100%" id="plan-modal-select">Activate Plan</button>
  `;

  document.getElementById('plan-modal-select')?.addEventListener('click', () => {
    setActivatePlan(planId);
    window.location.href = 'membership-activate.html';
  });

  document.getElementById('plan-modal-overlay')?.classList.add('is-open');
}

function closePlanModal() {
  document.getElementById('plan-modal-overlay')?.classList.remove('is-open');
}

function showLoginPrompt() {
  const existing = document.getElementById('login-prompt-modal');
  if (existing) existing.remove();

  const modal = document.createElement('div');
  modal.id = 'login-prompt-modal';
  modal.className = 'member-modal-overlay is-open';
  modal.innerHTML = `
    <div class="member-modal member-modal-wrap">
      <h2 class="member-modal-plan" style="font-size:1.25rem">Access Restricted</h2>
      <p style="color:var(--text-muted);font-size:0.9rem;line-height:1.6;margin:0 0 1.5rem">
        Log in or register to select a membership plan.
      </p>
      <div style="display:flex;gap:0.75rem;justify-content:center;flex-wrap:wrap">
        <a href="login.html?redirect=membership.html" class="member-btn">Login</a>
        <a href="register.html" class="member-btn member-btn--ghost">Register</a>
        <button type="button" class="member-btn member-btn--ghost" onclick="document.getElementById('login-prompt-modal').remove()">Cancel</button>
      </div>
    </div>
  `;
  document.body.appendChild(modal);
  modal.addEventListener('click', e => { if (e.target === modal) modal.remove(); });
}
