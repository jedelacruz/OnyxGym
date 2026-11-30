-- ============================================================
-- ONYX GYM (PHP version) — Full database build + sample data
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
--   admin@gmail.com              (ADMIN)
--   maria.santos@gmail.com       (customer, Elite member)
--   juan.delacruz@gmail.com      (customer, PWD, Standard member)
--   nena.reyes@gmail.com         (customer, Senior, expired plan)
--   alex.bautista@gmail.com      (customer, profile not completed yet)
--   chloe.villanueva@gmail.com   (customer, suspended membership)
--
-- Everything the old version kept in the browser's localStorage
-- (memberships, refunds, facility reports, contact messages,
-- recycle bin, billing address, loyalty points) now has a real
-- table here, so it works across devices and browsers.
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
  role                            VARCHAR(20)  NOT NULL DEFAULT 'CUSTOMER',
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

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SAMPLE DATA
-- ============================================================

-- password123 (bcrypt) for every account
INSERT INTO users (id, full_name, email, password, phone, role, discount_type, address, city, province, zip_code, gender, date_of_birth,
  emergency_contact_name, emergency_contact_relationship, emergency_contact_phone, emergency_contact_address, profile_completed,
  security_question_1, security_answer_1, security_question_2, security_answer_2, security_question_3, security_answer_3, created_at) VALUES
(1, 'Admin', 'admin@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09170000001', 'ADMIN', 'NONE',
  NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0, NULL, NULL, NULL, NULL, NULL, NULL, DATE_SUB(NOW(), INTERVAL 150 DAY)),
(2, 'Maria Santos', 'maria.santos@gmail.com', '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO', '09171234567', 'CUSTOMER', 'NONE',
  '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', 'Female', '1995-03-15',
  'Jose Santos', 'Father', '09179876543', '12 Rizal St., Quezon City', 1,
  'What is your mother''s maiden name?', '$2y$10$.K5WEFSnspFAWvPMeEHnIeWgeSGFJ9z5gk3JZCG/06lcuwET2oDd2',
  'What was the name of your first pet?', '$2y$10$NhOQchL2DOwWtaLr2Z69Le9dOQ9xVVWH0DtN0SdWq5VzBFpsFB43y',
  'What city were you born in?', '$2y$10$8m0W0S5H4LS77HRR0DQLdODLtZTYbVYChIrmu/uvcjmQx3knNqShK', DATE_SUB(NOW(), INTERVAL 90 DAY)),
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
  'What city were you born in?', '$2y$10$5W0TyAG9QW7YIW2S2aE2TOCcCPBTmLgmBR0IgvniE0xPbpcuAg3Iq', DATE_SUB(NOW(), INTERVAL 45 DAY));

