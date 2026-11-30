<?php
// ============================================
// ONYX GYM — Shop
//   ?cat=Strength&q=bench   filter (server-side)
//   ?view=ID                open the product preview
//   POST action=add          add to cart
// ============================================
require __DIR__ . '/includes/functions.php';

$user = current_user();
$cat = in_array(get('cat'), PRODUCT_CATEGORIES, true) ? get('cat') : 'All';
$search = get('q');
$viewId = (int) get('view');

// Keeps the current filters in every link we build
$link = function (array $extra = []) use ($cat, $search): string {
    $params = array_filter(['cat' => $cat !== 'All' ? $cat : null, 'q' => $search !== '' ? $search : null] + $extra, fn($v) => $v !== null && $v !== '');
    return 'shop.php' . ($params ? '?' . http_build_query($params) : '');
};

if (is_post() && post('action') === 'add') {
    verify_csrf();
    $productId = (int) post('product_id');
    if (!$user) redirect('login.php?redirect=shop.php');
    if ($user['role'] === 'ADMIN') redirect('admin.php');
    try {
        add_to_cart((int) $user['id'], $productId, 1);
        redirect($link(['view' => $productId, 'added' => 1]));
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect($link(['view' => $productId]));
    }
}

$all = rows('SELECT * FROM products WHERE is_active = 1 ORDER BY id');
$ratings = product_ratings();
$products = array_filter($all, function ($p) use ($cat, $search) {
    if ($cat !== 'All' && $p['category'] !== $cat) return false;
    if ($search !== '') {
        $q = mb_strtolower($search);
        return str_contains(mb_strtolower($p['name']), $q) || str_contains(mb_strtolower((string) $p['category']), $q);
    }
    return true;
});

$view = null;
$viewReviews = [];
if ($viewId) {
    foreach ($all as $p) if ((int) $p['id'] === $viewId) $view = $p;
    if ($view) {
        $viewReviews = rows('SELECT * FROM reviews WHERE product_id = ? ORDER BY created_at DESC', [$viewId]);
    }
}
$flashMsg = take_flash();

$cardRating = function (int $id) use ($ratings): string {
    $r = $ratings[$id] ?? null;
    if (!$r) return '<span class="shop-card-rating shop-card-rating--none">' . render_stars(0) . ' <span class="shop-card-rating-label">No reviews</span></span>';
    return '<span class="shop-card-rating">' . render_stars($r['avg']) . ' <span class="shop-card-rating-label">' . $r['avg'] . ' (' . $r['count'] . ')</span></span>';
};

$pageTitle = 'Shop — TITAN / ONYX';
$siteAttrs = 'data-shop-page data-shop-api';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner">
        <section class="section-padding shop-intro">
          <div class="mt-page-glow" aria-hidden="true"></div>
          <span class="page-kicker">Inventory Sync</span>
          <h1 class="page-title">THE GEAR<br />ONYX LAB</h1>

          <div class="shop-toolbar">
            <div class="shop-cats hide-scrollbar">
<?php foreach (array_merge(['All'], PRODUCT_CATEGORIES) as $c): ?>
              <form action="shop.php" method="get" style="display:contents">
<?php if ($search !== ''): ?>
                <input type="hidden" name="q" value="<?= e($search) ?>" />
<?php endif; ?>
                <button type="submit" name="cat" value="<?= e($c === 'All' ? '' : $c) ?>"<?= $cat === $c ? ' class="is-active"' : '' ?>><?= e($c) ?></button>
              </form>
<?php endforeach; ?>
            </div>
            <form action="shop.php" method="get" class="shop-search-row">
<?php if ($cat !== 'All'): ?>
              <input type="hidden" name="cat" value="<?= e($cat) ?>" />
<?php endif; ?>
              <div class="shop-search-wrap">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                  <circle cx="11" cy="11" r="8" />
                  <line x1="21" y1="21" x2="16.65" y2="16.65" />
                </svg>
                <input type="search" name="q" value="<?= e($search) ?>" placeholder="SCAN INVENTORY..." autocomplete="off" />
              </div>
              <button type="submit" class="shop-filter-btn" aria-label="Search">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" opacity="0.4" aria-hidden="true">
                  <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3" />
                </svg>
              </button>
            </form>
          </div>
        </section>

        <section class="section-padding section--flush-top shop-products">
          <div class="shop-grid<?= $products ? '' : ' is-collapsed' ?>" id="shop-grid">
<?php foreach ($products as $p):
    $out = (int) $p['stock'] <= 0; ?>
            <article class="shop-card" data-product-id="<?= (int) $p['id'] ?>"<?= $out ? ' style="opacity:0.5"' : '' ?>>
              <a class="shop-card-link" href="<?= e($link(['view' => $p['id']])) ?>">
                <div class="shop-card-media">
                  <img src="<?= e($p['image_url']) ?>" loading="lazy" decoding="async" alt="<?= e($p['name']) ?>" referrerpolicy="no-referrer" />
                  <div class="shop-card-overlay"></div>
                  <span class="shop-card-btn"><?= $out ? 'Out of Stock' : 'View Product' ?></span>
                </div>
                <div class="shop-card-meta">
                  <div>
                    <p class="shop-card-cat"><?= e($p['category']) ?></p>
                    <h3 class="shop-card-title"><?= e($p['name']) ?></h3>
                    <?= $cardRating((int) $p['id']) ?>
                    <p class="shop-card-stock" style="font-size:0.7rem;color:#888;margin-top:2px;">
                      <?= $out ? 'OUT OF STOCK' : 'Stock: ' . (int) $p['stock'] ?>
                    </p>
                  </div>
                  <p class="shop-card-price"><?= money($p['price'], 0) ?></p>
                </div>
              </a>
            </article>
