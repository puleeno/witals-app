-- Parity với live-mirror/pages/index.html (header menu).
-- 1) Thêm 3 danh mục con thiếu; 2) sắp thu_tu theo đúng thứ tự menu live;
-- 3) tên danh mục = đúng text live (kể cả khoảng trắng cuối); 4) chuyển sản phẩm.

-- ---------- 1) danh mục thiếu ----------
INSERT INTO category (id_category, name, parentid, thu_tu, active, url, target, vitri, data_type, inpage,
                      image, imageadv, content, keywords, description, title, tags, header_tag, lang,
                      footercol, homescroll, localnews, vtcolsub, home_zone, rss, styleshow, mega_menu)
VALUES (66, 'Cây giả trang trí trong nhà', 2, 101, 1, '/cay-gia-trang-tri-trong-nha/', NULL, '', 'product', 0,
        NULL, '', '', 'cây giả trang trí trong nhà',
        'Xanhvina chuyên cung cấp cây cảnh giả trang trí nội ngoại thất giá tốt nhất tại HN, TPHCM, liên hệ ngay 0898.596.933 để tư vấn mua hàng',
        'Cây giả trang trí trong nhà cao cấp đẹp giống thật', NULL, NULL, '', 0, 0, 0, 0, 1, 0, 0, 0),
       (67, 'Hàng Rào Hoa Giả ', 23, 131, 1, '/hang-rao-hoa-gia/', NULL, '', 'product', 0,
        NULL, '', '', 'hàng rào hoa giả',
        'Bán hàng rao hoa giả giá tốt nhất tại Hà Nội Và HCM, nhận làm theo kích thước yêu cầu liên hệ ngay 0898.596.933',
        'Hàng Rào Hoa Giả Đẹp Giống Thật Giá Tốt Nhất Tại Hà Nội', NULL, NULL, '', 0, 0, 0, 0, 1, 0, 0, 0),
       (68, 'Hoa sen trang trí bục tượng bác', 26, 126, 1, '/hoa-sen-trang-tri-buc-tuong-bac/', NULL, '', 'product', 0,
        NULL, '', '', '',
        'Xanhvina chuyên cung cấp cây cảnh giả trang trí nội ngoại thất giá tốt nhất tại HN, TPHCM, liên hệ ngay 0898.596.933 để tư vấn mua hàng',
        'Hoa sen trang trí bục tượng bác', NULL, NULL, '', 0, 0, 0, 0, 1, 0, 0, 0);

-- ---------- 2) thu_tu theo thứ tự menu live (giữ trong dải giá trị cũ) ----------
-- parent 2: Cây giả
UPDATE category SET thu_tu = 101 WHERE id_category = 66;
UPDATE category SET thu_tu = 102 WHERE id_category = 8;   -- Cây Giả Văn Phòng
UPDATE category SET thu_tu = 103 WHERE id_category = 7;   -- Cây giả quán cafe
UPDATE category SET thu_tu = 104 WHERE id_category = 3;   -- Cây cổ thụ giả
UPDATE category SET thu_tu = 105 WHERE id_category = 6;   -- Cây giả để bàn
UPDATE category SET thu_tu = 106 WHERE id_category = 11;  -- Cây Sen đá giả
UPDATE category SET thu_tu = 107 WHERE id_category = 4;   -- Cây giả có hoa
UPDATE category SET thu_tu = 108 WHERE id_category = 5;   -- Cây có quả, cành quả
UPDATE category SET thu_tu = 109 WHERE id_category = 10;  -- Cây xương rồng giả
UPDATE category SET thu_tu = 110 WHERE id_category = 9;   -- Cây Thông Noel
-- parent 12: Cỏ, lá, rêu giả
UPDATE category SET thu_tu = 112 WHERE id_category = 14;  -- Cỏ giả
UPDATE category SET thu_tu = 113 WHERE id_category = 19;  -- Cỏ rơm nhân tạo
UPDATE category SET thu_tu = 118 WHERE id_category = 20;  -- Rủ, Dây leo giả
UPDATE category SET thu_tu = 119 WHERE id_category = 22;  -- Rêu giả
UPDATE category SET thu_tu = 120 WHERE id_category = 21;  -- Cành Lá giả
UPDATE category SET thu_tu = 121 WHERE id_category = 13;  -- Cành Quả Giả
-- parent 14: Cỏ giả (cấp 3)
UPDATE category SET thu_tu = 114 WHERE id_category = 18;  -- Cỏ nhân tạo sân bóng
UPDATE category SET thu_tu = 117 WHERE id_category = 15;  -- Cỏ giả trải sân
-- parent 15: Cỏ giả trải sân (cấp 4)
UPDATE category SET thu_tu = 115 WHERE id_category = 17;  -- cỏ giả trải sân vườn
UPDATE category SET thu_tu = 116 WHERE id_category = 16;  -- Cỏ giả trải sàn trong nhà
-- parent 23: Hoa Giả
UPDATE category SET thu_tu = 123 WHERE id_category = 29;  -- Hoa Lan Giả
UPDATE category SET thu_tu = 124 WHERE id_category = 27;  -- Hoa Giả Để Bàn
UPDATE category SET thu_tu = 125 WHERE id_category = 26;  -- Hoa để bục phát biểu
UPDATE category SET thu_tu = 126 WHERE id_category = 25;  -- Giàn hoa giả trang trí
UPDATE category SET thu_tu = 127 WHERE id_category = 31;  -- Hoa sen giả
UPDATE category SET thu_tu = 128 WHERE id_category = 24;  -- Cành hoa đào, hoa mai giả
UPDATE category SET thu_tu = 129 WHERE id_category = 30;  -- Hoa tử đằng giả
UPDATE category SET thu_tu = 130 WHERE id_category = 28;  -- Hoa Hồng Giả
UPDATE category SET thu_tu = 131 WHERE id_category = 67;  -- Hàng Rào Hoa Giả
-- parent 33: Chậu cây cảnh
UPDATE category SET thu_tu = 133 WHERE id_category = 35;  -- Chậu gốm sứ
UPDATE category SET thu_tu = 134 WHERE id_category = 37;  -- Chậu xi măng
UPDATE category SET thu_tu = 135 WHERE id_category = 36;  -- Chậu nhựa
UPDATE category SET thu_tu = 136 WHERE id_category = 34;  -- Chậu Composite
-- parent 38: Thi công tiểu cảnh
UPDATE category SET thu_tu = 138 WHERE id_category = 41;  -- Tường cây giả
UPDATE category SET thu_tu = 139 WHERE id_category = 40;  -- Tiểu cảnh cây giả
UPDATE category SET thu_tu = 140 WHERE id_category = 39;  -- Bồn Cây Giả, Bục Cây Giả
UPDATE category SET thu_tu = 141 WHERE id_category = 42;  -- Tường Hoa Giả
-- parent 43: Liên hệ
UPDATE category SET thu_tu = 143 WHERE id_category = 45;  -- Về Chúng Tôi
UPDATE category SET thu_tu = 144 WHERE id_category = 44;  -- Chính sách Đại lý & CTV