INSERT INTO products (id, name, description, price, stock, category, image_url, is_active, created_at) VALUES
(1, 'Adjustable Dumbbell Set',   'Pair of adjustable dumbbells, 5–25 kg per side. Space-saving design with secure locking mechanism.', 4999.00, 20, 'Strength',    'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_hero_1_500x.png', 1, DATE_SUB(NOW(), INTERVAL 120 DAY)),
(2, 'Olympic Barbell 20kg',      'Standard 20 kg Olympic barbell with aggressive dual-zone knurling for a secure grip.',                 6500.00, 10, 'Strength',    'assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_w-weights_detail_3Q_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 120 DAY)),
(3, 'Resistance Bands Set',      'Set of 5 resistance bands ranging from light to extra-heavy. Latex-free, includes carry bag.',         899.00, 50, 'Strength',    'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_detailface-on_500x.png', 1, DATE_SUB(NOW(), INTERVAL 110 DAY)),
(4, 'Treadmill Pro X3',          'Foldable treadmill, 0–18 km/h speed range, 12-level incline, Bluetooth speaker, LED console.',       24999.00,  5, 'Cardio',      'assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_hero1_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 110 DAY)),
(5, 'Jump Rope Speed Pro',       'Ultra-lightweight speed jump rope with precision ball bearings and adjustable steel cable.',            399.00, 80, 'Cardio',      'assets/images/shop/equipments/rowers/Oxford6_9_500x.jpg', 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
(6, 'Whey Protein 2lbs',         'Whey protein isolate, chocolate flavor, 2 lbs. 25 g protein per serving, low sugar, fast-absorbing.',  1899.00, 40, 'Supplements', 'assets/images/shop/supplements/shop_wheyprotein.png', 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
(7, 'Creatine Monohydrate 500g', 'Pure micronized creatine monohydrate. Unflavored, mixes instantly, 100 servings per container.',       1199.00, 35, 'Supplements', 'assets/images/shop/supplements/shop_creatine.png', 1, DATE_SUB(NOW(), INTERVAL 90 DAY)),
(8, 'Pre-Workout Energy Blend',  'Pre-workout formula with 200 mg caffeine, beta-alanine, and L-citrulline. Blue raspberry flavor.',     1499.00,  4, 'Supplements', 'assets/images/shop/supplements/shop_massgainer.png', 1, DATE_SUB(NOW(), INTERVAL 90 DAY));

INSERT INTO vouchers (id, code, description, discount_type, value, max_discount, min_order_amount, is_active, expires_at, usage_limit, times_used, created_at) VALUES
(1, 'WELCOME10', '10% off your first order',       'PERCENT',  10.00,  500.00,  500.00, 1, DATE_ADD(NOW(), INTERVAL 30 DAY), 100, 3, DATE_SUB(NOW(), INTERVAL 60 DAY)),
(2, 'FLAT500',   '₱500 off orders above ₱5,000',   'FIXED',   500.00,    NULL, 5000.00, 1, DATE_ADD(NOW(), INTERVAL 60 DAY),  50, 1, DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3, 'ONYX20',    '20% off — max ₱1,000 discount',  'PERCENT',  20.00, 1000.00, 1000.00, 1, DATE_ADD(NOW(), INTERVAL 15 DAY),  20, 0, DATE_SUB(NOW(), INTERVAL 7 DAY));

-- Totals follow the site's formula:
--   discount = PWD/Senior 20% + voucher;  tax = 12% of (subtotal - discount);  shipping = 150
INSERT INTO orders (id, user_id, status, subtotal, discount_type, personal_discount, voucher_code, voucher_discount, discount_amount, shipping_cost, tax_amount, total_amount, billing_same, created_at) VALUES
( 1, 2, 'DELIVERED',  6898.00, 'NONE',      0.00, 'WELCOME10', 500.00,  500.00, 150.00,  767.76,  7315.76, 1, DATE_SUB(NOW(), INTERVAL 70 DAY)),
( 2, 2, 'SHIPPED',    1899.00, 'NONE',      0.00, NULL,          0.00,    0.00, 150.00,  227.88,  2276.88, 1, DATE_SUB(NOW(), INTERVAL 20 DAY)),
( 3, 3, 'DELIVERED',  5898.00, 'PWD',    1179.60, NULL,          0.00, 1179.60, 150.00,  566.21,  5434.61, 1, DATE_SUB(NOW(), INTERVAL 55 DAY)),
( 4, 4, 'DELIVERED',  7399.00, 'SENIOR', 1479.80, 'FLAT500',   500.00, 1979.80, 150.00,  650.30,  6219.50, 1, DATE_SUB(NOW(), INTERVAL 40 DAY)),
( 5, 6, 'PROCESSING', 2698.00, 'NONE',      0.00, NULL,          0.00,    0.00, 150.00,  323.76,  3171.76, 1, DATE_SUB(NOW(), INTERVAL 5 DAY)),
( 6, 6, 'PENDING',     399.00, 'NONE',      0.00, NULL,          0.00,    0.00, 150.00,   47.88,   596.88, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),
( 7, 2, 'CANCELLED', 24999.00, 'NONE',      0.00, NULL,          0.00,    0.00, 150.00, 2999.88, 28148.88, 1, DATE_SUB(NOW(), INTERVAL 50 DAY)),
( 8, 3, 'DELIVERED',  3798.00, 'PWD',     759.60, NULL,          0.00,  759.60, 150.00,  364.61,  3553.01, 1, DATE_SUB(NOW(), INTERVAL 25 DAY)),
( 9, 6, 'DELIVERED', 24999.00, 'NONE',      0.00, NULL,          0.00,    0.00, 150.00, 2999.88, 28148.88, 1, DATE_SUB(NOW(), INTERVAL 12 DAY)),
(10, 4, 'SHIPPED',    1199.00, 'SENIOR',  239.80, NULL,          0.00,  239.80, 150.00,  115.10,  1224.30, 1, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(11, 2, 'DELIVERED',  1898.00, 'NONE',      0.00, NULL,          0.00,    0.00, 150.00,  227.76,  2275.76, 1, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(12, 3, 'PENDING',    6500.00, 'PWD',    1300.00, NULL,          0.00, 1300.00, 150.00,  624.00,  5974.00, 1, DATE_SUB(NOW(), INTERVAL 3 HOUR));

INSERT INTO order_items (order_id, product_id, product_name, quantity, price) VALUES
( 1, 1, 'Adjustable Dumbbell Set',   1,  4999.00),
( 1, 6, 'Whey Protein 2lbs',         1,  1899.00),
( 2, 6, 'Whey Protein 2lbs',         1,  1899.00),
( 3, 1, 'Adjustable Dumbbell Set',   1,  4999.00),
( 3, 3, 'Resistance Bands Set',      1,   899.00),
( 4, 2, 'Olympic Barbell 20kg',      1,  6500.00),
( 4, 3, 'Resistance Bands Set',      1,   899.00),
( 5, 7, 'Creatine Monohydrate 500g', 1,  1199.00),
( 5, 8, 'Pre-Workout Energy Blend',  1,  1499.00),
( 6, 5, 'Jump Rope Speed Pro',       1,   399.00),
( 7, 4, 'Treadmill Pro X3',          1, 24999.00),
( 8, 6, 'Whey Protein 2lbs',         2,  1899.00),
( 9, 4, 'Treadmill Pro X3',          1, 24999.00),
(10, 7, 'Creatine Monohydrate 500g', 1,  1199.00),
(11, 8, 'Pre-Workout Energy Blend',  1,  1499.00),
(11, 5, 'Jump Rope Speed Pro',       1,   399.00),
(12, 2, 'Olympic Barbell 20kg',      1,  6500.00);

INSERT INTO shipping_info (order_id, full_name, email, phone, address, city, province, zip_code) VALUES
( 1, 'Maria Santos',     'maria.santos@gmail.com',     '09171234567', '12 Rizal St., Brgy. Holy Spirit',      'Quezon City', 'Metro Manila', '1127'),
( 2, 'Maria Santos',     'maria.santos@gmail.com',     '09171234567', '12 Rizal St., Brgy. Holy Spirit',      'Quezon City', 'Metro Manila', '1127'),
( 3, 'Juan dela Cruz',   'juan.delacruz@gmail.com',    '09181234568', '88 Mabini Ave., Brgy. Poblacion',      'Makati City', 'Metro Manila', '1210'),
( 4, 'Lola Nena Reyes',  'nena.reyes@gmail.com',       '09191234569', '5 Daisy St., Brgy. San Jose',          'Las Piñas',   'Metro Manila', '1747'),
( 5, 'Chloe Villanueva', 'chloe.villanueva@gmail.com', '09211234571', '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City',  'Metro Manila', '1600'),
( 6, 'Chloe Villanueva', 'chloe.villanueva@gmail.com', '09211234571', '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City',  'Metro Manila', '1600'),
( 7, 'Maria Santos',     'maria.santos@gmail.com',     '09171234567', '12 Rizal St., Brgy. Holy Spirit',      'Quezon City', 'Metro Manila', '1127'),
( 8, 'Juan dela Cruz',   'juan.delacruz@gmail.com',    '09181234568', '88 Mabini Ave., Brgy. Poblacion',      'Makati City', 'Metro Manila', '1210'),
( 9, 'Chloe Villanueva', 'chloe.villanueva@gmail.com', '09211234571', '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City',  'Metro Manila', '1600'),
(10, 'Lola Nena Reyes',  'nena.reyes@gmail.com',       '09191234569', '5 Daisy St., Brgy. San Jose',          'Las Piñas',   'Metro Manila', '1747'),
(11, 'Maria Santos',     'maria.santos@gmail.com',     '09171234567', '12 Rizal St., Brgy. Holy Spirit',      'Quezon City', 'Metro Manila', '1127'),
(12, 'Juan dela Cruz',   'juan.delacruz@gmail.com',    '09181234568', '88 Mabini Ave., Brgy. Poblacion',      'Makati City', 'Metro Manila', '1210');

INSERT INTO billing_info (order_id, full_name, email, phone, address, city, province, zip_code)
SELECT order_id, full_name, email, phone, address, city, province, zip_code FROM shipping_info;

INSERT INTO payments (order_id, method, status, details) VALUES
( 1, 'CREDIT_CARD',   'PAID',     'Card ending in 4242'),
( 2, 'CREDIT_CARD',   'PAID',     'Card ending in 4242'),
( 3, 'GCASH',         'PAID',     'GCash 0918•••4568'),
( 4, 'CREDIT_CARD',   'PAID',     'Card ending in 1881'),
( 5, 'GCASH',         'PAID',     'GCash 0921•••4571'),
( 6, 'COD',           'PENDING',  'Pay cash on delivery'),
( 7, 'CREDIT_CARD',   'REFUNDED', 'Card ending in 4242'),
( 8, 'COD',           'PAID',     'Pay cash on delivery'),
( 9, 'BANK_TRANSFER', 'PAID',     'BDO — Chloe Villanueva'),
(10, 'GCASH',         'PAID',     'GCash 0919•••4569'),
(11, 'CREDIT_CARD',   'PAID',     'Card ending in 4242'),
(12, 'CREDIT_CARD',   'PENDING',  'Card ending in 5100');

-- Alex has items waiting in his cart
INSERT INTO cart_items (user_id, product_id, quantity, selected) VALUES
(5, 6, 1, 1),
(5, 8, 1, 1);

INSERT INTO reviews (product_id, user_id, order_id, rating, comment, created_at) VALUES
(1, 2, 1, 5, 'Super solid build quality! The locking mechanism is very secure and the weight range is perfect for home use. Highly recommend.', DATE_SUB(NOW(), INTERVAL 60 DAY)),
(6, 2, 1, 5, 'Best tasting protein I''ve tried so far. Mixes really well with water and the chocolate flavor is not too sweet.', DATE_SUB(NOW(), INTERVAL 58 DAY)),
(1, 3, 3, 4, 'Good quality dumbbells. Plates fit snugly and adjustment is quick. Slightly heavy to carry around but that''s expected.', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(3, 3, 3, 4, 'Great set for home workouts. The bands are durable and the carry bag is a nice touch. Would buy again.', DATE_SUB(NOW(), INTERVAL 38 DAY)),
(2, 4, 4, 5, 'Excellent barbell! Knurling is aggressive but not painful. Perfect for deadlifts and bench press.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(4, 6, 9, 4, 'Quiet motor and folds easily. Console is basic but does the job.', DATE_SUB(NOW(), INTERVAL 6 DAY));

INSERT INTO memberships (user_id, plan, status, joined_date, expiry_date, visits, loyalty_points, is_suspended, suspend_reason, suspended_at) VALUES
(2, 'ELITE',    'ACTIVE',   DATE_SUB(NOW(), INTERVAL 80 DAY), DATE_ADD(NOW(), INTERVAL 10 DAY), 34, 398, 0, NULL, NULL),
(3, 'STANDARD', 'ACTIVE',   DATE_SUB(NOW(), INTERVAL 40 DAY), DATE_ADD(NOW(), INTERVAL 20 DAY), 12, 148, 0, NULL, NULL),
(4, 'STANDARD', 'ACTIVE',   DATE_SUB(NOW(), INTERVAL 35 DAY), DATE_SUB(NOW(), INTERVAL 5 DAY),   6,  74, 0, NULL, NULL),
(5, NULL,       'INACTIVE', NULL, NULL, 0, 0, 0, NULL, NULL),
(6, 'ELITE',    'ACTIVE',   DATE_SUB(NOW(), INTERVAL 30 DAY), DATE_ADD(NOW(), INTERVAL 25 DAY),  9, 317, 1, 'Unpaid locker fees', DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO refunds (user_id, order_id, reason, order_total, image_url, status, admin_note, created_at, resolved_at) VALUES
(2, 7, 'Order was cancelled but my card was still charged. Please refund the full amount.', 28148.88, NULL, 'APPROVED', 'Refund will be credited within 3-5 business days.', DATE_SUB(NOW(), INTERVAL 49 DAY), DATE_SUB(NOW(), INTERVAL 47 DAY)),
(3, 3, 'One of the resistance bands arrived torn along the seam.', 5434.61, NULL, 'PENDING', NULL, DATE_SUB(NOW(), INTERVAL 2 DAY), NULL);

INSERT INTO facility_reports (user_id, category, location, description, image_url, status, admin_note, created_at, resolved_at) VALUES
(2, 'EQUIPMENT',   'Cable station #2', 'The cable on the lat pulldown is fraying near the pulley. Looks unsafe.', NULL, 'RESOLVED', 'Replaced the broken cable.', DATE_SUB(NOW(), INTERVAL 9 DAY), DATE_SUB(NOW(), INTERVAL 7 DAY)),
(3, 'CLEANLINESS', 'Locker room B',    'Shower drain in stall 3 is clogged and water pools on the floor.', NULL, 'OPEN', NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);

INSERT INTO contact_messages (user_id, name, email, message, status, admin_note, is_security_alert, created_at) VALUES
(2,    'Maria Santos', 'maria.santos@gmail.com', 'I want to inquire about bringing a guest on weekends. Is that included in Elite?', 'READ', 'Yes — Elite includes 2 guest passes per month.', 0, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(NULL, 'Paolo Lim',    'paolo.lim@yahoo.com',    'Do you offer corporate packages for a team of 15 people?', 'UNREAD', NULL, 0, DATE_SUB(NOW(), INTERVAL 6 HOUR));

INSERT INTO notifications (user_id, type, title, description, link, is_read, created_at) VALUES
(2, 'ORDER',      '🚚 Order #2 — SHIPPED',              'Your order is on its way! (Updated by Admin)',                       'member-orders.php',  0, DATE_SUB(NOW(), INTERVAL 18 DAY)),
(2, 'MESSAGE',    '💬 Admin replied to your message',   'Re: "I want to inquire about bringing a guest…" — Yes — Elite includes 2 guest passes per month.', 'contact.php', 0, DATE_SUB(NOW(), INTERVAL 3 DAY)),
(2, 'REPORT',     '🔧 Facility Report — Resolved',      '✅ Your facility report has been resolved. Note: Replaced the broken cable.', 'member-reports.php', 1, DATE_SUB(NOW(), INTERVAL 7 DAY)),
(2, 'REFUND',     '💰 Refund #1 — APPROVED',            '✅ Your refund has been approved. Note: Refund will be credited within 3-5 business days.', 'member-refunds.php', 1, DATE_SUB(NOW(), INTERVAL 47 DAY)),
(6, 'MEMBERSHIP', '🏋️ Membership SUSPENDED',            '🔴 Your membership has been suspended.',                             'membership.php',     0, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO audit_logs (admin_id, action, description, created_at) VALUES
(1, 'PRODUCT_CREATED',      'Created product: Adjustable Dumbbell Set (id=1)',   DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'PRODUCT_CREATED',      'Created product: Olympic Barbell 20kg (id=2)',      DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'PRODUCT_CREATED',      'Created product: Treadmill Pro X3 (id=4)',          DATE_SUB(NOW(), INTERVAL 110 DAY)),
(1, 'VOUCHER_CREATED',      'Created voucher: WELCOME10 (10% off, max ₱500)',    DATE_SUB(NOW(), INTERVAL 60 DAY)),
(1, 'VOUCHER_CREATED',      'Created voucher: FLAT500 (₱500 fixed off ₱5000+)',  DATE_SUB(NOW(), INTERVAL 30 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #7 status changed to CANCELLED',              DATE_SUB(NOW(), INTERVAL 49 DAY)),
(1, 'REFUND_APPROVED',      'Refund #1 for Order #7 approved',                   DATE_SUB(NOW(), INTERVAL 47 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #2 status changed to SHIPPED',                DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1, 'MEMBERSHIP_SUSPENDED', 'Suspended membership for Chloe Villanueva: Unpaid locker fees', DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ============================================================
-- Done. Quick checks:
--   SELECT id, full_name, email, role FROM users;
--   SELECT id, user_id, status, total_amount FROM orders;
-- ============================================================
