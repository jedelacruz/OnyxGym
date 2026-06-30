// ============================================
// ONYX GYM - Shop Page (API-driven)
// Renders products from backend — admin edits sync here
// ============================================

(function () {
  'use strict';

  const shopRoot = document.querySelector('[data-shop-page][data-shop-api]');
  if (!shopRoot) return;

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const grid = document.getElementById('shop-grid');
  const loadingEl = document.getElementById('shop-loading');
  const emptyState = shopRoot.querySelector('[data-shop-empty]');
  const catButtons = shopRoot.querySelectorAll('[data-shop-cat]');
  const searchInput = shopRoot.querySelector('[data-shop-search]');
  const modalRoot = shopRoot.querySelector('[data-shop-modal]');
  const modalBackdrop = shopRoot.querySelector('[data-shop-modal-backdrop]');
  const modalClose = shopRoot.querySelector('[data-shop-modal-close]');
  const modalMain = shopRoot.querySelector('[data-shop-modal-main]');
  const modalImage = shopRoot.querySelector('[data-shop-modal-image]');
  const modalTitle = shopRoot.querySelector('[data-shop-modal-title]');
  const modalCategory = shopRoot.querySelector('[data-shop-modal-category]');
  const modalPrice = shopRoot.querySelector('[data-shop-modal-price]');
  const modalText = shopRoot.querySelector('[data-shop-modal-text]');
  const modalSpecs = shopRoot.querySelector('[data-shop-modal-specs]');
  const modalThumbs = shopRoot.querySelector('[data-shop-modal-thumbs]');
  const buyBtn = modalRoot ? modalRoot.querySelector('.shop-modal-buy') : null;

  let products = [];
  let productMap = {};
  let activeCat = 'All';
  let currentProductId = null;
  let staggerObserver = null;

  function escHtml(str) {
    const div = document.createElement('div');
    div.textContent = str ?? '';
    return div.innerHTML;
  }

  function formatMoney(amount) {
    return '₱' + Number(amount).toLocaleString('en-PH', { minimumFractionDigits: 0 });
  }

  function elementMostlyVisible(el) {
    const r = el.getBoundingClientRect();
    const vh = window.innerHeight || document.documentElement.clientHeight;
    const margin = Math.max(48, vh * 0.06);
    return r.bottom > margin && r.top < vh - margin;
  }

  function buildProductMap(list) {
    productMap = {};
    list.forEach(p => {
      productMap[p.id] = {
        id: p.id,
        dbId: p.id,
        title: p.name,
        category: p.category || '',
        price: formatMoney(p.price),
        description: p.description || '',
        stock: p.stock,
        images: p.imageUrl ? [resolveImageUrl(p.imageUrl)] : []
      };
    });
  }

  function renderCardRating(productId) {
    const avg = getProductAverageRating(productId);
    const count = getProductRatingCount(productId);
    if (!avg) {
      return `<span class="shop-card-rating shop-card-rating--none">${renderStars(0)} <span class="shop-card-rating-label">No reviews</span></span>`;
    }
    return `<span class="shop-card-rating">${renderStars(avg)} <span class="shop-card-rating-label">${avg} (${count})</span></span>`;
  }

  function renderCard(p, idx) {
    const outOfStock = !p.stock || p.stock <= 0;
    const img = resolveImageUrl(p.imageUrl || '');
    return `
      <article class="shop-card${reduceMotion ? '' : ' stagger-item'}"
        data-product-id="${p.id}"
        data-db-id="${p.id}"
        data-title="${escHtml(p.name)}"
        data-category="${escHtml(p.category || '')}"
        ${reduceMotion ? '' : `style="--stagger-delay:${idx * 70}ms"`}>
        <div class="shop-card-media">
          <img src="${escHtml(img)}" loading="lazy" decoding="async" alt="${escHtml(p.name)}" referrerpolicy="no-referrer" />
          <div class="shop-card-overlay"></div>
          <button type="button" class="shop-card-btn">${outOfStock ? 'Out of Stock' : 'View Product'}</button>
        </div>
        <div class="shop-card-meta">
          <div>
            <p class="shop-card-cat">${escHtml(p.category || '')}</p>
            <h3 class="shop-card-title">${escHtml(p.name)}</h3>
            ${renderCardRating(p.id)}
            <p class="shop-card-stock" style="font-size:0.7rem;color:#888;margin-top:2px;">
              ${outOfStock ? 'OUT OF STOCK' : `Stock: ${p.stock}`}
            </p>
          </div>
          <p class="shop-card-price">${formatMoney(p.price)}</p>
        </div>
      </article>`;
  }

  function getCards() {
    return grid ? grid.querySelectorAll('.shop-card') : [];
  }

  function initStagger() {
    if (reduceMotion || !grid) return;
    staggerObserver = new IntersectionObserver((entries, obs) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && !entry.target.classList.contains('is-hidden')) {
          entry.target.classList.add('is-visible');
          obs.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -6% 0px' });

    getCards().forEach(card => {
      if (elementMostlyVisible(card)) {
        card.classList.add('is-visible');
      } else {
        staggerObserver.observe(card);
      }
    });
  }

  function applyFilter() {
    const q = (searchInput && searchInput.value.toLowerCase().trim()) || '';
    let visible = 0;

    getCards().forEach(card => {
      const title = (card.getAttribute('data-title') || '').toLowerCase();
      const cat = card.getAttribute('data-category') || '';
      const matchCat = activeCat === 'All' || cat === activeCat;
      const matchQ = !q || title.includes(q) || cat.toLowerCase().includes(q);
      const show = matchCat && matchQ;
      card.classList.toggle('is-hidden', !show);
      if (staggerObserver) staggerObserver.unobserve(card);
      if (show) {
        if (!reduceMotion && staggerObserver) {
          card.classList.remove('is-visible');
          if (elementMostlyVisible(card)) card.classList.add('is-visible');
          else staggerObserver.observe(card);
        }
        visible++;
      }
    });

    if (emptyState) emptyState.classList.toggle('is-visible', visible === 0);
    const gridEl = shopRoot.querySelector('.shop-grid');
    if (gridEl) gridEl.classList.toggle('is-collapsed', visible === 0);
  }

  function toggleModal(open) {
    if (!modalRoot) return;
    modalRoot.classList.toggle('is-open', open);
    modalRoot.setAttribute('aria-hidden', String(!open));
    document.body.style.overflow = open ? 'hidden' : '';
    if (!open) {
      currentProductId = null;
      resetImageTransform();
    } else {
      resetImageTransform();
    }
  }

  function setModal(productId) {
    const product = productMap[productId];
    if (!product || !modalMain) return;

    currentProductId = productId;
    modalMain.src = product.images[0] || '';
    modalMain.alt = product.title;
    modalTitle.textContent = product.title;
    modalCategory.textContent = product.category;
    modalPrice.textContent = product.price;
    modalText.textContent = product.description;
    modalSpecs.innerHTML = product.description
      ? `<p>${escHtml(product.description)}</p>`
      : '';

    // Inject rating summary below the title
    const existingRating = modalRoot.querySelector('.shop-modal-rating-summary');
    if (existingRating) existingRating.remove();
    const avg = getProductAverageRating(product.id);
    const count = getProductRatingCount(product.id);
    const ratingSummaryEl = document.createElement('div');
    ratingSummaryEl.className = 'shop-modal-rating-summary';
    if (avg) {
      ratingSummaryEl.innerHTML = `
        <span class="shop-modal-rating-stars">${renderStars(avg)}</span>
        <span class="shop-modal-rating-text">${avg} out of 5 <span class="shop-modal-rating-count">(${count} review${count !== 1 ? 's' : ''})</span></span>`;
    } else {
      ratingSummaryEl.innerHTML = `
        <span class="shop-modal-rating-stars">${renderStars(0)}</span>
        <span class="shop-modal-rating-text shop-modal-rating-none">No reviews yet</span>`;
    }
    modalTitle.insertAdjacentElement('afterend', ratingSummaryEl);

    // Inject reviews list
    const existingReviews = modalRoot.querySelector('.shop-modal-reviews');
    if (existingReviews) existingReviews.remove();
    const reviews = getProductReviews(product.id);
    const reviewsEl = document.createElement('div');
    reviewsEl.className = 'shop-modal-reviews';
    if (reviews.length > 0) {
      reviewsEl.innerHTML = `
        <p class="shop-modal-reviews-heading">Customer Reviews</p>
        <div class="shop-modal-reviews-list">
          ${reviews.slice(0, 5).map(r => `
            <div class="shop-review-item">
              <div class="shop-review-header">
                <span class="shop-review-stars">${renderStars(r.rating)}</span>
                <span class="shop-review-date">${new Date(r.createdAt).toLocaleDateString('en-PH', { month: 'short', day: 'numeric', year: 'numeric' })}</span>
              </div>
              ${r.comment ? `<p class="shop-review-comment">${escHtml(r.comment)}</p>` : ''}
              ${r.imageDataUrl ? `<img class="shop-review-image" src="${escHtml(r.imageDataUrl)}" alt="Review photo" />` : ''}
            </div>
          `).join('')}
          ${reviews.length > 5 ? `<p class="shop-reviews-more">+${reviews.length - 5} more reviews</p>` : ''}
        </div>`;
    }
    modalSpecs.insertAdjacentElement('afterend', reviewsEl);

    if (modalThumbs) {
      modalThumbs.innerHTML = product.images.map((src, idx) => `
        <button type="button" class="shop-thumb${idx === 0 ? ' is-active' : ''}" data-thumb-index="${idx}">
          <img src="${escHtml(src)}" alt="${escHtml(product.title)} view ${idx + 1}" />
        </button>
      `).join('');
    }

    if (buyBtn) {
      buyBtn.dataset.currentDbId = product.dbId;
      const outOfStock = !product.stock || product.stock <= 0;
      buyBtn.textContent = outOfStock ? 'Out of Stock' : 'Add to Cart';
      buyBtn.disabled = outOfStock;
      buyBtn.style.background = '';
      buyBtn.style.color = '';
    }

    toggleModal(true);
  }

  // Modal image zoom / drag
  let isImageDragging = false;
  let imageDragStart = { x: 0, y: 0 };
  let imageTranslate = { x: 0, y: 0 };
  let imageZoom = 1;

  function resetImageTransform() {
    if (!modalImage) return;
    imageTranslate = { x: 0, y: 0 };
    imageZoom = 1;
    modalImage.style.transform = 'translate(0px, 0px) scale(1)';
  }

  function updateImageTransform() {
    if (!modalImage) return;
    const scaleValue = Math.max(1, imageZoom);
    modalImage.style.transform = `translate(${imageTranslate.x}px, ${imageTranslate.y}px) scale(${scaleValue})`;
  }

  function bindModal() {
    getCards().forEach(card => {
      card.addEventListener('click', () => {
        const id = card.getAttribute('data-product-id');
        if (id) setModal(Number(id));
      });
    });

    if (modalBackdrop) modalBackdrop.addEventListener('click', () => toggleModal(false));
    if (modalClose) {
      modalClose.addEventListener('click', e => { e.stopPropagation(); toggleModal(false); });
    }

    if (modalThumbs) {
      modalThumbs.addEventListener('click', e => {
        const thumb = e.target.closest('[data-thumb-index]');
        if (!thumb || !currentProductId) return;
        const index = Number(thumb.dataset.thumbIndex);
        const product = productMap[currentProductId];
        if (product && product.images[index]) {
          modalMain.src = product.images[index];
          modalThumbs.querySelectorAll('.shop-thumb').forEach(t =>
            t.classList.toggle('is-active', Number(t.dataset.thumbIndex) === index)
          );
        }
      });
    }

    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') toggleModal(false);
    });
  }

  function bindCart() {
    if (!buyBtn) return;
    buyBtn.addEventListener('click', async (e) => {
      e.stopPropagation();
      if (!isLoggedIn()) {
        window.location.href = 'login.html?redirect=shop.html';
        return;
      }
      const dbId = buyBtn.dataset.currentDbId;
      if (!dbId) {
        alert('Product not found.');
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
        console.error('Add to cart failed:', err);
      }
    });
  }

  function bindFilters() {
    catButtons.forEach(btn => {
      btn.addEventListener('click', () => {
        activeCat = btn.getAttribute('data-shop-cat') || 'All';
        catButtons.forEach(b => b.classList.toggle('is-active', b === btn));
        applyFilter();
      });
    });
    if (searchInput) searchInput.addEventListener('input', applyFilter);
  }

  async function loadShop() {
    try {
      const all = await getProducts();
      products = all.filter(p => p.isActive !== false && p.isActive !== 0);
      buildProductMap(products);

      if (loadingEl) loadingEl.style.display = 'none';

      if (products.length === 0) {
        if (grid) grid.innerHTML = '';
        if (emptyState) emptyState.classList.add('is-visible');
        return;
      }

      if (grid) {
        grid.innerHTML = products.map((p, i) => renderCard(p, i)).join('');
        getCards().forEach(card => {
          const id = Number(card.dataset.dbId);
          const p = productMap[id];
          if (p && (!p.stock || p.stock <= 0)) card.style.opacity = '0.5';
        });
      }

      initStagger();
      bindModal();
      bindCart();
      bindFilters();
      applyFilter();
    } catch (err) {
      console.error('Could not load shop products:', err);
      if (loadingEl) {
        loadingEl.textContent = 'Could not load inventory. Is the backend running?';
        loadingEl.style.color = '#ff5555';
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', loadShop);
  } else {
    loadShop();
  }
})();
