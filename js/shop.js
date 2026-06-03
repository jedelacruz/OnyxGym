// ============================================
// ONYX GYM - Shop Page
// Links existing HTML cards to backend API
// ============================================

document.addEventListener('DOMContentLoaded', async () => {

  // Maps your HTML data-product-id to database product names
  // This lets us find the right DB product for each card
  const PRODUCT_NAME_MAP = {
    'adjustable_dumbell': 'Adjustable Dumbbell',
    'ascent_trainer':     'Ascent Trainer',
    'foldable_bench':     'Foldable Bench',
    'half_rack':          'Half Rack',
    'indoor_cycle':       'Indoor Cycle',
    'rowers':             'Rowers',
    'treadmill':          'Treadmill',
    'creatine':           'Creatine Monohydrate',
    'mass_gainer':        'Hyper Mass',
    'whey_protein':       'Hydro Whey Zero'
  };

  let dbProducts = []; // products from backend

  // ---- Load products from backend ----
  try {
    dbProducts = await getProducts();
  } catch (err) {
    console.error('Could not load products from backend:', err);
  }

  // ---- Match each HTML card to its DB product ----
  const cards = document.querySelectorAll('[data-product-id]');

  cards.forEach(card => {
    const htmlId = card.dataset.productId;
    const mappedName = PRODUCT_NAME_MAP[htmlId];

    // Find matching product in DB by name
    const dbProduct = dbProducts.find(p =>
      p.name.toLowerCase() === (mappedName || '').toLowerCase()
    );

    if (dbProduct) {
      // Store the real DB id on the card
      card.dataset.dbId = dbProduct.id;

      // Update stock display if element exists
      const metaEl = card.querySelector('.shop-card-meta');
      if (metaEl && !card.querySelector('.shop-card-stock')) {
        const stockEl = document.createElement('p');
        stockEl.className = 'shop-card-stock';
        stockEl.style.cssText = 'font-size:0.7rem;color:#888;margin-top:2px;';
        stockEl.textContent = dbProduct.stock > 0
          ? `Stock: ${dbProduct.stock}`
          : 'OUT OF STOCK';
        metaEl.appendChild(stockEl);
      }

      // Disable card if out of stock
      if (dbProduct.stock === 0) {
        card.style.opacity = '0.5';
        const btn = card.querySelector('.shop-card-btn');
        if (btn) btn.textContent = 'Out of Stock';
      }
    }
  });

  // ---- Handle "Buy Now" in modal ----
  const modal = document.querySelector('[data-shop-modal]');
  const buyBtn = modal ? modal.querySelector('.shop-modal-buy') : null;

  if (buyBtn) {
    // Replace "Buy Now" with "Add to Cart"
    buyBtn.textContent = 'Add to Cart';

    buyBtn.addEventListener('click', async () => {
      if (!isLoggedIn()) {
        window.location.href = 'login.html';
        return;
      }

      const dbId = buyBtn.dataset.currentDbId;
      if (!dbId) {
        alert('Product not found in database. Please seed the products first.');
        return;
      }

      buyBtn.textContent = 'Adding...';
      buyBtn.disabled = true;

      try {
        await addToCart(Number(dbId), 1);
        buyBtn.textContent = 'Added to Cart ✓';
        buyBtn.style.background = '#00ff88';
        buyBtn.style.color = '#000';
        setTimeout(() => {
          buyBtn.textContent = 'Add to Cart';
          buyBtn.style.background = '';
          buyBtn.style.color = '';
          buyBtn.disabled = false;
        }, 2000);
      } catch (err) {
        buyBtn.textContent = 'Failed — try again';
        buyBtn.disabled = false;
      }
    });
  }

  // ---- Hook into existing modal open to pass DB id ----
  // When a card's "View Product" button is clicked, set the current DB id
  cards.forEach(card => {
    const viewBtn = card.querySelector('.shop-card-btn');
    if (viewBtn) {
      viewBtn.addEventListener('click', () => {
        if (buyBtn) {
          buyBtn.dataset.currentDbId = card.dataset.dbId || '';
          // Show out of stock state on modal button if needed
          const dbProduct = dbProducts.find(p => p.id == card.dataset.dbId);
          if (dbProduct && dbProduct.stock === 0) {
            buyBtn.textContent = 'Out of Stock';
            buyBtn.disabled = true;
          } else {
            buyBtn.textContent = 'Add to Cart';
            buyBtn.disabled = false;
            buyBtn.style.background = '';
            buyBtn.style.color = '';
          }
        }
      });
    }
  });

  // ---- Update nav for logged in user ----
  const user = getUser();
  const loginLink = document.querySelector('.nav-login');
  const registerLink = document.querySelector('.nav-register');

  if (user && loginLink) {
    loginLink.textContent = user.fullName.split(' ')[0];
    loginLink.href = '#';
    if (registerLink) {
      registerLink.textContent = 'Logout';
      registerLink.href = '#';
      registerLink.addEventListener('click', (e) => {
        e.preventDefault();
        clearSession();
        window.location.reload();
      });
    }
  }

});