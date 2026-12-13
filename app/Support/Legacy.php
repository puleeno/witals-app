<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Legacy — adapter chuyển row từ schema MỚI (categories, content, products,
 * banners, media, search_index, form_submissions…) về đúng key LEGACY mà
 * controller logic và Stempler view đang đọc (id_category, thu_tu, vitri,
 * name, intro, price…).
 *
 * Query trong code dùng tên bảng/cột mới; fetch xong bọc bằng Legacy::map()
 * → mọi downstream (logic + view + markup) giữ nguyên 100%.
 *
 *     $rows = $db->select()->from('categories')->where(...)->fetchAll();
 *     $rows = Legacy::mapAll($rows, 'category');
 */
final class Legacy
{
    /**
     * new column => legacy column, theo nguồn (t bảng legacy).
     *
     * @var array<string, array<string, string>>
     */
    private const MAPS = [
        'category' => [
            'id'            => 'id_category',
            'parent_id'     => 'parentid',
            'sort_order'    => 'thu_tu',
            'is_active'     => 'active',
            'position'      => 'vitri',
            'body'          => 'content',
            'seo_title'     => 'title',
            'seo_description' => 'description',
            'seo_keywords'  => 'keywords',
            'image_adv'     => 'imageadv',
        ],
        // news / info(page) / service — bảng gộp `content`
        'content' => [
            'category_id'         => 'id_category',
            'title'               => 'name',
            'excerpt'             => 'intro',
            'excerpt_list'        => 'intro_list',
            'body'                => 'content',
            'seo_title'           => 'title',
            'seo_description'     => 'description',
            'seo_keywords'        => 'keywords',
            'header_html'         => 'header_tag',
            'published_at'        => 'ngay_dang',
            'sort_order'          => 'thu_tu',
            'is_active'           => 'active',
            'is_featured'         => 'tieubieu',
            'on_home'             => 'inhome',
            'view_count'          => 'hit',
            'created_by'          => 'id_user',
            'group_category_ids'  => 'groupcat',
        ],
        'product' => [
            'id'                 => 'id_product',
            'category_id'        => 'id_category',
            'title'              => 'name',
            'sku'                => 'ma',
            'discount_percent'   => 'km',
            'discount_price'     => 'pricekm',
            'unit'               => 'don_vi',
            'summary'            => 'intro',
            'summary_html'       => 'intro_html',
            'body'               => 'content',
            'versions'           => 'product_ver',
            'dimensions'         => 'kichthuoc',
            'is_new'             => 'moi',
            'published_at'       => 'ngay_dang',
            'sort_order'         => 'thu_tu',
            'is_active'          => 'active',
            'view_count'         => 'hit',
            'seo_title'          => 'title',
            'seo_description'    => 'description',
            'seo_keywords'       => 'keywords',
            'group_category_ids' => 'groupcat',
            'created_by'         => 'id_user',
            'header_html'        => 'header_tag',
        ],
        'logo' => [
            'id'          => 'id_logo',
            'category_id' => 'id_category',
            'title'       => 'name',
            'sort_order'  => 'thu_tu',
            'is_active'   => 'active',
            'meta'        => 'comment',
        ],
        'sys_image' => [
            'entity_type' => 'table_name',
            'entity_id'   => 'id_value',
            'title'       => 'name',
            'caption'     => 'image_desc',
            'path'        => 'image',
            'sort_order'  => 'thu_tu',
            'is_active'   => 'active',
        ],
        'search_content' => [
            'id'             => 'id_search',
            'entity_type'    => 'table_name',
            'entity_id'      => 'id_item_value',
            'category_id'    => 'id_category',
            'title'          => 'name',
            'title_unsign'   => 'name_unsign',
            'excerpt'        => 'intro',
            'excerpt_unsign' => 'intro_unsign',
            'body'           => 'content',
            'body_unsign'    => 'content_unsign',
            'is_active'      => 'active',
            'published_at'   => 'ngay_dang',
        ],
        'contact' => [
            'id'         => 'id_contact',
            'body'       => 'content',
            'is_read'    => 'xem',
            'created_at' => 'createdate',
        ],
        'faq' => [
            'id' => 'id_faq',
        ],
    ];

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    public static function map(array $row, string $source): array
    {
        $map = self::MAPS[$source] ?? [];
        $out = [];
        foreach ($row as $key => $value) {
            $out[$map[$key] ?? $key] = $value;
        }

        // Cột DATETIME (published_at/created_at…) → cột unix legacy (ngay_dang…)
        // Dữ liệu đã migrate bằng FROM_UNIXTIME(timezone SYSTEM = UTC+7) nên
        // parse lại cùng timezone để trả đúng unix value gốc.
        foreach (['ngay_dang', 'createdate', 'last_modify'] as $unixCol) {
            if (isset($out[$unixCol]) && \is_string($out[$unixCol])) {
                $out[$unixCol] = self::wallToUnix($out[$unixCol]);
            }
        }

        if ($source === 'content') {
            $out = self::contentExtras($out);
        } elseif ($source === 'product') {
            $out = self::productExtras($out);
        }

        return $out;
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    public static function mapAll(array $rows, string $source): array
    {
        $out = [];
        foreach ($rows as $row) {
            $out[] = self::map($row, $source);
        }

        return $out;
    }

    /**
     * Bảng `content` gộp news/info/service: pk theo type (id_news/id_info/
     * id_service) + giá trị price-like được chuẩn hoá về dạng legacy.
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function contentExtras(array $row): array
    {
        $type = (string) ($row['type'] ?? 'news');
        $pk = match ($type) {
            'page'    => 'id_info',
            'service' => 'id_service',
            default   => 'id_news',
        };
        if (array_key_exists('id', $row)) {
            $row[$pk] = $row['id'];
            unset($row['id']);
        }

        // published_at (DATETIME) → ngay_dang (unix) như legacy
        if (isset($row['ngay_dang']) && \is_string($row['ngay_dang'])) {
            $row['ngay_dang'] = (int) \strtotime($row['ngay_dang']);
        }

        return $row;
    }

    /**
     * products: price DECIMAL → chuỗi legacy ("25000", "Liên hệ báo giá", ""),
     * price_label gộp vào price, discount_price null → "0".
     *
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function productExtras(array $row): array
    {
        $label = (string) ($row['price_label'] ?? '');
        unset($row['price_label']);

        $row['price'] = $label !== ''
            ? $label
            : self::decimalToString($row['price'] ?? null);

        // legacy pricekm luôn có giá trị ('0' khi KM = 0)
        $pricekm = $row['pricekm'] ?? null;
        $row['pricekm'] = $pricekm === null ? '0' : self::decimalToString($pricekm);

        // published_at (DATETIME) → ngay_dang (unix) như legacy
        if (isset($row['ngay_dang']) && \is_string($row['ngay_dang'])) {
            $row['ngay_dang'] = (int) \strtotime($row['ngay_dang']);
        }

        return $row;
    }

    /** "25000.00" → "25000"; "16000.50" → "16000.5"; null → "". */
    private static function decimalToString(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $s = (string) $value;
        if (!str_contains($s, '.')) {
            return $s;
        }
        $s = rtrim(rtrim($s, '0'), '.');

        return $s === '' ? '0' : $s;
    }

    /** 'Y-m-d H:i:s' (UTC+7 wall time) → unix timestamp legacy. */
    private static function wallToUnix(string $datetime): int
    {
        try {
            return (int) (new \DateTimeImmutable($datetime, new \DateTimeZone('Asia/Ho_Chi_Minh')))
                ->getTimestamp();
        } catch (\Throwable) {
            return (int) \strtotime($datetime);
        }
    }
}
