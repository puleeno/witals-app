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

        $content = '<div class="admin-card">'
            . '<div class="admin-card-header">'
            . '<a class="admin-btn admin-btn-sm" href="/dashboard">' . $this->icon('arrow-left', 16) . ' Quay lại</a>'
            . '<h2 class="admin-card-title">Đơn hàng #' . (int) $row['id'] . '</h2>'
            . '</div>'
            . '<div class="admin-card-body">'
            . '<p><strong>Khách:</strong> ' . htmlspecialchars((string) ($row['customer_name'] ?? '')) . '</p>'
            . '<p><strong>Điện thoại:</strong> ' . htmlspecialchars((string) ($row['customer_phone'] ?? '')) . '</p>'
            . '<p><strong>Email:</strong> ' . htmlspecialchars((string) ($row['customer_email'] ?? '')) . '</p>'
            . '<p><strong>Địa chỉ:</strong> ' . htmlspecialchars((string) ($row['customer_address'] ?? '')) . '</p>'
            . '<p><strong>Tổng tiền:</strong> ' . number_format((float) ($row['total'] ?? 0), 0, ',', '.') . ' ₫</p>'
            . '<p><strong>Ngày đặt:</strong> ' . (!empty($row['created_at']) ? date('d/m/Y H:i', (int) strtotime((string) $row['created_at'])) : '') . '</p>'
            . '<div style="margin-top:16px">' . (string) ($row['order_info'] ?? '') . '</div>'
            . '</div>'
            . '</div>';

        return Response::html($this->adminPage('Chi tiết đơn hàng', $content, [
            'breadcrumbs' => ['Bảng điều khiển' => '/dashboard', 'Đơn hàng #' . (int) $row['id'] => ''],
        ]));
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