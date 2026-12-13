-- ============================================================
-- Redesign migration — PHASE 1
-- Copy dữ liệu vào các bảng MỚI có tên khác legacy
-- (site vẫn chạy trên bảng legacy trong lúc này — không ảnh hưởng)
-- Chạy: mysql -h127.0.0.1 -uroot -proot xanhvina < scripts/migrate_redesign_phase1.sql
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

-- ---------- content ← news (167) ----------
INSERT INTO content
  (id, type, category_id, title, url, excerpt, excerpt_list, body, image,
   seo_title, seo_description, seo_keywords, header_html, canonical, tags,
   group_category_ids, is_active, is_featured, on_home, sort_order, view_count,
   published_at, lang, created_by, created_at, updated_at)
SELECT
  id_news, 'news', id_category, name, url, intro, intro_list, content, image,
  title, description, keywords, header_tag, NULL, tags,
  groupcat, active, tieubieu, inhome, thu_tu, hit,
  FROM_UNIXTIME(ngay_dang), lang, id_user, NULL, NULL
FROM news;

-- ---------- content ← info (9) → type 'page' ----------
-- OFFSET id +1000 (tránh đụng id của news trong bảng gộp)
INSERT INTO content
  (id, type, category_id, title, url, excerpt, body, image,
   seo_title, seo_description, seo_keywords, group_category_ids,
   is_active, sort_order, published_at, created_by)
SELECT
  id_info + 1000, 'page', id_category, name, url, intro, content, image,
  title, description, keywords, groupcat,
  active, thu_tu, FROM_UNIXTIME(ngay_dang), id_user
FROM info;

-- ---------- content ← service (96) ----------
-- OFFSET id +10000 (tránh đụng id của news)
INSERT INTO content
  (id, type, category_id, title, url, excerpt, body, image,
   seo_title, seo_description, seo_keywords, tags, group_category_ids,
   is_active, is_featured, on_home, sort_order, view_count,
   published_at, created_by)
SELECT
  id_service + 10000, 'service', id_category, name, url, intro, content, image,
  title, description, keywords, tags, groupcat,
  active, tieubieu, inhome, thu_tu, hit,
  FROM_UNIXTIME(ngay_dang), id_user
FROM service;

-- ---------- content ← video (0 rows, CathomeSection đọc type='video') ----------
-- bảng video rỗng — không copy (đã backup)

-- ---------- categories ← category (69) ----------
INSERT INTO categories
  (id, parent_id, name, url, data_type, position, sort_order, is_active,
   image, body, intro, seo_title, seo_description, seo_keywords, canonical,
   target, image_adv, lang, created_at, updated_at)
SELECT
  id_category, parentid, name, url, data_type, vitri, thu_tu, active,
  image, content, intro, title, description, keywords, canonical,
  target, imageadv, lang, NULL, FROM_UNIXTIME(last_modify)
FROM category;

-- ---------- products ← product (375) ----------
-- price: số → DECIMAL, text ("Liên hệ báo giá") → price_label, '' → NULL
INSERT INTO products
  (id, category_id, title, url, sku, price, price_label,
   discount_percent, discount_price, unit, summary, summary_html, body,
   accessories, versions, dimensions, image, is_active, is_new,
   sort_order, view_count, published_at, seo_title, seo_description,
   seo_keywords, header_html, tags, group_category_ids, created_by,
   created_at, updated_at)
SELECT
  id_product, id_category, name, url, ma,
  CASE WHEN price REGEXP '^[0-9]+$' THEN CAST(price AS DECIMAL(15,2)) END,
  CASE WHEN price IS NOT NULL AND price <> '' AND price NOT REGEXP '^[0-9]+$' THEN price END,
  CAST(IF(km REGEXP '^[0-9]+$', km, 0) AS UNSIGNED),
  CASE WHEN pricekm REGEXP '^[0-9]+$' AND CAST(pricekm AS DECIMAL(15,2)) > 0
       THEN CAST(pricekm AS DECIMAL(15,2)) END,
  don_vi, intro, intro_html, content,
  accessories, product_ver, kichthuoc, image, active, moi,
  thu_tu, hit, FROM_UNIXTIME(ngay_dang), title, description,
  keywords, header_tag, tags, groupcat, id_user,
  NULL, NULL
FROM product;

-- ---------- media ← sys_image (2223) ----------
-- entity_type = tên bảng legacy, entity_id = id THẬT (cột id_value;
-- id_item chỉ chứa tên cột dạng 'id_product')
INSERT INTO media
  (id, entity_type, entity_id, category_id, title, caption, path,
   type_code, sort_order, is_active, created_at, updated_at)
SELECT
  id, table_name, id_value, id_category, name, image_desc, image,
  type_code, thu_tu, active, NULL, NULL
FROM sys_image;

-- ---------- search_index ← search_content (645) ----------
-- bỏ search_type (đều rỗng) và id_item (chỉ chứa tên cột)
INSERT INTO search_index
  (id, entity_type, entity_id, category_id, title, title_unsign,
   excerpt, excerpt_unsign, body, body_unsign, keywords, tags, url, image,
   lang, is_active, published_at)
SELECT
  id_search, table_name,
  -- remap id theo offset của bảng gộp content (service +10000, page +1000)
  CASE table_name
    WHEN 'service' THEN id_item_value + 10000
    WHEN 'info'    THEN id_item_value + 1000
    ELSE id_item_value
  END,
  id_category, name, name_unsign,
  intro, intro_unsign, content, content_unsign, keywords, tags, url, image,
  lang, active, FROM_UNIXTIME(ngay_dang)
FROM search_content;

-- ---------- banners ← logo (3: 2 slide + 1 logo :logosite:) ----------
INSERT INTO banners
  (id, category_id, title, image, link, target, sort_order, is_active,
   meta, created_at, updated_at)
SELECT
  id_logo, id_category, name, image, link, target, thu_tu, active,
  comment, FROM_UNIXTIME(ngay_dang), NULL
FROM logo;

-- ---------- form_submissions ← contact (2) ----------
INSERT INTO form_submissions
  (form, name, email, phone, address, subject, body, url, file,
   is_read, status, created_at, updated_at)
SELECT
  'contact', name, email, NULL, NULL, NULL, content, NULL, NULL,
  xem, 1, FROM_UNIXTIME(createdate), NULL
FROM contact;

-- ---------- form_submissions ← faq (1) — hộp thoại câu hỏi ----------
INSERT INTO form_submissions
  (form, name, email, phone, address, subject, body, url, file,
   is_read, status, created_at, updated_at)
SELECT
  'faq', customer_name, customer_email, customer_phone, NULL,
  name, content, NULL, NULL,
  0, 1, FROM_UNIXTIME(ngay_dang), NULL
FROM faq;

-- ---------- url_rewrites ← url (0) + direct (1) ----------
INSERT INTO url_rewrites
  (request_path, target_path, entity_type, entity_id, category_id,
   lang, page, kind, created_by, created_at)
SELECT
  url, real_url, data_type, id_item, id_category,
  lang, page, 'alias', NULL, NULL
FROM url;

INSERT INTO url_rewrites
  (request_path, target_path, entity_type, entity_id, category_id,
   lang, page, kind, created_by, created_at)
SELECT
  url_old, url_new, NULL, 0, 0,
  NULL, NULL, 'redirect', id_user, NULL
FROM direct;

-- ---------- index_requests ← auto_index (0) ----------
INSERT INTO index_requests
  (id, url, entity_type, entity_id, status, response, submitted_at)
SELECT
  id, url, entity_type, entity_id, status, response, last_submitted_at
FROM auto_index;

SELECT 'phase1 done' AS result;
