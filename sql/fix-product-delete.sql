-- ============================================================
-- ONYX GYM — Fix product deletion
--
-- Why: cart_items.product_id and order_items.product_id had no
-- ON DELETE rule, so MySQL defaulted to RESTRICT. Deleting any
-- product that was sitting in someone's cart (or had ever been
-- ordered) threw a raw foreign-key error, which the backend didn't
-- catch — Workbench/the admin panel just saw a 500.
--
-- Fix:
--   - cart_items  → ON DELETE CASCADE   (a cart referencing a
--     deleted product is meaningless, safe to drop those rows)
--   - order_items → stays RESTRICT (deliberately NOT changed here
--     — you should never be able to delete a product that appears
--     in a real order, that would corrupt order history/receipts).
--     Use the "Deactivate" status on a product instead if it has
--     order history and you want it off the storefront.
--
-- Safe to re-run.
-- ============================================================

USE gym_ecommerce;

ALTER TABLE cart_items DROP FOREIGN KEY fk_cart_items_product;
ALTER TABLE cart_items ADD CONSTRAINT fk_cart_items_product
  FOREIGN KEY (product_id) REFERENCES products (id) ON DELETE CASCADE;

-- Verify (should show CASCADE for cart_items, RESTRICT/NO ACTION for order_items):
-- SELECT table_name, constraint_name, delete_rule
-- FROM information_schema.referential_constraints
-- WHERE constraint_schema = 'gym_ecommerce'
--   AND referenced_table_name = 'products';
