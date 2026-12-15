<?php

declare(strict_types=1);

namespace App\Foundation\Admin;

use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * Base Admin Controller
 *
 * Provides common helpers for all module admin controllers:
 *   - HTML page scaffold (header, nav, footer)
 *   - Form field renderers (input, select, textarea, checkbox…)
 *   - Flash / notice rendering
 *   - JSON response helper
 *   - Redirect helper
 *
 * Every module admin controller extends this class.
 */
abstract class AdminController
{
    protected mixed $app;
    protected \Witals\Framework\Support\AssetManager $assets;

    public function __construct(mixed $app)
    {
        $this->app = $app;
        $this->assets = $app->make(\Witals\Framework\Support\AssetManager::class);
    }

    // =========================================================================
    // Page scaffold
    // =========================================================================

    /**
     * Wrap content in the shared admin page chrome.
     *
     * @param string $title    Page/section title
     * @param string $content  Body HTML
     * @param array  $options  ['new_url' => '/dashboard/x/create', 'breadcrumbs' => [...]]
     */
    protected function adminPage(string $title, string $content, array $options = []): string
    {
        $newUrl      = $options['new_url'] ?? '';
        $newLabel    = $options['new_label'] ?? 'Add New';
        $breadcrumbs = $options['breadcrumbs'] ?? [];

        $addBtn  = $newUrl
            ? "<a href=\"{$newUrl}\" class=\"admin-btn admin-btn-primary\">" . AdminIcon::render('plus', 16) . "{$newLabel}</a>"
            : '';

        $breadcrumbHtml = '';
        if (!empty($breadcrumbs)) {
            $parts = [];
            foreach ($breadcrumbs as $label => $url) {
                $parts[] = $url ? "<a href=\"{$url}\">{$label}</a>" : "<span>{$label}</span>";
            }
            $breadcrumbHtml = '<nav class="admin-breadcrumbs">' . implode(' › ', $parts) . '</nav>';
        }

        // Configure assets for Admin (using advanced AssetManager)
        $this->assets->setContext('admin');

        // Per-page assets. They MUST be enqueued after setContext(), because
        // switching context clears the queue.
        foreach (($options['css'] ?? []) as $assetId => $assetPath) {
            $this->assets->enqueueCss((string) $assetId, (string) $assetPath);
        }
        foreach (($options['js'] ?? []) as $assetId => $assetPath) {
            $this->assets->enqueueJs((string) $assetId, (string) $assetPath, [], ['defer' => true]);
        }

        return <<<HTML
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>{$title} — Xanhvina Admin</title>
            {$this->assets->renderCss()}
            <style>{$this->adminCss()}</style>
        </head>
        <body class="admin-admin">
            <div class="admin-admin-layout">
                <aside class="admin-sidebar">
                    <div class="admin-sidebar-brand">
                        <svg width="24" height="24" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect width="32" height="32" rx="8" fill="#1677ff"/>
                            <path d="M12 10H20C21.1046 10 22 10.8954 22 12V20C22 21.1046 21.1046 22 20 22H12C10.8954 22 10 21.1046 10 20V12C10 10.8954 10.8954 10 12 10Z" stroke="white" stroke-width="2"/>
                        </svg>
                        Xanh<span>Vina.</span>
                    </div>
                    {$this->adminNav()}
                    <div class="sidebar-footer">
                        <div class="nav-user-profile">
                            <div class="avatar" style="background: linear-gradient(135deg, #6366f1, #a855f7);">AD</div>
                            <div class="info">
                                <span class="name">Admin Xanhvina</span>
                                <span class="role">Quản trị viên</span>
                            </div>
                            <button class="logout-btn" title="Đăng xuất">
                                {$this->icon('log-out', 18)}
                            </button>
                        </div>
                    </div>
                </aside>
                <main class="admin-main-wrapper">
                    <header class="admin-main-header">
                        <div class="header-breadcrumb">
                            {$breadcrumbHtml}
                        </div>
                        <div class="header-actions">
                            <div class="header-search">
                                {$this->icon('search', 18)}
                                <input type="text" placeholder="Tìm kiếm License key, tên khách hàng...">
                            </div>
                            <button class="header-notif" title="Thông báo">
                                {$this->icon('bell', 20)}
                                <span class="pulse"></span>
                            </button>
                            {$addBtn}
                        </div>
                    </header>
                    <div class="admin-content-area">
                        <h1 class="page-title">{$title}</h1>
                        {$content}
                        
                        <footer class="admin-admin-footer">
                            <div class="footer-left">
                                <strong>Xanhvina</strong> — Hệ thống quản trị
                            </div>
                            <div class="footer-right">
                                © 2026 Xanhvina
                            </div>
                        </footer>
                    </div>
                </main>
            </div>
            {$this->assets->renderJs()}
            <script>{$this->adminJs()}</script>
        </body>
        </html>
        HTML;
    }

