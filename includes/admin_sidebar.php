<?php
// ============================================
// ONYX GYM — Admin / staff sidebar (grouped). On phones it becomes a drawer
// opened by the "Menu" button that admin pages print above their content.
// ============================================
require_once __DIR__ . '/admin_nav.php';
(function () {
$sidebarUser = current_user();
$page = current_page();
$badges = admin_nav_badges();
?>
          <button type="button" class="admin-topbar-btn" data-open-sidebar aria-controls="admin-sidebar" aria-expanded="false">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
            Menu
          </button>
          <div class="admin-scrim" data-close-sidebar></div>
          <aside id="admin-sidebar" class="admin-sidebar" aria-label="<?= $sidebarUser['role'] === 'ADMIN' ? 'Owner' : 'Front desk' ?> menu">
            <p class="admin-sidebar-label"><?= $sidebarUser['role'] === 'ADMIN' ? 'Owner Panel' : 'Front Desk' ?></p>
            <nav class="admin-nav" aria-label="Admin sections">
<?php foreach (admin_nav_groups($sidebarUser) as $group => $items): ?>
              <p class="admin-sidebar-group"><?= e($group) ?></p>
<?php foreach ($items as [$href, $label, $icon]):
    $count = $badges[$href] ?? 0; ?>
              <a href="<?= $href ?>" class="admin-nav-link<?= admin_nav_active($href, $page) ? ' is-active' : '' ?>" style="display:flex;align-items:center;gap:0.5rem"<?= admin_nav_active($href, $page) ? ' aria-current="page"' : '' ?>>
                <span class="admin-nav-icon" aria-hidden="true"><?= $icon ?></span>
                <?= e($label) ?>
<?php if ($count > 0): ?>
                <span class="admin-nav-badge"><?= $count > 99 ? '99+' : $count ?></span>
<?php endif; ?>
              </a>
<?php endforeach; ?>
<?php endforeach; ?>
            </nav>
            <p style="margin-top:1.25rem;padding:0.5rem 0.75rem;font-size:0.7rem;color:var(--text-muted);border-top:1px solid var(--border);">
              <?= e($sidebarUser['full_name']) ?> · <?= $sidebarUser['role'] === 'ADMIN' ? 'Owner' : 'Front desk' ?>
            </p>
          </aside>
<?php })();
