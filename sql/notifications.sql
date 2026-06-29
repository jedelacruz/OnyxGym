-- ============================================================
-- ONYX GYM — Notifications System
-- Database : gym_ecommerce
-- Engine   : MySQL 8 (XAMPP)
--
-- STATUS: Implemented. The `notifications` table is created
-- automatically by Hibernate (spring.jpa.hibernate.ddl-auto=update)
-- from backend/.../model/Notification.java the first time the
-- Spring Boot app starts — you do NOT need to run a CREATE TABLE
-- for it.
--
-- This file is now just optional SAMPLE SEED DATA so you have
-- something to look at in the bell dropdown without needing to
-- trigger real admin actions first. Run it AFTER the backend has
-- started at least once (so the table already exists).
-- ============================================================

USE gym_ecommerce;

-- ============================================================
-- SAMPLE SEED DATA
-- Shows what each notification type looks like.
-- Assumes user with id=2 exists (first customer).
-- `meta` is stored as a plain TEXT column holding a JSON string
-- (matches Notification.java — not a native MySQL JSON column).
-- ============================================================
INSERT INTO notifications (user_id, type, title, description, link, is_read, created_at, meta) VALUES
  (2, 'ORDER',
   '📋 Order #1 — PENDING',
   'Your order has been received. (Updated by Admin Juan)',
   'member-orders.html',
   0,
   NOW() - INTERVAL 3 HOUR,
   '{"orderId":1,"newStatus":"PENDING","adminName":"Admin Juan"}'),

  (2, 'ORDER',
   '⚙️ Order #1 — PROCESSING',
   'Your order is being prepared. (Updated by Admin Juan)',
   'member-orders.html',
   0,
   NOW() - INTERVAL 2 HOUR,
   '{"orderId":1,"newStatus":"PROCESSING","adminName":"Admin Juan"}'),

  (2, 'ORDER',
   '🚚 Order #1 — SHIPPED',
   'Your order is on its way!',
   'member-orders.html',
   0,
   NOW() - INTERVAL 1 HOUR,
   '{"orderId":1,"newStatus":"SHIPPED"}'),

  (2, 'MESSAGE',
   '💬 Admin replied to your message',
   'Re: "I want to inquire about gym membership…" — Thanks for reaching out! We will get back to you by Monday.',
   'contact.html',
   0,
   NOW() - INTERVAL 30 MINUTE,
   '{"adminName":"Admin Juan"}'),

  (2, 'REFUND',
   '✅ Refund #1 — APPROVED',
   'Your refund has been approved. Note: Refund will be credited within 3-5 business days.',
   'member-refunds.html',
   1,
   NOW() - INTERVAL 1 DAY,
   '{"refundId":"1","newStatus":"APPROVED"}'),

  (2, 'VOUCHER',
   '🎟️ Voucher Issued: ONYX10',
   'You\'ve received a 10% OFF discount voucher. Use it at checkout!',
   'shop.html',
   1,
   NOW() - INTERVAL 2 DAY,
   '{"voucherCode":"ONYX10"}'),

  (2, 'MEMBERSHIP',
   '🏋️ Membership ACTIVATED',
   '🟢 Your membership has been activated.',
   'membership.html',
   1,
   NOW() - INTERVAL 5 DAY,
   '{"action":"ACTIVATED"}'),

  (2, 'REPORT',
   '🔧 Facility Report — Resolved',
   '✅ Your facility report has been resolved. Note: Replaced the broken cable.',
   'member-reports.html',
   0,
   NOW() - INTERVAL 6 HOUR,
   '{"reportId":"report_1","newStatus":"RESOLVED"}');


-- ============================================================
-- USEFUL QUERIES
-- ============================================================

-- Get all unread notifications for a user (newest first):
-- SELECT * FROM notifications WHERE user_id = ? AND is_read = 0 ORDER BY created_at DESC;

-- Get paginated notifications for a user:
-- SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 20 OFFSET 0;

-- Mark all as read for a user:
-- UPDATE notifications SET is_read = 1 WHERE user_id = ?;

-- Mark single notification as read:
-- UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?;

-- Count unread (for badge):
-- SELECT COUNT(*) AS unread_count FROM notifications WHERE user_id = ? AND is_read = 0;

-- Delete a notification:
-- DELETE FROM notifications WHERE id = ? AND user_id = ?;

-- ============================================================
-- IMPLEMENTED — Spring Boot side
-- ============================================================
-- model/Notification.java          (entity, owns table creation)
-- model/NotificationType.java      (ORDER, MESSAGE, REFUND, VOUCHER, MEMBERSHIP, REPORT, SYSTEM)
-- repository/NotificationRepository.java
-- service/NotificationService.java
-- controller/NotificationController.java
-- dto/CreateNotificationRequest.java
--
-- Endpoints:
-- POST   /api/notifications                       → create (called internally by admin actions)
-- GET    /api/notifications/{userId}               → list (newest first)
-- GET    /api/notifications/{userId}/unread-count  → { count: N }
-- PATCH  /api/notifications/{id}/read?userId=...   → mark one read
-- PATCH  /api/notifications/{userId}/read-all      → mark all read
-- DELETE /api/notifications/{id}?userId=...        → delete one
--
-- The POST body looks like:
-- {
--   "userId": 2,
--   "type": "ORDER",
--   "title": "🚚 Order #5 — SHIPPED",
--   "description": "Your order is on its way!",
--   "link": "member-orders.html",
--   "meta": { "orderId": 5, "newStatus": "SHIPPED" }
-- }
--
-- Frontend (js/notifications.js) now calls these endpoints instead
-- of localStorage, so an admin action on one device/browser shows
-- up for the customer on a completely different one — which is the
-- whole point of this table existing.
