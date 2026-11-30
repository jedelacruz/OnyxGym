<?php
// ============================================
// ONYX GYM — Page header + navigation
// Set these before including:
//   $pageTitle  (string)  browser tab title
//   $pageCss    (array)   extra stylesheets e.g. ['css/member.css']
//   $bodyClass  (string)  optional
//   $siteAttrs  (string)  optional attributes for <div class="site">
// Navigation for guests, members, and staff / owner (staff + owner get their links in the sidebar).
// ============================================
require_once __DIR__ . '/admin_nav.php';

(function ($pageTitle, $pageCss, $bodyClass, $siteAttrs) {
$pageTitle = $pageTitle ?? 'ONYX GYM';
$pageCss = $pageCss ?? [];
$bodyClass = $bodyClass ?? '';
$siteAttrs = $siteAttrs ?? '';

$navUser = current_user();
$navPage = current_page();

$navLink = function (string $href, string $label) use ($navPage): string {
    $target = explode('#', $href)[0];
    $active = $navPage === $target;
    return '<a href="' . e($href) . '"' . ($active ? ' class="is-active" aria-current="page"' : '') . '>' . e($label) . '</a>';
};

$hamburgerSvg = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>';
$closeSvg = '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="nav-accent" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>';
$cartSvg = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>';
$caretSvg = '<svg width="10" height="10" viewBox="0 0 10 10" fill="none" aria-hidden="true"><path d="M2 3.5L5 6.5L8 3.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
$brand = '<a href="index.php" class="nav-brand" aria-label="ONYX GYM home"><span class="nav-brand-mark" aria-hidden="true"></span>ONYX<span class="nav-accent">GYM</span></a>';
$menuBtn = '<button type="button" class="nav-menu-btn" data-open-menu aria-label="Open menu">' . $hamburgerSvg . '</button>';
$closeBtn = '<button type="button" data-close-menu class="p-2" aria-label="Close menu">' . $closeSvg . '</button>';

$notifIcons = [
    'order' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>',
    'message' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
    'refund' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>',
    'voucher' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>',
    'membership' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>',
    'report' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>',
    'system' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="14" height="14"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>',
];
$bellSvg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';
$favicon = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='6' fill='%230a0a0a'/%3E%3Crect x='9' y='9' width='14' height='14' transform='rotate(45 16 16)' fill='none' stroke='%23ccff00' stroke-width='3'/%3E%3C/svg%3E";

$publicLinks = [['classes.php', 'Classes'], ['trainers.php', 'Trainers'], ['membership.php', 'Membership'], ['shop.php', 'Shop'], ['contact.php', 'Contact']];
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#0a0a0a" />
    <meta name="color-scheme" content="dark" />
    <meta name="description" content="ONYX GYM — 24/7 strength and performance gym in BGC, Taguig. Memberships, classes, personal training and a gear shop." />
    <title><?= e($pageTitle) ?></title>
    <link rel="icon" href="<?= $favicon ?>" />
    <link rel="stylesheet" href="css/styles.css" />
<?php foreach ($pageCss as $css): ?>
    <link rel="stylesheet" href="<?= e($css) ?>" />
<?php endforeach; ?>
    <link rel="stylesheet" href="css/php-extras.css" />
    <link rel="stylesheet" href="css/onyx.css" />
  </head>
  <body<?= $bodyClass ? ' class="' . e($bodyClass) . '"' : '' ?>>
    <a href="#main" class="skip-link">Skip to content</a>
    <div class="scroll-progress" aria-hidden="true"></div>
    <div class="cursor-trail" aria-hidden="true"></div>
    <div class="cursor-dot" aria-hidden="true"></div>

    <div class="site"<?= $siteAttrs ? ' ' . $siteAttrs : '' ?>>
      <div id="main-nav">
<?php if (!$navUser): ?>
      <nav class="nav glass" aria-label="Main">
        <?= $brand ?>
        <div class="nav-links">
<?php foreach ($publicLinks as [$h, $l]): ?>
          <?= $navLink($h, $l) ?>
<?php endforeach; ?>
        </div>
        <div class="nav-actions">
          <a href="login.php" class="nav-login<?= $navPage === 'login.php' ? ' is-active' : '' ?>">Login</a>
          <a href="register.php" class="nav-register<?= $navPage === 'register.php' ? ' is-active' : '' ?>">Join</a>
          <?= $menuBtn ?>
        </div>
      </nav>
      <div id="mobile-menu" class="mobile-menu" aria-hidden="true"><div>
        <div class="mobile-menu-top"><span class="mobile-menu-title">ONYX GYM</span><?= $closeBtn ?></div>
        <div class="mobile-menu-links">
<?php foreach ($publicLinks as [$h, $l]): ?>
          <a href="<?= $h ?>"<?= $navPage === $h ? ' class="is-active"' : '' ?>><?= e($l) ?></a>
<?php endforeach; ?>
          <a href="day-pass.php">Day Pass</a>
        </div>
        <div class="mobile-menu-auth">
          <a href="login.php" class="mobile-auth-btn">Login</a>
          <a href="register.php" class="mobile-auth-btn mobile-auth-btn--accent">Join</a>
        </div>
      </div></div>

<?php elseif ($navUser['role'] !== 'CUSTOMER'):
    $isOwner = $navUser['role'] === 'ADMIN'; ?>
      <nav class="nav glass" aria-label="Main">
        <?= $brand ?>
        <div class="nav-actions" style="margin-left:auto">
          <span class="nav-role-badge"><?= $isOwner ? 'Owner' : 'Front desk' ?></span>
          <div class="nav-account">
            <button type="button" class="nav-account-btn" data-toggle-open="nav-account-menu" aria-haspopup="true" aria-expanded="false">
              <span class="nav-avatar" aria-hidden="true"><?= e(initial($navUser['full_name'])) ?></span><span class="nav-account-name"><?= e(first_name($navUser['full_name'])) ?></span><?= $caretSvg ?>
            </button>
            <div class="nav-account-menu" id="nav-account-menu" role="menu">
              <p class="nav-account-meta"><strong><?= e($navUser['full_name']) ?></strong><?= e($navUser['email']) ?></p>
              <a href="<?= $isOwner ? 'admin.php' : 'checkin.php' ?>" role="menuitem"><?= $isOwner ? 'Owner overview' : 'Front desk' ?></a>
              <a href="admin-profile-self.php" role="menuitem">My account</a>
              <a href="index.php" role="menuitem">View public site</a>
              <hr />
              <a href="logout.php" role="menuitem">Log out</a>
            </div>
          </div>
          <?= $menuBtn ?>
        </div>
      </nav>
      <div id="mobile-menu" class="mobile-menu" aria-hidden="true"><div>
        <div class="mobile-menu-top">
          <div style="display:flex;align-items:center;gap:0.75rem;">
            <span class="nav-avatar" style="width:2rem;height:2rem"><?= e(initial($navUser['full_name'])) ?></span>
            <div>
              <p style="font-weight:700;font-size:0.875rem;margin:0;"><?= e($navUser['full_name']) ?></p>
              <p style="font-size:0.65rem;color:var(--accent);letter-spacing:0.08em;margin:0;"><?= $isOwner ? 'OWNER' : 'FRONT DESK' ?></p>
            </div>
          </div>
          <?= $closeBtn ?>
        </div>
        <div class="mobile-menu-links">
<?php foreach (admin_nav_groups($navUser) as $items): foreach ($items as [$href, $label]): ?>
          <a href="<?= $href ?>"<?= admin_nav_active($href, $navPage) ? ' class="is-active"' : '' ?>><?= e($label) ?></a>
<?php endforeach; endforeach; ?>
        </div>
        <div class="mobile-menu-auth">
          <a href="admin-profile-self.php" class="mobile-auth-btn">My account</a>
          <a href="logout.php" class="mobile-auth-btn mobile-auth-btn--accent">Log out</a>
        </div>
      </div></div>

<?php else:
    $navNotifs = rows('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 20', [$navUser['id']]);
    $navUnread = (int) val('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$navUser['id']]);
    $navBack = current_page() . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
    $memberLinks = [['dashboard.php', 'Dashboard'], ['classes.php', 'Classes'], ['membership.php', 'Membership'], ['shop.php', 'Shop'], ['contact.php', 'Contact']];
    $accountLinks = [['profile.php', 'My profile'], ['member-orders.php', 'Orders'], ['pt.php', 'Personal training'], ['day-pass.php', 'Day passes'], ['wishlist.php', 'Wishlist'], ['account-settings.php', 'Settings']];
?>
      <nav class="nav glass nav--member" aria-label="Main">
        <?= $brand ?>
        <div class="nav-links">
<?php foreach ($memberLinks as [$h, $l]): ?>
          <?= $navLink($h, $l) ?>
<?php endforeach; ?>
        </div>
        <div class="nav-actions">
          <span id="nav-notif-bell">
            <div class="notif-bell-wrap" id="notif-bell-wrap">
              <button type="button" class="notif-bell-btn" id="notif-bell-btn" data-toggle-open="notif-dropdown" aria-label="Notifications<?= $navUnread ? " ($navUnread unread)" : '' ?>">
                <?= $bellSvg ?>
                <span class="notif-badge<?= $navUnread === 0 ? ' hidden' : '' ?>" id="notif-badge"><?= $navUnread > 9 ? '9+' : $navUnread ?></span>
              </button>
              <div class="notif-dropdown" id="notif-dropdown" role="dialog" aria-label="Notifications">
                <div class="notif-dropdown-header">
                  <h3>Notifications<?= $navUnread > 0 ? ' <span style="color:var(--accent);font-size:0.65rem">(' . $navUnread . ')</span>' : '' ?></h3>
                  <form method="post" action="notifications.php" style="margin:0">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="read_all" />
                    <input type="hidden" name="back" value="<?= e($navBack) ?>" />
                    <button type="submit" class="notif-mark-all-btn" id="notif-mark-all">Mark all read</button>
                  </form>
                </div>
                <div class="notif-list" id="notif-list">
<?php if (!$navNotifs): ?>
                  <div class="notif-empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    No notifications yet
                  </div>
<?php else: foreach ($navNotifs as $n): $nt = strtolower($n['type']); ?>
                  <a href="notifications.php?open=<?= (int) $n['id'] ?>" class="notif-item<?= $n['is_read'] ? '' : ' is-unread' ?>">
                    <div class="notif-icon notif-icon--<?= e($nt) ?>"><?= $notifIcons[$nt] ?? $notifIcons['system'] ?></div>
                    <div class="notif-body">
                      <p class="notif-title"><?= e($n['title']) ?></p>
                      <p class="notif-desc"><?= e($n['description']) ?></p>
                      <span class="notif-time"><?= e(time_ago($n['created_at'])) ?></span>
                    </div>
                  </a>
<?php endforeach; endif; ?>
                </div>
                <div class="notif-dropdown-footer">
                  <a href="dashboard.php" class="notif-view-all">Go to my dashboard →</a>
                </div>
              </div>
            </div>
          </span>
          <a href="member-cart.php" id="nav-cart-btn" class="nav-cart-btn" title="Cart" aria-label="Cart (<?= cart_count((int) $navUser['id']) ?> items)">
            <?= $cartSvg ?><span id="nav-cart-count"><?= cart_count((int) $navUser['id']) ?></span>
          </a>
          <div class="nav-account">
            <button type="button" class="nav-account-btn" data-toggle-open="nav-account-menu" aria-haspopup="true" aria-expanded="false">
              <span class="nav-avatar" aria-hidden="true"><?= e(initial($navUser['full_name'])) ?></span><span class="nav-account-name"><?= e(first_name($navUser['full_name'])) ?></span><?= $caretSvg ?>
            </button>
            <div class="nav-account-menu" id="nav-account-menu" role="menu">
              <p class="nav-account-meta"><strong><?= e($navUser['full_name']) ?></strong><?= e(member_id($navUser['id'])) ?></p>
<?php foreach ($accountLinks as [$h, $l]): ?>
              <a href="<?= $h ?>" role="menuitem"><?= e($l) ?></a>
<?php endforeach; ?>
              <hr />
              <a href="logout.php" role="menuitem">Log out</a>
            </div>
          </div>
          <?= $menuBtn ?>
        </div>
      </nav>
      <div id="mobile-menu" class="mobile-menu" aria-hidden="true"><div>
        <div class="mobile-menu-top">
          <div style="display:flex;align-items:center;gap:0.75rem;">
            <span class="nav-avatar" style="width:2rem;height:2rem"><?= e(initial($navUser['full_name'])) ?></span>
            <span style="font-weight:700;font-size:0.875rem;"><?= e($navUser['full_name']) ?></span>
          </div>
          <?= $closeBtn ?>
        </div>
        <div class="mobile-menu-links">
<?php foreach (array_merge($memberLinks, $accountLinks) as [$h, $l]): ?>
          <a href="<?= $h ?>"<?= $navPage === $h ? ' class="is-active"' : '' ?>><?= e($l) ?></a>
<?php endforeach; ?>
        </div>
        <div class="mobile-menu-auth">
          <a href="member-cart.php" class="mobile-auth-btn">Cart (<?= cart_count((int) $navUser['id']) ?>)</a>
          <a href="logout.php" class="mobile-auth-btn mobile-auth-btn--accent">Log out</a>
        </div>
      </div></div>
<?php endif; ?>
      </div>
<?php })($pageTitle ?? null, $pageCss ?? null, $bodyClass ?? null, $siteAttrs ?? null);
