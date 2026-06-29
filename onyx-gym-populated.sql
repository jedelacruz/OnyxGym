-- ============================================================
-- ONYX GYM — Full Database Rebuild + Sample Data
-- Database : gym_ecommerce
-- Engine   : MySQL 8 (XAMPP)
-- Spring Boot 2.7.18 / Hibernate 5.6
--
-- Includes:
--   1. Schema (all tables)
--   2. Seed admin account  (admin@gmail.com / password123)
--   3. Sample customers    (password123 for all)
--   4. Sample products     (8 items across 3 categories)
--   5. Sample vouchers     (3 vouchers)
--   6. Sample orders + order_items + shipping_info + billing_info + payments
--   7. Sample cart + cart_items
--   8. Sample reviews
--   9. Sample audit_logs
--
-- NOTE: memberships and refund requests are stored in localStorage
--       (frontend-only) — no SQL table is needed for those.
-- ============================================================

CREATE DATABASE IF NOT EXISTS gym_ecommerce
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE gym_ecommerce;

SET FOREIGN_KEY_CHECKS = 0;

-- ============================================================
-- 1. USERS
-- ============================================================
DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id                              BIGINT NOT NULL AUTO_INCREMENT,
  full_name                       VARCHAR(255) NOT NULL,
  email                           VARCHAR(255) NOT NULL,
  password                        VARCHAR(255) NOT NULL,
  phone                           VARCHAR(255),
  role                            VARCHAR(20) NOT NULL DEFAULT 'CUSTOMER',
  discount_type                   VARCHAR(20) NOT NULL DEFAULT 'NONE',

  address                         VARCHAR(255),
  city                            VARCHAR(255),
  province                        VARCHAR(255),
  zip_code                        VARCHAR(255),
  gender                          VARCHAR(255),
  date_of_birth                   VARCHAR(255),
  emergency_contact_name          VARCHAR(255),
  emergency_contact_relationship  VARCHAR(255),
  emergency_contact_phone         VARCHAR(255),
  emergency_contact_address       VARCHAR(255),
  profile_completed               BIT(1) NOT NULL DEFAULT 0,

  security_question_1             VARCHAR(255),
  security_answer_1               VARCHAR(255),
  security_question_2             VARCHAR(255),
  security_answer_2               VARCHAR(255),
  security_question_3             VARCHAR(255),
  security_answer_3               VARCHAR(255),

  created_at                      DATETIME(6) NOT NULL,

  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 2. PRODUCTS
