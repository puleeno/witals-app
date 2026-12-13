# data-migrate module

Module migrate dữ liệu từ **web cũ** (xanhvina.com cũ) sang kiến trúc Witals mới,
giữ nguyên **URL, HTML, Content** của từng trang. Dữ liệu crawl được upsert vào bảng
`data_migrate` (được tạo bởi `schema.php` của module).

## Cách chạy

```bash
php ./witals data-migrate [options]
```

Options:

| Option | Mô tả | Mặc định |
|---|---|---|
| `--source=sitemap` \| `--source=urls-file` | Nguồn dữ liệu | `sitemap` |
| `--urls-file=<path>` | File urls.txt (mỗi dòng 1 URL) | — |
| `--base-url=<url>` | Base URL của web cũ | `https://xanhvina.com` |
| `--store=cycle` \| `--store=pdo` | Target DB | `cycle` (MySQL qua Cycle DBAL) |
| `--max-pages=<n>` | Giới hạn số trang crawl | `500` |

Ví dụ:

```bash
php ./witals data-migrate
php ./witals data-migrate --source=urls-file --urls-file=urls.txt --max-pages=10
php ./witals data-migrate --store=pdo
```

Cấu hình bằng env (override bằng option): `MIGRATE_BASE_URL`, `MIGRATE_SOURCE`,
`MIGRATE_URLS_FILE`, `MIGRATE_STORE`, `MIGRATE_MAX_PAGES`.

## Nguồn dữ liệu

1. **sitemap (mặc định)** — tự động tải sitemap XML từ `{base_url}/sitemap.xml`
   (hỗ trợ cả sitemap index `<sitemapindex>` với sitemap con). Lấy toàn bộ `<loc>`.
2. **urls.txt** — qua `--source=urls-file --urls-file=...` (import URL từ file).

Khi crawl xong trang, tool tự crawl thêm: extract các link nội bộ (`<a href>`,
bỏ `#`, `javascript:`, `mailto:`, `tel:`) trên cùng domain của base URL và enqueue
chúng (BFS, có giới hạn `--max-pages`).

## Design patterns

- **Strategy** — 3 interface tương ứng impl:
  - `UrlSourceInterface` → `SitemapUrlSource`, `UrlsFileUrlSource` (`src/Sources`)
  - `PageFetcherInterface` → `HttpPageFetcher` (`src/Fetchers`)
  - `DataStoreInterface` → `CycleDatabaseStore`, `PdoDataStore` (`src/Stores`)
- **Factory** — `MigrationFactory` tạo nguồn/fetcher/store từ config.
- **Adapter** — dùng HTTP client của rake-php (`Rake\Http\SymfonyHttpClientAdapter`).
- **Orchestrator** — `MigrationRunner` điều phối source → fetch → extract links → store.
- **Upsert** theo `url` (Cycle: `InsertQuery::onConflict('url')`; PDO mysql: `ON DUPLICATE KEY`; PDO pgsql: `ON CONFLICT (url) DO UPDATE`).

## Store / database

- `cycle` (mặc): dùng Cycle DBAL của project (MySQL), bảng `data_migrate`.
- `pdo`: tạo connection thô qua PDO, hỗ trợ driver `mysql` và `pgsql`
  (cấu hình qua env `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`).

## Đã sửa rake-php (vendored tại `tools/rake-php`)

- `src/Http/SymfonyHttpClientAdapter.php`, `src/Http/SymfonyHttpResponseAdapter.php`:
  sửa namespace `Rake\Constracts\...` → `Rake\Contracts\...`, implement đúng
  `Rake\Contracts\Http\HttpClientInterface` / `HttpResponseInterface`.
- Thêm `src/DataSource/SitemapDataSource.php` (parse urlset + sitemapindex).
- Thêm `src/DataSource/UrlListDataSource.php` (urls.txt).

Provider `DataMigrateServiceProvider` đăng ký type `sitemap`/`url-list` vào
`Rake\Manager\DataSourceManager` và HTTP client `symfony` vào `Rake\Manager\HttpClientManager`.

## Lưu ý

- Cột `url` giới hạn 512 để khớp giới hạn index unique utf8mb4 (MySQL).
- `html`/`content` dùng `longtext` (HTML trang lớn hơn 64KB).
