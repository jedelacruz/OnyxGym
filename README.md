# ONYX GYM

![PHP](https://img.shields.io/badge/PHP-8.0%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?logo=mysql&logoColor=white)
![MariaDB](https://img.shields.io/badge/MariaDB-10.4%2B-003545?logo=mariadb&logoColor=white)
![Payments](https://img.shields.io/badge/payments-test%20mode-orange)

A complete gym website **and** gym management system built with **PHP 8, MySQL, HTML, CSS and a little vanilla JavaScript**.

- **Members** buy a plan, check in with a QR code, book classes and personal trainers, buy day passes, and shop for equipment and supplements.
- **Front-desk staff** check members in, run class rosters, confirm training sessions and take cash payments.
- **The owner** sees revenue, real profit, members, payments and reports, and manages everything.

It runs on a stock **XAMPP** install: no Composer, no framework, no build step, and it works offline (a few extras such as charts and the camera QR scanner load from a CDN when online).

## Quick start

1. Copy the project folder to `C:\xampp\htdocs\onyx-gym`.
2. Start **Apache** and **MySQL** in XAMPP.
3. In [phpMyAdmin](http://localhost/phpmyadmin), import `database/onyx_gym.sql`, then (optional) `database/onyx_gym_dummy_data.sql`.
4. Open http://localhost/onyx-gym/ and log in as `admin@onyxgym.ph` / `password123`.

---

## Contents

1. [Features](#1-features)
2. [Tech stack](#2-tech-stack)
3. [Run it on your computer (XAMPP)](#3-run-it-on-your-computer-xampp)
4. [Sample accounts](#4-sample-accounts)
5. [How people use it](#5-how-people-use-it)
6. [5-minute demo script](#6-5-minute-demo-script)
7. [Payments (test mode)](#7-payments-test-mode)
8. [Email](#8-email)
9. [Configuration](#9-configuration)
10. [Automatic housekeeping](#10-automatic-housekeeping)
11. [How the code works](#11-how-the-code-works)
12. [Database](#12-database)
13. [Security](#13-security)
14. [Tests](#14-tests)
15. [Troubleshooting](#15-troubleshooting)
16. [Group members](#group-members)

---

## 1. Features

### Members
| Feature | Details |
|---|---|
| Account | Register (strong passwords), complete profile, edit profile, change password, email preferences |
| Membership | **Standard ₱3,500** or **Elite ₱15,000** per 30 days, paid by card or GCash |
| Renew | Any time — adds 30 days on top of the current expiry |
| Upgrade | Standard → Elite immediately, paying only the **prorated difference** for the days left |
| Downgrade | Elite → Standard takes effect at the next renewal (keeps Elite until then) |
| Freeze | 7–30 days, once per term; expiry moves back by the same days; unfreeze early gives unused days back |
| Check-in QR | Signed QR code on the dashboard — show it at the front desk (one check-in per 2 hours) |
| Classes | Weekly schedule, book up to 14 days ahead, cancel up to 2 h before, **waitlist** with automatic promotion |
| Personal training | Request a 1-hour session with a coach; **Elite gets 2 free per month**, otherwise ₱1,000 |
| Day pass | ₱500 for one visit on a chosen date (for yourself or a friend), with a code + QR |
| Shop | Equipment & supplements, gallery, ratings, **wishlist**, cart, vouchers, PWD/Senior 20% discount |
| Loyalty points | Earn 1 point per ₱100 spent; redeem at checkout (1 point = ₱1, up to 50% of the subtotal) |
| Orders | Card / GCash / Cash on Delivery, order tracking, cancel before shipping, reviews with photos, refunds |
| Receipts | Official receipt for every payment — print or save as PDF |
| Other | Notifications bell, contact form, facility issue reports |

### Front desk (staff role)
- **Check-in**: scan the QR with the camera, type a member ID (`ONYX-00002`), search by name/email/phone, or enter a day-pass code — shows **ALLOWED / DENIED** with the reason (expired, suspended, frozen, no plan, already checked in)
- Class rosters with attendance (attended / no-show) and cancelling a session (booked members are notified)
- Confirm / complete / cancel personal-training requests (paid sessions are refunded automatically)
- Record **cash payments** at the desk (renews or activates a plan and emails a receipt)
- Update order status, answer messages, handle facility reports

### Owner (admin role)
- **Overview**: check-ins today, active members, monthly recurring revenue, revenue this month, expiring plans, low stock, things that need attention, recent activity
- **Analytics** with **real profit** (selling price − cost price, excluding VAT and shipping) plus membership income, charts by day, category, product and customer
- **Payments** ledger with receipts and refunds
- **Reports & exports**: CSV (orders, payments, members, check-ins, bookings) and printable reports
- Weekly **class timetable**, **trainers**, **inventory** (with cost prices and stock adjustment), **vouchers**, **refunds**, **customers**, **memberships**
- **Staff accounts** with roles (owner / front desk), **email outbox**, **audit log**, **recycle bin** (restore deleted products, customers, orders)

---

## 2. Tech stack

| Part | What it uses |
|---|---|
| Server | PHP 8.0+ (tested on 8.2, XAMPP) with PDO MySQL |
| Database | MySQL 5.7+ / MariaDB 10.4+ |
| Front end | Plain HTML + CSS, small vanilla JS helpers |
| Charts | Chart.js 4 (CDN) — numbers are calculated in PHP |
| QR codes | qrcodejs (CDN) to show codes, html5-qrcode (CDN) for the camera scanner; typing the code always works offline |
| Email | Built-in outbox table + a small built-in SMTP client (no PHPMailer needed) |

---

## 3. Run it on your computer (XAMPP)

### What you need
- **XAMPP** with PHP 8 — https://www.apachefriends.org
- A web browser

### Steps
1. **Copy the project** into XAMPP's web folder, for example `C:\xampp\htdocs\onyx-gym\`
   (so that `C:\xampp\htdocs\onyx-gym\index.php` exists).
2. Open the **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
3. **Create the database** — pick one:
   - **phpMyAdmin:** open http://localhost/phpmyadmin → **Import** tab → **Choose file** → `database/onyx_gym.sql` → **Import**
   - **PowerShell:**
     ```powershell
     cmd /c "C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\onyx-gym\database\onyx_gym.sql"
     ```
4. Open **http://localhost/onyx-gym/** — done.

### Optional: load the larger dummy dataset
`database/onyx_gym_dummy_data.sql` adds data **on top of** the base import, so analytics, reports and lists look busy. Import it **after** `onyx_gym.sql`, through phpMyAdmin or:
```powershell
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root onyx_gym < C:\xampp\htdocs\onyx-gym\database\onyx_gym_dummy_data.sql"
```
It adds 40 members, 1 front-desk staff account, 70 shop orders over about 6 months, about 1,700 check-ins, 2 trainers, 5 weekly classes (including a full class with a waitlist), plus payments, reviews, refunds, messages and logs.

To run it again, re-import `onyx_gym.sql` first.

> **Re-import before every demo.** `database/onyx_gym.sql` drops and rebuilds the `onyx_gym` database with fresh
> sample data, and the sample dates (expiry dates, class times, check-ins) are relative to the moment you import.

### Without Apache (PHP's built-in server)
With MySQL started in XAMPP, run this inside the project folder and open http://127.0.0.1:8090:
```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8090
```

### If your MySQL has a password or a different port
Edit `includes/config.php` (`DB_USER`, `DB_PASS`, `DB_PORT`).

---

## 4. Sample accounts

Every password is **`password123`**.

| Email | Role | Good for showing |
|---|---|---|
| `admin@onyxgym.ph` | **Owner** | overview, analytics, payments, exports, email outbox, staff accounts |
| `staff@onyxgym.ph` | **Front desk** | check-in, classes & rosters, PT requests, cash payments, orders |
| `maria.santos@gmail.com` | Member · Elite | QR card, booked classes, PT sessions, ~1,400 loyalty points, wishlist |
| `juan.delacruz@gmail.com` | Member · Standard · PWD | 20% discount, prorated upgrade, pending refund, paid PT request |
| `nena.reyes@gmail.com` | Member · Senior | plan **expired** → check-in denied, renew flow |
| `chloe.villanueva@gmail.com` | Member · Elite | **suspended** → check-in denied with the reason |
| `alex.bautista@gmail.com` | New account | profile not completed yet, items in cart, a day pass for tomorrow |

**Extra accounts from the dummy data** (same password):

| Email | Role |
|---|---|
| `jerome.staff@onyxgym.ph` | Front desk |
| `danica.aquino@outlook.com` | Member · Standard |
| `gabriel.hernandez@outlook.com` | Member · Elite |

**Vouchers:** `WELCOME10` (10% off, max ₱500, min ₱500) · `FLAT500` (₱500 off orders ₱5,000+) · `ONYX20` (20% off, max ₱1,000)

---

## 5. How people use it

```mermaid
flowchart LR
    G[Visitor] -->|register + pay| M[Member]
    M -->|shows QR| S[Front desk]
    M -->|books, shops, renews| DB[(MySQL)]
    S -->|check-ins, rosters, cash| DB
    O[Owner] -->|analytics, management, exports| DB
```

**A visitor** browses the home page, class schedule, coaches, plans and shop → registers → completes the profile → picks a plan → pays on the ONYX Pay page → lands on a receipt, and the dashboard now shows their QR code.

**A member** visits the gym and shows the QR at the desk → books classes from the schedule (or joins the waitlist) → requests a personal-training session → shops with vouchers and points → renews, upgrades, downgrades or freezes from *Membership* → downloads receipts.

**Front-desk staff** log in and land on *Check-in* → scan or type the member's code → see ALLOWED / DENIED → open class rosters to mark attendance → confirm PT requests → take cash payments in *Memberships → Manage → Record cash payment*.

**The owner** logs in to the *Overview* → checks *Analytics* and *Payments* → manages the timetable, trainers, products, vouchers and staff → exports CSV reports → reads any email the system sent in *Email Outbox*.

---

## 6. 5-minute demo script

1. Re-import `database/onyx_gym.sql`.
2. **Guest:** home page → *Classes* → *Membership* (plain-language comparison) → *Shop* (open a product, see the gallery).
3. **Register** a new account → complete the profile → choose **Standard** → pay with card `4000 0000 0000 0002` (**declined**) → pay with `4242 4242 4242 4242` (**approved**) → receipt.
4. **Dashboard:** show the QR code. *Membership* → **Upgrade to Elite** (price is prorated).
5. In a second browser (or private window) log in as **`staff@onyxgym.ph`** → *Check-in* → type the new member's ID (`ONYX-000…` shown on their dashboard) → **ALLOWED**; try again → **DENIED** (already checked in). Try `ONYX-00006` (suspended) and `ONYX-00004` (expired).
6. Member: *Classes* → book a class; *Membership* → freeze 7 days → staff check-in now says **frozen**.
7. Member: *Shop* → add items → checkout → voucher `WELCOME10` + **use loyalty points** → pay → order confirmed.
8. Log in as **`admin@onyxgym.ph`** → *Overview* → *Analytics* (real profit) → *Payments* → *Reports & Exports* (download CSV) → *Email Outbox* (open the receipt / welcome emails).
9. *Forgot password* with the new member's email → open the reset email in the **Email Outbox** → click the link → set a new password.

---

## 7. Payments (test mode)

Card and GCash payments go to **ONYX Pay** (`pay.php`), a gateway page clearly marked **TEST MODE**. No real money moves.

- Card numbers are **never stored** — only the brand and last 4 digits.
- Each payment link can only be paid **once**, so refreshing or pressing Back never charges twice.
- The order / membership / pass is created **only after** the payment succeeds.

| Test number | Result |
|---|---|
| `4242 4242 4242 4242` (Visa) · `5555 5555 5555 4444` (Mastercard) | Approved |
| Any valid card ending in `0002`, e.g. `4000 0000 0000 0002` | Declined by bank |
| Any valid card ending in `9995`, e.g. `4000 0000 0000 9995` | Insufficient funds |
| GCash: any `09XXXXXXXXX` with any 6-digit code | Approved |
| GCash code `000000` / number ending in `0002` | Wrong code / no balance |

Use any future expiry (e.g. `12/30`) and any 3-digit CVV. Cash on Delivery skips the gateway; staff can also record cash payments.

**Going live with real payments:** replace `gateway_charge()` in `includes/payments.php` with a real provider (for example PayMongo, which supports cards and GCash in the Philippines). The rest of the flow stays the same.

---

## 8. Email

Every email the system sends is saved in **Owner → Email Outbox**, where you can open it exactly as the member would see it (including clicking password-reset links). Emails include: welcome, membership and payment receipts, order confirmations and status changes, class bookings, waitlist promotions, cancelled classes, PT updates, day passes, **3-day expiry reminders**, expiry notices and password resets.

To also **send real emails**, fill in the SMTP settings in `includes/config.php`. Example for Gmail:

1. Turn on 2-Step Verification on the Google account.
2. Create an **App password** (Google Account → Security → App passwords).
3. Set `SMTP_HOST = 'smtp.gmail.com'`, `SMTP_PORT = 587`, `SMTP_USER = 'you@gmail.com'`, `SMTP_PASS = '<the 16-character app password>'`, and `MAIL_FROM` to the same Gmail address.

Members can turn off non-essential emails in *Account Settings* (receipts and password resets are always sent).

---

## 9. Configuration

All settings are in `includes/config.php`:

| Setting | Meaning |
|---|---|
| `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` | MySQL connection |
| `APP_TIMEZONE` | Time zone for all dates (default `Asia/Manila`) |
| `APP_NAME` | Name used in emails and receipts |
| `APP_URL` | Full site address used in email links; leave `''` to detect it automatically |
| `APP_SECRET` | Secret used to sign member QR codes |
| `SMTP_*`, `MAIL_FROM`, `MAIL_FROM_NAME` | Optional real email sending (see section 8) |

Business rules (prices, freeze limits, class booking window, etc.) are constants at the top of `includes/gym.php`, `includes/functions.php` and `includes/security.php`.

---

## 10. Automatic housekeeping

Once an hour, the first page view runs `maintenance()` (in `includes/gym.php`), which:
- expires memberships whose end date has passed (and emails the member),
- sends **3-day expiry reminders**,
- ends finished freezes,
- creates class sessions **14 days ahead** from the weekly timetable and marks past ones completed,
- marks past confirmed PT sessions as completed, expires unused day passes, cancels abandoned payment links.

You can also run it on a schedule (for example with Windows Task Scheduler):
```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\onyx-gym\cron.php
```
`cron.php` only runs from the command line; opening it in a browser returns 404.

---

## 11. How the code works

Every page is one `.php` file and follows the same pattern, top to bottom:

```php
<?php
require __DIR__ . '/includes/functions.php';   // session, database, helpers (loads the other includes)
$user = require_member();                       // or require_staff() / require_admin(); guests go to login

if (is_post()) {                                // 1. a form on this page was submitted
    verify_csrf();                              //    security check
    // ...validate, save to the database...
    flash('success', 'Saved!');                 //    one-time message for the next page
    redirect('this-page.php');                  //    reload, so refreshing doesn't re-submit
}

$items = rows('SELECT ... WHERE user_id = ?', [$user['id']]);   // 2. load data (prepared statements)

require __DIR__ . '/includes/header.php';       // 3. print the page
?>
  ... HTML with <?= e($value) ?> ...            <!-- every value is escaped -->
<?php require __DIR__ . '/includes/footer.php'; ?>
```

- Pop-ups (edit customer, roster, …) open with a link like `admin-customers.php?modal=edit&id=5`; PHP prints the pop-up already open.
- Filters and searches are normal `GET` forms (`admin-orders.php?status=PENDING&q=maria`).
- Multi-step forms (checkout, membership activation, forgot password) keep their progress in the session.
- Paid things create a **payment intent** first; the gateway page charges it once, then `intent_fulfil()` creates the order / membership / pass.

```mermaid
sequenceDiagram
    participant U as Member
    participant A as Site
    participant P as ONYX Pay (pay.php)
    U->>A: Checkout / choose plan / buy pass
    A->>A: Create payment intent
    A->>P: Redirect
    U->>P: Card or GCash (test)
    P->>A: Charge approved
    A->>A: intent_fulfil()
    A->>U: Receipt
```

### Project structure
```
├── index.php, classes.php, trainers.php, membership.php, shop.php, day-pass.php, …   public + member pages
├── dashboard.php, pt.php, wishlist.php, member-*.php, checkout.php, receipt.php       member area
├── pay.php                    ONYX Pay gateway page (test mode)
├── checkin.php                front-desk check-in
├── admin*.php                 owner / staff pages
├── cron.php                   hourly housekeeping (command line)
├── includes/
│   ├── config.php             database, email, secret
│   ├── db.php                 PDO connection + helpers: q(), rows(), row(), val(), insert(), update()
│   ├── functions.php          session, auth, pricing, vouchers, cart, orders, notifications, uploads
│   ├── security.php           password rules, login / recovery lockout, roles, signed QR codes
│   ├── payments.php           ONYX Pay (simulated gateway), payment intents
│   ├── gym.php                memberships, freeze, check-in, day passes, classes, waitlist, PT, maintenance
│   ├── mail.php               email outbox + SMTP client + email layout
│   ├── header.php, footer.php navigation and page shell
│   └── admin_nav.php, admin_sidebar.php   grouped owner / staff menu
├── css/                       styles.css (base), member.css, admin.css, admin-analytics.css, php-extras.css, onyx.css (newest components)
├── js/                        site.js (animations, menu), ui.js (small helpers), analytics-charts.js
├── assets/                    images and video
├── uploads/                   photos uploaded through the site (products, refunds, reports, reviews)
├── database/onyx_gym.sql      schema + sample data
├── database/onyx_gym_dummy_data.sql   optional larger dataset
├── tests/                     unit.php, e2e.php, smoke.sh, responsive-audit.js
└── docs/superpowers/          design document and implementation plan
```

---

## 12. Database

`database/onyx_gym.sql` builds **33 tables** in the `onyx_gym` database:

| Area | Tables |
|---|---|
| People | `users` (role CUSTOMER / STAFF / ADMIN), `login_attempts`, `password_resets` |
| Memberships | `memberships`, `membership_requests`, `membership_payments`, `payment_intents` |
| Gym floor | `checkins`, `day_passes`, `trainers`, `classes`, `class_sessions`, `class_bookings`, `pt_sessions` |
| Shop | `products`, `cart_items`, `wishlist`, `orders`, `order_items`, `shipping_info`, `billing_info`, `payments`, `billing_addresses`, `vouchers`, `reviews`, `refunds` |
| Communication | `notifications`, `contact_messages`, `facility_reports`, `email_outbox` |
| System | `audit_logs`, `recycle_bin`, `settings` |

Money is stored as `DECIMAL(12,2)`; all tables use InnoDB with foreign keys and `utf8mb4`.

---

## 13. Security

- Passwords hashed with `password_hash()`; minimum 8 characters with a letter and a number.
- **Login lockout:** 5 wrong passwords for an email from the same IP → locked for 15 minutes.
- **Password reset** by a one-time emailed link (stored only as a SHA-256 hash, expires in 60 minutes); security questions as a fallback, limited to 3 tries per 30 minutes (tracked in the database). Messages never reveal whether an email has an account.
- Every form has a **CSRF token**; all SQL uses **prepared statements**; all output is **escaped**.
- Member QR codes are **HMAC-signed**, so a code can't be forged by changing the number.
- Product and voucher rows are **locked during checkout**, so two buyers can't both take the last item.
- Owner-only actions are checked **on the server**, not just hidden in the menu.
- Image uploads are checked by content type and size and saved with random names; `.htaccess` blocks scripts in `uploads/` and direct access to `includes/`, `database/` and `tests/`.
- CSV exports neutralise spreadsheet formulas.

---

## 14. Tests

Start MySQL and the site first, and re-import `database/onyx_gym.sql` (without the dummy data) before the end-to-end tests.

```powershell
C:\xampp\php\php.exe tests\unit.php
```
Business rules: card checks, passwords, prorated upgrades, freeze status, loyalty limits, signed QR codes (28 checks).

```powershell
C:\xampp\php\php.exe tests\e2e.php http://127.0.0.1:8090
```
Full flows over HTTP: register → pay → upgrade → check-in rules → freeze → classes + waitlist → checkout with voucher and points → PT → day pass → auto-expiry → password reset → lockout → owner pages (63 checks).

```bash
bash tests/smoke.sh http://127.0.0.1:8090
```
Opens every page as guest, member, staff and owner and fails on any PHP warning or error (needs Git Bash).

`tests/responsive-audit.js` is a Playwright script that checks pages at phone, tablet and laptop widths for overflow, broken images, JavaScript errors and small tap targets. The instructions for running it are at the top of the file.

---

## 15. Troubleshooting

| Problem | Fix |
|---|---|
| "Database connection failed" | Start MySQL in XAMPP, import `database/onyx_gym.sql`, check `includes/config.php` |
| Blank page | Turn on errors: in `C:\xampp\php\php.ini` set `display_errors = On`, restart Apache |
| Classes / expiry dates look wrong | Re-import the database — sample dates are relative to the import time |
| Charts or camera scanner don't appear | They load from a CDN; you need internet. Everything else works offline, and staff can type member IDs |
| Camera scanner won't start | Browsers only allow the camera on `localhost` or HTTPS; allow camera permission |
| Image upload fails | JPG/PNG/WEBP/GIF under 5 MB; check `upload_max_filesize` in `php.ini` |
| "Your session expired" on submit | The CSRF token expired — refresh the page and try again |
| Locked out after testing wrong passwords | Wait 15 minutes, or reset the password with "Forgot password" |
| Emails not arriving | Without SMTP they stay in *Owner → Email Outbox* (that's expected); see section 8 |
| Port 80 or 3306 already in use | Close Skype/IIS/other MySQL, or change the port in XAMPP and in `includes/config.php` |

---

## Group members

- Dela Cruz, Jan Emmanuel
- De Guzman, Louis Andrei
- Alsagon, Lance Laurence
- Bituin, Shiraine Marianne
- Mesa, Sofia Nicole
- Manaloto, Neil Emmiel F.
