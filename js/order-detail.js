// ============================================
// ONYX GYM — Order Detail
// ============================================

const PAYMENT_LABELS = {
  CREDIT_CARD: 'Credit / Debit Card',
  GCASH: 'GCash',
  COD: 'Cash on Delivery',
  BANK_TRANSFER: 'Bank Transfer'
};

document.addEventListener('DOMContentLoaded', async () => {
  if (!requireMember()) return;

  const params = new URLSearchParams(window.location.search);
  const orderId = params.get('id');
  if (!orderId) {
    window.location.href = 'member-orders.html';
    return;
  }

  await loadOrderDetail(orderId);
});

async function loadOrderDetail(orderId) {
  const loading = document.getElementById('detail-loading');
  const content = document.getElementById('detail-content');
  const error = document.getElementById('detail-error');

  try {
    let details = null;
    try {
      details = await getOrderDetails(orderId);
    } catch {
      details = null;
    }

    const orders = await getMyOrders();
    const order = orders.find(o => String(o.id) === String(orderId));
    const snapshot = getOrderSnapshot(orderId);

    if (!order && !snapshot && !details) {
      loading.style.display = 'none';
      error.style.display = 'block';
      error.textContent = 'Order not found.';
      return;
    }

    const status = details?.status ?? order?.status ?? 'PENDING';
    renderStepper(status);

    document.getElementById('detail-order-id').textContent = '#' + orderId;
    document.getElementById('detail-status').innerHTML =
      `<span class="order-status-badge status-${status}">${status}</span>`;

    const shipping = details?.shipping ?? snapshot?.shipping;
    if (shipping) {
      document.getElementById('detail-address').textContent = formatAddressBlock(shipping);
    }

    const billing = details?.billing ?? snapshot?.billing ?? (snapshot?.billingSameAsShipping ? shipping : null);
    if (billing) {
      document.getElementById('detail-billing').textContent = formatAddressBlock(billing);
    } else if (shipping) {
      document.getElementById('detail-billing').textContent = formatAddressBlock(shipping) + '\n(Same as shipping)';
    }

    const payment = details?.payment ?? snapshot?.payment;
    if (payment) {
      const methodKey = payment.method || payment.paymentMethod;
      document.getElementById('detail-payment-method').textContent =
        PAYMENT_LABELS[methodKey] || methodKey || '—';
      document.getElementById('detail-payment-detail').textContent =
        payment.description || '—';
    }

    const delivery = snapshot?.estimatedDelivery
      || (details?.createdAt ? getEstimatedDelivery(details.createdAt).toISOString() : null)
      || (order?.createdAt ? getEstimatedDelivery(order.createdAt).toISOString() : null);
    document.getElementById('detail-delivery').textContent = delivery ? formatDisplayDate(delivery) : '—';

    // Fetch product catalog to fill in images (backend OrderItemDto uses productName, not name)
    let productCatalog = [];
    try { productCatalog = await getProducts(); } catch {}
    const productByName = {};
    const productById = {};
    productCatalog.forEach(p => {
      if (p.name) productByName[p.name.toLowerCase()] = p;
      productById[p.id] = p;
    });

    const items = details?.items?.length
      ? details.items.map(item => {
          // Backend returns productName (not name) and productId (no imageUrl)
          const name = item.name || item.productName || '';
          const catalog = productById[item.productId] || productByName[name.toLowerCase()] || null;
          return {
            name,
            price: Number(item.price),
            quantity: item.quantity,
            imageUrl: item.imageUrl || catalog?.imageUrl || '',
            category: item.category || catalog?.category || ''
          };
        })
      : (snapshot?.items || []);

    const itemsEl = document.getElementById('detail-items');
    if (items.length === 0) {
      itemsEl.innerHTML = '<p style="color:var(--text-muted);margin:0">Item details not available for this order.</p>';
    } else {
      itemsEl.innerHTML = items.map(item => `
        <div class="order-line-item">
          ${item.imageUrl
            ? `<img class="order-line-thumb" src="${memberEscHtml(resolveImageUrl(item.imageUrl))}" alt="${memberEscHtml(item.name)}" onerror="this.style.display='none'" />`
            : `<div class="order-line-thumb order-line-thumb--placeholder" aria-hidden="true">📦</div>`}
          <div style="flex:1">
            <p style="margin:0;font-weight:700;font-size:0.85rem">${memberEscHtml(item.name)}</p>
            <p style="margin:0.2rem 0 0;font-size:0.75rem;color:var(--text-muted)">Qty: ${item.quantity}</p>
          </div>
          <p style="margin:0;color:var(--accent);font-weight:700">${formatMoney(item.price * item.quantity)}</p>
        </div>
      `).join('');
    }

    // ── REVIEW SECTION (only for DELIVERED orders) ──
    const reviewSection = document.getElementById('review-section');
    if (reviewSection) reviewSection.remove();

    if (status === 'DELIVERED' && items.length > 0) {
      const user = getUser();
      const reviewableItems = items.filter(item => {
        // Find product id from catalog
        const name = (item.name || '').toLowerCase();
        const catalogProduct = productCatalog.find(p =>
          p.name && p.name.toLowerCase() === name
        );
        if (!catalogProduct) return false;
        return !hasUserReviewedProduct(user.id, catalogProduct.id, orderId);
      });

      const section = document.createElement('div');
      section.id = 'review-section';
      section.className = 'review-section';

      if (reviewableItems.length === 0) {
        section.innerHTML = `
          <p class="member-section-title">Your Reviews</p>
          <div class="review-all-done">
            <span class="review-all-done-icon">⭐</span>
            <p>You've reviewed all items from this order. Thank you!</p>
          </div>`;
      } else {
        section.innerHTML = `
          <p class="member-section-title">Rate Your Purchase</p>
          <p style="font-size:0.8rem;color:var(--text-muted);margin-bottom:1.5rem">Share your experience to help other shoppers.</p>
          <div class="review-items-list" id="review-items-list"></div>
          <div class="review-modal-overlay" id="review-modal-overlay" style="display:none">
            <div class="review-modal glass">
              <button type="button" class="review-modal-close" id="review-modal-close">×</button>
              <h3 class="review-modal-title" id="review-modal-product-name">Write a Review</h3>
              <div class="review-star-picker" id="review-star-picker" data-value="0">
                ${[1,2,3,4,5].map(n => `
                  <button type="button" class="review-star-btn" data-star="${n}" aria-label="${n} star${n>1?'s':''}">
                    <svg width="28" height="28" viewBox="0 0 24 24"><polygon points="12,2 15.09,8.26 22,9.27 17,14.14 18.18,21.02 12,17.77 5.82,21.02 7,14.14 2,9.27 8.91,8.26" fill="rgba(255,255,255,0.15)" stroke="none" class="star-fill"/></svg>
                  </button>`).join('')}
              </div>
              <p class="review-star-label" id="review-star-label">Tap to rate</p>
              <textarea class="review-comment" id="review-comment" placeholder="Tell others about your experience (optional)..." rows="4"></textarea>
              <div class="review-image-upload">
                <label class="review-image-label" for="review-image-input">
                  <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                  Add Photo
                </label>
                <input type="file" id="review-image-input" accept="image/*" style="display:none" />
                <span class="review-image-name" id="review-image-name"></span>
              </div>
              <img class="review-image-preview" id="review-image-preview" style="display:none" alt="Preview" />
              <div id="review-submit-error" class="member-msg error" style="display:none;margin-top:0.75rem"></div>
              <button type="button" class="review-submit-btn" id="review-submit-btn" disabled>Submit Review</button>
            </div>
          </div>`;

        document.getElementById('detail-content').appendChild(section);

        const reviewItemsList = section.querySelector('#review-items-list');
        reviewItemsList.innerHTML = reviewableItems.map(item => {
          const name = (item.name || '').toLowerCase();
          const catalogProduct = productCatalog.find(p => p.name && p.name.toLowerCase() === name);
          return `
            <div class="review-item-row">
              ${item.imageUrl
                ? `<img class="review-item-thumb" src="${memberEscHtml(resolveImageUrl(item.imageUrl))}" alt="" />`
                : `<div class="review-item-thumb review-item-thumb--placeholder">📦</div>`}
              <div style="flex:1">
                <p class="review-item-name">${memberEscHtml(item.name)}</p>
              </div>
              <button type="button" class="review-open-btn"
                data-product-id="${catalogProduct ? catalogProduct.id : ''}"
                data-product-name="${memberEscHtml(item.name)}"
                ${!catalogProduct ? 'disabled title="Product details not found"' : ''}>
                Write Review
              </button>
            </div>`;
        }).join('');

        // State for active review
        let activeProductId = null;
        let activeRating = 0;
        let reviewImageDataUrl = null;

        const STAR_LABELS = ['', 'Terrible', 'Poor', 'Okay', 'Good', 'Excellent'];

        const overlay = section.querySelector('#review-modal-overlay');
        const starPicker = section.querySelector('#review-star-picker');
        const starLabel = section.querySelector('#review-star-label');
        const commentEl = section.querySelector('#review-comment');
        const imageInput = section.querySelector('#review-image-input');
        const imageName = section.querySelector('#review-image-name');
        const imagePreview = section.querySelector('#review-image-preview');
        const submitBtn = section.querySelector('#review-submit-btn');
        const submitError = section.querySelector('#review-submit-error');
        const closeBtn = section.querySelector('#review-modal-close');

        function updateStars(rating) {
          activeRating = rating;
          starPicker.dataset.value = rating;
          starPicker.querySelectorAll('.review-star-btn').forEach((btn, i) => {
            const fill = btn.querySelector('.star-fill');
            fill.setAttribute('fill', i < rating ? '#ccff00' : 'rgba(255,255,255,0.15)');
          });
          starLabel.textContent = rating ? STAR_LABELS[rating] : 'Tap to rate';
          submitBtn.disabled = rating === 0;
        }

        starPicker.querySelectorAll('.review-star-btn').forEach(btn => {
          btn.addEventListener('mouseenter', () => {
            const n = Number(btn.dataset.star);
            starPicker.querySelectorAll('.review-star-btn').forEach((b, i) => {
              b.querySelector('.star-fill').setAttribute('fill', i < n ? '#ccff00' : 'rgba(255,255,255,0.15)');
            });
          });
          btn.addEventListener('mouseleave', () => updateStars(activeRating));
          btn.addEventListener('click', () => updateStars(Number(btn.dataset.star)));
        });

        reviewItemsList.addEventListener('click', e => {
          const btn = e.target.closest('.review-open-btn');
          if (!btn || btn.disabled) return;
          activeProductId = btn.dataset.productId;
          section.querySelector('#review-modal-product-name').textContent = btn.dataset.productName;
          activeRating = 0;
          reviewImageDataUrl = null;
          commentEl.value = '';
          imageName.textContent = '';
          imagePreview.style.display = 'none';
          submitError.style.display = 'none';
          updateStars(0);
          overlay.style.display = 'flex';
          document.body.style.overflow = 'hidden';
        });

        closeBtn.addEventListener('click', () => {
          overlay.style.display = 'none';
          document.body.style.overflow = '';
        });
        overlay.addEventListener('click', e => {
          if (e.target === overlay) { overlay.style.display = 'none'; document.body.style.overflow = ''; }
        });

        imageInput.addEventListener('change', e => {
          const file = e.target.files[0];
          if (!file) return;
          const reader = new FileReader();
          reader.onload = ev => {
            reviewImageDataUrl = ev.target.result;
            imageName.textContent = file.name;
            imagePreview.src = reviewImageDataUrl;
            imagePreview.style.display = 'block';
          };
          reader.readAsDataURL(file);
        });

        submitBtn.addEventListener('click', async () => {
          if (!activeRating) return;
          const user = getUser();
          submitBtn.disabled = true;
          submitBtn.textContent = 'Submitting...';
          submitError.style.display = 'none';
          try {
            submitProductReview(user.id, activeProductId, orderId, {
              rating: activeRating,
              comment: commentEl.value,
              imageDataUrl: reviewImageDataUrl
            });
            overlay.style.display = 'none';
            document.body.style.overflow = '';
            // Re-render the detail page to reflect the new review
            await loadOrderDetail(orderId);
          } catch (err) {
            submitError.textContent = err.message || 'Failed to submit review.';
            submitError.style.display = 'block';
            submitBtn.disabled = false;
            submitBtn.textContent = 'Submit Review';
          }
        });

        return; // avoid double-append below
      }

      document.getElementById('detail-content').appendChild(section);
    }

    const totals = details ? {
      subtotal: details.subtotal,
      discountAmount: details.discountAmount,
      voucherCode: details.voucherCode,
      shippingCost: details.shippingCost,
      taxAmount: details.taxAmount,
      totalAmount: details.totalAmount
    } : (snapshot?.totals || (order ? {
      subtotal: order.subtotal,
      discountAmount: order.discountAmount,
      discountType: snapshot?.totals?.discountType || 'NONE',
      voucherCode: order.voucherCode,
      shippingCost: order.shippingCost,
      taxAmount: order.taxAmount,
      totalAmount: order.totalAmount
    } : {}));

    const summaryEl = document.getElementById('detail-summary');
    const hasPersonalDiscount = totals.discountType && totals.discountType !== 'NONE';
    const hasVoucher = !!totals.voucherCode;
    let discountLabel = getDiscountLabel(hasPersonalDiscount ? totals.discountType : null);
    if (hasVoucher) {
      discountLabel = hasPersonalDiscount
        ? `${discountLabel} + Voucher (${memberEscHtml(totals.voucherCode)})`
        : `Voucher (${memberEscHtml(totals.voucherCode)})`;
    }
    const discountRow = totals.discountAmount > 0
      ? `<div class="shop-summary-row shop-summary-discount"><span>${discountLabel}</span><span>-${formatMoney(totals.discountAmount)}</span></div>`
      : '';

    summaryEl.innerHTML = `
      <p class="shop-summary-title">Price Breakdown</p>
      <div class="shop-summary-row"><span>Subtotal</span><span>${formatMoney(totals.subtotal || 0)}</span></div>
      ${discountRow}
      <div class="shop-summary-row"><span>Shipping</span><span>${formatMoney(totals.shippingCost || 0)}</span></div>
      <div class="shop-summary-row"><span>Tax</span><span>${formatMoney(totals.taxAmount || 0)}</span></div>
      <div class="shop-summary-row shop-summary-total"><span>Total</span><span>${formatMoney(totals.totalAmount || order?.totalAmount || 0)}</span></div>
    `;

    loading.style.display = 'none';
    content.style.display = 'block';
  } catch {
    loading.style.display = 'none';
    error.style.display = 'block';
    error.textContent = 'Failed to load order details.';
  }
}

function formatAddressBlock(address) {
  const name = [address.firstName, address.lastName].filter(Boolean).join(' ')
    || address.fullName || '';
  return `${name}\n${address.address}\n${address.city}, ${address.province} ${address.zip}\n${address.phone}`;
}

function renderStepper(status) {
  const steps = getOrderStep(status);
  document.getElementById('order-stepper').innerHTML = steps.map((step, i) => `
    <div class="order-step${step.done ? ' is-done' : ''}${step.active ? ' is-active' : ''}">
      <div class="order-step-dot">${step.done ? '✓' : i + 1}</div>
      <p class="order-step-label">${step.label}</p>
    </div>
  `).join('');
}
