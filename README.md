# ONYX GYM — PHP version

The same TITAN / ONYX gym website (same pages, same design, same features), rebuilt with **PHP + MySQL + HTML + CSS**.
The Spring Boot backend and the big JavaScript files are gone: every page is a `.php` file that reads and saves
its own data, and the browser just shows the HTML PHP sends back.

---

## 1. What you need

- **XAMPP** (Apache + MySQL/MariaDB + PHP 8.0 or newer) — https://www.apachefriends.org
- A browser

## 2. First-time setup (Windows + XAMPP)

1. **Copy the folder** `onyx-gym-php` into `C:\xampp\htdocs\`
   → you should have `C:\xampp\htdocs\onyx-gym-php\index.php`
2. Open the **XAMPP Control Panel** and click **Start** for **Apache** and **MySQL**.
3. **Create the database** (pick one):
   - **phpMyAdmin:** open http://localhost/phpmyadmin → **Import** tab → **Choose File** →
     `onyx-gym-php/database/onyx_gym.sql` → **Import** (or **Go**).
   - **Command line:** open the XAMPP **Shell** and run
     ```
     mysql -u root < C:\xampp\htdocs\onyx-gym-php\database\onyx_gym.sql
     ```
4. Open **http://localhost/onyx-gym-php/** in your browser. Done.

If your MySQL `root` user has a password, or MySQL runs on a different port, edit `includes/config.php`.

## 3. Re-running / resetting the database

`database/onyx_gym.sql` **drops and re-creates** the whole `onyx_gym` database every time, so to start fresh
just import it again (step 3 above). It's safe to run as many times as you like.

> ⚠ Re-importing **erases everything** added through the website (new accounts, orders, uploads in the
> database, etc.) and puts the sample data back.

To only look at the data, use phpMyAdmin → `onyx_gym` → pick a table → **Browse**.

## 4. Sample logins

Every account's password is **`password123`**.

| Email | Role | Good for testing |
|---|---|---|
| admin@gmail.com | Admin | the whole admin panel |
| maria.santos@gmail.com | Customer | Elite member, has orders, notifications, a review to write (order #11) |
| juan.delacruz@gmail.com | Customer | PWD 20% discount, Standard member, a pending refund |
| nena.reyes@gmail.com | Customer | Senior 20% discount, plan expired (shows "Renew") |
| alex.bautista@gmail.com | Customer | brand-new account: profile not completed, items in cart |
| chloe.villanueva@gmail.com | Customer | membership suspended |

Vouchers to try at checkout: `WELCOME10` (10% off, max ₱500), `FLAT500` (₱500 off ₱5,000+), `ONYX20`.

## 5. Project structure

```
onyx-gym-php/
├── index.php, shop.php, membership.php, ...   one .php file per page (same names as the old .html pages)
├── includes/
│   ├── config.php        database login (edit this if needed)
│   ├── db.php            PDO connection + small query helpers: rows(), row(), val(), insert(), update()
│   ├── functions.php     shared logic: login/session, prices & discounts, vouchers, cart, orders,
│   │                     memberships, notifications, audit log, image uploads, recycle bin
│   ├── header.php        <head> + navigation bar (guest / member / admin)
│   ├── footer.php        footer + scripts
│   └── admin_sidebar.php admin menu
├── css/                  the original stylesheets (unchanged) + php-extras.css (a few small additions)
├── js/
│   ├── site.js           the original animations (cursor, scroll bar, reveal effects, mobile menu)
│   ├── ui.js             tiny helpers only: show password, open the bell menu, close popups,
│   │                     payment-method tabs, image preview, "are you sure?" boxes
│   └── analytics-charts.js  draws the admin charts (the numbers are calculated in PHP)
├── assets/               images and video (unchanged)
├── uploads/              product / refund / report / review photos uploaded through the site
└── database/onyx_gym.sql full schema + sample data
```

## 6. How a page works

Every page follows the same pattern, top to bottom:

```php
<?php
require __DIR__ . '/includes/functions.php';   // session, database, helpers
$user = require_member();                       // or require_admin(); sends guests to login

if (is_post()) {                                // 1. a form on this page was submitted
    verify_csrf();                              //    security check
    // ...validate, save to the database...
    flash('success', 'Saved!');                 //    message for the next page
    redirect('this-page.php');                  //    reload (so refresh doesn't re-submit)
}

$items = rows('SELECT ... WHERE user_id = ?', [$user['id']]);   // 2. load data

require __DIR__ . '/includes/header.php';       // 3. print the page
?>
  ... HTML with <?= e($value) ?> ...
<?php require __DIR__ . '/includes/footer.php'; ?>
```

- **Login** uses a PHP session (`$_SESSION['user_id']`) and `password_hash()` / `password_verify()`.
- **Pop-ups** (edit customer, adjust stock, write review, …) are opened with a link like
  `admin-customers.php?modal=edit&id=5`; PHP prints the pop-up already open.
- **Filters and search** are normal `GET` forms (`admin-orders.php?status=PENDING&q=maria`).
- **Multi-step forms** (checkout, membership activation, forgot password) remember the steps in `$_SESSION`.
- All SQL uses prepared statements (`?` placeholders), all output is escaped with `e()`,
  and every form has a CSRF token.

## 7. What changed from the original version

| Before | Now |
|---|---|
| Spring Boot API on `localhost:8080` + `js/api.js` | PHP talks to MySQL directly — no Java server to run |
| `nav.js`, `admin.js` built the menus in the browser | `includes/header.php` / `admin_sidebar.php` |
| Memberships, refunds, facility reports, contact messages, recycle bin, billing address and loyalty points were saved in the **browser's localStorage** (lost on another device) | Real tables: `memberships`, `refunds`, `facility_reports`, `contact_messages`, `recycle_bin`, `billing_addresses`, `membership_requests` |
| Reviews were in localStorage | `reviews` table (photos saved in `uploads/reviews/`) |
| Images uploaded to the Java server | Saved to `uploads/products/` |
| Notifications polled the API every 8 s | Loaded with each page |

Some small improvements came with the rewrite: cancelling an order puts the stock back, a refund approval marks the
payment as refunded, the Recycle Bin restores customers with their original password, and the admin can apply a
member's downgrade request from the Memberships pop-up.

## 8. Troubleshooting

- **"Database connection failed"**: MySQL isn't started in XAMPP, the SQL file wasn't imported, or the login in
  `includes/config.php` is wrong.
- **Blank page**: turn on errors. In `C:\xampp\php\php.ini` set `display_errors = On`, then restart Apache.
- **Image upload fails**: images must be JPG/PNG/WEBP/GIF and under 5 MB (also check `upload_max_filesize` in php.ini).
- **Charts don't show** on Admin → Analytics: they load Chart.js from the internet (cdn.jsdelivr.net), so you need a
  connection. The numbers above the charts still show without it.

## Group members

Jan Emmanuel Dela Cruz · Kyla Shane Rubia · Aira Peralta · Ediran Deblois · Isaiah Anduyan
