# ONYX GYM — Overhaul Design (thesis build)

Date: 2026-11-30 · Stack stays: PHP 8 + MySQL (XAMPP), plain HTML/CSS, a little JS. No Composer, no framework.

## 1. Intent

ONYX GYM is a thesis project: a gym website + management system that must look professional and work end-to-end
when demoed on XAMPP in front of a panel. Every audience matters: members, front-desk staff, the owner (admin),
and the panel. Success = every flow can be clicked through live with sample data and nothing is fake-looking,
broken, or free when it should cost money.

**Non-goals:** taking real money, deploying to a public host, a mobile app.
**Anti-goals:** a feature that half-works in the demo; anything that needs internet *to function* (CDN extras
may enhance, never be required); breaking the existing pages' look.

## 2. Cleanup

- Delete the old HTML/JS/Spring Boot version: all root `*.html`, root `admin.js`, `api.js`, `checkout.js`,
  `create-product.js`, `admin-*.js`, `admin-analytics.css` (root copy), `backend/`, `.postman/`, `postman/`,
  `sql/`, `fix-notifications-table.sql`, `onyx-gym-populated.sql`, `.gitignore copy`, and every `js/*.js` the PHP
  pages don't load (keep `site.js`, `ui.js`, `analytics-charts.js` + new ones).
- Commit the PHP version as the project root (the `onyx-gym-php/` folder deletion becomes the move).
- Brand everywhere = **ONYX GYM** (nav, titles, footer, emails, receipts, README, SQL comments). Email domain
  `onyxgym.ph`.

## 3. Bug fixes

| Bug | Fix |
|---|---|
| Standard→Elite upgrade is free | Upgrade goes through payment. Price = prorated difference: `(15000-3500) × days_left / 30`, min ₱1. |
| Membership payments not recorded | New `membership_payments` table; every activation / renewal / upgrade / day pass / PT session writes a row + receipt. |
| Analytics ignores memberships, profit is a flat 30% | Products get `cost_price`; profit = Σ(price − cost) × qty. Analytics shows shop revenue, membership revenue, and total. |
| Payments only check card length | Simulated gateway (see §5) with realistic success/fail, references, and Luhn + expiry checks. |
| Forgot-password limit resets with `?restart=1` | Replaced by email reset link (§6). Security questions stay as fallback; attempts stored in DB per account. |
| No login throttling, 6-char passwords | `login_attempts` table: 5 failures per email+IP in 15 min → locked for 15 min. Passwords ≥ 8 chars with a letter and a number (register, reset, change, admin-create). |
| Overselling race | `create_order()` locks product rows with `SELECT … FOR UPDATE` inside the transaction; voucher usage also locked. |
| Product photos don't match names | Rename/reseed products to match the real images (Half Rack, Foldable Bench, Indoor Cycle, Rower, Ascent Trainer, Mass Gainer, …); add the missing descriptions from `desc.txt`. |

## 4. UI — Option A (polish) + Option C (admin rework)

**A — public + member side, same dark/lime identity:**
- Nav: fits at 1024–1280px (tighter spacing, links collapse to the menu button below ~1100px when logged in);
  Logout moves into an account dropdown with Profile / Orders / Settings / Logout.
- Home: sections visible immediately (reveal animations only enhance, content never starts hidden without JS);
  add a class-schedule teaser and a trainers strip.
- Copy rewritten in plain language: what each plan actually includes (hours, classes, trainer sessions, guest
  passes). Keep the bold style, drop "biological encryption / neural pulse / telemetry".
- Shop: uniform image tiles (same aspect ratio, same background treatment), wishlist heart, stock badges.
- Dashboard: remove the duplicate tier card; show membership card with QR code, next booked class, days left,
  loyalty points (with "redeem" hint), recent check-ins.
- Consistent empty states, form errors and success messages.

**C — admin side:**
- Remove the duplicate top-nav links for admin/staff; sidebar is the one navigation. Sidebar groups:
  *Front Desk* (Check-in, Classes, Bookings), *Members* (Members, Memberships, PT), *Shop* (Inventory, Orders,
  Vouchers, Refunds), *Insights* (Analytics, Reports/Exports), *System* (Messages, Facility Reports, Email
  Outbox, Audit Log, Recycle Bin, Staff Accounts).
- On phones the sidebar becomes a collapsible drawer; content comes first.
- New Overview dashboard: today's check-ins, active members, monthly recurring revenue, revenue this month
  (shop + membership), memberships expiring in 7 days, low-stock products, pending orders/refunds, today's
  classes with fill rate, recent activity.

## 5. Payments (simulated gateway — "ONYX Pay, test mode")

