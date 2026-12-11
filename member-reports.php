<?php
require __DIR__ . '/includes/functions.php';
$user = require_member();
$uid = (int) $user['id'];

const REPORT_STATUS_STYLE = [
    'OPEN' => 'background:rgba(255,200,0,0.12);color:#ffcc00',
    'IN_PROGRESS' => 'background:rgba(0,170,255,0.12);color:#00aaff',
    'RESOLVED' => 'background:rgba(0,255,100,0.12);color:#00cc66',
];
const REPORT_STATUS_LABELS = ['OPEN' => 'Open', 'IN_PROGRESS' => 'In Progress', 'RESOLVED' => 'Resolved'];

$msg = null;
$form = ['category' => 'EQUIPMENT', 'location' => '', 'description' => ''];
if (is_post()) {
    verify_csrf();
    $form = ['category' => post('category'), 'location' => post('location'), 'description' => post('description')];
    if (!isset(FACILITY_REPORT_CATEGORIES[$form['category']])) {
        $msg = ['error', 'Please choose a category.'];
    } elseif (mb_strlen($form['description']) < 10) {
        $msg = ['error', 'Please describe the issue (at least 10 characters).'];
    } else {
        try {
            $image = upload_image('report_image', 'reports');
            insert('facility_reports', [
                'user_id' => $uid, 'category' => $form['category'], 'location' => $form['location'],
                'description' => $form['description'], 'image_url' => $image, 'status' => 'OPEN', 'created_at' => now(),
            ]);
            flash('success', '✓ Report submitted. Facilities staff will follow up.');
            redirect('member-reports.php');
        } catch (RuntimeException $ex) {
            $msg = ['error', $ex->getMessage()];
        }
    }
}
$flashMsg = $msg ? ['type' => $msg[0], 'message' => $msg[1]] : take_flash();
$reports = rows('SELECT * FROM facility_reports WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$uid]);

$pageTitle = 'Facility Report — ONYX GYM';
$pageCss = ['css/member.css'];
$footer = 'short';
require __DIR__ . '/includes/header.php';
?>
      <main class="page-inner" id="main">
        <section class="section-padding">
          <div class="content-wide">
            <div class="page-hero-intro text-center" style="margin-bottom:2.5rem">
              <span class="page-kicker">Member Portal</span>
              <h1 class="page-title">FACILITY REPORT</h1>
              <p class="uppercase-wide text-muted">Spot something broken, dirty, or unsafe? Let us know.</p>
            </div>

            <!-- Submit new report -->
            <form class="glass-card" style="padding:1.75rem;margin-bottom:2rem" method="post" enctype="multipart/form-data">
              <?= csrf_field() ?>
              <h2 style="font-size:0.9rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--accent);margin:0 0 1.25rem">Report an Issue</h2>
              <div class="member-field" style="margin-bottom:1rem">
                <label for="report-category">Category</label>
                <select id="report-category" name="category"><?= select_options(FACILITY_REPORT_CATEGORIES, $form['category']) ?></select>
              </div>
              <div class="member-field" style="margin-bottom:1rem">
                <label for="report-location">Location / Area</label>
                <input type="text" id="report-location" name="location" placeholder="e.g. Free weights area, Locker room B, Treadmill #4" value="<?= e($form['location']) ?>" />
              </div>
              <div class="member-field" style="margin-bottom:1rem">
                <label for="report-description">Description</label>
                <textarea id="report-description" name="description" rows="4" placeholder="Describe what's broken, dirty, or unsafe…"><?= e($form['description']) ?></textarea>
              </div>
              <div class="member-field" style="margin-bottom:1rem">
                <label for="report-image">Photo Evidence <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
                <input type="file" id="report-image" name="report_image" accept="image/*" data-preview="report-image-thumb" data-preview-wrap="report-image-preview"
                  style="width:100%;background:rgba(255,255,255,0.04);border:1px solid var(--border);border-radius:var(--radius-sm);color:var(--text-main);font-family:var(--font-sans);font-size:0.875rem;padding:0.65rem 0.85rem;outline:none;box-sizing:border-box;cursor:pointer" />
                <div id="report-image-preview" style="margin-top:0.5rem;display:none">
                  <img id="report-image-thumb" alt="Preview of the photo you chose" style="max-width:100%;max-height:180px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover" />
                  <button type="button" data-clear-file="report-image" style="display:block;margin-top:0.35rem;background:none;border:none;color:#ff5555;font-size:0.75rem;cursor:pointer;padding:0">✕ Remove photo</button>
                </div>
              </div>
              <div id="report-submit-msg" style="font-size:0.82rem;margin-bottom:0.75rem;min-height:1.2em;color:<?= ($flashMsg['type'] ?? '') === 'error' ? '#ff5555' : '#00cc66' ?>"><?= e($flashMsg['message'] ?? '') ?></div>
              <button type="submit" id="btn-submit-report" class="cta-neon">Submit Report</button>
            </form>

            <!-- Existing reports -->
            <h2 style="font-size:0.9rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--accent);margin:0 0 1rem">My Reports</h2>
            <div id="report-list">
<?php if (!$reports): ?>
              <div style="text-align:center;padding:2.5rem 1rem;color:var(--text-muted)">
                <p style="font-size:1.5rem;margin:0 0 0.5rem">🛠️</p>
                <p style="margin:0;font-size:0.875rem">No reports yet.</p>
              </div>
<?php endif; ?>
<?php foreach ($reports as $r): ?>
              <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:1.25rem;margin-bottom:0.75rem">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;flex-wrap:wrap;margin-bottom:0.5rem">
                  <div>
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:0.25rem">
                      <strong style="font-size:0.875rem"><?= e(FACILITY_REPORT_CATEGORIES[$r['category']] ?? $r['category']) ?></strong>
                      <?= pill(REPORT_STATUS_LABELS[$r['status']] ?? $r['status'], REPORT_STATUS_STYLE[$r['status']] ?? REPORT_STATUS_STYLE['OPEN']) ?>
                    </div>
<?php if ($r['location']): ?>
                    <p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Location: <?= e($r['location']) ?></p>
<?php endif; ?>
                    <p style="margin:0;font-size:0.75rem;color:var(--text-muted)">Submitted: <?= fmt_datetime($r['created_at']) ?></p>
<?php if ($r['resolved_at']): ?>
                    <p style="margin:0.35rem 0 0;font-size:0.75rem;color:var(--text-muted)">Resolved: <?= fmt_date($r['resolved_at']) ?></p>
<?php endif; ?>
                  </div>
                </div>
                <p style="margin:0;font-size:0.82rem;color:var(--text-main);white-space:pre-wrap"><?= e($r['description']) ?></p>
<?php if ($r['image_url']): ?>
                <div style="margin-top:0.75rem"><img src="<?= e($r['image_url']) ?>" alt="Report photo" style="max-width:100%;max-height:200px;border-radius:var(--radius-sm);border:1px solid var(--border);object-fit:cover" /></div>
<?php endif; ?>
<?php if ($r['admin_note']): ?>
                <div style="margin-top:0.75rem;padding:0.65rem 0.85rem;background:rgba(255,255,255,0.03);border-left:3px solid var(--accent);border-radius:0 var(--radius-sm) var(--radius-sm) 0;font-size:0.8rem;color:var(--text-muted)"><strong style="color:var(--text-main)">Staff note:</strong> <?= e($r['admin_note']) ?></div>
<?php endif; ?>
              </div>
<?php endforeach; ?>
            </div>
          </div>
        </section>
      </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
