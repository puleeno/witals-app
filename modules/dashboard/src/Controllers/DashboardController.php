<?php

declare(strict_types=1);

namespace Modules\Dashboard\Controllers;

use App\Foundation\Admin\AdminController;
use App\Foundation\Application;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Dashboard controller — renders the admin shell with live stats + recent orders.
 */
class DashboardController extends AdminController
{
    public function __construct(Application $app)
    {
        parent::__construct($app);
    }

    public function index(Request $request): Response
    {
        $content = $this->renderShell();

        return Response::html($this->adminPage('Bảng điều khiển', $content));
    }

    /**
     * Danh sách đơn hàng (trang riêng).
     */
    public function orders(Request $request): Response
    {
        $content = '<div class="admin-card">'
            . '<div class="admin-card-header"><h2 class="admin-card-title">Đơn hàng</h2></div>'
            . $this->renderOrdersTable($this->recentOrders(200))
            . '</div>';

        return Response::html($this->adminPage('Đơn hàng', $content, [
            'breadcrumbs' => ['Bảng điều khiển' => '/dashboard', 'Đơn hàng' => ''],
        ]));
    }

    private function renderShell(): string
    {
        $cards = '';
        foreach ($this->statCards() as $s) {
            $cards .= sprintf(
                '<div class="admin-stat-card stat-tone-%s">'
                . '<div class="stat-icon">%s</div>'
                . '<div class="stat-body">'
                . '<div class="stat-label">%s</div>'
                . '<div class="stat-value">%s</div>'
                . '</div></div>',
                htmlspecialchars($s['tone'], ENT_QUOTES),
                $this->icon($s['icon'], 24),
                htmlspecialchars($s['label'], ENT_QUOTES),
                htmlspecialchars($s['value'], ENT_QUOTES),
            );
        }

        $ordersTable = $this->renderOrdersTable($this->recentOrders(20));

        return <<<HTML
        <div class="admin-dashboard-grid">
            {$cards}
        </div>
        <div class="admin-card">
            <div class="admin-card-header">
                <h2 class="admin-card-title">Đơn hàng gần đây</h2>
                <a class="admin-btn admin-btn-sm" href="/dashboard/orders">Xem tất cả</a>
            </div>
            {$ordersTable}
        </div>
        HTML;
    }

    /**
     * Headless JSON endpoint (kept for the SPA).
     */
    public function stats(Request $request): Response
    {
        return Response::json(['stats' => $this->statCards()]);
    }

    /**
     * Chi tiết đơn hàng.
     */
    public function order(Request $request, string $id): Response
    {
        $row = $this->findOrder((int) $id);
        if ($row === null) {
            return Response::html($this->adminPage('Không tìm thấy', '<p>Đơn hàng không tồn tại.</p>'), 404);
        }

        $orderId = (int) $row['id'];
        $parsed  = $this->parseOrderNote((string) ($row['note'] ?? ''));
        $items   = $parsed['items'] !== []
            ? $parsed['items']
            : $this->itemsFromOrderInfo((string) ($row['order_info'] ?? ''));

        $content = $this->renderOrderHead($row, count($items))
            . '<div class="admin-detail-grid">'
            . $this->renderItemsCard($items, (float) ($row['total'] ?? 0))
            . '<div class="admin-detail-side">'
            . $this->renderCustomerCard($row, $parsed)
            . $this->renderPaymentCard($row)
            . $this->renderInvoiceCard($parsed['invoice'])
            . '</div>'
            . '</div>';

        return Response::html($this->adminPage('Chi tiết đơn hàng #' . $orderId, $content, [
            'breadcrumbs' => [
                'Bảng điều khiển' => '/dashboard',
                'Đơn hàng'       => '/dashboard/orders',
                '#' . $orderId   => '',
            ],
        ]));
    }