-- ---------- 3) tên đúng text live (kể cả khoảng trắng cuối) ----------
UPDATE category SET name = 'Flash Sale  '                 WHERE id_category = 1;
UPDATE category SET name = 'Cây giả '                     WHERE id_category = 2;
UPDATE category SET name = 'Cỏ, lá, rêu giả '             WHERE id_category = 12;
UPDATE category SET name = 'Hoa Giả '                     WHERE id_category = 23;
UPDATE category SET name = 'Trái cây giả  '               WHERE id_category = 32;
UPDATE category SET name = 'Chậu cây cảnh '               WHERE id_category = 33;
UPDATE category SET name = 'Thi công tiểu cảnh '          WHERE id_category = 38;
UPDATE category SET name = 'Liên hệ '                     WHERE id_category = 43;
UPDATE category SET name = 'Cây có quả, cành quả '        WHERE id_category = 5;
UPDATE category SET name = 'Cây giả để bàn '              WHERE id_category = 6;
UPDATE category SET name = 'Chính sách Đại lý & CTV '     WHERE id_category = 44;

-- ---------- 4) sản phẩm ----------
-- Hàng rào hoa giả: primary -> 67, groupcat giữ :23: (khối homepage 4) + :67:
UPDATE product SET id_category = 67, groupcat = ':23::67:' WHERE id_product BETWEEN 219 AND 227;
-- Hoa sen trang trí bục tượng bác: primary -> 68, groupcat = :26::68: (khối 4 giữ nguyên)
UPDATE product SET id_category = 68, groupcat = ':26::68:' WHERE id_product BETWEEN 271 AND 278;
-- Cây giả trang trí trong nhà: 52 sp thành viên qua groupcat (primary giữ nguyên)
UPDATE product SET groupcat = CONCAT(IFNULL(groupcat, ''), ':66:')
WHERE url IN ('cay-bach-dan-gia.html','cay-bang-singapore-gia-3-than.html','cay-canh-de-ban-la-sen-trang.html',
 'cay-canh-de-ban-la-sen-xanh.html','cay-canh-de-ban-lam-viec-la-sen-dam-de-ban-lam-viec.html','cay-cau-gia-50cm-tieu-canh.html',
 'cay-cau-nho-trang-tri.html','cay-chuoi-gia-co-buong.html','cay-chuoi-gia-trang-tri.html','cay-chuoi-nho-trang-tri.html',
 'cay-co-gia-trang-tri.html','cay-co-gia.html','cay-co-thu-gia-si-xanh.html','cay-co-xe-gia.html','cay-dao-gia.html',
 'cay-dua-gia-trang-tri','cay-dua-nam-my-gia.html','cay-duoi-cong.html','cay-duong-xi-gia.html','cay-gia-duong-xi-rung-trang-tri.html',
 'cay-hanh-phuc-gia.html','cay-hoa-mai-gia.html','cay-hong-mon-gia.html','cay-khoai-nuoc-gia.html','cay-khuynh-diep-canh-trang-tri.html',
 'cay-la-dua-hau-de-ban-lam-viec.html','cay-la-phong-gia.html','cay-la-rua-de-ban-lam-viec.html','cay-la-xanh-gia.html',
 'cay-lan-y-gia.html','cay-luoi-ho-gia-trang-tri.html','cay-monstera-gia-hang-loai-1.html','cay-monstera.html',
 'cay-nam-thien-truc-gia.html','cay-phat-tai-nui-gia.html','cay-phong-la-do-gia.html','cay-sanh-bonsai-nhan-tao.html',
 'cay-sanh-cam-thach-gia.html','cay-thiet-moc-lan-gia-100cm.html','cay-thiet-moc-lan-gia-3-nhanh.html',
 'cay-thiet-moc-lan-gia-blazil-5-nhanh.html','cay-thua-nhan-tao.html','cay-thuong-xuan.html',
 'cay-trau-ba-gia-leo-cot-gia-tot-chat-luong.html','cay-truc-gia.html','cay-tung-la-han-gia.html','cay-van-tue-gia.html',
 'cay-xuong-rong-gia-phong-cach-sa-mac.html','chau-cay-sen-da-gia.html','sen-da-cuc-tim-nhan-tao.html',
 'sen-da-pha-le-nhan-tao.html','sen-da-sedum-trang-tri.html');
