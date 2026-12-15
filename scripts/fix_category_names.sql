-- Fix tên danh mục: 8 dòng có 1 space thừa cuối so với live
-- (crumb/nav/menuleft render tên verbatim — live không có space thừa đó).
-- Cụ thể: 1 và 32 đang có 2 space → còn 1; còn lại 1 → 0.
-- Chạy: mysql -uroot -proot --default-character-set=utf8mb4 xanhvina < scripts/fix_category_names.sql
UPDATE category
SET name = LEFT(name, CHAR_LENGTH(name) - 1)
WHERE id_category IN (1, 2, 12, 23, 32, 33, 38, 43)
  AND name LIKE '% ';

-- Cha ẩn (active=0) cho 3 trang binh-hoa: legacy Get_Main_Cat_Name_path
-- thấy dòng cha tồn tại (không lọc active) nhưng đệ quy ra '' → crumb có
-- phần giữa rỗng đúng như live.
INSERT INTO category (name, parentid, thu_tu, active, data_type, url, vitri)
VALUES ('Hidden parent', 0, 0, 0, 'info', '', '');

UPDATE category SET parentid = LAST_INSERT_ID() WHERE id_category IN (47, 48, 49);
