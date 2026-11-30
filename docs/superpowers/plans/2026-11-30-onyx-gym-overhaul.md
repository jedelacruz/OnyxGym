# ONYX GYM Overhaul Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Clean up, fix, polish and extend ONYX GYM into a complete gym management system for a thesis demo.

**Architecture:** Same page-per-file PHP pattern (`require includes/functions.php` → guard → POST handler → load → render).
New domain logic lives in focused include files (`includes/payments.php`, `mail.php`, `gym.php`, `security.php`)
loaded by `functions.php`. One re-runnable SQL file holds schema + sample data.

**Tech Stack:** PHP 8.2, MySQL/MariaDB (XAMPP), PDO, vanilla JS; CDN extras (Chart.js, qrcodejs, html5-qrcode) only enhance.

**Spec:** `docs/superpowers/specs/2026-11-30-onyx-gym-overhaul-design.md`

## Global Constraints

- No Composer, no framework; must run on stock XAMPP (PHP 8.0+).
- Brand string is exactly `ONYX GYM`; email domain `onyxgym.ph`.
- All SQL prepared; all output through `e()`; every POST form has `csrf_field()` and calls `verify_csrf()`.
- Card numbers never stored — only brand + last 4.
- Offline must work: every CDN feature has a non-JS / manual fallback.
- Prices: Standard ₱3,500/mo, Elite ₱15,000/mo, day pass ₱500, PT session ₱1,000, Elite gets 2 free PT/month.
- Password rule: ≥ 8 chars, at least one letter and one digit.
- Lockout: 5 failed logins per email+IP within 15 min → locked 15 min.
- Loyalty: 1 pt = ₱1, redeem up to 50% of subtotal; earn floor(total/100) points.

## Review Focus

- Paying twice by refreshing/back-button on the gateway page → second submit must not double-charge (payment intent consumed once).
- Booking a class that is full, already started, or already booked → clear error, no duplicate row.
- Check-in for frozen / expired / suspended / no-plan members and repeat check-in within 2 hours → DENIED with reason.
- Staff user opening owner-only pages by URL → redirected, not shown.
- Redeeming more loyalty points than owned or than 50% of subtotal → capped, never negative balance.

---

### Task 1: Cleanup + baseline commit
**Files:** delete old HTML/JS/Spring files listed in spec §2; modify `.gitignore`.
- [ ] Delete files; confirm no `.php` references a deleted js/css (`grep -o 'js/[a-z-]*\.js'`).
- [ ] Commit "chore: make PHP version the project root, remove old HTML/Spring version".

### Task 2: Schema + sample data
**Files:** `database/onyx_gym.sql`
**Produces:** tables `membership_payments(id,user_id,purpose,plan,amount,method,status,reference,details,period_start,period_end,created_at)`,
`checkins(id,user_id,day_pass_id,method,checked_in_by,created_at)`, `trainers(id,user_id NULL,name,specialty,bio,photo_url,is_active)`,
`classes(id,name,description,trainer_id,weekday,start_time,duration_min,room,capacity,elite_only,is_active)`,
`class_sessions(id,class_id,starts_at,ends_at,status)`, `class_bookings(id,session_id,user_id,status[BOOKED|WAITLIST|CANCELLED|ATTENDED|NO_SHOW],created_at)`,
`pt_sessions(id,user_id,trainer_id,starts_at,status,payment_id,is_free,notes,created_at)`,
`day_passes(id,user_id,code,visit_date,status,payment_id,created_at)`, `wishlist(user_id,product_id,created_at)`,
`email_outbox(id,user_id,to_email,subject,body_html,status,error,created_at,sent_at)`, `password_resets(id,user_id,token_hash,expires_at,used_at)`,
`login_attempts(id,email,ip,created_at)`, `settings(k,v)`, `payment_intents(id,token,user_id,purpose,amount,meta,status,created_at)`;
`users.role` ∈ CUSTOMER|STAFF|ADMIN; `products.cost_price`; `memberships.frozen_until, freeze_used, pending_plan`.
- [ ] Write schema + realistic sample data (staff account `staff@onyxgym.ph`, trainers, weekly classes, past check-ins, membership payments).
- [ ] Import; `SHOW TABLES` lists all 32 tables; re-import succeeds twice.

