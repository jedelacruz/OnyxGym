<?php
// ============================================
// ONYX GYM — Scheduled housekeeping (command line only)
//   C:\xampp\php\php.exe cron.php
// Runs maintenance() right away: expires lapsed memberships, sends 3-day reminders,
// ends finished freezes, creates class sessions 14 days ahead, marks finished PT / day passes.
// The website also runs this automatically at most once an hour, so cron is optional.
// Windows Task Scheduler: run the command above every hour.
// ============================================
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/includes/functions.php';
$out = maintenance(true);
foreach ($out as $k => $v) echo str_pad(str_replace('_', ' ', $k), 22) . " $v\n";
echo "done " . date('Y-m-d H:i:s') . "\n";