    /**
     * Build the nav group list, merging module-declared items (via each
     * module.json `admin` block) with the built-in defaults.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function navGroups(): array
    {
        $registry = new \App\Foundation\Admin\AdminNavRegistry($this->app);

        return $registry->items();
    }

    protected function adminNav(): string
    {
        $groups = $this->navGroups();

        $current = $_SERVER['REQUEST_URI'] ?? '';
        $html = '<div class="admin-nav-groups">';
        
        // Check if any submenu child is active
        $anySubmenuActive = false;
        foreach ($groups as $data) {
            if (isset($data['children'])) {
                foreach ($data['children'] as $child) {
                    if ($current === $child['url'] || str_starts_with($current, $child['url'] . '?')) {
                        $anySubmenuActive = true;
                        break 2;
                    }
                }
            }
        }

        foreach ($groups as $groupLabel => $data) {
            // Case 1: Simple Link (Indexed or has 'url')
            if (isset($data['url'])) {
                $active = ($current === $data['url'] || str_starts_with($current, $data['url'] . '?')) ? ' active' : '';
                $html .= "<a href=\"{$data['url']}\" class=\"admin-nav-item{$active}\">";
                $html .= "  <span class='nav-icon'>{$this->icon((string) $data['icon'], 18)}</span> <span class='nav-label'>{$data['label']}</span>";
                $html .= $this->navBadge($data['badge'] ?? null);
                $html .= "</a>";
                continue;
            }

            // Case 2: Named Group with Children
            if (!isset($data['children']) || !is_array($data['children'])) {
                continue;
            }

            $hasActiveChild = false;
            $groupBadge = 0;
            foreach ($data['children'] as $child) {
                if ($current === $child['url'] || str_starts_with($current, $child['url'] . '?')) {
                    $hasActiveChild = true;
                }
                if (isset($child['badge'])) {
                    $groupBadge += $this->resolveBadge((string) $child['badge']);
                }
            }

            // Default to open 'Kinh doanh' if no other submenu is active
            $shouldOpen = $hasActiveChild || (!$anySubmenuActive && $groupLabel === 'Bán Hàng');
            $openClass = $shouldOpen ? ' is-open' : '';
            $activeParentClass = $hasActiveChild ? ' active-parent' : '';
            
            $html .= "<div class=\"admin-nav-group-wrapper{$openClass}\">";
            $html .= "  <div class=\"admin-nav-item has-children{$activeParentClass}\" data-toggle=\"submenu\">";
            $html .= "      <span class='nav-icon'>{$this->icon((string) $data['icon'], 18)}</span>";
            $html .= "      <span class='nav-label'>{$groupLabel}</span>";
            if ($groupBadge > 0) {
                $html .= "  <span class='admin-nav-badge'>" . $groupBadge . "</span>";
            }
            $html .= "      <span class='nav-chevron'>{$this->icon('chevron-down', 14)}</span>";
            $html .= "  </div>";
            $html .= "  <div class=\"admin-submenu\">";
            
            foreach ($data['children'] as $child) {
                $childActive = ($current === $child['url'] || str_starts_with($current, $child['url'] . '?')) ? ' active' : '';
                $html .= "      <a href=\"{$child['url']}\" class=\"admin-submenu-item{$childActive}\">";
                $html .= "          <span class='sub-icon'>{$this->icon((string) $child['icon'], 15)}</span> <span class='sub-label'>{$child['label']}</span>";
                $html .= $this->navBadge($child['badge'] ?? null);
                $html .= "      </a>";
            }
            
            $html .= "  </div>";
            $html .= "</div>";
        }
        
        $html .= '</div>';
        return $html;
    }

    /**
     * Render a count badge for a nav item, or '' when none/zero.
     */
    private function navBadge(?string $token): string
    {
        if ($token === null || $token === '') {
            return '';
        }
        $count = $this->resolveBadge($token);
        if ($count <= 0) {
            return '';
        }

        return "<span class='admin-nav-badge'>" . $count . '</span>';
    }

