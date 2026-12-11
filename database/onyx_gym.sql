-- ============================================================
-- ONYX GYM — Full database build + sample data
-- Database : onyx_gym
-- Engine   : MySQL 5.7+/8 or MariaDB 10.4+ (XAMPP)
--
-- SAFE TO RE-RUN: this script DROPS and re-creates the whole
-- `onyx_gym` database, so running it again gives you a fresh copy
-- with the sample data below. Anything you added through the
-- website is wiped when you re-run it.
--
-- How to run (pick one):
--   phpMyAdmin : Import tab -> choose this file -> Go
--   Terminal   : mysql -u root -p < database/onyx_gym.sql
--               (XAMPP on Windows: C:\xampp\mysql\bin\mysql -u root < database\onyx_gym.sql)
--
-- Logins (password for every account = password123)
--   admin@onyxgym.ph             (ADMIN = gym owner, everything)
--   staff@onyxgym.ph             (STAFF = front desk: check-in, classes, orders)
--   maria.santos@gmail.com       (member, Elite, classes + PT booked)
--   juan.delacruz@gmail.com      (member, PWD discount, Standard)
--   nena.reyes@gmail.com         (member, Senior discount, plan expired)
--   alex.bautista@gmail.com      (new account: profile not completed, day pass)
--   chloe.villanueva@gmail.com   (member, suspended)
--
-- ============================================================

SET NAMES utf8mb4;