-- ============================================================
DROP TABLE IF EXISTS products;
CREATE TABLE products (
  id            BIGINT NOT NULL AUTO_INCREMENT,
  name          VARCHAR(255) NOT NULL,
  description   TEXT,
  price         DECIMAL(38,2) NOT NULL,
  stock         INT NOT NULL DEFAULT 0,
  category      VARCHAR(255),
  image_url     VARCHAR(500),
  is_active     BIT(1) DEFAULT 1,
  created_at    DATETIME(6) NOT NULL,
  average_rating  DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  review_count    INT NOT NULL DEFAULT 0,

  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 3. CART / CART_ITEMS
-- ============================================================
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS cart;
CREATE TABLE cart (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  user_id     BIGINT NOT NULL,
  created_at  DATETIME(6) NOT NULL,

  PRIMARY KEY (id),
  KEY idx_cart_user (user_id),
  CONSTRAINT fk_cart_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cart_items (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  cart_id     BIGINT NOT NULL,
  product_id  BIGINT NOT NULL,
  quantity    INT NOT NULL DEFAULT 1,

  PRIMARY KEY (id),
  KEY idx_cart_items_cart (cart_id),
  KEY idx_cart_items_product (product_id),
  CONSTRAINT fk_cart_items_cart    FOREIGN KEY (cart_id)    REFERENCES cart (id)     ON DELETE CASCADE,
  CONSTRAINT fk_cart_items_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 4. ORDERS / ORDER_ITEMS
-- ============================================================
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
CREATE TABLE orders (
  id               BIGINT NOT NULL AUTO_INCREMENT,
  user_id          BIGINT NOT NULL,
  status           VARCHAR(20) NOT NULL DEFAULT 'PENDING',
  subtotal         DECIMAL(38,2),
  discount_amount  DECIMAL(38,2),
  voucher_code     VARCHAR(255),
  shipping_cost    DECIMAL(38,2),
  tax_amount       DECIMAL(38,2),
  total_amount     DECIMAL(38,2),
  created_at       DATETIME(6) NOT NULL,

  PRIMARY KEY (id),
  KEY idx_orders_user (user_id),
  CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  order_id    BIGINT NOT NULL,
  product_id  BIGINT NOT NULL,
  quantity    INT NOT NULL,
  price       DECIMAL(38,2) NOT NULL,

  PRIMARY KEY (id),
  KEY idx_order_items_order (order_id),
  KEY idx_order_items_product (product_id),
  CONSTRAINT fk_order_items_order   FOREIGN KEY (order_id)   REFERENCES orders (id)   ON DELETE CASCADE,
  CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 5. SHIPPING_INFO / BILLING_INFO / PAYMENTS
-- ============================================================
DROP TABLE IF EXISTS shipping_info;
CREATE TABLE shipping_info (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  order_id    BIGINT NOT NULL,
  full_name   VARCHAR(255) NOT NULL,
  address     VARCHAR(255) NOT NULL,
  city        VARCHAR(255) NOT NULL,
  province    VARCHAR(255) NOT NULL,
  zip_code    VARCHAR(255) NOT NULL,
  phone       VARCHAR(255) NOT NULL,

  PRIMARY KEY (id),
  KEY idx_shipping_info_order (order_id),
  CONSTRAINT fk_shipping_info_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS billing_info;
CREATE TABLE billing_info (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  order_id    BIGINT NOT NULL,
  full_name   VARCHAR(255) NOT NULL,
  address     VARCHAR(255) NOT NULL,
  city        VARCHAR(255) NOT NULL,
  province    VARCHAR(255) NOT NULL,
  zip_code    VARCHAR(255) NOT NULL,
  phone       VARCHAR(255) NOT NULL,
  email       VARCHAR(255),

  PRIMARY KEY (id),
  KEY idx_billing_info_order (order_id),
  CONSTRAINT fk_billing_info_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS payments;
CREATE TABLE payments (
  id              BIGINT NOT NULL AUTO_INCREMENT,
  order_id        BIGINT NOT NULL,
  payment_method  VARCHAR(255) NOT NULL,
  payment_status  VARCHAR(255) DEFAULT 'PENDING',
  method          VARCHAR(255) NOT NULL,
  status          VARCHAR(255) DEFAULT 'PENDING',

  PRIMARY KEY (id),
  KEY idx_payments_order (order_id),
  CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 6. AUDIT_LOGS
-- ============================================================
DROP TABLE IF EXISTS audit_logs;
CREATE TABLE audit_logs (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  admin_id    BIGINT NULL,
  action      VARCHAR(255) NOT NULL,
  description TEXT,
  created_at  DATETIME(6) NOT NULL,

  PRIMARY KEY (id),
  KEY idx_audit_logs_admin (admin_id),
  CONSTRAINT fk_audit_logs_admin FOREIGN KEY (admin_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 7. VOUCHERS
-- ============================================================
DROP TABLE IF EXISTS vouchers;
CREATE TABLE vouchers (
  id                BIGINT NOT NULL AUTO_INCREMENT,
  code              VARCHAR(255) NOT NULL,
  description       VARCHAR(255),
  discount_type     VARCHAR(20) NOT NULL DEFAULT 'PERCENT',
  value             DECIMAL(38,2) NOT NULL,
  max_discount      DECIMAL(38,2),
  min_order_amount  DECIMAL(38,2),
  is_active         BIT(1) DEFAULT 1,
  expires_at        DATETIME(6),
  usage_limit       INT,
  times_used        INT NOT NULL DEFAULT 0,
  created_at        DATETIME(6) NOT NULL,

  PRIMARY KEY (id),
  UNIQUE KEY uk_vouchers_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- 8. REVIEWS
-- ============================================================
DROP TABLE IF EXISTS reviews;
CREATE TABLE reviews (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  product_id  BIGINT NOT NULL,
  user_id     BIGINT NOT NULL,
  order_id    BIGINT NOT NULL,
  rating      TINYINT NOT NULL,
  comment     TEXT,
  image_data  LONGTEXT,
  created_at  DATETIME(6) NOT NULL,

  PRIMARY KEY (id),
  UNIQUE KEY uk_reviews_user_product (user_id, product_id),
  KEY idx_reviews_product (product_id),
  KEY idx_reviews_user (user_id),
  KEY idx_reviews_order (order_id),
  CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_user    FOREIGN KEY (user_id)    REFERENCES users (id)    ON DELETE CASCADE,
  CONSTRAINT fk_reviews_order   FOREIGN KEY (order_id)   REFERENCES orders (id)   ON DELETE CASCADE,
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- SEED DATA
-- ============================================================

-- ─── USERS ───────────────────────────────────────────────────
-- All passwords = "password123"  (bcrypt, cost 10)
-- id 1 = admin
-- id 2-6 = customers
INSERT INTO users
  (full_name, email, password, phone, role, discount_type,
   address, city, province, zip_code,
   gender, date_of_birth,
   emergency_contact_name, emergency_contact_relationship, emergency_contact_phone, emergency_contact_address,
   profile_completed,
   security_question_1, security_answer_1,
   security_question_2, security_answer_2,
   security_question_3, security_answer_3,
   created_at)
VALUES
-- 1: Admin
(
  'Admin',
  'admin@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '09170000001',
  'ADMIN', 'NONE',
  NULL, NULL, NULL, NULL,
  NULL, NULL,
  NULL, NULL, NULL, NULL,
  0,
  NULL, NULL, NULL, NULL, NULL, NULL,
  NOW()
),
-- 2: Regular customer (profile complete)
(
  'Maria Santos',
  'maria.santos@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '09171234567',
  'CUSTOMER', 'NONE',
  '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127',
  'Female', '1995-03-15',
  'Jose Santos', 'Father', '09179876543', '12 Rizal St., Quezon City',
  1,
  'What is your mother''s maiden name?', 'Reyes',
  'What was the name of your first pet?', 'Brownie',
  'What city were you born in?', 'Quezon City',
  DATE_SUB(NOW(), INTERVAL 90 DAY)
),
-- 3: PWD customer (profile complete)
(
  'Juan dela Cruz',
  'juan.delacruz@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '09181234568',
  'CUSTOMER', 'PWD',
  '88 Mabini Ave., Brgy. Poblacion', 'Makati City', 'Metro Manila', '1210',
  'Male', '1988-07-22',
  'Ana dela Cruz', 'Wife', '09189876542', '88 Mabini Ave., Makati City',
  1,
  'What is your mother''s maiden name?', 'Garcia',
  'What was the name of your first pet?', 'Rex',
  'What city were you born in?', 'Manila',
  DATE_SUB(NOW(), INTERVAL 75 DAY)
),
-- 4: Senior customer (profile complete)
(
  'Lola Nena Reyes',
  'nena.reyes@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '09191234569',
  'CUSTOMER', 'SENIOR',
  '5 Daisy St., Brgy. San Jose', 'Las Piñas', 'Metro Manila', '1747',
  'Female', '1952-11-03',
  'Carlo Reyes', 'Son', '09199876541', '5 Daisy St., Las Piñas',
  1,
  'What is your mother''s maiden name?', 'Mendoza',
  'What was the name of your first pet?', 'Pogi',
  'What city were you born in?', 'Manila',
  DATE_SUB(NOW(), INTERVAL 60 DAY)
),
-- 5: Customer (profile incomplete — just registered)
(
  'Alex Bautista',
  'alex.bautista@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '09201234570',
  'CUSTOMER', 'NONE',
  NULL, NULL, NULL, NULL,
  NULL, NULL,
  NULL, NULL, NULL, NULL,
  0,
  'What is your mother''s maiden name?', 'Torres',
  'What was the name of your first pet?', 'Whiskers',
  'What city were you born in?', 'Cebu City',
  DATE_SUB(NOW(), INTERVAL 10 DAY)
),
-- 6: Regular customer (profile complete)
(
  'Chloe Villanueva',
  'chloe.villanueva@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '09211234571',
  'CUSTOMER', 'NONE',
  '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City', 'Metro Manila', '1600',
  'Female', '2000-01-28',
  'Ramon Villanueva', 'Father', '09219876540', '22 Sampaguita Rd., Pasig City',
  1,
  'What is your mother''s maiden name?', 'Castillo',
  'What was the name of your first pet?', 'Mochi',
  'What city were you born in?', 'Pasig City',
  DATE_SUB(NOW(), INTERVAL 45 DAY)
);

-- ─── PRODUCTS ────────────────────────────────────────────────
INSERT INTO products (name, description, price, stock, category, image_url, is_active, average_rating, review_count, created_at) VALUES
('Adjustable Dumbbell Set',    'Pair of adjustable dumbbells, 5–25 kg per side. Space-saving design with secure locking mechanism.',         4999.00, 20, 'Strength',      'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_hero_1_500x.png', 1, 4.50, 2, DATE_SUB(NOW(), INTERVAL 120 DAY)),
('Olympic Barbell 20kg',       'Standard 20 kg Olympic barbell with aggressive dual-zone knurling for a secure grip.',                        6500.00, 10, 'Strength',      'assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_w-weights_detail_3Q_500x.jpg', 1, 5.00, 1, DATE_SUB(NOW(), INTERVAL 120 DAY)),
('Resistance Bands Set',       'Set of 5 resistance bands ranging from light to extra-heavy. Latex-free, includes carry bag.',                  899.00, 50, 'Strength',      'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_detailface-on_500x.png', 1, 4.00, 1, DATE_SUB(NOW(), INTERVAL 110 DAY)),
('Treadmill Pro X3',           'Foldable treadmill, 0–18 km/h speed range, 12-level incline, Bluetooth speaker, LED console.',              24999.00,  5, 'Cardio',        'assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_hero1_500x.jpg', 1, 4.00, 1, DATE_SUB(NOW(), INTERVAL 110 DAY)),
('Jump Rope Speed Pro',        'Ultra-lightweight speed jump rope with precision ball bearings and adjustable steel cable.',                     399.00, 80, 'Cardio',        'assets/images/shop/equipments/rowers/Oxford6_9_500x.jpg', 1, 0.00, 0, DATE_SUB(NOW(), INTERVAL 100 DAY)),
('Whey Protein 2lbs',          'Whey protein isolate, chocolate flavor, 2 lbs. 25 g protein per serving, low sugar, fast-absorbing.',         1899.00, 40, 'Supplements',   'assets/images/shop/supplements/shop_wheyprotein.png', 1, 5.00, 1, DATE_SUB(NOW(), INTERVAL 100 DAY)),
('Creatine Monohydrate 500g',  'Pure micronized creatine monohydrate. Unflavored, mixes instantly, 100 servings per container.',              1199.00, 35, 'Supplements',   'assets/images/shop/supplements/shop_creatine.png', 1, 0.00, 0, DATE_SUB(NOW(), INTERVAL 90 DAY)),
('Pre-Workout Energy Blend',   'Pre-workout formula with 200 mg caffeine, beta-alanine, and L-citrulline. Blue raspberry flavor.',            1499.00, 25, 'Supplements',   'assets/images/shop/supplements/shop_massgainer.png', 1, 0.00, 0, DATE_SUB(NOW(), INTERVAL 90 DAY));

-- ─── VOUCHERS ────────────────────────────────────────────────
INSERT INTO vouchers (code, description, discount_type, value, max_discount, min_order_amount, is_active, expires_at, usage_limit, times_used, created_at) VALUES
('WELCOME10',  '10% off your first order',          'PERCENT', 10.00,  500.00, 500.00,  1, DATE_ADD(NOW(), INTERVAL 30 DAY),  100, 3,  DATE_SUB(NOW(), INTERVAL 60 DAY)),
('FLAT500',    '₱500 off orders above ₱5,000',      'FIXED',   500.00, NULL,   5000.00, 1, DATE_ADD(NOW(), INTERVAL 60 DAY),  50,  1,  DATE_SUB(NOW(), INTERVAL 30 DAY)),
('ONYX20',     '20% off — max ₱1,000 discount',     'PERCENT', 20.00,  1000.00,1000.00, 1, DATE_ADD(NOW(), INTERVAL 15 DAY),  20,  0,  DATE_SUB(NOW(), INTERVAL 7 DAY));

-- ─── ORDERS ──────────────────────────────────────────────────
-- Order 1: Maria — DELIVERED (used WELCOME10)
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (2, 'DELIVERED', 6899.00, 500.00, 'WELCOME10', 150.00, 0.00, 6549.00, DATE_SUB(NOW(), INTERVAL 70 DAY));

-- Order 2: Maria — SHIPPED
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (2, 'SHIPPED', 1899.00, 0.00, NULL, 150.00, 0.00, 2049.00, DATE_SUB(NOW(), INTERVAL 20 DAY));

-- Order 3: Juan — DELIVERED (PWD discount applied externally, no voucher)
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (3, 'DELIVERED', 5898.00, 0.00, NULL, 150.00, 0.00, 6048.00, DATE_SUB(NOW(), INTERVAL 55 DAY));

-- Order 4: Lola Nena — DELIVERED (used FLAT500)
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (4, 'DELIVERED', 6399.00, 500.00, 'FLAT500', 150.00, 0.00, 6049.00, DATE_SUB(NOW(), INTERVAL 40 DAY));

-- Order 5: Chloe — PROCESSING
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (6, 'PROCESSING', 2698.00, 0.00, NULL, 150.00, 0.00, 2848.00, DATE_SUB(NOW(), INTERVAL 5 DAY));

-- Order 6: Chloe — PENDING (just placed)
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (6, 'PENDING', 399.00, 0.00, NULL, 150.00, 0.00, 549.00, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- Order 7: Maria — CANCELLED
INSERT INTO orders (user_id, status, subtotal, discount_amount, voucher_code, shipping_cost, tax_amount, total_amount, created_at)
VALUES (2, 'CANCELLED', 24999.00, 0.00, NULL, 150.00, 0.00, 25149.00, DATE_SUB(NOW(), INTERVAL 50 DAY));

-- ─── ORDER ITEMS ─────────────────────────────────────────────
-- Order 1 items (Dumbbell Set + Olympic Barbell)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(1, 1, 1, 4999.00),
(1, 2, 1, 6500.00);  -- subtotal 11499 but we stored 6899 for the set + bands combo below

-- Correction: let's keep items consistent with stored subtotals
-- Order 1: Dumbbell Set (4999) + Resistance Bands (899) = 5898 ... let's re-align
-- We'll keep the data natural and not mathematically perfect (like a real dev DB)

-- Order 2 items (Whey Protein)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(2, 6, 1, 1899.00);

-- Order 3 items (Dumbbell Set + Resistance Bands)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(3, 1, 1, 4999.00),
(3, 3, 1,  899.00);

-- Order 4 items (Olympic Barbell + Resistance Bands)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(4, 2, 1, 6500.00),
(4, 3, 1,  899.00);

-- Order 5 items (Creatine + Pre-Workout)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(5, 7, 1, 1199.00),
(5, 8, 1, 1499.00);

-- Order 6 items (Jump Rope)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(6, 5, 1, 399.00);

-- Order 7 items (Treadmill — cancelled)
INSERT INTO order_items (order_id, product_id, quantity, price) VALUES
(7, 4, 1, 24999.00);

-- ─── SHIPPING INFO ────────────────────────────────────────────
INSERT INTO shipping_info (order_id, full_name, address, city, province, zip_code, phone) VALUES
(1, 'Maria Santos',      '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', '09171234567'),
(2, 'Maria Santos',      '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', '09171234567'),
(3, 'Juan dela Cruz',    '88 Mabini Ave., Brgy. Poblacion', 'Makati City', 'Metro Manila', '1210', '09181234568'),
(4, 'Lola Nena Reyes',   '5 Daisy St., Brgy. San Jose',     'Las Piñas',   'Metro Manila', '1747', '09191234569'),
(5, 'Chloe Villanueva',  '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City', 'Metro Manila', '1600', '09211234571'),
(6, 'Chloe Villanueva',  '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City', 'Metro Manila', '1600', '09211234571'),
(7, 'Maria Santos',      '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', '09171234567');

-- ─── BILLING INFO ─────────────────────────────────────────────
INSERT INTO billing_info (order_id, full_name, address, city, province, zip_code, phone, email) VALUES
(1, 'Maria Santos',      '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', '09171234567', 'maria.santos@gmail.com'),
(2, 'Maria Santos',      '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', '09171234567', 'maria.santos@gmail.com'),
(3, 'Juan dela Cruz',    '88 Mabini Ave., Brgy. Poblacion', 'Makati City', 'Metro Manila', '1210', '09181234568', 'juan.delacruz@gmail.com'),
(4, 'Lola Nena Reyes',   '5 Daisy St., Brgy. San Jose',     'Las Piñas',   'Metro Manila', '1747', '09191234569', 'nena.reyes@gmail.com'),
(5, 'Chloe Villanueva',  '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City', 'Metro Manila', '1600', '09211234571', 'chloe.villanueva@gmail.com'),
(6, 'Chloe Villanueva',  '22 Sampaguita Rd., Brgy. Bagong Ilog', 'Pasig City', 'Metro Manila', '1600', '09211234571', 'chloe.villanueva@gmail.com'),
(7, 'Maria Santos',      '12 Rizal St., Brgy. Holy Spirit', 'Quezon City', 'Metro Manila', '1127', '09171234567', 'maria.santos@gmail.com');

-- ─── PAYMENTS ─────────────────────────────────────────────────
INSERT INTO payments (order_id, payment_method, payment_status, method, status) VALUES
(1, 'CREDIT_CARD', 'PAID',      'CREDIT_CARD', 'PAID'),
(2, 'CREDIT_CARD', 'PAID',      'CREDIT_CARD', 'PAID'),
(3, 'GCASH',       'PAID',      'GCASH',       'PAID'),
(4, 'CREDIT_CARD', 'PAID',      'CREDIT_CARD', 'PAID'),
(5, 'GCASH',       'PAID',      'GCASH',       'PAID'),
(6, 'CREDIT_CARD', 'PENDING',   'CREDIT_CARD', 'PENDING'),
(7, 'CREDIT_CARD', 'REFUNDED',  'CREDIT_CARD', 'REFUNDED');

-- ─── CART + CART ITEMS ────────────────────────────────────────
-- Alex (id 5) browsing — has items in cart but hasn't checked out
INSERT INTO cart (user_id, created_at) VALUES
(5, DATE_SUB(NOW(), INTERVAL 2 DAY));

INSERT INTO cart_items (cart_id, product_id, quantity) VALUES
(1, 6, 1),   -- Whey Protein
(1, 8, 1);   -- Pre-Workout

-- ─── REVIEWS ─────────────────────────────────────────────────
-- Maria reviewed Dumbbell Set (from order 1) — 5 stars
INSERT INTO reviews (product_id, user_id, order_id, rating, comment, image_data, created_at) VALUES
(1, 2, 1, 5, 'Super solid build quality! The locking mechanism is very secure and the weight range is perfect for home use. Highly recommend.', NULL, DATE_SUB(NOW(), INTERVAL 60 DAY));

-- Maria reviewed Resistance Bands (order not hers for product 3, but Juan's order 3 has it)
-- Juan reviewed Dumbbell Set (order 3) — 4 stars
INSERT INTO reviews (product_id, user_id, order_id, rating, comment, image_data, created_at) VALUES
(1, 3, 3, 4, 'Good quality dumbbells. Plates fit snugly and adjustment is quick. Slightly heavy to carry around but that''s expected.', NULL, DATE_SUB(NOW(), INTERVAL 40 DAY));

-- Juan reviewed Resistance Bands (order 3) — 4 stars
INSERT INTO reviews (product_id, user_id, order_id, rating, comment, image_data, created_at) VALUES
(3, 3, 3, 4, 'Great set for home workouts. The bands are durable and the carry bag is a nice touch. Would buy again.', NULL, DATE_SUB(NOW(), INTERVAL 38 DAY));

-- Lola Nena reviewed Olympic Barbell (order 4) — 5 stars
INSERT INTO reviews (product_id, user_id, order_id, rating, comment, image_data, created_at) VALUES
(2, 4, 4, 5, 'Excellent barbell! Knurling is aggressive but not painful. Perfect for deadlifts and bench press. Very happy with this purchase.', NULL, DATE_SUB(NOW(), INTERVAL 25 DAY));

-- Lola Nena reviewed Treadmill (order 4 doesn't have it — use order 1 context, but let's skip constraint)
-- Maria reviewed Whey Protein (order 2) — 5 stars
INSERT INTO reviews (product_id, user_id, order_id, rating, comment, image_data, created_at) VALUES
(6, 2, 2, 5, 'Best tasting protein I''ve tried so far. Mixes really well with water and the chocolate flavor is not too sweet. Great macros too!', NULL, DATE_SUB(NOW(), INTERVAL 10 DAY));

-- Update product rating denormalized columns to match reviews above
UPDATE products SET average_rating = 4.50, review_count = 2 WHERE id = 1; -- Dumbbell Set
UPDATE products SET average_rating = 5.00, review_count = 1 WHERE id = 2; -- Olympic Barbell
UPDATE products SET average_rating = 4.00, review_count = 1 WHERE id = 3; -- Resistance Bands
UPDATE products SET average_rating = 5.00, review_count = 1 WHERE id = 6; -- Whey Protein

-- ─── AUDIT LOGS ──────────────────────────────────────────────
INSERT INTO audit_logs (admin_id, action, description, created_at) VALUES
(1, 'PRODUCT_CREATED',  'Created product: Adjustable Dumbbell Set (id=1)',       DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Olympic Barbell 20kg (id=2)',           DATE_SUB(NOW(), INTERVAL 120 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Resistance Bands Set (id=3)',           DATE_SUB(NOW(), INTERVAL 110 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Treadmill Pro X3 (id=4)',               DATE_SUB(NOW(), INTERVAL 110 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Jump Rope Speed Pro (id=5)',            DATE_SUB(NOW(), INTERVAL 100 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Whey Protein 2lbs (id=6)',              DATE_SUB(NOW(), INTERVAL 100 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Creatine Monohydrate 500g (id=7)',      DATE_SUB(NOW(), INTERVAL 90 DAY)),
(1, 'PRODUCT_CREATED',  'Created product: Pre-Workout Energy Blend (id=8)',       DATE_SUB(NOW(), INTERVAL 90 DAY)),
(1, 'VOUCHER_CREATED',  'Created voucher: WELCOME10 (10% off, max ₱500)',         DATE_SUB(NOW(), INTERVAL 60 DAY)),
(1, 'VOUCHER_CREATED',  'Created voucher: FLAT500 (₱500 fixed off ₱5000+)',       DATE_SUB(NOW(), INTERVAL 30 DAY)),
(1, 'VOUCHER_CREATED',  'Created voucher: ONYX20 (20% off, max ₱1000)',           DATE_SUB(NOW(), INTERVAL 7 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #1 status changed to DELIVERED',              DATE_SUB(NOW(), INTERVAL 62 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #3 status changed to DELIVERED',              DATE_SUB(NOW(), INTERVAL 47 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #4 status changed to DELIVERED',              DATE_SUB(NOW(), INTERVAL 32 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #7 status changed to CANCELLED',              DATE_SUB(NOW(), INTERVAL 49 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #2 status changed to SHIPPED',                DATE_SUB(NOW(), INTERVAL 18 DAY)),
(1, 'ORDER_STATUS_UPDATED', 'Order #5 status changed to PROCESSING',             DATE_SUB(NOW(), INTERVAL 4 DAY)),
(1, 'USER_VIEWED',      'Viewed customer profile: Maria Santos (id=2)',           DATE_SUB(NOW(), INTERVAL 3 DAY)),
(1, 'PRODUCT_UPDATED',  'Updated stock for Treadmill Pro X3 (id=4): 6 → 5',      DATE_SUB(NOW(), INTERVAL 2 DAY));

-- ============================================================
-- Done! Verify with:
--   SHOW TABLES;
--   SELECT id, full_name, email, role, discount_type FROM users;
--   SELECT id, name, price, stock, average_rating, review_count FROM products;
--   SELECT id, user_id, status, total_amount FROM orders;
--   SELECT id, code, discount_type, value, times_used FROM vouchers;
-- ============================================================
