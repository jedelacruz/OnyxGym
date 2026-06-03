// ============================================
// ONYX GYM - Membership Page
// Blocks non-logged-in users from selecting plans
// ============================================

document.addEventListener('DOMContentLoaded', () => {

  // All membership action buttons
  const membershipBtns = document.querySelectorAll(
    '.btn-std, .btn-elite, [class*="btn-std"], [class*="btn-elite"]'
  );

  // Also catch by text content as fallback
  const allBtns = document.querySelectorAll('button');
  const targetBtns = [...allBtns].filter(btn => {
    const text = btn.textContent.trim().toLowerCase();
    return text.includes('join') ||
           text.includes('select standard') ||
           text.includes('select elite');
  });

  const combinedBtns = [...new Set([...membershipBtns, ...targetBtns])];

  combinedBtns.forEach(btn => {
    btn.addEventListener('click', (e) => {
      if (!isLoggedIn()) {
        e.preventDefault();
        e.stopImmediatePropagation();
        showLoginPrompt();
      }
      // If logged in, let original behavior continue
    });
  });

  function showLoginPrompt() {
    // Remove existing modal if any
    const existing = document.getElementById('login-prompt-modal');
    if (existing) existing.remove();

    const modal = document.createElement('div');
    modal.id = 'login-prompt-modal';
    modal.style.cssText = `
      position: fixed;
      inset: 0;
      background: rgba(0,0,0,0.85);
      display: flex;
      align-items: center;
      justify-content: center;
      z-index: 9999;
      backdrop-filter: blur(6px);
    `;

    modal.innerHTML = `
      <div style="
        background: #111;
        border: 1px solid #333;
        border-radius: 12px;
        padding: 2.5rem;
        max-width: 420px;
        width: 90%;
        text-align: center;
      ">
        <div style="font-size: 2.5rem; margin-bottom: 1rem;">🔒</div>
        <h2 style="
          color: #c8f135;
          font-size: 1.25rem;
          letter-spacing: 0.1em;
          margin-bottom: 0.75rem;
          text-transform: uppercase;
        ">Access Restricted</h2>
        <p style="
          color: #888;
          font-size: 0.9rem;
          line-height: 1.6;
          margin-bottom: 2rem;
        ">
          You need to be logged in to select a membership plan.<br/>
          Create an account or log in to continue.
        </p>
        <div style="display: flex; gap: 1rem; justify-content: center;">
          <a href="login.html" style="
            background: #c8f135;
            color: #000;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
            text-decoration: none;
            text-transform: uppercase;
          ">Login</a>
          <a href="register.html" style="
            background: transparent;
            color: #c8f135;
            padding: 0.75rem 1.5rem;
            border-radius: 6px;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.05em;
            text-decoration: none;
            text-transform: uppercase;
            border: 1px solid #c8f135;
          ">Register</a>
          <button onclick="document.getElementById('login-prompt-modal').remove()" style="
            background: transparent;
            color: #555;
            padding: 0.75rem 1rem;
            border-radius: 6px;
            font-size: 0.85rem;
            cursor: pointer;
            border: 1px solid #333;
            text-transform: uppercase;
          ">Cancel</button>
        </div>
      </div>
    `;

    document.body.appendChild(modal);

    // Close on backdrop click
    modal.addEventListener('click', (e) => {
      if (e.target === modal) modal.remove();
    });
  }

});