    private function resolveBadge(string $token): int
    {
        try {
            switch ($token) {
                case 'pending_orders':
                    $rows = $this->db()->select()->from('orders')
                        ->where('status', 0)->fetchAll();
                    return count($rows);
            }
        } catch (\Throwable) {
        }

        return 0;
    }

    // =========================================================================
    // Icons
    // =========================================================================

    /**
     * Inline SVG icon (see AdminIcon). Accepts an icon key or a legacy emoji.
     */
    protected function icon(?string $icon, int $size = 18, string $class = ''): string
    {
        return AdminIcon::render($icon, $size, $class);
    }

    // =========================================================================
    // Notices
    // =========================================================================

    protected function notice(string $message, string $type = 'info'): string
    {
        $icons = ['success' => 'check-circle', 'error' => 'x-circle', 'warning' => 'alert-triangle', 'info' => 'info'];
        $icon  = $icons[$type] ?? 'info';

        return "<div class=\"admin-notice admin-notice-{$type}\">"
            . AdminIcon::render($icon, 18, 'notice-icon')
            . " <span>{$message}</span></div>";
    }

    // =========================================================================
    // Form field helpers
    // =========================================================================

    protected function formOpen(string $action, string $method = 'POST', string $id = ''): string
    {
        $idAttr = $id ? " id=\"{$id}\"" : '';
        // PUT/PATCH/DELETE need _method override for HTML forms
        $realMethod = strtoupper($method);
        $formMethod = in_array($realMethod, ['GET', 'POST'], true) ? $realMethod : 'POST';
        $methodField = !in_array($realMethod, ['GET', 'POST'], true)
            ? "<input type=\"hidden\" name=\"_method\" value=\"{$realMethod}\">"
            : '';
        return "<form action=\"{$action}\" method=\"{$formMethod}\"{$idAttr} class=\"admin-form\">{$methodField}";
    }

    protected function formClose(): string
    {
        return '</form>';
    }

    protected function fieldGroup(string $label, string $input, string $hint = ''): string
    {
        $hintHtml = $hint ? "<p class=\"admin-field-hint\">{$hint}</p>" : '';
        return <<<HTML
        <div class="admin-field-group">
            <label class="admin-field-label">{$label}</label>
            <div class="admin-field-control">{$input}{$hintHtml}</div>
        </div>
        HTML;
    }

    protected function input(
        string $name,
        string $type = 'text',
        mixed  $value = '',
        string $placeholder = '',
        bool   $required = false
    ): string {
        $req   = $required ? ' required' : '';
        $ph    = $placeholder ? " placeholder=\"{$placeholder}\"" : '';
        $val   = htmlspecialchars((string)$value, ENT_QUOTES);
        return "<input type=\"{$type}\" name=\"{$name}\" id=\"field-{$name}\" value=\"{$val}\" class=\"admin-input\" autocomplete=\"off\"{$ph}{$req}>";
    }

    protected function textarea(string $name, mixed $value = '', string $placeholder = '', int $rows = 4): string
    {
        $ph  = $placeholder ? " placeholder=\"{$placeholder}\"" : '';
        $val = htmlspecialchars((string)$value, ENT_QUOTES);
        return "<textarea name=\"{$name}\" id=\"field-{$name}\" rows=\"{$rows}\" class=\"admin-input admin-textarea\"{$ph}>{$val}</textarea>";
    }

    protected function select(string $name, array $options, mixed $selected = '', bool $searchable = false, string $placeholder = 'Search...'): string
    {
        if ($searchable) {
            $formattedOptions = [];
            foreach ($options as $val => $lbl) {
                $formattedOptions[] = ['value' => (string)$val, 'label' => (string)$lbl];
            }
            return $this->searchableSelect($name, $formattedOptions, $selected, $placeholder);
        }

        $html = "<select name=\"{$name}\" id=\"field-{$name}\" class=\"admin-select\">";
        foreach ($options as $val => $label) {
            $sel   = (string)$val === (string)$selected ? ' selected' : '';
            $html .= "<option value=\"{$val}\"{$sel}>{$label}</option>";
        }
        $html .= '</select>';
        return $html;
    }

    protected function searchableSelect(string $name, array $options, mixed $value = '', string $placeholder = 'Search...'): string
    {
        $jsonOptions = json_encode($options);
        return <<<HTML
        <div data-solid-component="ComboBox" data-config='{"name":"{$name}", "options":{$jsonOptions}, "value":"{$value}", "placeholder":"{$placeholder}"}'></div>
HTML;
    }