One function `start_payment($purpose, $amount, $meta)` used by checkout, membership activation/renewal/upgrade,
day pass and PT sessions. It shows a gateway-style confirmation page (GCash or card), validates the input
(Luhn for cards, 09XXXXXXXXX for GCash), and uses test numbers to force outcomes: e.g. card ending `0002` =
declined. Success returns a reference like `ONYXPAY-20261130-8F3A2C`. Cash on Delivery / Pay at Front Desk create
a PENDING payment that staff mark paid. Card numbers are never stored (only brand + last 4).
A clearly labelled "TEST MODE" banner is shown on the gateway page. Swapping in PayMongo later = replacing this
one function.

## 6. Email

Every email goes into an `email_outbox` table and is viewable in Admin → Email Outbox (great for the demo:
no mail server needed). If SMTP is filled in `config.php` (e.g. Gmail + app password), a small built-in SMTP
client (STARTTLS + AUTH LOGIN, no Composer) also sends it. Emails: welcome, order receipt + status changes,
membership receipt, expiring-in-3-days, expired, password-reset link, class booking confirmation.
Respects the existing `email_notifications` user setting (except password reset / receipts).

## 7. New features

1. **Check-in / attendance** — `checkins` table. Each member has a QR on their dashboard (encodes a signed
   member token, not just the ID). Front-desk page: scan with the camera (html5-qrcode via CDN) **or** type the
   member ID / name. Shows photo-less member card: plan, status, days left, green ALLOWED / red DENIED with
   reason (expired, suspended, frozen, no plan). One check-in per member per 2 hours. `visits` becomes a count
   of real check-ins. Day-pass codes are accepted too.
2. **Membership billing** — activation, renewal (extends from current expiry), prorated upgrade, downgrade
   applies at next renewal, all via §5 with receipts.
3. **Auto-expiry + reminders** — a `maintenance()` routine runs at most once an hour (triggered by page loads,
   since XAMPP has no cron; also `php cron.php` for a real cron). It expires plans, ends finished freezes,
   sends 3-day reminders, marks past class sessions complete.
4. **Freeze** — member can freeze once per term for 7–30 days; expiry is pushed back by the frozen days;
   check-in denied while frozen; admin can unfreeze.
5. **Classes** — `trainers`, `classes` (weekly template: name, trainer, weekday, time, duration, room, capacity,
   Elite-only flag), `class_sessions` (dated instances, generated 2 weeks ahead by maintenance),
   `class_bookings`. Members book/cancel (cancel up to 2h before), waitlist when full (auto-promote on cancel),
   staff take attendance. Public schedule page.
6. **Trainers + personal training** — trainer profiles page; members request a PT session (date/time, trainer),
   pay via §5 (Elite gets 2 free sessions/month), admin confirms/cancels.
7. **Day pass** — ₱500 guest pass bought online (no account needed beyond registration) → code + QR valid for
   one chosen date; front desk checks it in.
8. **Loyalty redemption** — at checkout, redeem points (1 pt = ₱1, up to 50% of subtotal). Points earned on
   shop orders and membership payments.
9. **Wishlist** — heart on shop cards, wishlist page, "move to cart".
10. **Staff roles** — new role `STAFF` (front desk): Check-in, Classes/Bookings, Members (view), Orders
    (status only). `ADMIN` = owner, everything. Admin manages staff accounts.
11. **Reports & exports** — CSV export (orders, members, payments, check-ins, bookings) and printable
    receipts/reports (browser "Save as PDF" — no PDF library needed).

## 8. Data model changes (all in `database/onyx_gym.sql`, re-runnable)

New tables: `membership_payments`, `checkins`, `trainers`, `classes`, `class_sessions`, `class_bookings`,
`pt_sessions`, `day_passes`, `wishlist`, `email_outbox`, `password_resets`, `login_attempts`, `settings`
(key/value, e.g. last maintenance run). Changed: `users.role` adds `STAFF`; `products.cost_price`;
`memberships` adds `frozen_until`, `freeze_used`, `pending_plan`. Sample data for all of it so every screen has
something to show.

## 9. Verification

- PHP lint every file; curl smoke test of every page for guest / member / staff / admin (no warnings, no 500s).
- Scripted end-to-end flows: register → complete profile → buy membership → check in → book class → shop
  with voucher + points → admin ships → refund; upgrade with proration; freeze; expiry by maintenance;
  password reset via outbox link; lockout after 5 bad logins; staff blocked from owner pages.
- Visual check in the browser at desktop and phone widths.
- README rewritten: setup, sample logins (incl. staff), test card/GCash numbers, feature tour for the panel.

## 10. Calls I made (tell me if any are wrong)

- Simulated gateway instead of real PayMongo (thesis demo, no keys, works offline).
- Email outbox + optional SMTP instead of requiring a mail server.
- Camera QR scanning loads from a CDN; manual entry always works offline.
- PWD/Senior 20% discount stays shop-only (not applied to memberships).
- Prices: day pass ₱500, PT session ₱1,000, Elite includes 2 PT sessions/month.
