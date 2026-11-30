# ONYX GYM

A complete gym website and management system built with **PHP 8 + MySQL + HTML/CSS** (a little vanilla JS).
Members buy plans, check in with a QR code, book classes and trainers, and shop for gear. Front-desk staff
run check-in and classes. The owner sees revenue, profit and everything else.

Runs on stock **XAMPP**. No Composer, no framework, no internet required (a few extras load from a CDN when online).

---

## 1. Setup (Windows + XAMPP)

1. Copy this folder to `C:\xampp\htdocs\onyx-gym\` (any folder name works).
2. In the **XAMPP Control Panel**, start **Apache** and **MySQL**.
3. Create the database (either way):
   - **phpMyAdmin** → http://localhost/phpmyadmin → **Import** → choose `database/onyx_gym.sql` → **Go**
   - **Command line:** `C:\xampp\mysql\bin\mysql -u root < C:\xampp\htdocs\onyx-gym\database\onyx_gym.sql`
4. Open **http://localhost/onyx-gym/**

If your MySQL `root` has a password or another port, edit `includes/config.php`.

> `database/onyx_gym.sql` **drops and rebuilds** the `onyx_gym` database with fresh sample data every time.
> Dates in the sample data are relative to when you import, so re-import before a demo.

Without Apache you can also run `C:\xampp\php\php.exe -S 127.0.0.1:8090` in this folder and open http://127.0.0.1:8090.

## 2. Sample logins

Every password is **`password123`**.

| Email | Role | Good for showing |
|---|---|---|
| admin@onyxgym.ph | **Owner** | overview, analytics, payments, exports, email outbox, staff accounts |
| staff@onyxgym.ph | **Front desk** | check-in, classes & rosters, PT requests, cash payments, orders |
| maria.santos@gmail.com | Member · Elite | QR card, booked classes, PT sessions, 1,398 loyalty points, wishlist |
| juan.delacruz@gmail.com | Member · Standard · PWD | 20% discount, upgrade with proration, pending refund, PT request |
| nena.reyes@gmail.com | Member · Senior | plan **expired** → check-in denied, renew flow |
| chloe.villanueva@gmail.com | Member · Elite | **suspended** → check-in denied with reason |
| alex.bautista@gmail.com | New account | profile not completed, items in cart, a day pass for tomorrow |

Vouchers: `WELCOME10` (10%, max ₱500), `FLAT500` (₱500 off ₱5,000+), `ONYX20` (20%, max ₱1,000).

## 3. Payments — ONYX Pay (simulated, TEST MODE)

Card and GCash payments go to a gateway page (`pay.php`) clearly marked **TEST MODE**. No real money moves and
card numbers are never stored (only brand + last 4). Each payment link can be paid **once**, so refreshing or
pressing Back never charges twice. To plug in a real gateway (e.g. PayMongo), replace `gateway_charge()` in
`includes/payments.php`.

| Test number | Result |
|---|---|
| `4242 4242 4242 4242` (Visa), `5555 5555 5555 4444` (Mastercard) | approved |
| any valid card ending `0002` (e.g. `4000 0000 0000 0002`) | declined by bank |
| any valid card ending `9995` (e.g. `4000 0000 0000 9995`) | insufficient funds |
| GCash: any `09XXXXXXXXX` + any 6-digit code | approved |
| GCash code `000000` / number ending `0002` | wrong code / no balance |

Use any future expiry (e.g. `12/30`) and any 3-digit CVV. Front-desk staff can also record **cash** payments.

## 4. Email

Every email (welcome, receipts, order updates, class bookings, waitlist spots, 3-day expiry reminders, expired
notices, password reset links) is saved in **Owner → Email Outbox**, where you can open it exactly as the member
would see it — including clicking the password-reset link. To also send real emails, fill in the SMTP settings in
`includes/config.php` (e.g. Gmail + an App Password). A small SMTP client is built in.

## 5. Feature tour

**Members**
- Register (strong passwords), complete profile, choose **Standard ₱3,500** or **Elite ₱15,000** per 30 days
- Dashboard with a **signed check-in QR code**, upcoming classes / PT, visits, loyalty points
- **Renew** early (adds 30 days to the current expiry) · **Upgrade** to Elite paying only the prorated difference
  · **Downgrade** at next renewal · **Freeze** 7–30 days once per term (expiry moves back; unfreeze gives unused days back)
- **Class schedule**: book, cancel up to 2 h before, **waitlist** with automatic promotion + email
- **Personal training** with a coach: Elite gets 2 free per month, otherwise ₱1,000; cancel ≥ 12 h before = refund
- **Day pass** ₱500 for any date in the next 30 days, with a code/QR for the front desk
- **Shop**: equipment & supplements, wishlist, vouchers, PWD/Senior 20%, **redeem points** (1 pt = ₱1, up to 50%),
  card / GCash / COD, order tracking, reviews, refunds
- Receipts for every payment (print / save as PDF), notifications, facility issue reports

**Front desk (staff)**
- **Check-in**: scan the QR with the camera, type the member ID (`ONYX-00002`), search by name, or enter a
  day-pass code. Shows ALLOWED / DENIED with the reason (expired, suspended, frozen, already checked in…)
- Class rosters with attendance (attended / no-show), cancel a session (members are notified)
- Confirm / complete / cancel PT requests · record cash membership payments · update order status · messages

**Owner**
- Overview: check-ins today, active members, monthly recurring revenue, revenue this month, expiring plans,
  low stock, things that need attention, recent activity
- Analytics with **real profit** (selling price − cost price, excluding VAT and shipping) and membership income
- Payments ledger with refunds · CSV exports (orders, payments, members, check-ins, bookings) + printable reports
- Weekly class timetable, trainers, inventory (with cost prices), vouchers, refunds, customers,
  staff accounts with roles, audit log, recycle bin, email outbox

**Automatic housekeeping** (runs at most once an hour on any page view, or `C:\xampp\php\php.exe cron.php`):
expires lapsed plans, sends 3-day reminders, ends freezes, creates class sessions 14 days ahead,
completes past PT sessions, expires unused day passes.

## 6. Security

- Passwords hashed with `password_hash()`; at least 8 characters with a letter and a number
- **Login lockout**: 5 wrong passwords for an email from the same IP → locked for 15 minutes
- Password reset by **one-time emailed link** (stored only as a SHA-256 hash, expires in 60 minutes);
  security questions as a fallback, limited to 3 tries per 30 minutes (tracked in the database)
- Every form has a CSRF token; all SQL uses prepared statements; all output is escaped
- Member QR codes are HMAC-signed, so a code can't be forged by changing the number
- Stock and voucher rows are locked during checkout, so two buyers can't both take the last item
- Owner-only actions are checked on the server, not just hidden in the menu
- `database/`, `includes/` and `uploads/` have `.htaccess` rules against direct access

## 7. Tests

```
C:\xampp\php\php.exe tests\unit.php                     business rules (28 checks)
C:\xampp\php\php.exe tests\e2e.php http://127.0.0.1:8090    full flows over HTTP (63 checks)
bash tests/smoke.sh http://127.0.0.1:8090                every page as guest / member / staff / owner
```
Re-import the database before running `e2e.php`.

## 8. Project structure

```
├── *.php                    one file per page (member pages, admin-*.php, checkin.php, pay.php, …)
├── includes/
│   ├── config.php           database, SMTP, secret
│   ├── db.php               PDO + helpers: rows(), row(), val(), insert(), update()
│   ├── functions.php        session, auth, pricing, vouchers, cart, orders, notifications, uploads
│   ├── security.php         password rules, login/recovery throttling, roles, signed QR codes
│   ├── payments.php         ONYX Pay gateway (simulated), payment intents
│   ├── gym.php              memberships, freeze, check-in, day passes, classes, waitlist, PT, maintenance
│   ├── mail.php             email outbox + SMTP client
│   ├── header.php / footer.php / admin_sidebar.php / admin_nav.php
├── css/                     styles.css, member.css, admin.css, admin-analytics.css, php-extras.css, onyx.css
├── js/                      site.js (animations), ui.js (small helpers), analytics-charts.js
├── database/onyx_gym.sql    schema (33 tables) + sample data
├── tests/                   unit.php, e2e.php, smoke.sh
└── cron.php                 hourly housekeeping from the command line
```

## Group members

Jan Emmanuel Dela Cruz · Kyla Shane Rubia · Aira Peralta · Ediran Deblois · Isaiah Anduyan
