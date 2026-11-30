<?php
// ============================================
// ONYX GYM — Admin / staff navigation (one list, used by the sidebar and the phone menu)
// Each item: [href, label, icon, roles]. STAFF = front desk, ADMIN = owner.
// ============================================

function admin_nav_groups(array $user): array
{
    $all = ['STAFF', 'ADMIN'];
    $owner = ['ADMIN'];
    $groups = [
        'Front Desk' => [
            ['admin.php', 'Overview', '◈', $all],
            ['checkin.php', 'Check-in', '✓', $all],
            ['admin-classes.php', 'Classes & Bookings', '📅', $all],
            ['admin-pt.php', 'Personal Training', '🏋', $all],
        ],
        'Members' => [
            ['admin-memberships.php', 'Memberships', '🪪', $all],
            ['admin-customers.php', 'Customers', '👥', $owner],
            ['admin-payments.php', 'Payments', '₱', $all],
            ['admin-trainers.php', 'Trainers', '★', $owner],
        ],
        'Shop' => [
            ['admin-orders.php', 'Orders', '🛒', $all],
            ['admin-inventory.php', 'Inventory', '📦', $owner],
            ['admin-vouchers.php', 'Vouchers', '🏷', $owner],
            ['admin-refunds.php', 'Refunds', '↩', $owner],
        ],
        'Insights' => [
            ['admin-analytics.php', 'Analytics', '📊', $owner],
            ['admin-exports.php', 'Reports & Exports', '⇩', $owner],
        ],
        'System' => [
            ['admin-messages.php', 'Messages', '✉', $all],
            ['admin-reports.php', 'Facility Reports', '🛠', $all],
            ['admin-outbox.php', 'Email Outbox', '📨', $owner],
            ['admin-audit.php', 'Audit Log', '📋', $owner],
            ['admin-recycle-bin.php', 'Recycle Bin', '🗑', $owner],
            ['admin-profile.php', 'Staff Accounts', '👤', $owner],
        ],
    ];
    $out = [];
    foreach ($groups as $name => $items) {
        $visible = array_values(array_filter($items, fn($i) => in_array($user['role'], $i[3], true)));
        if ($visible) $out[$name] = $visible;
    }
    return $out;
}

/** Which sidebar item a page belongs to (sub-pages light up their parent) */
function admin_nav_active(string $href, string $page): bool
{
    $parents = [
        'admin-profile.php' => ['admin-profile.php', 'admin-profile-add.php', 'admin-profile-edit.php', 'admin-profile-self.php'],
        'admin-inventory.php' => ['admin-inventory.php', 'create-product.php'],
        'admin-payments.php' => ['admin-payments.php', 'receipt.php'],
    ];
    return $href === $page || in_array($page, $parents[$href] ?? [], true);
}

/** Small counters shown next to sidebar items */
function admin_nav_badges(): array
{
    return [
        'admin-messages.php' => unread_messages_count(),
        'admin-orders.php' => (int) val("SELECT COUNT(*) FROM orders WHERE status = 'PENDING'"),
        'admin-pt.php' => (int) val("SELECT COUNT(*) FROM pt_sessions WHERE status = 'REQUESTED'"),
        'admin-refunds.php' => (int) val("SELECT COUNT(*) FROM refunds WHERE status = 'PENDING'"),
        'admin-reports.php' => (int) val("SELECT COUNT(*) FROM facility_reports WHERE status <> 'RESOLVED'"),
    ];
}
