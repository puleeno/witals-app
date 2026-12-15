# Database & Module Redesign

> Mục tiêu: nền tảng **rebuild website** chạy trên PHP/Witals mới nhất — nhận bất kỳ
> site lỗi SEO nào, dựng lại toàn bộ data, giữ nguyên HTML/CSS/JS và URL (rewrite module).
> Schema phải **generic**, tên chuẩn hoá, không dính legacy.

## 1. Nguyên tắc đặt tên

| Đối tượng | Quy ước | Ví dụ |
|---|---|---|
| Bảng | số nhiều, tiếng Anh, snake_case, **không prefix** | `products`, `categories`, `content` |
| Cột | tiếng Anh, snake_case | `published_at`, `sort_order`, `is_active` |
| PK | `id` (BIGINT UNSIGNED AI) | `id` |
| FK | số ít + `_id` | `category_id`, `entity_id` |
| Timestamp | `created_at` / `updated_at` / `published_at` (DATETIME) | unix legacy → `FROM_UNIXTIME` |
| Flag | `is_*` / `on_*` TINYINT(1) | `is_active`, `on_home` |
| Xếp/xem | `sort_order` / `view_count` | `thu_tu` → `sort_order`, `hit` → `view_count` |
| SEO | `seo_title`, `seo_description`, `seo_keywords`, `canonical`, `header_html` | |
| URL | cột `url` (slug hoặc full path — semantics giữ nguyên cho rewrite module) | |

## 2. Tổng quan: 66 bảng legacy → 17 bảng

```
CORE (generic — nền tảng cho mọi site)
  categories          ← category          taxonomy + nav + vị trí menu
  content             ← news, info, service  (+ mọi type editorial tương lai)
  products            ← product           bảng type-specific (commerce)
  media               ← sys_image         gallery đa hình (entity_type/entity_id)
  settings            ← settings + settingshow + static + static_text + banner_slider(config)
  banners             ← logo (slide)      site logo → settings key `site_logo`
  orders              ← orders            (giữ nguyên, chuẩn hoá cột)
  form_submissions    ← contact + faq + tuyendung_request   (inbox hợp nhất)
  newsletter_subscribers ← newsletter + newsletter_subscribers
  comments            ← comments          (chuẩn hoá cột)
  search_index        ← search_content
  seo_meta            ← seo_meta          (đã chuẩn, giữ)
  index_requests      ← auto_index
  url_rewrites        ← url + direct      (alias/redirect — giữ URL legacy)
  users               ← users             (admin auth)

FRAMEWORK (giữ nguyên)
  schema_registry, schema_migrations
```

**Bảng bị xoá** (dead/junk — dữ liệu đã có trong backup `storage/backups/`):
`album, article, baohanh, contactinfo, country, daily, direct, download, du_an,
faq, group_attr, group_attribute, info, info_donvi, info_leader, lang, logo,
menu, member, module, newsletter, payment, price_range, pro_attribute,
product_attribute, product_manufacture, product_material, search_content,
service, settingshow, setups, static, static_text, stockprice, stockpricehist,
sys_image, tags, today, tuvan, tuyendung, tuyendung_request, url, user_module,
useronline, userorder, video, vn_district, vn_province, vn_street, vn_ward,
yahoo, yesterday, category, product, news, contact, comments, auto_index,
banner_slider, newsletter_subscribers` (các tên này hoặc đổi tên hoặc hợp nhất).