    /**
     * Thanh tiêu đề của trang chi tiết: nút quay lại, thông tin phụ, badge trạng thái.
     *
     * @param array<string, mixed> $row
     */
    private function renderOrderHead(array $row, int $itemCount): string
    {
        $created = !empty($row['created_at'])
            ? date('d/m/Y H:i', (int) strtotime((string) $row['created_at']))
            : '';

        $meta = '';
        if ($created !== '') {
            $meta .= '<span>' . $this->icon('clock', 15) . $created . '</span>';
        }
        if ($itemCount > 0) {
            $meta .= '<span>' . $this->icon('package', 15) . $itemCount . ' sản phẩm</span>';
        }

        return '<div class="admin-order-head">'
            . '<a class="admin-btn admin-btn-sm" href="/dashboard/orders">'
            . $this->icon('arrow-left', 16) . ' Danh sách đơn hàng</a>'
            . '<div class="admin-order-meta">' . $meta . '</div>'
            . '<div class="admin-order-tags">'
            . $this->orderStatusBadge((int) ($row['status'] ?? 0))
            . $this->paymentStatusBadge((int) ($row['pay_status'] ?? 0))
            . '</div>'
            . '</div>';
    }

    /**
     * Card danh sách sản phẩm đã mua.
     *
     * @param array<int, array{name: string, price: float, qty: int, total: float}> $items
     */
    private function renderItemsCard(array $items, float $orderTotal): string
    {
        $header = '<div class="admin-card-header">'
            . '<h2 class="admin-card-title">Sản phẩm đã mua</h2>'
            . '<span class="admin-card-sub">' . count($items) . ' sản phẩm</span>'
            . '</div>';

        if ($items === []) {
            return '<div class="admin-card">' . $header
                . '<div class="admin-empty">' . $this->icon('package', 32)
                . '<p>Đơn hàng này không có dữ liệu sản phẩm.</p></div>'
                . '</div>';
        }

        $rows = '';
        $computed = 0.0;
        foreach ($items as $i => $item) {
            $qty = max(1, (int) $item['qty']);
            $line = (float) $item['total'] > 0 ? (float) $item['total'] : (float) $item['price'] * $qty;
            $computed += $line;

            $rows .= '<tr>'
                . '<td class="admin-cell-index">' . ($i + 1) . '</td>'
                . '<td><strong>' . htmlspecialchars($item['name'], ENT_QUOTES) . '</strong></td>'
                . '<td class="admin-cell-amount">' . ((float) $item['price'] > 0 ? $this->money((float) $item['price']) : '—') . '</td>'
                . '<td class="admin-cell-qty">' . $qty . '</td>'
                . '<td class="admin-cell-amount">' . $this->money($line) . '</td>'
                . '</tr>';
        }

        return '<div class="admin-card">' . $header
            . '<table class="admin-table"><thead><tr>'
            . '<th>#</th><th>Sản phẩm</th>'
            . '<th class="admin-cell-amount">Đơn giá</th><th class="admin-cell-qty">SL</th>'
            . '<th class="admin-cell-amount">Thành tiền</th>'
            . '</tr></thead><tbody>' . $rows . '</tbody>'
            . '<tfoot><tr>'
            . '<td colspan="4" class="admin-total-label">Tổng cộng</td>'
            . '<td class="admin-cell-amount admin-total-value">' . $this->money($orderTotal > 0 ? $orderTotal : $computed) . '</td>'
            . '</tr></tfoot></table>'
            . '</div>';
    }

    /**
     * Card thông tin khách hàng (ưu tiên tên thật nhập trong `note`).
     *
     * @param array<string, mixed> $row
     * @param array{items: array<int, array<string, mixed>>, note: string, customer: string, invoice: array<string, string>} $parsed
     */
    private function renderCustomerCard(array $row, array $parsed): string
    {
        $name = trim($parsed['customer']) !== ''
            ? trim($parsed['customer'])
            : trim((string) ($row['customer_name'] ?? ''));
        // Legacy `customer_name` is prefixed with "Thông tin đặt hàng từ …".
        $name = trim((string) preg_replace('/^Thông tin đặt hàng từ\s*/iu', '', $name));

        $rows = $this->detailRows([
            ['user', 'Khách hàng', $this->esc($name)],
            ['phone', 'Điện thoại', $this->esc((string) ($row['customer_phone'] ?? ''))],
            ['mail', 'Email', $this->esc((string) ($row['customer_email'] ?? ''))],
            ['map-pin', 'Địa chỉ', $this->esc((string) ($row['customer_address'] ?? ''))],
        ]);

        if (trim($parsed['note']) !== '') {
            $rows .= $this->detailRow('message-square', 'Yêu cầu khác', $this->esc($parsed['note']));
        }

        return '<div class="admin-card">'
            . '<div class="admin-card-header"><h2 class="admin-card-title">Khách hàng</h2></div>'
            . '<div class="admin-detail-list">' . $rows . '</div>'
            . '</div>';
    }