    protected function searchableFieldGroup(string $label, string $name, array $options, mixed $value = '', string $placeholder = 'Search...'): string
    {
        return <<<HTML
        <div class="admin-field-group">
            <label class="admin-field-label">{$label}</label>
            <div class="admin-field-control">{$this->searchableSelect($name, $options, $value, $placeholder)}</div>
        </div>
HTML;
    }

    protected function checkbox(string $name, bool $checked = false, string $label = ''): string
    {
        $chk  = $checked ? ' checked' : '';
        $html = "<label class=\"admin-checkbox-label\">"
              . "<input type=\"checkbox\" name=\"{$name}\" id=\"field-{$name}\" value=\"1\"{$chk} class=\"admin-checkbox\">"
              . " {$label}</label>";
        return $html;
    }

    protected function submitBar(string $label = 'Save', string $cancelUrl = ''): string
    {
        $cancel = $cancelUrl
            ? "<a href=\"{$cancelUrl}\" class=\"admin-btn admin-btn-ghost\">Cancel</a>"
            : '';
        return "<div class=\"admin-submit-bar\">{$cancel}<button type=\"submit\" class=\"admin-btn admin-btn-primary\">{$label}</button></div>";
    }

    /**
     * Render a full admin-card-wrapped form section.
     */
    protected function formCard(string $title, string $fieldsHtml): string
    {
        return <<<HTML
        <div class="admin-card">
            <div class="admin-card-header"><h2 class="admin-card-title">{$title}</h2></div>
            <div class="admin-card-body">{$fieldsHtml}</div>
        </div>
        HTML;
    }

    // =========================================================================
    // Response helpers
    // =========================================================================

    protected function htmlResponse(string $html, int $status = 200): Response
    {
        return Response::html($html, $status);
    }

    protected function jsonResponse(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $url, int $status = 302): Response
    {
        return new Response($status, ['Location' => $url], '');
    }

    // =========================================================================
    // DB helpers
    // =========================================================================

    protected function db(): \Cycle\Database\DatabaseInterface
    {
        return $this->app->make(\Cycle\Database\DatabaseInterface::class);
    }

    // =========================================================================
    // Inline CSS + JS (shared admin DesignSystem)
    // =========================================================================

