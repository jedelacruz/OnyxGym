<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$next = safe_next(get('next') ?: post('next'), 'dashboard.php');

if ((int) $user['profile_completed'] && !is_post()) redirect($next);

$error = '';
$f = $user;
if (is_post()) {
    verify_csrf();
    $f = array_merge($user, [
        'phone' => post('phone'), 'address' => post('address'), 'city' => post('city'), 'province' => post('province'),
        'zip_code' => post('zip_code'), 'date_of_birth' => post('date_of_birth') ?: null, 'gender' => post('gender'),
        'emergency_contact_name' => post('ec_name'), 'emergency_contact_relationship' => post('ec_rel'), 'emergency_contact_phone' => post('ec_phone'),
    ]);
    if (!profile_is_complete($f)) {
        $error = 'Please fill in your contact number and complete delivery address.';
    } else {
        $data = array_intersect_key($f, array_flip(['phone', 'address', 'city', 'province', 'zip_code', 'date_of_birth', 'gender',
            'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_phone']));
        $data['profile_completed'] = 1;
        update('users', $data, 'id = ?', [$user['id']]);
        flash('success', 'Profile saved!');
        redirect($next);
    }
}
$welcome = take_flash();

$pageTitle = 'Complete Your Profile — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <div class="member-wrap">
          <p class="member-breadcrumb">Member / <span>Complete Your Profile</span></p>
          <h1 class="member-greeting" style="font-size:clamp(1.5rem,3vw,2rem);margin-bottom:0.5rem">ONE LAST STEP</h1>
          <p style="color:var(--text-muted);font-size:0.875rem;margin-bottom:1.5rem;max-width:640px">
            Save your delivery address and contact details now so you won't have to type them again
            when you shop or activate a membership. You can update this anytime from your profile.
          </p>

<?php if ($error): ?>
          <div id="complete-msg" class="member-msg error"><?= e($error) ?></div>
<?php else: ?>
          <?= flash_box('member-msg', $welcome) ?>
<?php endif; ?>

          <form class="member-form" id="complete-profile-form" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>" />
            <p class="member-subsection-title">Contact &amp; Delivery Info</p>
            <div class="member-field">
              <label for="cp-phone">Contact Number</label>
              <input type="tel" id="cp-phone" name="phone" required value="<?= e($f['phone']) ?>" />
            </div>
            <div class="member-field">
              <label for="cp-address">Street Address</label>
              <input type="text" id="cp-address" name="address" required value="<?= e($f['address']) ?>" />
            </div>
            <div class="member-field-row">
              <div class="member-field">
                <label for="cp-city">City</label>
                <input type="text" id="cp-city" name="city" required value="<?= e($f['city']) ?>" />
              </div>
              <div class="member-field">
                <label for="cp-province">Province</label>
                <input type="text" id="cp-province" name="province" required value="<?= e($f['province']) ?>" />
              </div>
            </div>
            <div class="member-field">
              <label for="cp-zip">Zip Code</label>
              <input type="text" id="cp-zip" name="zip_code" required value="<?= e($f['zip_code']) ?>" />
            </div>

            <hr class="member-form-divider" />
            <p class="member-subsection-title">Personal Information <span style="opacity:0.6">(optional)</span></p>
            <div class="member-field-row">
              <div class="member-field">
                <label for="cp-dob">Date of Birth</label>
                <input type="date" id="cp-dob" name="date_of_birth" value="<?= e($f['date_of_birth']) ?>" />
              </div>
              <div class="member-field">
                <label for="cp-gender">Gender</label>
                <select id="cp-gender" name="gender"><?= select_options(GENDERS, $f['gender']) ?></select>
              </div>
            </div>

            <hr class="member-form-divider" />
            <p class="member-subsection-title">Emergency Contact <span style="opacity:0.6">(optional)</span></p>
            <div class="member-field">
              <label for="cp-ec-name">Contact Person</label>
              <input type="text" id="cp-ec-name" name="ec_name" value="<?= e($f['emergency_contact_name']) ?>" />
            </div>
            <div class="member-field-row">
              <div class="member-field">
                <label for="cp-ec-rel">Relationship</label>
                <input type="text" id="cp-ec-rel" name="ec_rel" placeholder="e.g. Spouse, Parent" value="<?= e($f['emergency_contact_relationship']) ?>" />
              </div>
              <div class="member-field">
                <label for="cp-ec-phone">Contact Number</label>
                <input type="tel" id="cp-ec-phone" name="ec_phone" value="<?= e($f['emergency_contact_phone']) ?>" />
              </div>
            </div>

            <div class="member-form-actions" style="justify-content:space-between">
              <a href="<?= e($next) ?>" class="member-btn member-btn--ghost" id="btn-skip-profile">Skip for now</a>
              <button type="submit" class="member-btn">Save &amp; Continue</button>
            </div>
          </form>
        </div>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
