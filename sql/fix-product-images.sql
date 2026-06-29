-- ============================================================
-- ONYX GYM — Backfill missing product images
--
-- Why: onyx-gym-populated.sql originally inserted every product
-- with image_url = '' (empty string), so the shop page had nothing
-- to render. That seed file is now fixed for future resets, but if
-- your database already has these 8 products from before, run this
-- script once against your EXISTING database to patch them in place
-- without re-seeding everything else.
--
-- Safe to re-run — it matches by product name and is idempotent.
-- ============================================================

USE gym_ecommerce;

UPDATE products SET image_url = 'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_hero_1_500x.png' WHERE name = 'Adjustable Dumbbell Set';
UPDATE products SET image_url = 'assets/images/shop/equipments/half_rack/HZ24_HHR50_half_rack_w-weights_detail_3Q_500x.jpg' WHERE name = 'Olympic Barbell 20kg';
UPDATE products SET image_url = 'assets/images/shop/equipments/adjustable_dumbell/HZ23_ADJ-DUMBBELL_detailface-on_500x.png' WHERE name = 'Resistance Bands Set';
UPDATE products SET image_url = 'assets/images/shop/equipments/treadmill/HZ21_7.0AT_studio_hero1_500x.jpg' WHERE name = 'Treadmill Pro X3';
UPDATE products SET image_url = 'assets/images/shop/equipments/rowers/Oxford6_9_500x.jpg' WHERE name = 'Jump Rope Speed Pro';
UPDATE products SET image_url = 'assets/images/shop/supplements/shop_wheyprotein.png' WHERE name = 'Whey Protein 2lbs';
UPDATE products SET image_url = 'assets/images/shop/supplements/shop_creatine.png' WHERE name = 'Creatine Monohydrate 500g';
UPDATE products SET image_url = 'assets/images/shop/supplements/shop_massgainer.png' WHERE name = 'Pre-Workout Energy Blend';

-- Verify:
-- SELECT id, name, image_url FROM products;
