-- Create or update admin user
-- Email:    admin@gmail.com
-- Password: password123

INSERT INTO users (full_name, email, password, phone, role, discount_type, created_at)
VALUES (
  'Admin',
  'admin@gmail.com',
  '$2b$10$TNBhJ6npFYSbxv.7HZJqIufx3iloD0ysPD1VNXCEo9NW2EGjH7TWO',
  '',
  'ADMIN',
  'NONE',
  NOW()
)
ON DUPLICATE KEY UPDATE
  full_name = VALUES(full_name),
  password = VALUES(password),
  role = 'ADMIN';
