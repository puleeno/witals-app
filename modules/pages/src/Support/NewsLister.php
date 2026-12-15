<?php

declare(strict_types=1);

namespace Modules\Pages\Support;

/**
 * Dựng HTML danh sách tin (newslist) byte-exact theo trang live.
 *
 * Chuỗi sinh ra trùng nguyên văn vùng <div class="newslist"> … </div> của
 * live-mirror: mỗi item là một chuỗi tĩnh các khoảng trắng + các trường
 * name / intro_list / ngay_dang / image / url. KHÔNG dùng view cho phần này
 * (Stempler chuẩn hoá khoảng trắng trong tag).
 */
final class NewsLister
{
    private const SP24 = '                        ';
    private const SP28 = '                            ';
    private const SP32 = '                                ';
    private const SP36 = '                                    ';
    private const SP40 = '                                        ';

    /** 20 item/trang — đúng live (167 tin → 9 trang). */
    public const PER_PAGE = 20;

    /** Cửa sổ phân trang của listing news live = 6 số (pagingFonten $maxpage). */
    public const PAGING_WINDOW = 6;

    /**
     * Toàn bộ nội dung <div class="newslist"> (bắt đầu bằng "\\n" + 24 spaces).
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public static function itemsHtml(array $rows): string
    {
        $out = "\n" . self::SP24;
        $last = \count($rows) - 1;
        foreach ($rows as $i => $r) {
            $out .= '<div class="flex-container">' . self::body($r);
            if ($i !== $last) {
                $out .= "\n" . self::SP24;
            }
        }

        return $out;
    }

    /** @param array<string, mixed> $r */
    private static function body(array $r): string
    {
        $prefix = self::prefix((int) ($r['id_category'] ?? 0));
        $href = $prefix . (string) ($r['url'] ?? '');
        $name = (string) ($r['name'] ?? '');
        $img = (string) ($r['image'] ?? '');
        $imgTag = $img !== ''
            ? '<img  src="' . self::thumb($img) . '" alt="' . $name . '" width="100%"/>'
            : '';
        $date = \gmdate('d/m/Y', (int) ($r['ngay_dang'] ?? 0) + 25200);
        $intro = (string) ($r['intro_list'] ?? '');

        return "\n" . self::SP28 . '<div class="cell-4-12 tab-cell-1-1">'
            . "\n" . self::SP32 . '<a href="' . $href . '" class="newsimg">'
            . "\n" . self::SP36 . $imgTag
            . "\n" . self::SP32 . '</a>'
            . "\n" . self::SP28 . '</div>'
            . "\n" . self::SP28 . '<div class="cell-8-12 tab-cell-1-1">'
            . "\n" . self::SP32 . '<h3  class="newsname text-line-3 m-text-line-2">'
            . "\n" . self::SP36 . '<a href="' . $href . '">'
            . "\n" . self::SP40 . $name
            . "\n" . self::SP36 . '</a>'
            . "\n" . self::SP32 . '</h3>'
            . "\n" . self::SP32 . '<div class="newscat-info">'
            . "\n" . self::SP36 . '<a href="" class="newshot-cat">'
            . "\n" . self::SP40
            . "\n" . self::SP36 . '</a>'
            . "\n\n" . self::SP36 . '<span>' . $date . '</span>'
            . "\n" . self::SP32 . '</div>'
            . "\n\n" . self::SP32 . '<div class="newscat-intro text-line-4 m-text-line-3">'
            . "\n" . self::SP36 . $intro
            . "\n" . self::SP32 . '</div>'
            . "\n" . self::SP28 . '</div>'
            . "\n" . self::SP24 . '</div>'
            . "\n" . self::SP24 . "\n" . self::SP24 . '<div class="c20"></div>'
            . "\n\n";
    }

    /**
     * Tiền tố link chi tiết = danh mục CỦA TIN (url_process::getUrlCategory).
     * Hard-code theo live: 46 → /tin-tuc/ (dòng category 46 production là 'Trang chủ').
     */
    public static function prefix(int $idc): string
    {
        return match ($idc) {
            46     => '/tin-tuc/',
            58     => '/goc-trang-tri/',
            59     => '/goc-tu-van/',
            60     => '/meo-hay/',
            63     => '/tin-san-pham/',
            default => '/',
        };
    }

    /** Thumb listing news: cropimage legacy 300x200 → /temp/{dir}_{stem}_cr_360x240.{ext}. */
    public static function thumb(string $image): string
    {
        $src = \str_replace('//', '/', \rawurldecode($image));
        $pos = \strrpos($src, '/');
        $dir = $pos === false ? '' : \substr($src, 0, $pos);
        $base = $pos === false ? $src : \substr($src, $pos + 1);
        $dot = \strrpos($base, '.');
        $ext = $dot === false ? '' : \substr($base, $dot + 1);
        $stem = $dot === false ? $base : \substr($base, 0, $dot);

        return '/temp/' . \str_replace('/', '-', $dir) . '_' . $stem . '_cr_360x240.' . $ext;
    }

    /**
     * Crumb listing news theo live: <div class="crumb">…Trang chủ… [tail] </div>\n
     * tail rỗng với /tin-tuc/ (không có dòng category production), các cat khác
     * là <sep><a href='{prefix}'>{name}</a>.
     */
    public static function crumbHtml(int $idc, string $name): string
    {
        $tail = '';
        if ($idc !== 46) {
            $tail = "&nbsp;<i class='fa fa-angle-right'></i>&nbsp;"
                . "<a href='" . self::prefix($idc) . "'>" . $name . '</a>';
        }

        return '<div class="crumb"><div class="grid"><a href="/">Trang chủ</i></a> '
            . '<i class="fa fa-angle-right"></i> ' . $tail
            . '</div><div class="c5"></div></div>' . "\n";
    }
}