<?php endforeach; ?>
          </div>

<?php if ($view):
    $closeHref = $link();
    $out = (int) $view['stock'] <= 0;
    $r = $ratings[(int) $view['id']] ?? null;
    $added = get('added') === '1';
?>
          <div class="shop-modal is-open" aria-hidden="false" data-shop-modal data-close-href="<?= e($closeHref) ?>">
            <a class="shop-modal-backdrop" href="<?= e($closeHref) ?>" aria-label="Close" data-shop-modal-backdrop></a>
            <div class="shop-modal-card glass" data-shop-modal-card>
              <div class="shop-modal-handle" aria-hidden="true"><span></span></div>
              <a class="shop-modal-close" href="<?= e($closeHref) ?>" aria-label="Close product preview">×</a>
              <div class="shop-modal-content">
                <div class="shop-modal-main">
                  <div class="shop-modal-media">
                    <img src="<?= e($view['image_url']) ?>" alt="<?= e($view['name']) ?>" data-shop-modal-main data-shop-modal-image />
                  </div>
                  <div class="shop-modal-thumbs hide-scrollbar" data-shop-modal-thumbs>
<?php if ($view['image_url']): ?>
                    <button type="button" class="shop-thumb is-active"><img src="<?= e($view['image_url']) ?>" alt="<?= e($view['name']) ?> view 1" /></button>
<?php endif; ?>
                  </div>
                </div>
                <div class="shop-modal-copy">
                  <span class="page-kicker">Product</span>
                  <p class="shop-preview-category"><?= e($view['category']) ?></p>
                  <h2 class="shop-preview-title"><?= e($view['name']) ?></h2>
                  <div class="shop-modal-rating-summary">
<?php if ($r): ?>
                    <span class="shop-modal-rating-stars"><?= render_stars($r['avg']) ?></span>
                    <span class="shop-modal-rating-text"><?= $r['avg'] ?> out of 5 <span class="shop-modal-rating-count">(<?= $r['count'] ?> review<?= $r['count'] !== 1 ? 's' : '' ?>)</span></span>
<?php else: ?>
                    <span class="shop-modal-rating-stars"><?= render_stars(0) ?></span>
                    <span class="shop-modal-rating-text shop-modal-rating-none">No reviews yet</span>
<?php endif; ?>
                  </div>
                  <p class="shop-preview-price"><?= money($view['price'], 0) ?></p>
                  <p class="page-desc shop-preview-text"><?= e($view['description']) ?></p>
                  <div class="shop-preview-specs"><?= $view['description'] ? '<p>' . e($view['description']) . '</p>' : '' ?></div>
<?php if ($viewReviews): ?>
                  <div class="shop-modal-reviews">
                    <p class="shop-modal-reviews-heading">Customer Reviews</p>
                    <div class="shop-modal-reviews-list">
<?php foreach (array_slice($viewReviews, 0, 5) as $rv): ?>
                      <div class="shop-review-item">
                        <div class="shop-review-header">
                          <span class="shop-review-stars"><?= render_stars($rv['rating']) ?></span>
                          <span class="shop-review-date"><?= fmt_date($rv['created_at']) ?></span>
                        </div>
<?php if ($rv['comment']): ?>
                        <p class="shop-review-comment"><?= e($rv['comment']) ?></p>
<?php endif; ?>
<?php if ($rv['image_url']): ?>
                        <img class="shop-review-image" src="<?= e($rv['image_url']) ?>" alt="Review photo" />
<?php endif; ?>
                      </div>
<?php endforeach; ?>
<?php if (count($viewReviews) > 5): ?>
                      <p class="shop-reviews-more">+<?= count($viewReviews) - 5 ?> more reviews</p>
<?php endif; ?>
                    </div>
                  </div>
<?php endif; ?>
<?php if ($flashMsg): ?>
                  <p style="color:<?= $flashMsg['type'] === 'error' ? '#ff5555' : '#00ff88' ?>;font-size:0.8rem;margin:0 0 0.5rem"><?= e($flashMsg['message']) ?></p>
<?php endif; ?>
                  <div class="shop-modal-actions">
                    <form method="post" action="<?= e($link()) ?>" style="margin:0;width:100%">
                      <?= csrf_field() ?>
                      <input type="hidden" name="action" value="add" />
                      <input type="hidden" name="product_id" value="<?= (int) $view['id'] ?>" />
<?php if ($added): ?>
                      <button type="submit" class="shop-modal-buy" style="background:#00ff88;color:#000">Added to Cart ✓</button>
<?php else: ?>
                      <button type="submit" class="shop-modal-buy"<?= $out ? ' disabled' : '' ?>><?= $out ? 'Out of Stock' : 'Add to Cart' ?></button>
<?php endif; ?>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          </div>
<?php endif; ?>

          <div class="shop-empty<?= $products ? '' : ' is-visible' ?>" data-shop-empty>
            <svg class="shop-empty-icon" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" aria-hidden="true">
              <circle cx="11" cy="11" r="8" />
              <line x1="21" y1="21" x2="16.65" y2="16.65" />
            </svg>
            <p class="shop-empty-title">Inventory Null</p>
            <p class="uppercase-wide text-muted">No signals detected for your query.</p>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