### Task 3: Core logic libraries + unit tests
**Files:** create `includes/security.php`, `includes/payments.php`, `includes/mail.php`, `includes/gym.php`; modify `includes/functions.php`; create `tests/unit.php`.
**Produces:**
- `password_problem(string $pw): ?string`, `login_locked(string $email): int` (seconds left), `record_login_failure(string $email)`, `clear_login_failures(string $email)`
- `luhn_ok(string $digits): bool`, `card_brand(string $digits): string`, `gateway_charge(string $method, array $input): array` → `['ok'=>bool,'reference'=>?string,'details'=>string,'error'=>?string]`
- `create_intent(int $userId, string $purpose, float $amount, array $meta): string` (token), `load_intent(string $token, int $userId): ?array`, `complete_intent(...)`
- `upgrade_price(array $membership): float`, `record_membership_payment(...): int`, `checkin_member(int $userId, string $method, ?int $byId): array` → `['ok'=>bool,'reason'=>string]`
- `book_session(int $userId, int $sessionId): string` (status), `cancel_booking(int $userId, int $bookingId): void`, `maintenance(bool $force=false): void`
- `send_mail(?int $userId, string $to, string $subject, string $html, bool $transactional=false): void`, `smtp_send(...)`
- `require_staff(): array` (STAFF or ADMIN), `is_staff(): bool`
- `loyalty_redeemable(int $points, float $subtotal): int`
- [ ] Unit tests (`php tests/unit.php`): `luhn_ok('4242424242424242')===true`, `luhn_ok('4242424242424241')===false`, `password_problem('abc12345')===null`, `password_problem('abcdefgh')!==null`, `upgrade_price(['plan'=>'STANDARD','expiry_date'=>+15 days])==5750.0`, `loyalty_redeemable(10000, 3000)===1500`, `loyalty_redeemable(200, 3000)===200`.
- [ ] Fix `create_order()` with `FOR UPDATE` + loyalty redemption option.

### Task 4: Bug-fix pages
**Files:** `login.php`, `register.php`, `forgot-password.php` (+ `reset-password.php`), `account-settings.php`, `admin-profile-add.php`, `membership.php`, `membership-activate.php`, `checkout.php`, `pay.php` (new gateway page), `admin-analytics.php`, `admin-inventory.php`/`create-product.php` (cost price).
- [ ] Upgrade/activate/renew/checkout all route through `pay.php?t=TOKEN`; second submit of a consumed token shows "already paid".

### Task 5: UI A — shared chrome + public/member pages
**Files:** `includes/header.php`, `includes/footer.php`, `css/php-extras.css` → `css/onyx.css`, `index.php`, `shop.php`, `dashboard.php`, `membership.php`, copy across pages.

### Task 6: UI C — admin shell + overview
**Files:** `includes/admin_sidebar.php`, `includes/admin_layout.php` helpers, `admin.php`, `css/admin.css`.

### Task 7: Features
**Files:** `checkin.php` (staff), `my-qr`(dashboard), `classes.php` (public/member), `admin-classes.php`, `trainers.php`, `admin-trainers.php`, `pt.php`, `admin-pt.php`, `day-pass.php`, `wishlist.php`, `admin-staff.php`, `admin-outbox.php`, `admin-exports.php`, `receipt.php`, `cron.php`, freeze in `membership.php`.

### Task 8: Verification
**Files:** `tests/smoke.sh`, `tests/e2e.php`, `README.md`.
- [ ] `php -l` on every file; smoke all pages × 4 roles; e2e flows from spec §9 all PASS; browser check desktop + phone.
