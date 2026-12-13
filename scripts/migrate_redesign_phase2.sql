-- ============================================================
-- Redesign migration — PHASE 2
-- (sau khi đã RENAME bảng trùng tên legacy → *_legacy và schema:sync
--  đã tạo bảng mới: settings, users, comments, orders,
--  newsletter_subscribers)
-- Chạy: mysql -h127.0.0.1 -uroot -proot xanhvina < scripts/migrate_redesign_phase2.sql
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- ---------- settings ← settings_legacy (KV site) ----------
INSERT INTO settings (name, value, updated_at)
SELECT setting_name, setting_value, NOW() FROM settings_legacy;

-- settingshow (1 row, JSON) → key site_options
INSERT INTO settings (name, value, updated_at)
SELECT 'site_options', content, NOW() FROM settingshow WHERE id = 1;

-- banner_slider config (row id=1) → key slideshow
INSERT INTO settings (name, value, updated_at)
SELECT 'slideshow', config, NOW() FROM banner_slider WHERE id = 1;

-- static rows → key = inwhere (row không có inwhere → 'contact_page'),
-- value = JSON {name, content, …} (SiteContext::staticValue đọc JSON)
INSERT INTO settings (name, value, updated_at)
SELECT
  CASE WHEN inwhere IS NULL OR inwhere = '' THEN 'contact_page' ELSE inwhere END,
  JSON_OBJECT('name', name, 'content', content, 'thu_tu', thu_tu,
              'active', active, 'image', image, 'lang', lang),
  NOW()
FROM static;

-- static_text → key service_badges (JSON array [{name, sort_order}])
INSERT INTO settings (name, value, updated_at)
SELECT 'service_badges',
       JSON_ARRAYAGG(JSON_OBJECT('name', name, 'sort_order', thu_tu,
                                 'code_name', code_name, 'content', content)),
       NOW()
FROM static_text;

-- ---------- users ← users_legacy ----------
INSERT INTO users
  (id, username, name, email, password, phone, address, avatar,
   is_active, is_super, last_login_at, created_at, updated_at)
SELECT
  id_users, username, name, email, password, telephone, address, image,
  active, super, FROM_UNIXTIME(lastvisit), NULL, NULL
FROM users_legacy;

-- ---------- comments ← comments_legacy ----------
-- entity_type = table_name; entity_id = id_value (id THẬT;
-- id_item chỉ chứa tên cột 'id_product')
INSERT INTO comments
  (id, entity_type, entity_id, parent_id, author_name, email, phone, body,
   rating, like_count, is_active, sort_order, moderated_by, created_at)
SELECT
  id_comment, table_name, id_value, parentid, name, email, phone, comment,
  star_rate, user_like, active, thu_tu, id_admin, FROM_UNIXTIME(createdate)
FROM comments_legacy;

-- ---------- orders ← orders_legacy ----------
INSERT INTO orders
  (id, code, session_key, username, customer_name, customer_email,
   customer_phone, customer_address, note, total, status, is_read,
   pay_status, payment_type, trans_status, transaction_no, response_code,
   bank_code, paid_at, order_info, customer_ip, customer_location,
   created_at, updated_at)
SELECT
  id_order, code, session, username, name, email,
  phone, address, content, total, status, xem,
  pay_status, payment_type, transStatus, TransactionNo, ResponseCode,
  BankCode, PayDate, OrderInfo, customer_ip, customer_loc,
  FROM_UNIXTIME(createdate), FROM_UNIXTIME(last_update)
FROM orders_legacy;

-- ---------- newsletter_subscribers ← newsletter + newsletter_subscribers_legacy ----------
INSERT INTO newsletter_subscribers (email, name, phone, address, message, created_at)
SELECT email, name, phone, address, message, created_at FROM newsletter
ON DUPLICATE KEY UPDATE
  name = VALUES(name), phone = VALUES(phone),
  address = VALUES(address), message = VALUES(message);

INSERT INTO newsletter_subscribers (email, name, created_at)
SELECT email, name, created_at FROM newsletter_subscribers_legacy
ON DUPLICATE KEY UPDATE name = VALUES(name);

SELECT 'phase2 done' AS result;