    /**
     * Card thanh toán & trạng thái đơn.
     *
     * @param array<string, mixed> $row
     */
    private function renderPaymentCard(array $row): string
    {
        $methods = [
            '1' => 'Chuyển khoản ngân hàng',
            '2' => 'Thanh toán trực tuyến',
            '3' => 'Thanh toán COD',
        ];
        $method = $methods[(string) ($row['payment_type'] ?? '')] ?? '—';

        $rows = $this->detailRows([
            ['calendar', 'Ngày đặt', $this->esc(!empty($row['created_at'])
                ? date('d/m/Y H:i', (int) strtotime((string) $row['created_at']))
                : '')],
            ['credit-card', 'Phương thức', $this->esc($method)],
        ]);

        foreach ([
            'transaction_no' => ['hash', 'Mã giao dịch'],
            'bank_code'      => ['building', 'Ngân hàng'],
            'paid_at'        => ['clock', 'Thanh toán lúc'],
        ] as $field => [$icon, $label]) {
            $value = trim((string) ($row[$field] ?? ''));
            if ($value !== '') {
                $rows .= $this->detailRow($icon, $label, $this->esc($value));
            }
        }

        return '<div class="admin-card">'
            . '<div class="admin-card-header"><h2 class="admin-card-title">Thanh toán</h2></div>'
            . '<div class="admin-detail-list">' . $rows
            . $this->detailRow('info', 'Trạng thái đơn', $this->orderStatusBadge((int) ($row['status'] ?? 0)), true)
            . $this->detailRow('credit-card', 'Thanh toán', $this->paymentStatusBadge((int) ($row['pay_status'] ?? 0)), true)
            . '</div></div>';
    }

    /**
     * Card thông tin xuất hoá đơn (chỉ hiện khi đơn có dữ liệu).
     *
     * @param array<string, string> $invoice
     */
    private function renderInvoiceCard(array $invoice): string
    {
        if ($invoice === []) {
            return '';
        }

        $rows = '';
        foreach ([
            'Mã số thuế'      => ['hash', 'Mã số thuế'],
            'Tên công ty'     => ['building', 'Tên công ty'],
            'Địa chỉ công ty' => ['map-pin', 'Địa chỉ công ty'],
        ] as $key => [$icon, $label]) {
            $value = trim($invoice[$key] ?? '');
            if ($value !== '') {
                $rows .= $this->detailRow($icon, $label, $this->esc($value));
            }
        }

        if ($rows === '') {
            return '';
        }

        return '<div class="admin-card">'
            . '<div class="admin-card-header"><h2 class="admin-card-title">Thông tin hoá đơn</h2></div>'
            . '<div class="admin-detail-list">' . $rows . '</div>'
            . '</div>';
    }

    /**
     * @param array<int, array{0: string, 1: string, 2: string}> $rows [icon, label, value]
     */
    private function detailRows(array $rows): string
    {
        $html = '';
        foreach ($rows as [$icon, $label, $value]) {
            $html .= $this->detailRow($icon, $label, $value);
        }

        return $html;
    }

    /**
     * Một dòng nhãn/giá trị trong các card thông tin.
     *
     * @param string $value HTML đã escape, hoặc markup badge khi $raw = true
     */
    private function detailRow(string $icon, string $label, string $value, bool $raw = false): string
    {
        $isEmpty = !$raw && trim($value) === '';

        return '<div class="admin-detail-row">'
            . '<span class="k">' . $this->icon($icon, 15) . $label . '</span>'
            . '<span class="v' . ($isEmpty ? ' is-empty' : '') . '">' . ($isEmpty ? '—' : $value) . '</span>'
            . '</div>';
    }

    private function orderStatusBadge(int $status): string
    {
        return $status > 0
            ? '<span class="badge badge-success">Đã xử lý</span>'
            : '<span class="badge badge-muted">Mới</span>';
    }

    private function paymentStatusBadge(int $payStatus): string
    {
        return $payStatus > 0
            ? '<span class="badge badge-success">Đã thanh toán</span>'
            : '<span class="badge badge-warning">Chưa thanh toán</span>';
    }

    private function money(float $amount): string
    {
        return number_format($amount, 0, ',', '.') . ' ₫';
    }