    protected function adminCss(): string
    {
        return <<<CSS
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
        :root {
            --ant-primary: #1677ff;
            --ant-primary-hover: #4096ff;
            --ant-primary-active: #0958d9;
            --ant-bg: #f5f5f5;
            --ant-bg-container: #ffffff;
            --ant-bg-elevated: #ffffff;
            --ant-border: #d9d9d9;
            --ant-border-secondary: #f0f0f0;
            --ant-text: rgba(0,0,0,0.88);
            --ant-text-secondary: rgba(0,0,0,0.65);
            --ant-text-tertiary: rgba(0,0,0,0.45);
            --ant-success: #52c41a;
            --ant-warning: #faad14;
            --ant-error: #ff4d4f;
            --ant-radius: 8px;
            --ant-radius-lg: 12px;
            --sidebar-width: 248px;
            --shadow-card: 0 1px 2px rgba(0,0,0,0.03), 0 1px 6px -1px rgba(0,0,0,0.02), 0 2px 4px rgba(0,0,0,0.02);
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body.admin-admin { font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; background: var(--ant-bg); color: var(--ant-text); font-size: 14px; line-height: 1.5715; -webkit-font-smoothing: antialiased; }
        .admin-admin a { color: var(--ant-primary); text-decoration: none; transition: color .2s; }
        .admin-admin a:hover { color: var(--ant-primary-hover); }

        .admin-admin-layout { display: flex; min-height: 100vh; background: var(--ant-bg); }

        /* Sidebar */
        .admin-sidebar { width: var(--sidebar-width); background: var(--ant-bg-container); border-right: 1px solid var(--ant-border-secondary); display: flex; flex-direction: column; position: fixed; height: 100vh; z-index: 1000; }
        .admin-sidebar-brand { padding: 20px 24px; font-size: 20px; font-weight: 700; display: flex; align-items: center; gap: 10px; color: var(--ant-text); border-bottom: 1px solid var(--ant-border-secondary); }
        .admin-sidebar-brand span { color: var(--ant-primary); }
        .admin-nav-groups { padding: 12px; flex: 1; overflow-y: auto; }
        .admin-nav-item { display: flex; align-items: center; gap: 10px; padding: 10px 14px; border-radius: var(--ant-radius); color: var(--ant-text-secondary); font-weight: 500; cursor: pointer; margin-bottom: 2px; transition: all .2s; }
        .admin-nav-item:hover { background: rgba(0,0,0,0.04); color: var(--ant-text); }
        .admin-nav-item.active { background: #e6f4ff; color: var(--ant-primary); font-weight: 600; }
        .active-parent { color: var(--ant-text) !important; }
        .nav-icon { width: 24px; display: inline-flex; align-items: center; justify-content: center; color: var(--ant-text-tertiary); transition: color .2s; flex-shrink: 0; }
        .admin-nav-item:hover .nav-icon { color: var(--ant-text-secondary); }
        .admin-nav-item.active .nav-icon, .active-parent .nav-icon { color: var(--ant-primary); }
        .nav-chevron { margin-left: auto; opacity: .5; transition: transform .2s; }
        .is-open .nav-chevron { transform: rotate(180deg); }
        .admin-submenu { max-height: 0; overflow: hidden; transition: max-height .25s ease; }
        .is-open .admin-submenu { max-height: 800px; margin: 2px 0 6px; }
        .admin-submenu-item { display: flex; align-items: center; gap: 10px; padding: 9px 14px 9px 38px; border-radius: var(--ant-radius); color: var(--ant-text-secondary); font-size: 13.5px; transition: all .2s; }
        .admin-submenu-item:hover { background: rgba(0,0,0,0.04); color: var(--ant-text); }
        .admin-submenu-item.active { color: var(--ant-primary); background: #e6f4ff; font-weight: 600; }
        .sub-icon { width: 20px; display: inline-flex; align-items: center; justify-content: center; color: var(--ant-text-tertiary); flex-shrink: 0; }
        .admin-submenu-item:hover .sub-icon { color: var(--ant-text-secondary); }
        .admin-submenu-item.active .sub-icon { color: var(--ant-primary); }
        .admin-nav-badge { margin-left: auto; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 10px; background: #ff4d4f; color: #fff; font-size: 12px; font-weight: 600; display: inline-flex; align-items: center; justify-content: center; line-height: 1; }
        .sidebar-footer { padding: 16px; border-top: 1px solid var(--ant-border-secondary); }
        .nav-user-profile { display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: var(--ant-radius); background: var(--ant-bg); }
        .nav-user-profile .avatar { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; color: #fff; background: var(--ant-primary); flex-shrink: 0; }
        .nav-user-profile .info { flex: 1; display: flex; flex-direction: column; min-width: 0; }
        .nav-user-profile .name { font-size: 13.5px; font-weight: 600; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .nav-user-profile .role { font-size: 12px; color: var(--ant-text-tertiary); }
        .logout-btn { background: none; border: none; color: var(--ant-text-tertiary); cursor: pointer; padding: 6px; border-radius: 6px; }
        .logout-btn:hover { background: rgba(255,77,79,0.1); color: var(--ant-error); }

        /* Main */
        .admin-main-wrapper { flex: 1; margin-left: var(--sidebar-width); display: flex; flex-direction: column; min-width: 0; }
        .admin-main-header { padding: 14px 32px; border-bottom: 1px solid var(--ant-border-secondary); background: var(--ant-bg-container); position: sticky; top: 0; z-index: 900; display: flex; align-items: center; justify-content: space-between; gap: 24px; }
        .header-breadcrumb { flex: 1; }
        .admin-breadcrumbs { font-size: 14px; color: var(--ant-text-tertiary); }
        .admin-breadcrumbs a { color: var(--ant-text-secondary); }
        .header-actions { display: flex; align-items: center; gap: 16px; }
        .header-search { position: relative; display: flex; align-items: center; }
        .header-search svg { position: absolute; left: 12px; color: var(--ant-text-tertiary); }
        .header-search input { width: 260px; background: var(--ant-bg); border: 1px solid var(--ant-border); border-radius: var(--ant-radius); padding: 8px 12px 8px 38px; color: var(--ant-text); outline: none; transition: all .2s; }
        .header-search input:focus { border-color: var(--ant-primary); box-shadow: 0 0 0 2px rgba(22,119,255,0.1); background: #fff; }
        .header-notif { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 38px; height: 38px; border: none; border-radius: 10px; background: transparent; color: var(--ant-text-secondary); cursor: pointer; transition: all .2s; }
        .header-notif:hover { background: rgba(0,0,0,0.05); color: var(--ant-text); }
        .header-notif .pulse { position: absolute; top: 7px; right: 8px; width: 8px; height: 8px; background: var(--ant-error); border-radius: 50%; border: 2px solid #fff; }
        .admin-content-area { padding: 24px 32px; }
        .page-title { font-size: 20px; font-weight: 600; margin-bottom: 20px; color: var(--ant-text); }
        .section-title { font-size: 16px; font-weight: 600; margin: 24px 0 16px; }

        /* Buttons */
        .admin-btn { display: inline-flex; align-items: center; gap: 8px; padding: 6px 16px; border-radius: var(--ant-radius); font-size: 14px; font-weight: 500; cursor: pointer; transition: all .2s; border: 1px solid var(--ant-border); background: #fff; color: var(--ant-text); box-shadow: 0 2px 0 rgba(0,0,0,0.02); }
        .admin-btn:hover { border-color: var(--ant-primary-hover); color: var(--ant-primary-hover); }
        .admin-btn-primary { background: var(--ant-primary); border-color: var(--ant-primary); color: #fff; box-shadow: 0 2px 0 rgba(5,145,255,0.1); }
        .admin-btn-primary:hover { background: var(--ant-primary-hover); border-color: var(--ant-primary-hover); color: #fff; }
        .admin-btn-danger { background: #fff; border-color: var(--ant-error); color: var(--ant-error); }
        .admin-btn-danger:hover { background: var(--ant-error); color: #fff; }
        .admin-btn-ghost { background: transparent; border-color: transparent; box-shadow: none; }
        .admin-btn-sm { padding: 2px 8px; font-size: 13px; border-radius: 6px; }

        /* Cards */
        .admin-card { background: var(--ant-bg-container); border-radius: var(--ant-radius-lg); box-shadow: var(--shadow-card); margin-bottom: 20px; overflow: hidden; }
        .admin-card-header { padding: 16px 24px; border-bottom: 1px solid var(--ant-border-secondary); display: flex; align-items: center; justify-content: space-between; gap: 16px; }
        .admin-card-title { font-size: 16px; font-weight: 600; margin: 0; }
        .admin-card-body { padding: 24px; }

        /* Dashboard stat cards */
        .admin-dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .admin-stat-card { position: relative; background: var(--ant-bg-container); border-radius: var(--ant-radius-lg); box-shadow: var(--shadow-card); padding: 20px 22px; display: flex; align-items: center; gap: 16px; overflow: hidden; transition: transform .18s ease, box-shadow .18s ease; }
        .admin-stat-card::before { content: ''; position: absolute; inset: 0 auto 0 0; width: 3px; background: var(--stat-accent, var(--ant-primary)); }
        .admin-stat-card:hover { transform: translateY(-2px); box-shadow: 0 12px 28px -14px rgba(15,23,42,.35); }
        .stat-icon { width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; color: var(--stat-accent, var(--ant-primary)); background: var(--stat-accent-soft, #e8f1ff); }
        .stat-icon svg { width: 24px; height: 24px; }
        .stat-body { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        .stat-value { font-size: 25px; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .stat-label { font-size: 13px; color: var(--ant-text-secondary); }
        .stat-tone-blue { --stat-accent: #1677ff; --stat-accent-soft: #e8f1ff; }
        .stat-tone-violet { --stat-accent: #7c3aed; --stat-accent-soft: #f2ecff; }
        .stat-tone-green { --stat-accent: #12a150; --stat-accent-soft: #e6f8ef; }
        .stat-tone-amber { --stat-accent: #d98207; --stat-accent-soft: #fff3e0; }

        /* Order detail */
        .admin-order-head { display: flex; align-items: center; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; padding: 14px 20px; background: var(--ant-bg-container); border: 1px solid var(--ant-border-secondary); border-radius: var(--ant-radius-lg); box-shadow: var(--shadow-card); }
        .admin-order-head .admin-order-meta { display: flex; align-items: center; gap: 16px; color: var(--ant-text-secondary); font-size: 13px; }
        .admin-order-head .admin-order-meta span { display: inline-flex; align-items: center; gap: 6px; }
        .admin-order-head .admin-order-tags { display: flex; align-items: center; gap: 8px; margin-left: auto; }
        .admin-detail-grid { display: grid; grid-template-columns: minmax(0, 2fr) minmax(300px, 1fr); gap: 20px; align-items: start; }
        .admin-detail-side { display: flex; flex-direction: column; gap: 20px; }
        .admin-detail-list { padding: 6px 24px 12px; }
        .admin-detail-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 12px 0; border-bottom: 1px dashed var(--ant-border-secondary); }
        .admin-detail-row:last-child { border-bottom: none; }
        .admin-detail-row .k { display: inline-flex; align-items: center; gap: 8px; color: var(--ant-text-secondary); font-size: 13px; flex-shrink: 0; }
        .admin-detail-row .k svg { color: var(--ant-text-tertiary); }
        .admin-detail-row .v { text-align: right; font-weight: 500; overflow-wrap: anywhere; }
        .admin-detail-row .v.is-empty { color: var(--ant-text-tertiary); font-weight: 400; }
        .admin-card-sub { color: var(--ant-text-tertiary); font-size: 13px; }
        .admin-cell-amount { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .admin-cell-qty { text-align: center; }
        .admin-cell-index { color: var(--ant-text-tertiary); width: 1%; }
        .admin-table tfoot td { padding: 14px 16px; background: var(--ant-bg); font-weight: 600; border-top: 1px solid var(--ant-border-secondary); }
        .admin-total-label { text-align: right; color: var(--ant-text-secondary); text-transform: uppercase; font-size: 12px; letter-spacing: .04em; }
        .admin-total-value { font-size: 17px; color: var(--ant-primary); }
        .admin-empty { padding: 48px 24px; text-align: center; color: var(--ant-text-tertiary); }
        .admin-empty svg { display: block; margin: 0 auto 10px; color: var(--ant-border); }
        @media (max-width: 1100px) { .admin-detail-grid { grid-template-columns: 1fr; } }

        /* Tables */
        .admin-table-wrap { background: var(--ant-bg-container); border-radius: var(--ant-radius-lg); box-shadow: var(--shadow-card); overflow: auto; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { text-align: left; padding: 12px 16px; background: var(--ant-bg); font-weight: 600; font-size: 12px; letter-spacing: .04em; text-transform: uppercase; color: var(--ant-text-tertiary); border-bottom: 1px solid var(--ant-border-secondary); white-space: nowrap; }
        .admin-table td { padding: 12px 16px; border-bottom: 1px solid var(--ant-border-secondary); }
        .admin-table tbody tr:last-child td { border-bottom: none; }
        .admin-table tbody tr { transition: background .15s; }
        .admin-table tbody tr:hover { background: #fafcff; }
        .admin-row-actions { display: flex; gap: 8px; }
        .admin-cell-actions { width: 1%; white-space: nowrap; text-align: right; }
        .admin-thumb { width: 48px; height: 48px; object-fit: cover; border-radius: 6px; border: 1px solid var(--ant-border-secondary); background: var(--ant-bg); display: block; }

        /* Status badges */
        .badge { display: inline-flex; align-items: center; gap: 6px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; line-height: 1.6; border: 1px solid transparent; }
        .badge::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: currentColor; }
        .badge-success { background: #eaf8ef; color: #0f8a44; border-color: #c2e8d3; }
        .badge-muted { background: #eef2f7; color: #5b6b7f; border-color: #dce4ee; }
        .badge-info { background: #e8f1ff; color: #1568d8; border-color: #c6defb; }
        .badge-warning { background: #fff4e0; color: #a86504; border-color: #f6dcb0; }

        /* Compact icon action button */
        .admin-btn-icon { width: 34px; height: 34px; padding: 0; border-radius: 9px; display: inline-flex; align-items: center; justify-content: center; border: 1px solid var(--ant-border); background: #fff; color: var(--ant-text-secondary); cursor: pointer; transition: all .2s; }
        .admin-btn-icon:hover { border-color: var(--ant-primary); color: var(--ant-primary); background: #f0f7ff; }

        /* Anchor-based components carry a class on the <a> itself, so they lose
           to the generic `.admin-admin a` link colour (equal-or-higher
           specificity). Re-assert their own colours, otherwise a
           `.admin-btn-primary` link renders blue text on blue background. */
        .admin-admin a.admin-nav-item { color: var(--ant-text-secondary); }
        .admin-admin a.admin-nav-item:hover { color: var(--ant-text); }
        .admin-admin a.admin-nav-item.active { color: var(--ant-primary); }
        .admin-admin a.admin-submenu-item { color: var(--ant-text-secondary); }
        .admin-admin a.admin-submenu-item:hover { color: var(--ant-text); }
        .admin-admin a.admin-submenu-item.active { color: var(--ant-primary); }
        .admin-admin a.admin-btn { color: var(--ant-text); }
        .admin-admin a.admin-btn:hover { color: var(--ant-primary-hover); }
        .admin-admin a.admin-btn-primary, .admin-admin a.admin-btn-primary:hover { color: #fff; }
        .admin-admin a.admin-btn-ghost { color: var(--ant-text); }
        .admin-admin a.admin-btn-icon { color: var(--ant-text-secondary); }
        .admin-admin a.admin-btn-icon:hover { color: var(--ant-primary); }

        /* Forms */
        .admin-form { display: flex; flex-direction: column; gap: 16px; }
        .admin-field { display: flex; flex-direction: column; gap: 6px; }
        .admin-field-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
        .admin-field-label { font-weight: 500; }
        .admin-input, .admin-select, .admin-textarea { width: 100%; padding: 8px 12px; border: 1px solid var(--ant-border); border-radius: var(--ant-radius); color: var(--ant-text); background: #fff; outline: none; transition: all .2s; font-size: 14px; font-family: inherit; }
        .admin-input:focus, .admin-select:focus, .admin-textarea:focus { border-color: var(--ant-primary); box-shadow: 0 0 0 2px rgba(22,119,255,0.1); }
        .admin-textarea { min-height: 96px; resize: vertical; }
        .admin-field-hint { font-size: 12px; color: var(--ant-text-tertiary); }
        .admin-checkbox { width: 16px; height: 16px; accent-color: var(--ant-primary); }
        .admin-checkbox-label { display: flex; align-items: center; gap: 8px; }
        .admin-form-actions, .admin-submit-bar { display: flex; justify-content: flex-end; gap: 12px; margin-top: 8px; }

        /* Notices */
        .admin-notice { display: flex; align-items: center; gap: 8px; padding: 10px 16px; border-radius: var(--ant-radius); margin-bottom: 16px; font-weight: 500; border: 1px solid; }
        .admin-notice .notice-icon { flex-shrink: 0; }
        .admin-notice-success { background: #f6ffed; border-color: #b7eb8f; color: #389e0d; }
        .admin-notice-error { background: #fff2f0; border-color: #ffccc7; color: #cf1322; }
        .admin-notice-warning { background: #fffbe6; border-color: #ffe58f; color: #d48806; }
        .admin-notice-info { background: #e6f4ff; border-color: #91caff; color: #0958d9; }

        .admin-admin-footer { margin-top: 40px; padding: 20px 0; border-top: 1px solid var(--ant-border-secondary); display: flex; justify-content: space-between; font-size: 12px; color: var(--ant-text-tertiary); }
        CSS;
    }    protected function adminJs(): string
    {
        return <<<JS
        // Bulk action handler
        document.querySelectorAll('.admin-bulk-apply').forEach(btn => {
            btn.addEventListener('click', () => {
                const position = btn.dataset.position;
                const select   = document.querySelector('#bulk-action-selector-' + position);
                const action   = select ? select.value : '-1';
                if (action === '-1') { alert('Please select a bulk action.'); return; }
                const checked  = [...document.querySelectorAll('input[name="item[]"]:checked')].map(c => c.value);
                if (!checked.length) { alert('Please select at least one item.'); return; }
                const confirm  = select.options[select.selectedIndex].dataset.confirm;
                if (confirm && !window.confirm(confirm)) return;
                fetch('/api/' + window.location.pathname.split('/')[2], {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-Bulk-Action': action},
                    body: JSON.stringify({ids: checked, action})
                }).then(r => r.json()).then(d => { if (d.success) location.reload(); else alert(d.message || 'Error'); });
            });
        });

        // Select-all checkbox
        const selectAll = document.getElementById('cb-select-all-1');
        if (selectAll) {
            selectAll.addEventListener('change', () => {
                document.querySelectorAll('input[name="item[]"]').forEach(c => c.checked = selectAll.checked);
            });
        }

        // Multi-level menu toggle
        document.querySelectorAll('[data-toggle="submenu"]').forEach(parent => {
            parent.addEventListener('click', () => {
                const wrapper = parent.closest('.admin-nav-group-wrapper');
                
                // Close others (Accordion style)
                document.querySelectorAll('.admin-nav-group-wrapper').forEach(other => {
                    if (other !== wrapper) other.classList.remove('is-open');
                });
                
                wrapper.classList.toggle('is-open');
            });
        });

        // Non-GET row actions
        JS;
    }
}
