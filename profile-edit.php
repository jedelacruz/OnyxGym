<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$error = '';
$f = $user;

if (is_post()) {
    verify_csrf();
    $f = array_merge($user, [
        'full_name' => post('full_name'), 'email' => post('email'), 'phone' => post('phone'),
        'address' => post('address'), 'city' => post('city'), 'province' => post('province'), 'zip_code' => post('zip_code'),
        'date_of_birth' => post('date_of_birth') ?: null, 'gender' => post('gender'),
        'emergency_contact_name' => post('ec_name'), 'emergency_contact_relationship' => post('ec_rel'),
        'emergency_contact_phone' => post('ec_phone'), 'emergency_contact_address' => post('ec_address'),
    ]);
    if ($f['full_name'] === '' || $f['email'] === '') {
        $error = 'Full name and email are required.';
    } elseif (!filter_var($f['email'], FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (email_taken($f['email'], (int) $user['id'])) {
        $error = 'That email is already used by another account.';
    } else {
        $data = array_intersect_key($f, array_flip(['full_name', 'email', 'phone', 'address', 'city', 'province', 'zip_code', 'date_of_birth', 'gender',
            'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_phone', 'emergency_contact_address']));
        $data['profile_completed'] = profile_is_complete($f);
        update('users', $data, 'id = ?', [$user['id']]);
        flash('success', 'Profile updated successfully.');
        redirect('profile.php');
    }
}

$pageTitle = 'Edit Profile — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <a href="profile.php" class="member-back-link">← Back to Profile</a>
          <p class="member-breadcrumb">Member / Profile / <span>Edit</span></p>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin-bottom:1.5rem">EDIT PROFILE</h1>

          <div id="edit-msg" class="member-msg<?= $error ? ' error' : '' ?>"><?= e($error) ?></div>

          <form class="member-form" id="profile-edit-form" method="post">
            <?= csrf_field() ?>
            <p class="member-subsection-title">Personal Information</p>
            <div class="member-field">
              <label for="edit-name">Full Name</label>
              <input type="text" id="edit-name" name="full_name" required value="<?= e($f['full_name']) ?>" />
            </div>
            <div class="member-field">
              <label for="edit-email">Email Address</label>
              <input type="email" id="edit-email" name="email" required value="<?= e($f['email']) ?>" />
            </div>
            <div class="member-field">
              <label for="edit-phone">Contact Number</label>
              <input type="tel" id="edit-phone" name="phone" value="<?= e($f['phone']) ?>" />
            </div>
            <div class="member-field">
              <label for="edit-address">Street Address</label>
              <input type="text" id="edit-address" name="address" value="<?= e($f['address']) ?>" />
            </div>
            <div class="member-field-row">
              <div class="member-field">
                <label for="edit-city">City</label>
                <input type="text" id="edit-city" name="city" value="<?= e($f['city']) ?>" />
              </div>
              <div class="member-field">
                <label for="edit-province">Province</label>
                <input type="text" id="edit-province" name="province" value="<?= e($f['province']) ?>" />
              </div>
            </div>
            <div class="member-field">
              <label for="edit-zip">Zip Code</label>
              <input type="text" id="edit-zip" name="zip_code" value="<?= e($f['zip_code']) ?>" />
            </div>
            <div class="member-field-row">
              <div class="member-field">
                <label for="edit-dob">Date of Birth</label>
                <input type="date" id="edit-dob" name="date_of_birth" value="<?= e($f['date_of_birth']) ?>" />
              </div>
              <div class="member-field">
                <label for="edit-gender">Gender</label>
                <select id="edit-gender" name="gender"><?= select_options(GENDERS, $f['gender']) ?></select>
              </div>
            </div>

            <hr class="member-form-divider" />
            <p class="member-subsection-title">Emergency Contact</p>
            <div class="member-field">
              <label for="edit-ec-name">Contact Person</label>
              <input type="text" id="edit-ec-name" name="ec_name" value="<?= e($f['emergency_contact_name']) ?>" />
            </div>
            <div class="member-field-row">
              <div class="member-field">
                <label for="edit-ec-rel">Relationship</label>
                <input type="text" id="edit-ec-rel" name="ec_rel" placeholder="e.g. Spouse, Parent" value="<?= e($f['emergency_contact_relationship']) ?>" />
              </div>
              <div class="member-field">
                <label for="edit-ec-phone">Contact Number</label>
                <input type="tel" id="edit-ec-phone" name="ec_phone" value="<?= e($f['emergency_contact_phone']) ?>" />
              </div>
            </div>
            <div class="member-field">
              <label for="edit-ec-address">Address</label>
              <textarea id="edit-ec-address" name="ec_address" rows="2"><?= e($f['emergency_contact_address']) ?></textarea>
            </div>

            <div class="member-form-actions">
              <a href="profile.php" class="member-btn member-btn--ghost">Cancel</a>
              <button type="submit" class="member-btn">Save Changes</button>
            </div>
          </form>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