    private function esc(string $value): string
    {
        return htmlspecialchars(trim($value), ENT_QUOTES);
    }

    /**
     * Đơn hàng legacy lưu chi tiết trong cột `note` dưới dạng một blob HTML
     * (thông tin khách hàng + hoá đơn + danh sách sản phẩm). Bóc tách blob đó
     * thành dữ liệu có cấu trúc để render lại theo giao diện admin.
     *
     * @return array{items: array<int, array{name: string, price: float, qty: int, total: float}>, note: string, customer: string, invoice: array<string, string>}
     */
    private function parseOrderNote(string $note): array
    {
        $note = trim($note);
        if ($note === '') {
            return ['items' => [], 'note' => '', 'customer' => '', 'invoice' => []];
        }

        // Đơn mới lưu note dạng text thuần.
        if (!str_contains($note, '<')) {
            return ['items' => [], 'note' => $note, 'customer' => '', 'invoice' => []];
        }

        $dom = new \DOMDocument();
        $useErrors = libxml_use_internal_errors(true);
        $dom->loadHTML('<meta http-equiv="Content-Type" content="text/html; charset=utf-8">' . $note);
        libxml_clear_errors();
        libxml_use_internal_errors($useErrors);

        $xpath = new \DOMXPath($dom);

        /** @var array<string, string> $labels */
        $labels = [];
        foreach ($xpath->query('//tr') as $tr) {
            if (!$tr instanceof \DOMElement) {
                continue;
            }
            $cells = $xpath->query('./td', $tr);
            if ($cells === false || $cells->length < 2) {
                continue;
            }
            $label = rtrim($this->normalizeText($cells->item(0)?->textContent ?? ''), ':');
            $value = $this->normalizeText($cells->item(1)?->textContent ?? '');
            if ($label !== '' && !isset($labels[$label])) {
                $labels[$label] = $value;
            }
        }

        $items  = [];
        $isItem = static fn (string $key): bool => str_starts_with($key, 'họ tên')
            || str_starts_with($key, 'yêu cầu khác');

        $customer = '';
        foreach ($labels as $label => $value) {
            if ($isItem(mb_strtolower($label))) {
                $customer = $value;
                break;
            }
        }

        // Bảng sản phẩm = bảng có header "Số lượng".
        foreach ($xpath->query('//table') as $table) {
            if (!$table instanceof \DOMElement) {
                continue;
            }
            $headers = [];
            foreach ($xpath->query('.//th', $table) ?: [] as $th) {
                $headers[] = mb_strtolower($this->normalizeText($th->textContent));
            }
            if (!in_array('số lượng', $headers, true)) {
                continue;
            }

            foreach ($xpath->query('.//tr', $table) ?: [] as $tr) {
                $cells = $xpath->query('./td', $tr);
                if ($cells === false || $cells->length < 5) {
                    continue;
                }
                $lineTotalRaw = $this->normalizeText($cells->item(4)?->textContent ?? '');
                $qtyRaw       = $this->normalizeText($cells->item(3)?->textContent ?? '');
                // Bỏ dòng "Tổng tiền" của bảng legacy.
                if (mb_stripos($qtyRaw, 'tổng') !== false || mb_stripos($lineTotalRaw, 'tổng') !== false) {
                    continue;
                }

                $name = trim((string) preg_replace('/\s*-\s*$/u', '', $this->normalizeText($cells->item(1)?->textContent ?? '')));
                if ($name === '') {
                    continue;
                }

                $items[] = [
                    'name'  => $name,
                    'price' => (float) preg_replace('/\D/', '', $this->normalizeText($cells->item(2)?->textContent ?? '')),
                    'qty'   => max(1, (int) preg_replace('/\D/', '', $qtyRaw)),
                    'total' => (float) preg_replace('/\D/', '', $lineTotalRaw),
                ];
            }
            break;
        }

        return [
            'items'    => $items,
            'note'     => trim($labels['Yêu cầu khác'] ?? ''),
            'customer' => $customer,
            'invoice'  => array_filter([
                'Mã số thuế'      => $labels['Mã số thuế'] ?? '',
                'Tên công ty'     => $labels['Tên công ty'] ?? '',
                'Địa chỉ công ty' => $labels['Địa chỉ công ty'] ?? '',
            ], static fn (string $v): bool => trim($v) !== ''),
        ];
    }

