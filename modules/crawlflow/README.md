# crawlflow module

Reimplementation của công cụ crawl theo Flow của wp-crawlflow-2
(dự án WordPress) trên kiến trúc Witals. Dùng **rake-php** làm core
(vendored tại `tools/rake-php`, namespace `Rake\`), với các nguồn dữ liệu
sitemap / urls.txt.

## Cấu hình module

- `module.json` — khai báo module `crawlflow` (PSR-4 `Modules\CrawlFlow\` → `src/`).
- `schema.php` — tạo bảng `crawlflow_projects`, `crawlflow_configs`, `crawlflow_executions`.

## Chạy flow

```bash
# Chạy flow mặc định (sitemap của https://xanhvina.com)
php ./witals crawlflow

# Chạy từ file JSON flow config
php ./witals crawlflow --config=flow.json

# Chạy từ urls.txt
php ./witals crawlflow --source=urls-file --urls-file=urls.txt
```

Các node type được hỗ trợ: `start`, `repository`, `worker`, `html-data-extractor`, `processor`.
Luồng mặc định: `start-1` (nguồn URL) → `repo-1` → `worker-1` (filter) → `extractor-1` (lấy dữ liệu từ HTML) → `processor-1` (save vào DB).

## Thiết kế (design patterns)

- **Strategy**: `UrlSourceInterface` với `SimpleUrlSource`, `SitemapUrlSource`, `UrlsFileUrlSource`; `DataStoreInterface` với store (Cycle/PDO).
- **Factory**: `NodeRegistry` + executor factory trong `RunCrawlCommand`.
- **Adapter**: HTTP client của rake-php (`Rake\Http\SymfonyHttpClientAdapter`).
- **Orchestrator**: `FlowExecutor` chạy các stage theo thứ tự (start → reception → navigation → worker → extractor → processor → completion); `ExecutionContext` giữ repository / extracted data / processed results.

## Extract dữ liệu HTML

`HtmlDataExtractor` lấy title, content, excerpt, author, date, images, categories
từ HTML SimpleBlog-like bằng DOM.

## Unit test

```bash
vendor/bin/phpunit
```
