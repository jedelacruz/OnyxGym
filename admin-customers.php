<?php
// ============================================
// ONYX GYM — Admin customers
//   ?modal=add | edit&id= | view&id= | suspend&id=
//   POST action=save | delete | suspend | unsuspend
// ============================================
require __DIR__ . '/includes/functions.php';
$admin = require_admin();

const MEM_STATUS_STYLE = [
    'ACTIVE' => 'background:rgba(0,255,100,0.12);color:#00cc66',
    'SUSPENDED' => 'background:rgba(255,50,50,0.12);color:#ff5555',
    'INACTIVE' => 'background:rgba(255,255,255,0.06);color:var(--text-muted)',
];

$formError = '';
$form = null;
if (is_post()) {
    verify_csrf();
    $action = post('action');
    $id = (int) post('user_id');
    $c = $id ? row("SELECT * FROM users WHERE id = ? AND role = 'CUSTOMER'", [$id]) : null;

    if ($action === 'save') {
        $form = ['id' => $id, 'full_name' => post('full_name'), 'email' => post('email'), 'phone' => post('phone'), 'discount_type' => post('discount_type')];
        $password = (string) ($_POST['password'] ?? '');
        if (!in_array($form['discount_type'], ['NONE', 'PWD', 'SENIOR'], true)) $form['discount_type'] = 'NONE';
        if ($form['full_name'] === '' || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $formError = 'Enter a name and a valid email.';
        elseif (!$id && $password === '') $formError = 'Password is required for new customers.';
        elseif ($password !== '' && ($pwProblem = password_problem($password))) $formError = $pwProblem;
        elseif (email_taken($form['email'], $id)) $formError = 'That email is already used by another account.';
        elseif ($id && !$c) $formError = 'Customer not found.';
        if (!$formError) {
            $data = ['full_name' => $form['full_name'], 'email' => $form['email'], 'phone' => $form['phone'], 'discount_type' => $form['discount_type']];
            if ($password !== '') $data['password'] = password_hash($password, PASSWORD_DEFAULT);
            if ($id) {
                update('users', $data, 'id = ?', [$id]);
                audit('USER_UPDATED', "Updated customer: {$data['full_name']} (id=$id)");
                flash('success', 'Customer updated successfully.');
            } else {
                $newId = insert('users', $data + ['role' => 'CUSTOMER', 'created_at' => now()]);
                audit('USER_CREATED', "Created customer: {$data['full_name']} (id=$newId)");
                flash('success', 'Customer created successfully.');
            }
            redirect('admin-customers.php');
        }
    } elseif ($action === 'delete' && $c) {
        if (val('SELECT COUNT(*) FROM orders WHERE user_id = ?', [$id])) {
            flash('error', "Failed to delete customer. \"{$c['full_name']}\" has order history — delete those orders first if you really want to remove this account.");
        } else {
            $membership = row('SELECT * FROM memberships WHERE user_id = ?', [$id]);
            q('DELETE FROM users WHERE id = ?', [$id]);
            archive_to_bin('user', $c['full_name'], ['user' => $c, 'membership' => $membership]);
            audit('USER_DELETED', "Deleted customer: {$c['full_name']} (id=$id)");
            flash('success', "\"{$c['full_name']}\" moved to Recycle Bin and deleted.");
        }
        redirect('admin-customers.php');
    } elseif ($action === 'suspend' && $c) {
        save_membership($id, ['is_suspended' => 1, 'suspend_reason' => post('reason'), 'suspended_at' => now()]);
        notify_membership($id, 'SUSPENDED');
        audit('MEMBERSHIP_SUSPENDED', "Suspended membership for {$c['full_name']}" . (post('reason') ? ': ' . post('reason') : ''));
        flash('success', "Membership for \"{$c['full_name']}\" has been suspended.");
        redirect('admin-customers.php');
    } elseif ($action === 'unsuspend' && $c) {
        save_membership($id, ['is_suspended' => 0, 'suspend_reason' => null, 'suspended_at' => null]);
        notify_membership($id, 'RESTORED');
        audit('MEMBERSHIP_RESTORED', "Restored membership for {$c['full_name']}");
        flash('success', "Membership for \"{$c['full_name']}\" has been restored.");
        redirect('admin-customers.php');
    }
}

$q = get('q');
$customers = rows("SELECT u.*, m.plan, m.status AS m_status, m.is_suspended, m.suspend_reason, m.joined_date, m.expiry_date
                   FROM users u LEFT JOIN memberships m ON m.user_id = u.id WHERE u.role = 'CUSTOMER' ORDER BY u.id");
foreach ($customers as &$c) {
    $c['mem_status'] = membership_status(['plan' => $c['plan'], 'status' => $c['m_status'] ?: 'INACTIVE', 'is_suspended' => $c['is_suspended'] ?? 0, 'expiry_date' => $c['expiry_date']]);
}
unset($c);
$filtered = $q === '' ? $customers : array_values(array_filter($customers, fn($c) =>
    str_contains(mb_strtolower($c['full_name']), mb_strtolower($q)) || str_contains(mb_strtolower($c['email']), mb_strtolower($q))));

$modal = $formError ? ($form['id'] ? 'edit' : 'add') : get('modal');
$modalUser = null;
foreach ($customers as $c) if ((int) $c['id'] === (int) (get('id') ?: ($form['id'] ?? 0))) $modalUser = $c;
if (in_array($modal, ['edit', 'view', 'suspend'], true) && !$modalUser) $modal = '';
$closeHref = 'admin-customers.php' . ($q !== '' ? '?q=' . urlencode($q) : '');

$cdRow = fn($label, $value) => ($value === null || $value === '') ? '' :
    '<div><p style="margin:0 0 0.15rem;font-size:0.62rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--text-muted)">' . e($label) . '</p><p style="margin:0;font-size:0.85rem;color:var(--text-main);word-break:break-word">' . e($value) . '</p></div>';
$cdSection = function ($title, ?array $rowsHtml, $empty = 'Not provided.') {
    $visible = array_filter($rowsHtml ?? []);
    $body = $visible ? '<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:0.6rem 1rem">' . implode('', $visible) . '</div>'
        : '<p style="margin:0;font-size:0.8rem;color:var(--text-muted);font-style:italic">' . e($empty) . '</p>';
    return '<div><p class="admin-subsection-title" style="margin-bottom:0.6rem">' . e($title) . '</p>' . $body . '</div>';
};

ob_start();
if ($modal === 'add' || $modal === 'edit'):
    $fu = $form ?? ($modalUser ?: ['id' => 0, 'full_name' => '', 'email' => '', 'phone' => '', 'discount_type' => 'NONE']);
    $isEdit = $modal === 'edit'; ?>
    <!-- Customer Modal -->
    <div class="admin-modal-overlay is-open" id="customer-modal" data-close-href="<?= e($closeHref) ?>">
      <div class="admin-modal" role="dialog" aria-labelledby="customer-modal-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="customer-modal-title"><?= $isEdit ? 'Edit Customer' : 'Add Customer' ?></h2>
          <a href="<?= e($closeHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <form class="admin-form" id="customer-form" method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="save" />
          <input type="hidden" name="user_id" value="<?= (int) ($fu['id'] ?? 0) ?>" />
<?php if ($formError): ?>
          <div class="admin-msg error"><?= e($formError) ?></div>
<?php endif; ?>
          <div class="admin-field">
            <label for="customer-name">Full Name</label>
            <input type="text" id="customer-name" name="full_name" required value="<?= e($fu['full_name']) ?>" />
          </div>
          <div class="admin-field">
            <label for="customer-email">Email</label>
            <input type="email" id="customer-email" name="email" required value="<?= e($fu['email']) ?>" />
          </div>
          <div class="admin-field">
            <label for="customer-phone">Phone</label>
            <input type="tel" id="customer-phone" name="phone" value="<?= e($fu['phone']) ?>" />
          </div>
          <div class="admin-field" id="customer-password-field">
            <label for="customer-password"><?= $isEdit ? 'New Password (leave blank to keep)' : 'Password' ?></label>
            <input type="password" id="customer-password" name="password" minlength="6" placeholder="Min. 6 characters"<?= $isEdit ? '' : ' required' ?> />
          </div>
          <div class="admin-field">
            <label for="customer-discount">Discount Type</label>
            <select id="customer-discount" name="discount_type"><?= select_options(['NONE' => 'None', 'PWD' => 'PWD (20%)', 'SENIOR' => 'Senior (20%)'], $fu['discount_type'] ?: 'NONE') ?></select>
          </div>
          <div class="admin-form-actions">
            <a href="<?= e($closeHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
            <button type="submit" class="admin-btn">Save Customer</button>
          </div>
        </form>
      </div>
    </div>
<?php elseif ($modal === 'suspend'): ?>
    <!-- Suspend Membership Modal -->
    <div class="admin-modal-overlay is-open" id="suspend-modal" data-close-href="<?= e($closeHref) ?>">
      <form class="admin-modal" style="max-width:460px" role="dialog" aria-labelledby="suspend-modal-title" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="suspend" />
        <input type="hidden" name="user_id" value="<?= (int) $modalUser['id'] ?>" />
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="suspend-modal-title">Suspend Membership</h2>
          <a href="<?= e($closeHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div class="admin-modal-body">
          <p id="suspend-user-name" style="margin:0 0 1rem;font-weight:700;font-size:0.9rem">Suspend membership for: <?= e($modalUser['full_name']) ?></p>
          <div class="admin-field">
            <label for="suspend-reason">Reason for Suspension <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
            <textarea id="suspend-reason" name="reason" rows="3" placeholder="e.g. Policy violation, unpaid dues, suspicious activity…"></textarea>
          </div>
        </div>
        <div class="admin-modal-footer">
          <a href="<?= e($closeHref) ?>" class="admin-btn admin-btn--ghost">Cancel</a>
          <button type="submit" id="btn-confirm-suspend" class="admin-btn admin-btn--danger">Suspend Membership</button>
        </div>
      </form>
    </div>
<?php elseif ($modal === 'view'):
    $u = $modalUser;
    $hasAddress = $u['address'] || $u['city'] || $u['province'] || $u['zip_code'];
    $hasEmergency = $u['emergency_contact_name'] || $u['emergency_contact_phone'] || $u['emergency_contact_relationship'] || $u['emergency_contact_address'];
    $hasQuestions = $u['security_question_1'] || $u['security_question_2'] || $u['security_question_3']; ?>
    <!-- Customer Details (read-only) Modal -->
    <div class="admin-modal-overlay is-open" id="customer-details-modal" data-close-href="<?= e($closeHref) ?>">
      <div class="admin-modal" style="max-width:680px" role="dialog" aria-labelledby="customer-details-title">
        <div class="admin-modal-header">
          <h2 class="admin-modal-title" id="customer-details-title">Customer Details — <?= e(first_name($u['full_name'])) ?></h2>
          <a href="<?= e($closeHref) ?>" class="admin-modal-close" aria-label="Close" style="text-decoration:none">&times;</a>
        </div>
        <div id="cd-profile-card" style="display:flex;align-items:center;gap:0.85rem;padding:1rem 1.1rem;background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-md);margin-bottom:1.25rem">
          <span id="cd-avatar" style="width:2.75rem;height:2.75rem;border-radius:50%;background:var(--accent);color:#000;display:inline-flex;align-items:center;justify-content:center;font-size:1rem;font-weight:800;flex-shrink:0"><?= e(initial($u['full_name'])) ?></span>
          <div style="min-width:0;flex:1">
            <p id="cd-name" style="margin:0;font-weight:700;font-size:0.95rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($u['full_name']) ?></p>
            <p id="cd-email" style="margin:0;font-size:0.78rem;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($u['email']) ?></p>
          </div>
          <span id="cd-id" style="font-size:0.65rem;color:var(--text-muted);letter-spacing:0.06em;flex-shrink:0">Customer #<?= (int) $u['id'] ?></span>
        </div>
        <div id="cd-body" style="display:flex;flex-direction:column;gap:1.25rem;max-height:60vh;overflow-y:auto;padding-right:0.25rem">
          <?= $cdSection('Account', [
              $cdRow('Full Name', $u['full_name']), $cdRow('Email', $u['email']), $cdRow('Phone', $u['phone']), $cdRow('Role', $u['role']),
              $cdRow('Discount Type', $u['discount_type'] ?: 'NONE'), $cdRow('Account Created', fmt_datetime($u['created_at'])),
              $cdRow('Profile Completed', (int) $u['profile_completed'] ? 'Yes' : 'No')]) ?>
          <?= $cdSection('Personal Details', [$cdRow('Gender', $u['gender']), $cdRow('Date of Birth', $u['date_of_birth'])]) ?>
          <?= $cdSection('Address', $hasAddress ? [$cdRow('Street Address', $u['address']), $cdRow('City', $u['city']), $cdRow('Province', $u['province']), $cdRow('Zip Code', $u['zip_code'])] : null, 'No address on file.') ?>
          <?= $cdSection('Emergency Contact', $hasEmergency ? [$cdRow('Name', $u['emergency_contact_name']), $cdRow('Relationship', $u['emergency_contact_relationship']), $cdRow('Phone', $u['emergency_contact_phone']), $cdRow('Address', $u['emergency_contact_address'])] : null, 'No emergency contact on file.') ?>
          <?= $cdSection('Security Questions', $hasQuestions ? [$cdRow('Question 1', $u['security_question_1']), $cdRow('Question 2', $u['security_question_2']), $cdRow('Question 3', $u['security_question_3'])] : null, 'Not set up. Answers are never shown here even when set, by design.') ?>
          <?= $cdSection('Membership', [
              $cdRow('Status', $u['mem_status']), $cdRow('Plan', $u['plan'] ? MEMBERSHIP_PLANS[$u['plan']]['name'] : 'No plan'),
              $cdRow('Joined Plan', $u['joined_date'] ? fmt_datetime($u['joined_date']) : null), $cdRow('Plan Expires', $u['expiry_date'] ? fmt_datetime($u['expiry_date']) : null),
              $cdRow('Suspension Reason', (int) $u['is_suspended'] ? $u['suspend_reason'] : null)]) ?>
        </div>
        <div class="admin-form-actions" style="justify-content:flex-end;margin-top:1.25rem">
          <a href="<?= e($closeHref) ?>" class="admin-btn admin-btn--ghost">Close</a>
          <a href="admin-customers.php?modal=edit&amp;id=<?= (int) $u['id'] ?>" class="admin-btn" id="btn-cd-edit">Edit Customer</a>
        </div>
      </div>
    </div>
<?php endif;
$afterSite = ob_get_clean();

$pageTitle = 'Customers — Admin — ONYX GYM';
$pageCss = ['css/admin.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="admin-layout">
<?php require __DIR__ . '/includes/admin_sidebar.php'; ?>
          <div class="admin-main">
            <header class="admin-header">
              <span class="page-kicker">Admin / Customers</span>
              <h1 class="admin-title">CUSTOMER MANAGEMENT</h1>
              <p class="admin-desc">Create, edit, and remove customer accounts.</p>
            </header>

            <?= flash_box('admin-msg') ?>

            <form class="admin-toolbar" method="get">
              <input type="search" id="customers-search" name="q" class="admin-search" placeholder="Search by name or email..." value="<?= e($q) ?>" />
              <a href="admin-customers.php?modal=add" class="admin-btn" id="btn-add-customer">+ Add Customer</a>
            </form>

            <div class="admin-table-wrap" id="customers-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Discount</th>
                    <th>Membership</th>
                    <th>Joined</th>
                    <th>Actions</th>
                  </tr>
                </thead>
                <tbody id="customers-tbody">
<?php if (!$filtered): ?>
                  <tr><td colspan="7" class="admin-empty">No customers found.</td></tr>
<?php endif; ?>
<?php foreach ($filtered as $u): $ms = $u['mem_status']; ?>
                  <tr>
                    <td><strong><?= e($u['full_name']) ?></strong></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= e($u['phone'] ?: '—') ?></td>
                    <td><?= e($u['discount_type'] ?: 'NONE') ?></td>
                    <td<?= $ms === 'SUSPENDED' ? ' title="Suspended: ' . e($u['suspend_reason'] ?: 'No reason given') . '"' : '' ?>><?= membership_status_pill($ms) ?></td>
                    <td><?= fmt_date($u['created_at']) ?></td>
                    <td>
                      <div class="admin-table-actions">
                        <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-customers.php?modal=view&amp;id=<?= (int) $u['id'] ?>">View</a>
                        <a class="admin-btn admin-btn--ghost admin-btn--sm" href="admin-customers.php?modal=edit&amp;id=<?= (int) $u['id'] ?>">Edit</a>
<?php if ($ms === 'SUSPENDED'): ?>
                        <form method="post" class="inline-form" data-confirm="Restore membership for &quot;<?= e($u['full_name']) ?>&quot;?">
                          <?= csrf_field() ?><input type="hidden" name="action" value="unsuspend" /><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>" />
                          <button type="submit" class="admin-btn admin-btn--sm">Unsuspend</button>
                        </form>
<?php elseif ($ms === 'ACTIVE'): ?>
                        <a class="admin-btn admin-btn--danger admin-btn--sm" href="admin-customers.php?modal=suspend&amp;id=<?= (int) $u['id'] ?>">Suspend</a>
<?php endif; ?>
                        <form method="post" class="inline-form" data-confirm="Archive and delete &quot;<?= e($u['full_name']) ?>&quot;? They will be moved to the Recycle Bin first.">
                          <?= csrf_field() ?><input type="hidden" name="action" value="delete" /><input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>" />
                          <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">Delete</button>
                        </form>
                      </div>
                    </td>
                  </tr>
<?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
