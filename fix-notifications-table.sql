-- ============================================================
-- ONYX GYM — Fix: notifications table missing / not created
--
-- Why: sql/notifications.sql assumed Hibernate's
-- spring.jpa.hibernate.ddl-auto=update would auto-create this
-- table on first backend startup. onyx-gym-populated.sql (the
-- full rebuild script) was written before notifications existed
-- and does NOT create this table at all.
--
-- If the database was ever reset/rebuilt using
-- onyx-gym-populated.sql, the `notifications` table is simply
-- missing — every call to /api/notifications/** then fails
-- (500 on GET, and POST silently fails since the frontend's
-- pushNotification() swallows errors), which looks exactly like
-- "notifications don't work for users."
--
-- This script creates the table explicitly so it no longer
-- depends on Hibernate auto-DDL. Safe to re-run — it only
-- creates the table if it doesn't already exist, so it will
-- NOT wipe any notifications that already exist.
-- ============================================================

USE gym_ecommerce;

CREATE TABLE IF NOT EXISTS notifications (
  id          BIGINT NOT NULL AUTO_INCREMENT,
  user_id     BIGINT NOT NULL,
  type        VARCHAR(20) NOT NULL,
  title       VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  link        VARCHAR(255),
  is_read     BIT(1) NOT NULL DEFAULT 0,
  created_at  DATETIME(6) NOT NULL,
  meta        TEXT,

  PRIMARY KEY (id),
  KEY idx_notifications_user (user_id),
  KEY idx_notifications_user_unread (user_id, is_read),
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Quick sanity check — run this after to confirm it exists and
-- see the row count:
-- SELECT COUNT(*) AS notification_count FROM notifications;

-- Optional: verify the table structure matches what the backend expects:
-- DESCRIBE notifications;