> `tuvan` (7 row, category cha không tồn tại — orphan), `daily` (1 row junk),
> `contactinfo` (4 row "The Legend" không ai đọc), `video` (0 row, CathomeSection
> sẽ chuyển sang `content WHERE type='video'') — data死了 nhưng đã backup.

## 3. DDL bảng mới (target schema)

```sql
-- ── categories ─────────────────────────────────────────────
CREATE TABLE categories (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parent_id       INT NOT NULL DEFAULT 0,
  name            VARCHAR(255) NOT NULL,
  url             VARCHAR(255) NULL,          -- full path (rewrite KIND_PATH)
  data_type       VARCHAR(50)  NULL,          -- product|news|info|service|contact|home
  position        VARCHAR(600) NULL,          -- legacy `vitri` markers: :menubar: :slideshow: :logosite: :cathome: :menutop: :boxmenufooter:
  sort_order      INT NOT NULL DEFAULT 0,
  is_active       INT NOT NULL DEFAULT 1,
  image           VARCHAR(255) NULL,
  body            TEXT NULL,                  -- content
  intro           TEXT NULL,
  seo_title       VARCHAR(255) NULL,           -- title
  seo_description TEXT NULL,                   -- description
  seo_keywords    VARCHAR(255) NULL,           -- keywords
  canonical       VARCHAR(512) NULL,
  target          VARCHAR(256) NULL,
  image_adv       VARCHAR(600) NULL,           -- imageadv (đọc bởi SiteContext)
  lang            VARCHAR(20) NULL,
  created_at      DATETIME NULL,
  updated_at      DATETIME NULL                -- last_modify
);

-- ── content (generic editorial: news/page/service/video/job/…) ──
CREATE TABLE content (
  id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type                VARCHAR(32) NOT NULL,    -- news|page|service|video|job|project|album|download|consultation|faq|…
  category_id         INT NOT NULL DEFAULT 0,
  title               VARCHAR(255) NOT NULL,   -- legacy `name`
  url                 VARCHAR(1000) NULL,      -- slug (rewrite KIND_CATEGORIZED)
  excerpt             TEXT NULL,               -- intro
  excerpt_list        TEXT NULL,               -- intro_list (teaser trang list)
  body                MEDIUMTEXT NULL,         -- content
  image               VARCHAR(255) NULL,
  seo_title           VARCHAR(255) NULL,
  seo_description     TEXT NULL,
  seo_keywords        VARCHAR(255) NULL,
  header_html         TEXT NULL,               -- header_tag
  canonical           VARCHAR(512) NULL,
  tags                VARCHAR(1000) NULL,      -- CSV giữ nguyên (search dùng LIKE)
  group_category_ids  VARCHAR(1000) NULL,      -- legacy `groupcat` dạng `:7::8::66:`
  is_active           TINYINT NOT NULL DEFAULT 1,
  is_featured         TINYINT NOT NULL DEFAULT 0,  -- tieubieu
  on_home             TINYINT NOT NULL DEFAULT 0,  -- inhome
  sort_order          INT NOT NULL DEFAULT 0,
  view_count          INT NOT NULL DEFAULT 0,      -- hit
  published_at        DATETIME NULL,               -- ngay_dang
  lang                VARCHAR(20) NULL,
  created_by          BIGINT NOT NULL DEFAULT 0,   -- id_user
  extra               JSON NULL,               -- field riêng theo type (job: expiry, company…)
  created_at          DATETIME NULL,
  updated_at          DATETIME NULL
);

-- ── products ───────────────────────────────────────────────
CREATE TABLE products (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id         INT NOT NULL DEFAULT 0,
  title               VARCHAR(255) NOT NULL,
  url                 VARCHAR(255) NULL,
  sku                 VARCHAR(50) NULL,            -- ma
  price               DECIMAL(15,2) NULL,          -- parse từ varchar; text → price_label
  price_label         VARCHAR(100) NULL,           -- "Liên hệ", "Liên hệ báo giá"
  discount_percent    TINYINT NOT NULL DEFAULT 0,  -- km (%)
  discount_price      DECIMAL(15,2) NULL,          -- pricekm
  unit                VARCHAR(255) NULL,           -- don_vi
  summary             TEXT NULL,                   -- intro
  summary_html        TEXT NULL,                   -- intro_html (281 row có data)
  body                MEDIUMTEXT NULL,             -- content
  accessories         TEXT NULL,                   -- accessories (281 row)
  versions            VARCHAR(512) NULL,           -- product_ver (207 row)
  dimensions          VARCHAR(600) NULL,           -- kichthuoc (view có đọc)
  image               VARCHAR(255) NULL,
  is_active           TINYINT NOT NULL DEFAULT 1,
  is_new              TINYINT NOT NULL DEFAULT 0,  -- moi
  sort_order          INT NOT NULL DEFAULT 0,
  view_count          INT NOT NULL DEFAULT 0,
  published_at        DATETIME NULL,
  seo_title           VARCHAR(600) NULL,           -- title
  seo_description     TEXT NULL,                   -- description
  seo_keywords        TEXT NULL,                   -- keywords
  canonical           VARCHAR(512) NULL,
  header_html         TEXT NULL,                   -- header_tag
  tags                VARCHAR(1000) NULL,
  group_category_ids  VARCHAR(1000) NULL,          -- groupcat (137 row)
  created_by          BIGINT NOT NULL DEFAULT 0,
  extra               JSON NULL,                   -- size/color/material/origin/tabs/attr/… dài hơi
  created_at          DATETIME NULL,
  updated_at          DATETIME NULL
);

-- ── media (gallery đa hình) ────────────────────────────────
CREATE TABLE media (
  id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type   VARCHAR(128) NULL,     -- table_name (product|news|…)
  entity_id     BIGINT NULL,           -- id_item/id_value
  category_id   BIGINT NULL,
  title         VARCHAR(500) NULL,     -- name
  caption       TEXT NULL,             -- image_desc
  path          VARCHAR(600) NULL,     -- image
  type_code     VARCHAR(128) NULL,     -- nhóm ảnh (gallery, banner…)
  sort_order    BIGINT NOT NULL DEFAULT 0,
  is_active     INT NOT NULL DEFAULT 1,
  created_at    DATETIME NULL,
  updated_at    DATETIME NULL
);

-- ── settings (KV hợp nhất) ─────────────────────────────────
CREATE TABLE settings (
  name        VARCHAR(255) PRIMARY KEY,   -- site_name, site_logo, footer, copyright,
  value       MEDIUMTEXT NOT NULL,        -- site_options (JSON settingshow), slideshow (JSON), …
  updated_at  DATETIME NULL
);

-- ── banners ────────────────────────────────────────────────
CREATE TABLE banners (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id BIGINT NOT NULL DEFAULT 0,   -- category :slideshow:
  title       VARCHAR(255) NULL,           -- name (headline)
  image       VARCHAR(255) NULL,
  link        VARCHAR(255) NULL,           -- ctaHref
  target      VARCHAR(255) NULL,
  sort_order  BIGINT NOT NULL DEFAULT 0,
  is_active   TINYINT NOT NULL DEFAULT 1,
  meta        JSON NULL,                   -- logo.comment (kicker, description, kind, align…)
  created_at  DATETIME NULL,
  updated_at  DATETIME NULL
);

-- ── orders ─────────────────────────────────────────────────
CREATE TABLE orders (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code              BIGINT NOT NULL DEFAULT 0,
  session_key       TINYTEXT NULL,             -- session
  username          VARCHAR(255) NULL,
  customer_name     VARCHAR(100) NULL,         -- name
  customer_email    VARCHAR(50) NULL,
  customer_phone    VARCHAR(255) NULL,
  customer_address  VARCHAR(512) NULL,
  note              TEXT NULL,                 -- content (ghi chú/ghi chú items)
  total             DECIMAL(15,0) NOT NULL DEFAULT 0,
  status            TINYINT NOT NULL DEFAULT 0,
  is_read           TINYINT NOT NULL DEFAULT 0, -- xem
  pay_status        INT NOT NULL DEFAULT 0,
  payment_type      VARCHAR(256) NULL,
  trans_status      VARCHAR(256) NULL,          -- transStatus (gateway)
  transaction_no    VARCHAR(256) NULL,
  response_code     VARCHAR(16) NULL,
  bank_code         VARCHAR(128) NULL,
  paid_at           VARCHAR(64) NULL,           -- PayDate
  order_info        VARCHAR(512) NULL,
  customer_ip       VARCHAR(50) NULL,
  customer_location VARCHAR(128) NULL,
  created_at        DATETIME NULL,              -- createdate
  updated_at        DATETIME NULL               -- last_update
);

-- ── form_submissions (contact + faq/sendquestion + job …) ──
CREATE TABLE form_submissions (
  id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  form        VARCHAR(32) NOT NULL DEFAULT 'contact',  -- contact|faq|job|callback
  name        VARCHAR(255) NULL,
  email       VARCHAR(255) NULL,
  phone       VARCHAR(255) NULL,
  address     VARCHAR(255) NULL,
  subject     VARCHAR(1024) NULL,
  body        TEXT NULL,                 -- content/message
  url         VARCHAR(512) NULL,         -- trang gửi
  file        VARCHAR(512) NULL,         -- CV (job)
  is_read     INT NOT NULL DEFAULT 0,    -- xem
  status      TINYINT NOT NULL DEFAULT 1,
  created_at  DATETIME NULL,
  updated_at  DATETIME NULL
);

-- ── newsletter_subscribers ─────────────────────────────────
CREATE TABLE newsletter_subscribers (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  email       VARCHAR(255) NOT NULL,
  name        VARCHAR(255) NULL,
  phone       VARCHAR(50) NULL,
  address     VARCHAR(255) NULL,
  message     TEXT NULL,
  created_at  DATETIME NULL,
  UNIQUE KEY uq_newsletter_email (email)
);

-- ── comments ───────────────────────────────────────────────
CREATE TABLE comments (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  entity_type   VARCHAR(50) NULL,        -- table_name
  entity_id     VARCHAR(50) NULL,        -- id_item
  parent_id     INT NULL,
  author_name   VARCHAR(255) NULL,       -- name
  email         VARCHAR(255) NULL,
  phone         VARCHAR(50) NULL,
  body          TEXT NULL,               -- comment
  rating        INT NOT NULL DEFAULT 3,  -- star_rate
  like_count    INT NOT NULL DEFAULT 0,  -- user_like
  is_active     INT NOT NULL DEFAULT 0,
  sort_order    INT NOT NULL DEFAULT 0,
  moderated_by  INT NULL,                -- id_admin
  created_at    DATETIME NULL            -- createdate
);

-- ── search_index ───────────────────────────────────────────
CREATE TABLE search_index (
  id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  entity_type     VARCHAR(255) NULL,     -- table_name
  entity_id       VARCHAR(255) NULL,     -- id_item
  category_id     INT NOT NULL DEFAULT 0,
  title           TEXT NULL,             -- name
  title_unsign    TEXT NULL,
  excerpt         LONGTEXT NULL,         -- intro
  excerpt_unsign  LONGTEXT NULL,
  body            LONGTEXT NULL,         -- content
  body_unsign     LONGTEXT NULL,
  keywords        TEXT NULL,
  tags            VARCHAR(1000) NULL,
  url             VARCHAR(1024) NULL,
  image           VARCHAR(255) NULL,
  lang            VARCHAR(20) NULL,
  is_active       TINYINT NOT NULL DEFAULT 1,
  published_at    DATETIME NULL
);

-- ── seo_meta (giữ, đã chuẩn) ──────────────────────────────
-- id, entity_type, entity_id, url(uniq), title, description, keywords,
-- canonical, og_image, robots, updated_at

-- ── index_requests ─────────────────────────────────────────
CREATE TABLE index_requests (
  id            INT AUTO_INCREMENT PRIMARY KEY,
  url           VARCHAR(255) NOT NULL,
  entity_type   VARCHAR(50) NULL,
  entity_id     INT NULL,
  status        VARCHAR(20) NOT NULL DEFAULT 'pending',
  response      TEXT NULL,
  submitted_at  DATETIME NULL,
  UNIQUE KEY uq_index_url (url),
  KEY idx_index_status (status)
);

-- ── url_rewrites (alias + redirect — giữ URL legacy) ───────
CREATE TABLE url_rewrites (
  id            BIGINT AUTO_INCREMENT PRIMARY KEY,
  request_path  VARCHAR(600) NULL,       -- url / url_old
  target_path   VARCHAR(1000) NULL,      -- real_url / url_new
  entity_type   VARCHAR(255) NULL,       -- data_type / dt_table
  entity_id     BIGINT NOT NULL DEFAULT 0,
  category_id   BIGINT NOT NULL DEFAULT 0,
  lang          VARCHAR(255) NULL,
  page          VARCHAR(255) NULL,
  kind          VARCHAR(20) NOT NULL DEFAULT 'alias',  -- alias|redirect
  created_by    BIGINT NULL,
  created_at    DATETIME NULL
);

-- ── users ──────────────────────────────────────────────────
CREATE TABLE users (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username       VARCHAR(255) NOT NULL,
  name           VARCHAR(255) NULL,
  email          VARCHAR(255) NULL,
  password       VARCHAR(255) NOT NULL,
  phone          VARCHAR(255) NULL,       -- telephone
  address        VARCHAR(300) NULL,
  avatar         VARCHAR(1000) NULL,      -- image
  is_active      TINYINT NOT NULL DEFAULT 0,
  is_super       TINYINT NOT NULL DEFAULT 0,
  last_login_at  DATETIME NULL,           -- lastvisit (unix)
  created_at     DATETIME NULL,
  updated_at     DATETIME NULL
);
```

## 4. Mapping chi tiết (legacy → mới)

### 4.1 Bảng

| Legacy | Mới | Ghi chú |
|---|---|---|
| `category` (69) | `categories` | drop cột chết: home_layout, tags, header_tag, inpage, template_name, iconmenu, menucolor, titlecolor, left_right_layout, id_attr, shortinhome, footercol, homescroll, localnews, col, vtcolsub, styleshow, mega_menu, rss, stypeshow, target?→**giữ target** |
| `news` (167) | `content` type=`news` | |
| `info` (9) | `content` type=`page` | |
| `service` (96) | `content` type=`service` | |
| `video` (0), `tuyendung` (0), `du_an` (0), `article` (0), `album` (0), `download` (0) | `content` type=`video/job/project/article/album/download` | migration sinh type tương ứng; CathomeSection chuyển sang `content` |
| `tuvan` (7), `daily` (1), `contactinfo` (4) | **xoá** | orphan/junk (backup giữ) |
| `product` (375) | `products` | |
| `sys_image` (≈2.2k) | `media` | |
| `settings` (53) | `settings` | rename cột `setting_name→name`, `setting_value→value` |
| `settingshow` (1) | `settings` key `site_options` | JSON blob giữ nguyên |
| `static` (3) | `settings` key `footer` / `copyright` / … | key = `inwhere`; row không có inwhere → key `contact_page` |
| `static_text` (5) | `settings` key `service_badges` | JSON array [{name, sort_order}] |
| `banner_slider` (1) | `settings` key `slideshow` | JSON config |
| `logo` (3) | `banners` (2 slide) + `settings.site_logo` (row :logosite:) | |
| `orders` (10) | `orders` | |
| `payment` (0) | **xoá** | gateway đã gộp cột vào orders |
| `contact` (2), `faq` (0), `tuyendung_request` (0) | `form_submissions` form=`contact`/`faq`/`job` | |
| `newsletter` (1), `newsletter_subscribers` (1) | `newsletter_subscribers` | merge, unique email |
| `comments` (1) | `comments` | |
| `search_content` (645) | `search_index` | drop `search_type` (đều rỗng) |
| `seo_meta` (0) | `seo_meta` | giữ nguyên |
| `auto_index` (0) | `index_requests` | |
| `url` (0), `direct` (1) | `url_rewrites` | kind=`alias`/`redirect` |
| `users` (2) | `users` | |
| `schema_registry`, `schema_migrations` | giữ | framework |

### 4.2 Cột quan trọng

**category → categories**
`id_category→id`, `parentid→parent_id`, `thu_tu→sort_order`, `active→is_active`,
`vitri→position`, `content→body`, `title→seo_title`, `description→seo_description`,
`keywords→seo_keywords`, `imageadv→image_adv`, `last_modify→updated_at`.
Drop (không đọc + rỗng): footercol, home_zone, rss, stypeshow, shortinhome,
homescroll, localnews, col, vtcolsub, styleshow, mega_menu, iconmenu, menucolor,
titlecolor, left_right_layout, template_name, home_layout, inpage, id_attr, tags, header_tag.

**news/info/service → content**
`name→title`, `intro→excerpt`, `intro_list→excerpt_list`, `content→body`,
`title→seo_title`, `description→seo_description`, `keywords→seo_keywords`,
`header_tag→header_html`, `ngay_dang→published_at`, `thu_tu→sort_order`,
`active→is_active`, `tieubieu→is_featured`, `inhome→on_home`, `hit→view_count`,
`id_user→created_by`, `groupcat→group_category_ids`, `url→url` (slug),
`id_category→category_id`. `lang→lang`.
Drop: file, showdate, hot, showcomment, postcomment, imgshowdetail, soure,
author_*, form_name, groupcat?→**giữ** (listing query dùng).

**product → products**
`ma→sku`, `price`→parse DECIMAL + `price_label`, `km→discount_percent`,
`pricekm→discount_price`, `don_vi→unit`, `intro→summary`, `intro_html→summary_html`,
`accessories→accessories`, `product_ver→versions`, `kichthuoc→dimensions`,
`moi→is_new`, `ngay_dang→published_at`, `thu_tu→sort_order`, `hit→view_count`,
`active→is_active`, `title→seo_title`, `description→seo_description`,
`keywords→seo_keywords`, `groupcat→group_category_ids`, `id_category→category_id`,
`id_user→created_by`.
Drop (0 row, không đọc): attr, size, color, spcungloai, phukien, fileurl,
videourl, icon, texticon, giaphukien, ttkhuyenmai, autourl, chatlieu, xuatxu,
huongdansd, don_vi?→**giữ unit**, contenttab0-2, status (==active), id_manufacture.

**orders**: `session→session_key`, `name→customer_name`, `email→customer_email`,
`phone→customer_phone`, `address→customer_address`, `content→note`,
`xem→is_read`, `transStatus→trans_status`, `TransactionNo→transaction_no`,
`ResponseCode→response_code`, `BankCode→bank_code`, `PayDate→paid_at`,
`OrderInfo→order_info`, `customer_loc→customer_location`,
`createdate→created_at`, `last_update→updated_at`.

## 5. Cấu trúc modules mới (ownership)

| Module | Sở hữu bảng | Thay đổi |
|---|---|---|
| **`content`** (mới) | `content` | CRUD dashboard generic theo `type`; owns schema |
| `category` | `categories` | rename theo bảng |
| `ecommerce` | `products`, `orders` | trả `product` module (đang disabled) về đây; drop schema alias |
| `media` (mới) | `media` | gallery CRUD (sys_image) |
| `settings` (mới) | `settings` | CRUD KV (site options, footer, slideshow…) |
| `banner-slider` | `banners` | slide đọc/ghi `banners`; config → settings key `slideshow` |
| `contact` | `form_submissions` | nuốt faq inbox + tuyendung_request |
| `newsletter` | `newsletter_subscribers` | merge 2 bảng |
| `comment` | `comments` | |
| `search` | `search_index` | |
| `seo` | `seo_meta` | |
| `auto-index` | `index_requests` | |
| `rewrite-url` | `url_rewrites` | đăng ký data type với tên bảng mới |
| `dashboard` | `users` | admin auth |
| `home`, `pages`, `news`, `static-pages`, `flashsale`, `faq`, `notfound`, `schema-org`, `sample`, `email` | — (reader) | đọc bảng core; `news`/`static-pages` bỏ schema ownership |

Module bị xoá: `product` (disabled, trùng ecommerce).

## 6. Kế hoạch migration — ✅ HOÀN TẤT (2026-12-12)

1. **Backup** ✅ `storage/backups/xanhvina-pre-redesign-*.sql`
2. **Baseline parity** ✅ — news 17/17 pass; listing 102/139 fail sẵn;
   detail 20 fail sẵn (`storage/backups/baseline-{listing,detail}.txt`).
3. **Khai báo schema mới** ✅ — `schema.php` theo DDL §3 →
   `php witals schema:sync` tạo bảng mới (bảng legacy chưa đụng tới).
4. **Script copy data** ✅ — `scripts/migrate_redesign_phase1.sql`
   (bảng tên mới) + `scripts/migrate_redesign_phase2.sql`
   (RENAME 5 bảng trùng tên → sync → copy + merge settings);
   đếm row trước/sau khớp 100%.
5. **Refactor code** ✅ — query theo tên bảng/cột mới; fetch bọc
   `\App\Support\Legacy::map()` để controller logic + Stempler view đọc
   key legacy → markup không đổi. `module.json` admin.crud (table/pk/
   filters), rewrite `DataTypeDefinition` registrations, SiteContext.
6. **Verify parity** ✅ — news **17/17 byte-identical**;
   listing 102 fail = đúng tập baseline (0 fail mới);
   detail 20 fail = đúng tập baseline (0 fail mới);
   home output giữ nguyên byte so với trước refactor.
7. **Drop bảng legacy** ✅ — 63 bảng đã DROP (kể cả `*_legacy`),
   DB còn đúng 17 bảng theo §2. Script verify đã đổi sang query bảng mới.

## 7. Rủi ro & mitigation

- **Price là chuỗi** ("Liên hệ báo giá" 89 row, "1150000" …) → `price DECIMAL`
  NULL + `price_label` cho text; format view giữ nguyên (controller format y hệt).
- **`groupcat` LIKE query** (`%:idc:%`) — giữ nguyên cột CSV, chỉ đổi tên.
- **rewrite-url** khai báo `table/pk/urlColumn` theo tên cũ → phải update registration.
- **CathomeSection** query bảng `video` → chuyển sang `content type='video'`.
- **Drop cột `footercol`** (3 row có data) — footer giờ render từ `settings`
  (`static`), không đọc footercol → parity không ảnh hưởng (verify sẽ chứng minh).
