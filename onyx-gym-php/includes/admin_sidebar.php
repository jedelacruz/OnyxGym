<?php
// ============================================
// ONYX GYM — Admin sidebar (replaces initAdminSidebar() in js/admin.js)
// ============================================
(function () {
$adminPages = [
    ['admin.php', 'Overview', '◈'],
    ['admin-analytics.php', 'Analytics', '📊'],
    ['admin-inventory.php', 'Inventory', '📦'],
    ['admin-customers.php', 'Customers', '👥'],
    ['admin-memberships.php', 'Memberships', '🪪'],
    ['admin-orders.php', 'Orders', '🛒'],
    ['admin-vouchers.php', 'Vouchers', '🏷️'],
    ['admin-refunds.php', 'Refunds', '↩️'],
    ['admin-reports.php', 'Facility Reports', '🛠️'],
    ['admin-messages.php', 'Messages', '✉️'],
    ['admin-audit.php', 'Audit Logs', '📋'],
    ['admin-recycle-bin.php', 'Recycle Bin', '🗑️'],
    ['admin-profile.php', 'Admin Account', '👤'],
];
$sidebarPage = current_page();
$profilePages = ['admin-profile.php', 'admin-profile-add.php', 'admin-profile-edit.php', 'admin-profile-self.php'];
$sidebarUnread = unread_messages_count();
$sidebarUser = current_user();
?>
          <aside id="admin-sidebar" class="admin-sidebar">
            <p class="admin-sidebar-label">Admin Panel</p>
            <nav class="admin-nav" aria-label="Admin sections">
<?php foreach ($adminPages as [$href, $label, $icon]):
    $active = $sidebarPage === $href
        || ($href === 'admin-profile.php' && in_array($sidebarPage, $profilePages, true))
        || ($href === 'admin-inventory.php' && $sidebarPage === 'create-product.php');
?>
              <a href="<?= $href ?>" class="admin-nav-link<?= $active ? ' is-active' : '' ?>" style="display:flex;align-items:center;gap:0.5rem">
                <span class="admin-nav-icon" aria-hidden="true"><?= $icon ?></span>
                <?= e($label) ?>
<?php if ($href === 'admin-messages.php' && $sidebarUnread > 0): ?>
                <span style="margin-left:auto;background:var(--accent);color:#000;font-size:0.6rem;font-weight:800;padding:0.1rem 0.4rem;border-radius:999px;min-width:1.25em;text-align:center"><?= $sidebarUnread ?></span>
<?php endif; ?>
              </a>
<?php endforeach; ?>
            </nav>
<?php if ($sidebarUser): ?>
            <p style="margin-top:1.25rem;padding:0.5rem 0.75rem;font-size:0.7rem;color:var(--text-muted);border-top:1px solid var(--border);"><?= e($sidebarUser['full_name']) ?></p>
<?php endif; ?>
          </aside>
<?php })();