DROP DATABASE IF EXISTS onyx_gym;
CREATE DATABASE onyx_gym CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE onyx_gym;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- USERS (customers + admins)
-- security answers are stored hashed (lower-cased before hashing)
-- ------------------------------------------------------------
CREATE TABLE users (
  id                              INT NOT NULL AUTO_INCREMENT,
  full_name                       VARCHAR(255) NOT NULL,
  email                           VARCHAR(255) NOT NULL,
  password                        VARCHAR(255) NOT NULL,
  phone                           VARCHAR(50)  NULL,
  role                            VARCHAR(20)  NOT NULL DEFAULT 'CUSTOMER',   -- CUSTOMER / STAFF (front desk) / ADMIN (owner)
  discount_type                   VARCHAR(20)  NOT NULL DEFAULT 'NONE',
  address                         VARCHAR(255) NULL,
  city                            VARCHAR(255) NULL,
  province                        VARCHAR(255) NULL,
  zip_code                        VARCHAR(20)  NULL,
  gender                          VARCHAR(50)  NULL,
  date_of_birth                   DATE         NULL,
  emergency_contact_name          VARCHAR(255) NULL,
  emergency_contact_relationship  VARCHAR(100) NULL,
  emergency_contact_phone         VARCHAR(50)  NULL,
  emergency_contact_address       VARCHAR(255) NULL,
  profile_completed               TINYINT(1)   NOT NULL DEFAULT 0,
  email_notifications             TINYINT(1)   NOT NULL DEFAULT 1,
  security_question_1             VARCHAR(255) NULL,
  security_answer_1               VARCHAR(255) NULL,
  security_question_2             VARCHAR(255) NULL,
  security_answer_2               VARCHAR(255) NULL,
  security_question_3             VARCHAR(255) NULL,
  security_answer_3               VARCHAR(255) NULL,
  created_at                      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- PRODUCTS
-- ------------------------------------------------------------
CREATE TABLE products (
  id           INT NOT NULL AUTO_INCREMENT,
  name         VARCHAR(255)  NOT NULL,
  description  TEXT          NULL,
  price        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  cost_price   DECIMAL(12,2) NOT NULL DEFAULT 0.00,   -- what the gym paid; used for real profit
  stock        INT           NOT NULL DEFAULT 0,
  category     VARCHAR(100)  NULL,
  image_url    VARCHAR(500)  NULL,
  is_active    TINYINT(1)    NOT NULL DEFAULT 1,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- CART (one row per user + product). `selected` = ticked for checkout
-- ------------------------------------------------------------
CREATE TABLE cart_items (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  product_id  INT NOT NULL,
  quantity    INT NOT NULL DEFAULT 1,
  selected    TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_cart_user_product (user_id, product_id),
  CONSTRAINT fk_cart_user    FOREIGN KEY (user_id)    REFERENCES users (id)    ON DELETE CASCADE,
  CONSTRAINT fk_cart_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- ORDERS + ITEMS + SHIPPING + BILLING + PAYMENT
-- order_items.product_id is RESTRICT on purpose: a product that
-- appears in a real order can't be deleted (deactivate it instead).
-- ------------------------------------------------------------
CREATE TABLE orders (
  id                INT NOT NULL AUTO_INCREMENT,
  user_id           INT NOT NULL,
  status            VARCHAR(20)   NOT NULL DEFAULT 'PENDING',
  subtotal          DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_type     VARCHAR(20)   NOT NULL DEFAULT 'NONE',
  personal_discount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  voucher_code      VARCHAR(50)   NULL,
  voucher_discount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  points_used       INT           NOT NULL DEFAULT 0,      -- loyalty points redeemed (1 point = ₱1)
  points_discount   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  discount_amount   DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  shipping_cost     DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  tax_amount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  total_amount      DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  billing_same      TINYINT(1)    NOT NULL DEFAULT 1,
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_orders_user (user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id            INT NOT NULL AUTO_INCREMENT,
  order_id      INT NOT NULL,
  product_id    INT NOT NULL,
  product_name  VARCHAR(255)  NOT NULL,
  quantity      INT           NOT NULL DEFAULT 1,
  price         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  CONSTRAINT fk_order_items_order   FOREIGN KEY (order_id)   REFERENCES orders (id)   ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shipping_info (
  id         INT NOT NULL AUTO_INCREMENT,
  order_id   INT NOT NULL,
  full_name  VARCHAR(255) NOT NULL,
  email      VARCHAR(255) NULL,
  phone      VARCHAR(50)  NOT NULL,
  address    VARCHAR(255) NOT NULL,
  city       VARCHAR(255) NOT NULL,
  province   VARCHAR(255) NOT NULL,
  zip_code   VARCHAR(20)  NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_shipping_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE billing_info (
  id         INT NOT NULL AUTO_INCREMENT,
  order_id   INT NOT NULL,
  full_name  VARCHAR(255) NOT NULL,
  email      VARCHAR(255) NULL,
  phone      VARCHAR(50)  NOT NULL,
  address    VARCHAR(255) NOT NULL,
  city       VARCHAR(255) NOT NULL,
  province   VARCHAR(255) NOT NULL,
  zip_code   VARCHAR(20)  NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_billing_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id        INT NOT NULL AUTO_INCREMENT,
  order_id  INT NOT NULL,
  method    VARCHAR(30)  NOT NULL,
  status    VARCHAR(30)  NOT NULL DEFAULT 'PENDING',
  details   VARCHAR(255) NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Saved billing address (re-used on the next checkout)
CREATE TABLE billing_addresses (
  user_id     INT NOT NULL,
  first_name  VARCHAR(255) NOT NULL,
  last_name   VARCHAR(255) NOT NULL,
  email       VARCHAR(255) NULL,
  phone       VARCHAR(50)  NOT NULL,
  address     VARCHAR(255) NOT NULL,
  city        VARCHAR(255) NOT NULL,
  province    VARCHAR(255) NOT NULL,
  zip_code    VARCHAR(20)  NOT NULL,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_billaddr_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- VOUCHERS
-- ------------------------------------------------------------
CREATE TABLE vouchers (
  id                INT NOT NULL AUTO_INCREMENT,
  code              VARCHAR(50)   NOT NULL,
  description       VARCHAR(255)  NULL,
  discount_type     VARCHAR(20)   NOT NULL DEFAULT 'PERCENT',
  value             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  max_discount      DECIMAL(12,2) NULL,
  min_order_amount  DECIMAL(12,2) NULL,
  is_active         TINYINT(1)    NOT NULL DEFAULT 1,
  expires_at        DATETIME      NULL,
  usage_limit       INT           NULL,
  times_used        INT           NOT NULL DEFAULT 0,
  created_at        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_vouchers_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- REVIEWS (one per product per delivered order)
-- ------------------------------------------------------------
CREATE TABLE reviews (
  id          INT NOT NULL AUTO_INCREMENT,
  product_id  INT NOT NULL,
  user_id     INT NOT NULL,
  order_id    INT NOT NULL,
  rating      TINYINT NOT NULL,
  comment     TEXT NULL,
  image_url   VARCHAR(500) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_reviews_once (user_id, product_id, order_id),
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user    FOREIGN KEY (user_id)    REFERENCES users (id)    ON DELETE CASCADE,
  CONSTRAINT fk_reviews_order   FOREIGN KEY (order_id)   REFERENCES orders (id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- MEMBERSHIPS (one row per customer)
-- ------------------------------------------------------------
CREATE TABLE memberships (
  user_id         INT NOT NULL,
  plan            VARCHAR(20)  NULL,          -- STANDARD / ELITE / NULL = no plan
  status          VARCHAR(20)  NOT NULL DEFAULT 'INACTIVE',  -- ACTIVE / INACTIVE
  joined_date     DATETIME     NULL,
  expiry_date     DATETIME     NULL,
  visits          INT          NOT NULL DEFAULT 0,
  loyalty_points  INT          NOT NULL DEFAULT 0,
  is_suspended    TINYINT(1)   NOT NULL DEFAULT 0,
  suspend_reason  VARCHAR(255) NULL,
  suspended_at    DATETIME     NULL,
  frozen_from     DATETIME     NULL,          -- freeze: check-in blocked, expiry pushed back
  frozen_until    DATETIME     NULL,
  freeze_used     TINYINT(1)   NOT NULL DEFAULT 0,  -- one freeze per paid term (reset on renewal)
  pending_plan    VARCHAR(20)  NULL,          -- downgrade that applies at the next renewal
  reminder_sent_for DATETIME   NULL,          -- expiry date we already sent the 3-day reminder for
  expired_notice_for DATETIME  NULL,          -- expiry date we already sent the "expired" email for
  PRIMARY KEY (user_id),
  CONSTRAINT fk_memberships_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE membership_requests (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  from_plan   VARCHAR(20) NOT NULL,
  to_plan     VARCHAR(20) NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'PENDING',
  created_at  DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_memreq_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- REFUNDS / FACILITY REPORTS / CONTACT MESSAGES / NOTIFICATIONS
-- ------------------------------------------------------------
CREATE TABLE refunds (
  id           INT NOT NULL AUTO_INCREMENT,
  user_id      INT NOT NULL,
  order_id     INT NOT NULL,
  reason       TEXT NOT NULL,
  order_total  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  image_url    VARCHAR(500) NULL,
  status       VARCHAR(20)  NOT NULL DEFAULT 'PENDING',  -- PENDING / APPROVED / REJECTED
  admin_note   TEXT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at  DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_refunds_order (order_id),
  CONSTRAINT fk_refunds_user  FOREIGN KEY (user_id)  REFERENCES users (id)  ON DELETE CASCADE,
  CONSTRAINT fk_refunds_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE facility_reports (
  id           INT NOT NULL AUTO_INCREMENT,
  user_id      INT NOT NULL,
  category     VARCHAR(30)  NOT NULL,   -- EQUIPMENT / CLEANLINESS / FACILITY / SAFETY / OTHER
  location     VARCHAR(255) NULL,
  description  TEXT NOT NULL,
  image_url    VARCHAR(500) NULL,
  status       VARCHAR(20)  NOT NULL DEFAULT 'OPEN',   -- OPEN / IN_PROGRESS / RESOLVED
  admin_note   TEXT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resolved_at  DATETIME NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_reports_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE contact_messages (
  id                 INT NOT NULL AUTO_INCREMENT,
  user_id            INT NULL,
  name               VARCHAR(255) NOT NULL,
  email              VARCHAR(255) NOT NULL,
  message            TEXT NOT NULL,
  status             VARCHAR(20) NOT NULL DEFAULT 'UNREAD',  -- UNREAD / READ
  admin_note         TEXT NULL,
  is_security_alert  TINYINT(1) NOT NULL DEFAULT 0,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_messages_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notifications (
  id           INT NOT NULL AUTO_INCREMENT,
  user_id      INT NOT NULL,
  type         VARCHAR(20)  NOT NULL,   -- ORDER / MESSAGE / REFUND / VOUCHER / MEMBERSHIP / REPORT / SYSTEM
  title        VARCHAR(255) NOT NULL,
  description  TEXT NOT NULL,
  link         VARCHAR(255) NULL,
  is_read      TINYINT(1) NOT NULL DEFAULT 0,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_notifications_user (user_id, is_read),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- AUDIT LOGS + RECYCLE BIN
-- ------------------------------------------------------------
CREATE TABLE audit_logs (
  id           INT NOT NULL AUTO_INCREMENT,
  admin_id     INT NULL,
  action       VARCHAR(100) NOT NULL,
  description  TEXT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Deleted products / customers / orders are archived here as JSON
-- so they can be restored from Admin > Recycle Bin.
CREATE TABLE recycle_bin (
  id          INT NOT NULL AUTO_INCREMENT,
  item_type   VARCHAR(20)  NOT NULL,    -- product / user / order
  label       VARCHAR(255) NOT NULL,
  data        LONGTEXT     NOT NULL,
  deleted_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- MEMBERSHIP + GYM SERVICE PAYMENTS
-- Every activation / renewal / upgrade / day pass / PT session payment.
-- (Shop order payments stay in `payments`.)
-- ------------------------------------------------------------
CREATE TABLE membership_payments (
  id            INT NOT NULL AUTO_INCREMENT,
  user_id       INT NOT NULL,
  purpose       VARCHAR(30)   NOT NULL,   -- ACTIVATE / RENEW / UPGRADE / DAY_PASS / PT_SESSION
  plan          VARCHAR(20)   NULL,
  amount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  method        VARCHAR(30)   NOT NULL,   -- CREDIT_CARD / GCASH / FRONT_DESK
  status        VARCHAR(20)   NOT NULL DEFAULT 'PAID',  -- PAID / PENDING / REFUNDED
  reference     VARCHAR(60)   NULL,
  details       VARCHAR(255)  NULL,
  period_start  DATETIME      NULL,
  period_end    DATETIME      NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_mpay_user (user_id),
  KEY idx_mpay_created (created_at),
  CONSTRAINT fk_mpay_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- A payment waiting on the (simulated) gateway page. One token = one charge.
CREATE TABLE payment_intents (
  id            INT NOT NULL AUTO_INCREMENT,
  token         CHAR(32)      NOT NULL,
  user_id       INT           NOT NULL,
  purpose       VARCHAR(30)   NOT NULL,   -- ORDER / ACTIVATE / RENEW / UPGRADE / DAY_PASS / PT_SESSION
  title         VARCHAR(255)  NOT NULL,
  amount        DECIMAL(12,2) NOT NULL,
  meta          LONGTEXT      NOT NULL,   -- JSON: what to create once paid
  status        VARCHAR(20)   NOT NULL DEFAULT 'PENDING',  -- PENDING / PAID / CANCELLED
  result_ref    VARCHAR(60)   NULL,
  result_link   VARCHAR(255)  NULL,
  attempts      INT           NOT NULL DEFAULT 0,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at  DATETIME      NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_intent_token (token),
  CONSTRAINT fk_intent_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- DAY PASSES + CHECK-INS (front desk)
-- ------------------------------------------------------------
CREATE TABLE day_passes (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  code        VARCHAR(20) NOT NULL,
  guest_name  VARCHAR(255) NOT NULL,
  visit_date  DATE NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'ACTIVE',  -- ACTIVE / USED / EXPIRED
  payment_id  INT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  used_at     DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_daypass_code (code),
  CONSTRAINT fk_daypass_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_daypass_payment FOREIGN KEY (payment_id) REFERENCES membership_payments (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE checkins (
  id             INT NOT NULL AUTO_INCREMENT,
  user_id        INT NULL,                 -- member (NULL for a day-pass guest)
  day_pass_id    INT NULL,
  method         VARCHAR(20) NOT NULL DEFAULT 'QR',  -- QR / MANUAL / DAY_PASS
  checked_in_by  INT NULL,                 -- staff/admin user id
  created_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_checkins_user (user_id, created_at),
  KEY idx_checkins_created (created_at),
  CONSTRAINT fk_checkins_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_checkins_pass FOREIGN KEY (day_pass_id) REFERENCES day_passes (id) ON DELETE SET NULL,
  CONSTRAINT fk_checkins_staff FOREIGN KEY (checked_in_by) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- TRAINERS, CLASSES, SESSIONS, BOOKINGS, PERSONAL TRAINING
-- classes = the weekly timetable; class_sessions = dated instances
-- (kept 14 days ahead automatically by maintenance()).
-- ------------------------------------------------------------
CREATE TABLE trainers (
  id          INT NOT NULL AUTO_INCREMENT,
  name        VARCHAR(255) NOT NULL,
  specialty   VARCHAR(255) NOT NULL,
  bio         TEXT NULL,
  photo_url   VARCHAR(500) NULL,
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE classes (
  id            INT NOT NULL AUTO_INCREMENT,
  name          VARCHAR(255) NOT NULL,
  description   TEXT NULL,
  trainer_id    INT NULL,
  weekday       TINYINT NOT NULL,          -- 1 = Monday ... 7 = Sunday
  start_time    TIME NOT NULL,
  duration_min  INT NOT NULL DEFAULT 60,
  room          VARCHAR(100) NOT NULL,
  capacity      INT NOT NULL DEFAULT 12,
  elite_only    TINYINT(1) NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  CONSTRAINT fk_classes_trainer FOREIGN KEY (trainer_id) REFERENCES trainers (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_sessions (
  id          INT NOT NULL AUTO_INCREMENT,
  class_id    INT NOT NULL,
  starts_at   DATETIME NOT NULL,
  ends_at     DATETIME NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'SCHEDULED',  -- SCHEDULED / COMPLETED / CANCELLED
  PRIMARY KEY (id),
  UNIQUE KEY uk_session (class_id, starts_at),
  KEY idx_sessions_start (starts_at),
  CONSTRAINT fk_sessions_class FOREIGN KEY (class_id) REFERENCES classes (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE class_bookings (
  id          INT NOT NULL AUTO_INCREMENT,
  session_id  INT NOT NULL,
  user_id     INT NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'BOOKED',  -- BOOKED / WAITLIST / CANCELLED / ATTENDED / NO_SHOW
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_booking (session_id, user_id),
  CONSTRAINT fk_bookings_session FOREIGN KEY (session_id) REFERENCES class_sessions (id) ON DELETE CASCADE,
  CONSTRAINT fk_bookings_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pt_sessions (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  trainer_id  INT NOT NULL,
  starts_at   DATETIME NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'REQUESTED',  -- REQUESTED / CONFIRMED / COMPLETED / CANCELLED
  is_free     TINYINT(1) NOT NULL DEFAULT 0,             -- Elite monthly allowance
  payment_id  INT NULL,
  notes       VARCHAR(500) NULL,
  admin_note  VARCHAR(500) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_pt_trainer (trainer_id, starts_at),
  CONSTRAINT fk_pt_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_trainer FOREIGN KEY (trainer_id) REFERENCES trainers (id) ON DELETE CASCADE,
  CONSTRAINT fk_pt_payment FOREIGN KEY (payment_id) REFERENCES membership_payments (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- WISHLIST
-- ------------------------------------------------------------
CREATE TABLE wishlist (
  user_id     INT NOT NULL,
  product_id  INT NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, product_id),
  CONSTRAINT fk_wishlist_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_wishlist_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- EMAIL OUTBOX, PASSWORD RESETS, LOGIN THROTTLING, SETTINGS
-- ------------------------------------------------------------
CREATE TABLE email_outbox (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NULL,
  to_email    VARCHAR(255) NOT NULL,
  subject     VARCHAR(255) NOT NULL,
  body_html   LONGTEXT NOT NULL,
  status      VARCHAR(20) NOT NULL DEFAULT 'QUEUED',  -- QUEUED (no SMTP configured) / SENT / FAILED
  error       VARCHAR(500) NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at     DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_outbox_created (created_at),
  CONSTRAINT fk_outbox_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
  id          INT NOT NULL AUTO_INCREMENT,
  user_id     INT NOT NULL,
  token_hash  CHAR(64) NOT NULL,           -- sha256 of the token in the emailed link
  expires_at  DATETIME NOT NULL,
  used_at     DATETIME NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_reset_token (token_hash),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Failed logins / failed security-question answers (kind = LOGIN / RECOVERY)
CREATE TABLE login_attempts (
  id          INT NOT NULL AUTO_INCREMENT,
  kind        VARCHAR(20) NOT NULL DEFAULT 'LOGIN',
  email       VARCHAR(255) NOT NULL,
  ip          VARCHAR(45) NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_attempts (kind, email, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
  k  VARCHAR(100) NOT NULL,
  v  TEXT NULL,
  PRIMARY KEY (k)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA  (dates are relative to the moment you import)
-- ============================================================

-- password123 (bcrypt) for every account
INSERT INTO users (id, full_name, email, password, phone, role, discount_type, address, city, province, zip_code, gender, date_of_birth,
  emergency_contact_name, emergency_contact_relationship, emergency_contact_phone, emergency_contact_address, profile_completed,
  security_question_1, security_answer_1, security_question_2, security_answer_2, security_question_3, security_answer_3, created_at) VALUES
(1, 'Andrea Lim', 'admin@onyxgym.ph', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09170000001', 'ADMIN', 'NONE',
  NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 150 DAY)),
(2, 'Maria Santos', 'maria.santos@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09171234567', 'CUSTOMER', 'NONE',
  '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', 'Female', '1995-03-15',
  'Jose Santos', 'Father', '09179876543', '12 Rizal St., Quezon City', 1,
  'What is your mother''s maiden name?', '$2y$10$.K5WEFSnspFAWvPMeEHnIeWgeSGFJ9z5gk3JZCG/06lcuwET2oDd2',
  'What was the name of your first pet?', '$2y$10$NhOQchL2DOwWtaLr2Z69Le9dOQ9xVVWH0DtN0SdWq5VzBFpsFB43y',
  'What city were you born in?', '$2y$10$8m0W0S5H4LS77HRR0DQLdODLtZTYbVYChIrmu/uvcjmQx3knNqShK', DATE_SUB(NOW(), INTERVAL 100 DAY)),
(3, 'Juan dela Cruz', 'juan.delacruz@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09181234568', 'CUSTOMER', 'PWD',
  '88 Mabini Ave., Brgy. Poblacion', 'Makati City', 'Metro Manila', '1210', 'Male', '1988-07-22',
  'Ana dela Cruz', 'Wife', '09189876542', '88 Mabini Ave., Makati City', 1,
  'What is your mother''s maiden name?', '$2y$10$LR7jszKu9EWw1i.U19oLuuMtfDhFKZ7PJjSi9oTKpHCetqJkU0Cnu',
  'What was the name of your first pet?', '$2y$10$jTW.TB7mxq1wprRqDleIzOtH6NxME/z5oDE6nEPk4A8Dy2hCUA1SO',
  'What city were you born in?', '$2y$10$F0XUVroUT5S/ce1h6sZMnu2yDJNUH4PyuCS7EonP./WqA2VtOFXfC', DATE_SUB(NOW(), INTERVAL 75 DAY)),
(4, 'Lola Nena Reyes', 'nena.reyes@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09191234569', 'CUSTOMER', 'SENIOR',
  '5 Daisy St., Brgy. San Jose', 'Las Piñas', 'Metro Manila', '1747', 'Female', '1952-11-03',
  'Carlo Reyes', 'Son', '09199876541', '5 Daisy St., Las Piñas', 1,
  'What is your mother''s maiden name?', '$2y$10$DmGZ2eaYWBiWOrA.IM./MecPqYHTejVt8d9F3SvOnrlYVEj8HV5TS',
  'What was the name of your first pet?', '$2y$10$atK5aG/W7bAYtRjVYZTToOQyhnLWzoYzop4h6Wec/94OKYbMISiTK',
  'What city were you born in?', '$2y$10$F0XUVroUT5S/ce1h6sZMnu2yDJNUH4PyuCS7EonP./WqA2VtOFXfC', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(5, 'Alex Bautista', 'alex.bautista@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09201234570', 'CUSTOMER', 'NONE',
  NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0,
  'What is your mother''s maiden name?', '$2y$10$UKttEETDQvqhNn9m6roVDOoT/qWwL7yQbYwMROkxFmsiXLRSKDyTm',
  'What was the name of your first pet?', '$2y$10$JtNyQot.g/bfFTyTqfyttOD20dLIimdcE322UMu8EVCHhe4L4y5l6',
  'What city were you born in?', '$2y$10$so0XIAU.PNbYuSNAz6f0ROmoP6byDbNXANATwHxcWvYjGlZ/GdCsa', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(6, 'Chloe Villanueva', 'chloe.villanueva@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09211234571', 'CUSTOMER', 'NONE',
  '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City', 'Metro Manila', '1600', 'Female', '2000-01-28',
  'Ramon Villanueva', 'Father', '09219876540', '22 Sampaguita Rd., Pasig City', 1,
  'What is your mother''s maiden name?', '$2y$10$R0/9vG.PQPwowovieI83UetJylRk0STiZ.aFF/Jan4K8qqT0U275y',
  'What was the name of your first pet?', '$2y$10$1U08lMVV7XU4CsuQPPhpZ.cWHSkPv9qYW7AnrfXDE8FJZ9dO7RTgG',
  'What city were you born in?', '$2y$10$5W0TyAG9QW7YIW2S2aE2TOCcCPBTmLgmBR0IgvniE0xPbpcuAg3Iq', DATE_SUB(NOW(), INTERVAL 45 DAY)),
(7, 'Rina Torres', 'staff@onyxgym.ph', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09170000002', 'STAFF', 'NONE',
  NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 120 DAY));

-- Product photos match the product; cost_price gives real profit in Analytics
INSERT INTO products (id, name, description, price, cost_price, stock, category, image_url, is_active, created_at) VALUES
(1,  'Adjustable Dumbbell Set', 'One twist of the handle sets the weight. Replaces 10 pairs of dumbbells with a nesting design that keeps every rep balanced and your floor clear.', 4999.00, 3100.00, 20, 'Strength', 'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_hero_1_500x.png', 1, DATE_SUB(NOW(), INTERVAL 120 DAY)),
(2,  'Home Half Rack', 'Squat, bench, press and pull-up station with J-hooks, safety arms and bar storage. Space-efficient steel frame built for years of heavy training.', 18999.00, 12500.00, 6, 'Strength', 'assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_w-weights_detail_3Q_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 120 DAY)),
(3,  'Foldable Weight Bench', 'Adjustable flat / incline / decline bench that folds flat for storage. Stable base and firm padding for presses, rows and core work.', 7499.00, 4800.00, 12, 'Strength', 'assets/images/shop/equipments/foldable_bench/HZ24_HBN30_foldable_bench_detail_3Q_500x.png', 1, DATE_SUB(NOW(), INTERVAL 110 DAY)),
(4,  'Folding Treadmill 7.0', '3.0 HP motor, 0–20 km/h, 15 incline levels and responsive cushioning. Folds up to save space; Bluetooth console.', 54999.00, 39000.00, 5, 'Cardio', 'assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_hero1_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 110 DAY)),
(5,  'GR7 Indoor Cycle', 'Road-bike feel at home: silent magnetic resistance, dual-sided pedals with toe cages and clips, Bluetooth and an optional LCD console.', 39999.00, 28000.00, 4, 'Cardio', 'assets/images/shop/equipments/indoor_cycle/GR7withconsole_3b0a140a-f1e0-4fed-9d57-cc94e43b1c27_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
(6,  'Oxford 6 Rowing Machine', 'Aluminum rail, magnetic resistance and a whisper-quiet belt drive. Ergonomic seat, quick-adjust foot straps, stands upright for storage.', 32999.00, 23000.00, 3, 'Cardio', 'assets/images/shop/equipments/rowers/Oxford6_9_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
(7,  'Ascent Trainer A50', 'Low-impact climbing elliptical with 30 resistance levels, power incline and an adjustable 51–61 cm stride.', 119999.00, 86000.00, 2, 'Cardio', 'assets/images/shop/equipments/ascent_trainer/MXR24_A50-04-XIR-02_ascent_hero_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 95 DAY)),
(8,  'Hydro Whey Zero 2.3kg', 'Hydrolysed whey isolate, zero added sugar. About 25 g protein per serving and fast absorption after training.', 3299.00, 2100.00, 40, 'Supplements', 'assets/images/shop/supplements/shop_wheyprotein.png', 1, DATE_SUB(NOW(), INTERVAL 90 DAY)),
(9,  'Creatine Monohydrate 500g', 'Pure micronized creatine monohydrate. Unflavoured, mixes instantly, 100 servings per tub.', 1199.00, 650.00, 35, 'Supplements', 'assets/images/shop/supplements/shop_creatine.png', 1, DATE_SUB(NOW(), INTERVAL 90 DAY)),
(10, 'Mass Gainer 2.7kg', 'High-calorie gainer with complex carbs and protein for size and recovery. Chocolate flavour.', 2499.00, 1500.00, 4, 'Supplements', 'assets/images/shop/supplements/shop_massgainer.png', 1, DATE_SUB(NOW(), INTERVAL 85 DAY));

INSERT INTO vouchers (id, code, description, discount_type, value, max_discount, min_order_amount, is_active, expires_at, usage_limit, times_used, created_at) VALUES
(1, 'WELCOME10', '10% off your first order',       'PERCENT',  10.00,  500.00,  500.00, 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 100, 3, DATE_SUB(NOW(), INTERVAL 60 DAY)),
(2, 'FLAT500',   '₱500 off orders above ₱5,000',   'FIXED',   500.00,    NULL, 5000.00, 1, DATE_ADD(NOW(), INTERVAL 60 DAY),  50, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 'ONYX20',    '20% off — max ₱1,000 discount',  'PERCENT',  20.00, 1000.00, 1000.00, 1, DATE_ADD(NOW(), INTERVAL 15 DAY),  20, 0, DATE_SUB(NOW(), INTERVAL 7 DAY));

-- Totals follow the site's formula:
--   discount = PWD/Senior 20% + voucher;  tax = 12% of (subtotal - discount);  shipping = 150
INSERT INTO orders (id, user_id, status, subtotal, discount_type, personal_discount, voucher_code, voucher_discount, discount_amount, shipping_cost, tax_amount, total_amount, billing_same, created_at) VALUES
(1, 2, 'DELIVERED', 8298.00, 'NONE', 0.00, 'WELCOME10', 500.00, 500.00, 150.00, 935.76, 8883.76, 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
(2, 2, 'SHIPPED', 3299.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 395.88, 3844.88, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
(3, 3, 'DELIVERED', 12498.00, 'PWD', 2499.60, NULL, 0.00, 2499.60, 150.00, 1199.81, 11348.21, 1, DATE_SUB(NOW(), INTERVAL 55 DAY)),
(4, 4, 'DELIVERED', 9897.00, 'SENIOR', 1979.40, 'FLAT500', 500.00, 2479.40, 150.00, 890.11, 8457.71, 1, DATE_SUB(NOW(), INTERVAL 40 DAY)),
(5, 6, 'PROCESSING', 3698.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 443.76, 4291.76, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6, 6, 'PENDING', 1199.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 143.88, 1492.88, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(7, 2, 'CANCELLED', 54999.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 6599.88, 61748.88, 1, DATE_SUB(NOW(), INTERVAL 50 DAY)),
(8, 3, 'DELIVERED', 6598.00, 'PWD', 1319.60, NULL, 0.00, 1319.60, 150.00, 633.41, 6061.81, 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
(9, 6, 'DELIVERED', 39999.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 4799.88, 44948.88, 1, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(10, 4, 'SHIPPED', 1199.00, 'SENIOR', 239.80, NULL, 0.00, 239.80, 150.00, 115.10, 1224.30, 1, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(11, 2, 'DELIVERED', 3698.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 443.76, 4291.76, 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(12, 3, 'PENDING', 18999.00, 'PWD', 3799.80, NULL, 0.00, 3799.80, 150.00, 1823.90, 17173.10, 1, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(13, 2, 'DELIVERED', 32999.00, 'NONE', 0.00, NULL, 0.00, 0.00, 150.00, 3959.88, 37108.88, 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
(14, 6, 'DELIVERED', 8298.00, 'NONE', 0.00, 'WELCOME10', 500.00, 500.00, 150.00, 935.76, 8883.76, 1, DATE_SUB(NOW(), INTERVAL 28 DAY)),
(15, 3, 'DELIVERED', 2398.00, 'PWD', 479.60, NULL, 0.00, 479.60, 150.00, 230.21, 2298.61, 1, DATE_SUB(NOW(), INTERVAL 16 DAY));

INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES
(1, 1, 'Adjustable Dumbbell Set', 1, 4999.00),
(1, 8, 'Hydro Whey Zero 2.3kg', 1, 3299.00),
(2, 8, 'Hydro Whey Zero 2.3kg', 1, 3299.00),
(3, 1, 'Adjustable Dumbbell Set', 1, 4999.00),
(3, 3, 'Foldable Weight Bench', 1, 7499.00),
(4, 3, 'Foldable Weight Bench', 1, 7499.00),
(4, 9, 'Creatine Monohydrate 500g', 2, 1199.00),
(5, 9, 'Creatine Monohydrate 500g', 1, 1199.00),
(5, 10, 'Mass Gainer 2.7kg', 1, 2499.00),
(6, 9, 'Creatine Monohydrate 500g', 1, 1199.00),
(7, 4, 'Folding Treadmill 7.0', 1, 54999.00),
(8, 8, 'Hydro Whey Zero 2.3kg', 2, 3299.00),
(9, 5, 'GR7 Indoor Cycle', 1, 39999.00),
(10, 9, 'Creatine Monohydrate 500g', 1, 1199.00),
(11, 10, 'Mass Gainer 2.7kg', 1, 2499.00),
(11, 9, 'Creatine Monohydrate 500g', 1, 1199.00),
(12, 2, 'Home Half Rack', 1, 18999.00),
(13, 6, 'Oxford 6 Rowing Machine', 1, 32999.00),
(14, 1, 'Adjustable Dumbbell Set', 1, 4999.00),
(14, 8, 'Hydro Whey Zero 2.3kg', 1, 3299.00),
(15, 9, 'Creatine Monohydrate 500g', 2, 1199.00);

INSERT INTO shipping_info (order_id, full_name, email, phone, address, city, province, zip_code)
SELECT o.id, u.full_name, u.email, u.phone, u.address, u.city, u.province, u.zip_code FROM orders o JOIN users u ON u.id = o.user_id;

INSERT INTO billing_info (order_id, full_name, email, phone, address, city, province, zip_code)
SELECT order_id, full_name, email, phone, address, city, province, zip_code FROM shipping_info;

INSERT INTO payments (order_id, method, status, details) VALUES
( 1, 'CREDIT_CARD',   'PAID',     'Visa •••• 4242 · ONYXPAY-SEED-0001'),
( 2, 'CREDIT_CARD',   'PAID',     'Visa •••• 4242 · ONYXPAY-SEED-0002'),
( 3, 'GCASH',         'PAID',     'GCash 0918•••4568 · ONYXPAY-SEED-0003'),
( 4, 'CREDIT_CARD',   'PAID',     'Mastercard •••• 4444 · ONYXPAY-SEED-0004'),
( 5, 'GCASH',         'PAID',     'GCash 0921•••4571 · ONYXPAY-SEED-0005'),
( 6, 'COD',           'PENDING',  'Pay cash on delivery'),
( 7, 'CREDIT_CARD',   'REFUNDED', 'Visa •••• 4242 · ONYXPAY-SEED-0007'),
( 8, 'COD',           'PAID',     'Pay cash on delivery'),
( 9, 'GCASH',         'PAID',     'GCash 0921•••4571 · ONYXPAY-SEED-0009'),
(10, 'GCASH',         'PAID',     'GCash 0919•••4569 · ONYXPAY-SEED-0010'),
(11, 'CREDIT_CARD',   'PAID',     'Visa •••• 4242 · ONYXPAY-SEED-0011'),
(12, 'COD',           'PENDING',  'Pay cash on delivery'),
(13, 'CREDIT_CARD',   'PAID',     'Visa •••• 4242 · ONYXPAY-SEED-0013'),
(14, 'CREDIT_CARD',   'PAID',     'Mastercard •••• 4444 · ONYXPAY-SEED-0014'),
(15, 'GCASH',         'PAID',     'GCash 0918•••4568 · ONYXPAY-SEED-0015');

-- Alex has items waiting in his cart; Maria has a wishlist
INSERT INTO cart_items (user_id, product_id, quantity, selected) VALUES (5, 8, 1, 1), (5, 10, 1, 1);
INSERT INTO wishlist (user_id, product_id) VALUES (2, 5), (2, 3), (3, 6);

INSERT INTO reviews (product_id, user_id, order_id, rating, comment, created_at) VALUES
(1, 2, 1, 5, 'Super solid build quality! The locking mechanism is very secure and the weight range is perfect for home use.', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(8, 2, 1, 5, 'Best tasting protein I''ve tried so far. Mixes really well with water and it is not too sweet.', DATE_SUB(NOW(), INTERVAL 58 DAY)),
(1, 3, 3, 4, 'Good quality dumbbells. Adjustment is quick. Slightly heavy to carry around but that''s expected.', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(3, 3, 3, 4, 'Folds flat under my bed and feels stable on incline. Padding could be a bit thicker.', DATE_SUB(NOW(), INTERVAL 38 DAY)),
(3, 4, 4, 5, 'Sturdy bench, easy for me to fold and unfold. My grandson set it up in minutes.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(5, 6, 9, 4, 'Quiet and smooth. Feels close to riding outdoors. Console is basic but does the job.', DATE_SUB(NOW(), INTERVAL 6 DAY));

-- Memberships (visits is recalculated from check-ins further down)
INSERT INTO memberships (user_id, plan, status, joined_date, expiry_date, visits, loyalty_points, is_suspended, suspend_reason, suspended_at) VALUES
(2, 'ELITE',    'ACTIVE',   DATE_SUB(NOW(), INTERVAL 80 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), 0, 1398, 0, NULL, NULL),
(3, 'STANDARD', 'ACTIVE',   DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_ADD(NOW(), INTERVAL 20 DAY), 0, 348, 0, NULL, NULL),
(4, 'STANDARD', 'ACTIVE',   DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY),  0, 184, 0, NULL, NULL),
(5, NULL,       'INACTIVE', NULL, NULL, 0, 0, 0, NULL, NULL),
(6, 'ELITE',    'ACTIVE',   DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 25 DAY),  0, 917, 1, 'Unpaid locker fees', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO membership_payments (id, user_id, purpose, plan, amount, method, status, reference, details, period_start, period_end, created_at) VALUES
( 1, 2, 'ACTIVATE', 'ELITE',    15000.00, 'CREDIT_CARD', 'PAID', 'ONYXPAY-SEED-M001', 'Visa •••• 4242', DATE_SUB(NOW(), INTERVAL 80 DAY), DATE_SUB(NOW(), INTERVAL 50 DAY), DATE_SUB(NOW(), INTERVAL 80 DAY)),
( 2, 2, 'RENEW',    'ELITE',    15000.00, 'CREDIT_CARD', 'PAID', 'ONYXPAY-SEED-M002', 'Visa •••• 4242', DATE_SUB(NOW(), INTERVAL 50 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 50 DAY)),
( 3, 2, 'RENEW',    'ELITE',    15000.00, 'CREDIT_CARD', 'PAID', 'ONYXPAY-SEED-M003', 'Visa •••• 4242', DATE_SUB(NOW(), INTERVAL 20 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 20 DAY)),
( 4, 3, 'ACTIVATE', 'STANDARD',  3500.00, 'GCASH',       'PAID', 'ONYXPAY-SEED-M004', 'GCash 0918•••4568', DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_SUB(NOW(), INTERVAL 40 DAY)),
( 5, 3, 'RENEW',    'STANDARD',  3500.00, 'GCASH',       'PAID', 'ONYXPAY-SEED-M005', 'GCash 0918•••4568', DATE_SUB(NOW(), INTERVAL 10 DAY), DATE_ADD(NOW(), INTERVAL 20 DAY), DATE_SUB(NOW(), INTERVAL 10 DAY)),
( 6, 4, 'ACTIVATE', 'STANDARD',  3500.00, 'FRONT_DESK',  'PAID', 'DESK-SEED-M006',    'Cash at front desk', DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_SUB(NOW(), INTERVAL 35 DAY)),
( 7, 6, 'ACTIVATE', 'ELITE',    15000.00, 'CREDIT_CARD', 'PAID', 'ONYXPAY-SEED-M007', 'Mastercard •••• 4444', DATE_SUB(NOW(), INTERVAL 5 DAY), DATE_ADD(NOW(), INTERVAL 25 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY)),
( 8, 6, 'ACTIVATE', 'STANDARD',  3500.00, 'CREDIT_CARD', 'PAID', 'ONYXPAY-SEED-M008', 'Mastercard •••• 4444', DATE_SUB(NOW(), INTERVAL 45 DAY), DATE_SUB(NOW(), INTERVAL 15 DAY), DATE_SUB(NOW(), INTERVAL 45 DAY)),
( 9, 2, 'DAY_PASS', NULL,          500.00, 'GCASH',       'PAID', 'ONYXPAY-SEED-M009', 'GCash 0917•••4567', NULL, NULL, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(10, 5, 'DAY_PASS', NULL,          500.00, 'CREDIT_CARD', 'PAID', 'ONYXPAY-SEED-M010', 'Visa •••• 4242', NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY)),
(11, 3, 'PT_SESSION', NULL,       1000.00, 'GCASH',       'PAID', 'ONYXPAY-SEED-M011', 'GCash 0918•••4568', NULL, NULL, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO trainers (id, name, specialty, bio, photo_url) VALUES
(1, 'Marco Reyes',  'Strength & Powerlifting', 'National-level powerlifter and certified strength coach. Marco helps members build a strong squat, bench and deadlift with safe, progressive programming.', NULL),
(2, 'Bea Lim',      'HIIT & Conditioning',     'Former varsity sprinter. Bea runs fast, high-energy sessions that build stamina and burn fat without wrecking your joints.', NULL),
(3, 'Paolo Garcia', 'Mobility & Yoga',         'Registered yoga teacher focused on mobility, posture and recovery for lifters and desk workers.', NULL),
(4, 'Iya Santos',   'Boxing & Functional',     'Amateur boxing champion. Iya teaches footwork, pad work and functional strength for all levels.', NULL);

-- Weekly timetable (weekday: 1 = Monday ... 7 = Sunday)
INSERT INTO classes (id, name, description, trainer_id, weekday, start_time, duration_min, room, capacity, elite_only) VALUES
( 1, 'Strength Foundations', 'Learn and practise the big lifts with coaching on every rep.', 1, 1, '07:00:00', 60, 'Lifting Floor', 12, 0),
( 2, 'Strength Foundations', 'Learn and practise the big lifts with coaching on every rep.', 1, 3, '07:00:00', 60, 'Lifting Floor', 12, 0),
( 3, 'Strength Foundations', 'Learn and practise the big lifts with coaching on every rep.', 1, 5, '07:00:00', 60, 'Lifting Floor', 12, 0),
( 4, 'HIIT Burn',            '45 minutes of intervals: bikes, sleds, kettlebells and bodyweight.', 2, 2, '18:30:00', 45, 'Studio A', 16, 0),
( 5, 'HIIT Burn',            '45 minutes of intervals: bikes, sleds, kettlebells and bodyweight.', 2, 4, '18:30:00', 45, 'Studio A', 16, 0),
( 6, 'Mobility Flow',        'Slow, guided mobility work for hips, shoulders and spine.', 3, 1, '19:00:00', 60, 'Studio B', 14, 0),
( 7, 'Mobility Flow',        'Slow, guided mobility work for hips, shoulders and spine.', 3, 3, '19:00:00', 60, 'Studio B', 14, 0),
( 8, 'Boxing Fundamentals',  'Stance, footwork, combinations and pad work. Gloves provided.', 4, 6, '09:00:00', 60, 'Combat Room', 10, 0),
( 9, 'Elite Powerlifting Clinic', 'Small-group technique clinic with video review. Elite members only.', 1, 6, '11:00:00', 90, 'Lifting Floor', 6, 1),
(10, 'Sunday Recovery Yoga', 'Gentle yoga and breathing to recover from the training week.', 3, 7, '10:00:00', 60, 'Studio B', 15, 0);

-- Helper numbers 0..99 for generating dated rows.
-- Normal tables (not TEMPORARY) because shared hosts such as InfinityFree don't allow CREATE TEMPORARY TABLES;
-- both are dropped again further down.
DROP TABLE IF EXISTS seq, seq_digits;
CREATE TABLE seq_digits (n INT);
INSERT INTO seq_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9);
CREATE TABLE seq (d INT);
INSERT INTO seq SELECT a.n * 10 + b.n FROM seq_digits a CROSS JOIN seq_digits b;

-- Class sessions from 14 days ago to 13 days ahead
INSERT INTO class_sessions (class_id, starts_at, ends_at, status)
SELECT c.id,
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL s.d - 14 DAY), c.start_time),
       TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL s.d - 14 DAY), c.start_time) + INTERVAL c.duration_min MINUTE,
       IF(TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL s.d - 14 DAY), c.start_time) < NOW(), 'COMPLETED', 'SCHEDULED')
FROM seq s JOIN classes c ON c.weekday = WEEKDAY(DATE_ADD(CURDATE(), INTERVAL s.d - 14 DAY)) + 1
WHERE s.d < 28;

-- Maria: attended past strength classes, booked upcoming ones; Juan: HIIT regular
INSERT INTO class_bookings (session_id, user_id, status, created_at)
SELECT cs.id, 2, 'ATTENDED', cs.starts_at - INTERVAL 1 DAY FROM class_sessions cs WHERE cs.class_id IN (1,2,3,9) AND cs.starts_at < NOW();
INSERT INTO class_bookings (session_id, user_id, status, created_at)
SELECT cs.id, 2, 'BOOKED', NOW() - INTERVAL 1 HOUR FROM class_sessions cs WHERE cs.class_id IN (1,2,3,9) AND cs.starts_at > NOW() AND cs.starts_at < NOW() + INTERVAL 7 DAY;
INSERT INTO class_bookings (session_id, user_id, status, created_at)
SELECT cs.id, 3, IF(cs.starts_at < NOW(), 'ATTENDED', 'BOOKED'), cs.starts_at - INTERVAL 2 DAY FROM class_sessions cs WHERE cs.class_id IN (4,5);
INSERT INTO class_bookings (session_id, user_id, status, created_at)
SELECT cs.id, 6, 'ATTENDED', cs.starts_at - INTERVAL 1 DAY FROM class_sessions cs WHERE cs.class_id IN (6,7) AND cs.starts_at < NOW() - INTERVAL 3 DAY;

INSERT INTO pt_sessions (user_id, trainer_id, starts_at, status, is_free, payment_id, notes, admin_note, created_at) VALUES
(2, 1, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 5 DAY), '17:00:00'), 'COMPLETED', 1, NULL, 'Deadlift technique check', 'Great session — brace cues working.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(2, 1, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 3 DAY), '17:00:00'), 'CONFIRMED', 1, NULL, 'Squat depth + programme review', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(3, 2, TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:00:00'), 'REQUESTED', 0, 11, 'Want a conditioning plan I can do with a bad knee.', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO day_passes (id, user_id, code, guest_name, visit_date, status, payment_id, created_at, used_at) VALUES
(1, 2, 'DP-4H8N2T', 'Carla Mendoza', DATE_SUB(CURDATE(), INTERVAL 6 DAY), 'USED', 9, DATE_SUB(NOW(), INTERVAL 7 DAY), TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:15:00')),
(2, 5, 'DP-7K2M9Q', 'Alex Bautista', DATE_ADD(CURDATE(), INTERVAL 1 DAY), 'ACTIVE', 10, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);

-- Check-in history (front desk = Rina, staff id 7)
INSERT INTO checkins (user_id, day_pass_id, method, checked_in_by, created_at)
SELECT 2, NULL, IF(s.d % 4 = 0, 'QR', 'MANUAL'), 7, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL s.d DAY), '06:00:00') + INTERVAL ((s.d * 37) % 600) MINUTE
FROM seq s WHERE s.d < 80 AND s.d % 2 = 0;
INSERT INTO checkins (user_id, day_pass_id, method, checked_in_by, created_at)
SELECT 3, NULL, 'QR', 7, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL s.d DAY), '07:00:00') + INTERVAL ((s.d * 53) % 660) MINUTE
FROM seq s WHERE s.d < 40 AND s.d % 3 = 0;
INSERT INTO checkins (user_id, day_pass_id, method, checked_in_by, created_at)
SELECT 4, NULL, 'MANUAL', 7, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL s.d DAY), '08:30:00')
FROM seq s WHERE s.d BETWEEN 6 AND 35 AND s.d % 5 = 0;
INSERT INTO checkins (user_id, day_pass_id, method, checked_in_by, created_at)
SELECT 6, NULL, 'QR', 7, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL s.d DAY), '17:45:00')
FROM seq s WHERE s.d BETWEEN 3 AND 44 AND s.d % 3 = 0;
INSERT INTO checkins (user_id, day_pass_id, method, checked_in_by, created_at) VALUES
(NULL, 1, 'DAY_PASS', 7, TIMESTAMP(DATE_SUB(CURDATE(), INTERVAL 6 DAY), '10:15:00'));
DELETE FROM checkins WHERE created_at > NOW();

UPDATE memberships m SET visits = (SELECT COUNT(*) FROM checkins c WHERE c.user_id = m.user_id);

DROP TABLE seq;
DROP TABLE seq_digits;

INSERT INTO refunds (user_id, order_id, reason, order_total, image_url, status, admin_note, created_at, resolved_at) VALUES
(2, 7, 'Order was cancelled but my card was still charged. Please refund the full amount.', 61748.88, NULL, 'APPROVED', 'Refund will be credited within 3-5 business days.', DATE_SUB(NOW(), INTERVAL 49 DAY), DATE_SUB(NOW(), INTERVAL 47 DAY)),
(3, 3, 'The bench padding arrived with a tear along the seam.', 11348.21, NULL, 'PENDING', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), NULL);

INSERT INTO facility_reports (user_id, category, location, description, image_url, status, admin_note, created_at, resolved_at) VALUES
(2, 'EQUIPMENT',   'Cable station #2', 'The cable on the lat pulldown is fraying near the pulley. Looks unsafe.', NULL, 'RESOLVED', 'Replaced the broken cable.', DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
(3, 'CLEANLINESS', 'Locker room B',    'Shower drain in stall 3 is clogged and water pools on the floor.', NULL, 'OPEN', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);

INSERT INTO contact_messages (user_id, name, email, message, status, admin_note, is_security_alert, created_at) VALUES
(2,    'Maria Santos', 'maria.santos@gmail.com', 'I want to inquire about bringing a guest on weekends. Is that included in Elite?', 'READ', 'Yes — Elite includes 2 guest passes per month. You can also buy a day pass for any guest.', 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(NULL, 'Paolo Lim',    'paolo.lim@yahoo.com',    'Do you offer corporate packages for a team of 15 people?', 'UNREAD', NULL, 0, DATE_SUB(NOW(), INTERVAL 6 HOUR));

INSERT INTO notifications (user_id, type, title, description, link, is_read, created_at) VALUES
(2, 'ORDER',      'Order #2 — SHIPPED',              'Your order is on its way!',                                           'member-orders.php',  0, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(2, 'MESSAGE',    'Admin replied to your message',   'Re: "I want to inquire about bringing a guest…" — Yes — Elite includes 2 guest passes per month.', 'contact.php', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'MEMBERSHIP', 'PT session confirmed',            'Your session with Marco Reyes is confirmed.',                         'pt.php',             0, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(2, 'REPORT',     'Facility Report — Resolved',      'Your facility report has been resolved. Note: Replaced the broken cable.', 'member-reports.php', 1, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2, 'REFUND',     'Refund #1 — APPROVED',            'Your refund has been approved. Note: Refund will be credited within 3-5 business days.', 'member-refunds.php', 1, DATE_SUB(NOW(), INTERVAL 47 DAY)),
(6, 'MEMBERSHIP', 'Membership SUSPENDED',            'Your membership has been suspended: Unpaid locker fees. Please visit the front desk.', 'membership.php', 0, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO audit_logs (admin_id, action, description, created_at) VALUES
(1, 'PRODUCT_CREATED',      'Created product: Adjustable Dumbbell Set (id=1)',   DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'PRODUCT_CREATED',      'Created product: Home Half Rack (id=2)',            DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'PRODUCT_CREATED',      'Created product: Folding Treadmill 7.0 (id=4)',     DATE_SUB(NOW(), INTERVAL 110 DAY)),
(1, 'VOUCHER_CREATED',      'Created voucher: WELCOME10 (10% off, max ₱500)',    DATE_SUB(NOW(), INTERVAL 60 DAY)),
(1, 'VOUCHER_CREATED',      'Created voucher: FLAT500 (₱500 fixed off ₱5000+)',  DATE_SUB(NOW(), INTERVAL 30 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #7 status changed to CANCELLED',              DATE_SUB(NOW(), INTERVAL 49 DAY)),
(1, 'REFUND_APPROVED',      'Refund #1 for Order #7 approved',                   DATE_SUB(NOW(), INTERVAL 47 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #2 status changed to SHIPPED',                DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1, 'STAFF_CREATED',        'Created staff account: Rina Torres (front desk)',   DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'MEMBERSHIP_SUSPENDED', 'Suspended membership for Chloe Villanueva: Unpaid locker fees', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO email_outbox (user_id, to_email, subject, body_html, status, created_at) VALUES
(5, 'alex.bautista@gmail.com', 'Welcome to ONYX GYM', '<h2>Welcome, Alex!</h2><p>Your ONYX GYM account is ready. Complete your profile and pick a plan to start training.</p>', 'QUEUED', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2, 'maria.santos@gmail.com', 'Receipt: Elite membership renewal', '<h2>Payment received</h2><p>₱15,000.00 for 30 days of Elite membership. Reference ONYXPAY-SEED-M003.</p>', 'QUEUED', DATE_SUB(NOW(), INTERVAL 20 DAY));

-- ============================================================
-- Done. Quick checks:
--   SELECT id, full_name, email, role FROM users;
--   SELECT * FROM class_sessions WHERE starts_at > NOW() ORDER BY starts_at LIMIT 10;
-- ============================================================