    /**
     * Đơn tạo bởi checkout mới: `order_info` là "Tên x SL, Tên x SL | ghi chú".
     *
     * @return array<int, array{name: string, price: float, qty: int, total: float}>
     */
    private function itemsFromOrderInfo(string $orderInfo): array
    {
        $orderInfo = trim(explode('|', $orderInfo)[0] ?? '');
        if ($orderInfo === '') {
            return [];
        }

        $items = [];
        foreach (explode(',', $orderInfo) as $line) {
            $name = $this->normalizeText($line);
            if ($name === '') {
                continue;
            }
            $qty = 1;
            if (preg_match('/^(.*?)\s*x\s*(\d+)$/iu', $name, $m) === 1) {
                $name = trim($m[1]);
                $qty = max(1, (int) $m[2]);
            }
            if ($name !== '') {
                $items[] = ['name' => $name, 'price' => 0.0, 'qty' => $qty, 'total' => 0.0];
            }
        }

        return $items;
    }

    private function normalizeText(string $text): string
    {
        $text = (string) preg_replace('/\x{00a0}/u', ' ', $text);

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * @return array<int, array{label: string, value: string, icon: string, tone: string}>
     */
    private function statCards(): array
    {
        $orderCount = 0;
        $customerCount = 0;
        $revenue = 0.0;
        try {
            $orders = $this->db()->select()->from('orders')->fetchAll();
            $orderCount = count($orders);
            $phones = [];
            foreach ($orders as $o) {
                $p = trim((string) ($o['customer_phone'] ?? ''));
                if ($p !== '') {
                    $phones[$p] = true;
                }
                $revenue += (float) ($o['total'] ?? 0);
            }
            $customerCount = count($phones);
        } catch (\Throwable) {
        }

        $seoCount = 0;
        try {
            $seoCount = count($this->db()->select()->from('seo_meta')->fetchAll());
        } catch (\Throwable) {
        }

        return [
            ['label' => 'Đơn hàng',   'value' => (string) $orderCount,    'icon' => 'cart',     'tone' => 'blue'],
            ['label' => 'Khách hàng', 'value' => (string) $customerCount, 'icon' => 'users',    'tone' => 'violet'],
            ['label' => 'Doanh thu',  'value' => number_format($revenue, 0, ',', '.') . ' ₫', 'icon' => 'banknote', 'tone' => 'green'],
            ['label' => 'Trang SEO',  'value' => (string) $seoCount,      'icon' => 'search',   'tone' => 'amber'],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentOrders(int $limit): array
    {
        try {
            return $this->db()->select()->from('orders')
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    private function findOrder(int $id): ?array
    {
        try {
            $rows = $this->db()->select()->from('orders')
                ->where('id', $id)->limit(1)->fetchAll();

            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     */
    private function renderOrdersTable(array $rows): string
    {
        if ($rows === []) {
            return '<p>Chưa có đơn hàng nào.</p>';
        }

        $body = '';
        foreach ($rows as $r) {
            $id = (int) ($r['id'] ?? 0);
            $status = (int) ($r['status'] ?? 0);
            $badge = $status === 1
                ? '<span class="badge badge-success">Đã xử lý</span>'
                : '<span class="badge badge-muted">Mới</span>';
            $body .= '<tr>'
                . '<td>' . $id . '</td>'
                . '<td>' . (!empty($r['created_at']) ? date('d/m/Y H:i', (int) strtotime((string) $r['created_at'])) : '') . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['customer_name'] ?? '')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['customer_phone'] ?? '')) . '</td>'
                . '<td>' . number_format((float) ($r['total'] ?? 0), 0, ',', '.') . ' ₫</td>'
                . '<td>' . $badge . '</td>'
                . '<td class="admin-cell-actions">'
                . '<a class="admin-btn-icon" href="/dashboard/orders/' . $id . '" title="Xem chi tiết">' . $this->icon('eye', 17) . '</a>'
                . '</td>'
                . '</tr>';
        }

        return '<table class="admin-table"><thead><tr>'
            . '<th>#</th><th>Ngày đặt</th><th>Khách hàng</th><th>Điện thoại</th><th>Tổng tiền</th><th>Trạng thái</th><th></th>'
            . '</tr></thead><tbody>' . $body . '</tbody></table>';
    }
}