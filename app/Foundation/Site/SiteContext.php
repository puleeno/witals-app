<?php

declare(strict_types=1);

namespace App\Foundation\Site;

use App\Foundation\Application;
use Cycle\Database\DatabaseProviderInterface;

/**
 * SiteContext — builds the shared data every public page needs (site settings,
 * header menu from the category tree, footer text). Keeps module controllers
 * small and ensures header/footer parity with the legacy site.
 */
class SiteContext
{
    /** Canonical public origin (legacy site absolute URLs). */
    public const HOST = 'https://xanhvina.com';

    private array $settings = [];
    private array $settingshow = [];

    public function __construct(
        private readonly Application $app,
        private readonly DatabaseProviderInterface $dbal,
    ) {
        $this->load();
    }

    private function load(): void
    {
        try {
            foreach ($this->dbal->database()->select()->from('settings')->fetchAll() as $r) {
                $this->settings[(string) $r['name']] = (string) $r['value'];
            }
        } catch (\Throwable) {
        }
        try {
            // legacy `settingshow` (JSON) → settings key `site_options`
            $j = json_decode((string) ($this->settings['site_options'] ?? ''), true);
            if (is_array($j)) {
                $this->settingshow = $j;
            }
        } catch (\Throwable) {
        }
    }

    private function cartCount(): int
    {
        try {
            $session = $this->app->make(\Witals\Framework\Contracts\Session\SessionInterface::class);
            $session->start();
            $cart = $session->get('ecommerce_cart', []);
            if (!is_array($cart)) {
                return 0;
            }
            $n = 0;
            foreach ($cart as $item) {
                $n += (int) (is_array($item) ? ($item['qty'] ?? 1) : 1);
            }

            return $n;
        } catch (\Throwable) {
            return 0;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function build(): array
    {
        $dirPath = (string) ($this->settings['dir_path'] ?? '');

        $user = null;
        try {
            $tokenId = $_COOKIE['token'] ?? null;
            if (is_string($tokenId) && $tokenId !== '') {
                $storage = $this->app->make(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $storage->load($tokenId);
                $user = $token ? $token->getPayload() : null;
            }
        } catch (\Throwable) {
            $user = null;
        }
        $isAdmin = $this->isAdminUser($user);
        $adminName = is_array($user) ? (string) ($user['name'] ?? $user['email'] ?? 'Admin') : '';
        $renderContext = $this->renderContext();
        $adminBar = $isAdmin ? $this->buildAdminBar($adminName, $renderContext) : '';

        return [
            'site_name'        => (string) ($this->settings['site_name'] ?? config('app.name', 'Xanhvina')),
            'site_url'         => (string) config('app.url', ''),
            'site_description' => (string) ($this->settings['site_description'] ?? ''),
            'site_keywords'    => (string) ($this->settings['site_keywords'] ?? ''),
            'langcode'         => 'vi',
            'dir_path'         => $dirPath,
            'lang_dir'         => '',
            'hotline'          => (string) ($this->settingshow['hotline'] ?? ''),
            'company_name'     => (string) ($this->settingshow['companyname'] ?? ''),
            'companyaddress'   => (string) ($this->settingshow['companyaddress'] ?? ''),
            'companyphone'     => (string) ($this->settingshow['companyphone'] ?? ''),
            'companyemail'     => (string) ($this->settingshow['companyemail'] ?? ''),
            'companywebsite'   => (string) ($this->settingshow['companywebsite'] ?? ''),
            'facebook'         => (string) ($this->settingshow['facebook'] ?? ''),
            'youtube'          => (string) ($this->settingshow['youtube'] ?? ''),
            'googleplus'       => (string) ($this->settingshow['googleplus'] ?? ''),
            'fanpage'          => (string) ($this->settingshow['fanpage'] ?? ''),
            'twitter'          => (string) ($this->settingshow['twitter'] ?? ''),
            'instagram'        => (string) ($this->settingshow['instagram'] ?? ''),
            'copyright'        => (string) ($this->staticValue('copyright', 'content') ?: 'Copyright © 2023 by Xanhvina'),
            'quantity'         => $this->cartCount(),
            'logo'             => $this->buildLogo($dirPath),
            'menubar'          => $this->buildMenubar(),
            'menuMobile'       => $this->buildMenuMobile(),
            'slideshow'        => '',
            'footername'       => (string) ($this->staticValue('footer', 'name')),
            'textfooter'       => (string) ($this->staticValue('footer', 'content')),
            'toppage'          => '',
            'header_tag'       => '',
            'bodypage'         => '',
            'canonical'        => '',
            'site_image'       => '',
            'page_title'       => (string) ($this->settings['site_name'] ?? config('app.name', 'Xanhvina')),
            'page_description' => (string) ($this->settings['site_description'] ?? ''),
            'page_keywords'    => (string) ($this->settings['site_keywords'] ?? ''),
            'page_url'         => '',
            'page_image'       => self::HOST . '/uploaded/logo/logo.png',
            'is_admin'         => $isAdmin,
            'admin_user_name'  => $adminName,
            'admin_bar'        => $adminBar,
            'render_context'   => $renderContext->toArray(),
        ];
    }

    /**
     * Admin bar HTML for the currently authenticated admin (cookie token).
     * Reused by other renderers (e.g. Embroidery DocumentRenderer).
     */
    public function adminBar(): string
    {
        $user = null;
        try {
            $tokenId = $_COOKIE['token'] ?? null;
            if (is_string($tokenId) && $tokenId !== '') {
                $storage = $this->app->make(\Witals\Framework\Contracts\Auth\TokenStorageInterface::class);
                $token = $storage->load($tokenId);
                $user = $token ? $token->getPayload() : null;
            }
        } catch (\Throwable) {
            $user = null;
        }

        if (!$this->isAdminUser($user)) {
            return '';
        }
        $name = htmlspecialchars((string) ($user['name'] ?? $user['email'] ?? 'Admin'), ENT_QUOTES);

        return $this->buildAdminBar($name, $this->renderContext());
    }

    /**
     * Admin check for the current token: payload role first, then RBAC lookup
     * by user_id so tokens without a role claim still get the admin bar.
     *
     * @param array<string, mixed>|null $user
     */
    private function isAdminUser(?array $user): bool
    {
        if (!is_array($user)) {
            return false;
        }
        $allowed = ['admin', 'super_admin', 'administrator', 'editor'];
        $role = $user['role'] ?? null;
        if (is_string($role) && in_array(strtolower($role), $allowed, true)) {
            return true;
        }
        $roles = $user['roles'] ?? null;
        if (is_array($roles)) {
            foreach ($roles as $r) {
                if (is_string($r) && in_array(strtolower($r), $allowed, true)) {
                    return true;
                }
            }
        }
        if (isset($user['user_id'])) {
            try {
                return (bool) $this->app
                    ->make(\App\Foundation\Auth\Contracts\RoleRepositoryInterface::class)
                    ->userHasRole($user['user_id'], $allowed);
            } catch (\Throwable) {
            }
        }

        return false;
    }

    private function renderContext(): \App\Foundation\Context\RenderContext
    {
        try {
            return $this->app->make(\App\Foundation\Context\RenderContextResolver::class)->resolve();
        } catch (\Throwable) {
            return new \App\Foundation\Context\RenderContext('/', []);
        }
    }

    private function buildAdminBar(string $name, ?\App\Foundation\Context\RenderContext $context = null): string
    {
        $targets = $context?->editTargets() ?? [];
        $objectLinks = '';
        $typeLinks = '';
        foreach ($targets as $target) {
            $link = '<a href="' . htmlspecialchars($target['url'], ENT_QUOTES) . '">'
                . htmlspecialchars($target['label'], ENT_QUOTES) . '</a>';
            if ($target['group'] === 'object') {
                $objectLinks .= $link;
            } else {
                $typeLinks .= $link;
            }
        }
        $editMenu = '';
        if ($objectLinks !== '' || $typeLinks !== '') {
            $editMenu = '<details class="xv-ab-menu"><summary>Sửa</summary><div class="xv-ab-sub">'
                . $objectLinks
                . ($objectLinks !== '' && $typeLinks !== '' ? '<div class="xv-ab-sep"></div>' : '')
                . $typeLinks
                . '</div></details>';
        }

        $templateId = \App\Foundation\Embroidery\BuilderTemplateResolver::fromContext($context);

        return '<style>'
            . 'html{margin-top:32px !important;}'
            . '#xv-admin-bar{position:fixed;top:0;left:0;right:0;height:32px;background:#1d2327;color:#fff;z-index:99999;display:flex;align-items:center;padding:0 16px;font-family:Arial,sans-serif;font-size:13px;white-space:nowrap;overflow-x:auto;overflow-y:hidden;}#xv-admin-bar>*{flex:0 0 auto;}'
            . '#xv-admin-bar a{color:#fff;text-decoration:none;margin-right:16px;}'
            . '#xv-admin-bar a:hover{color:#72aee6;}'
            . '#xv-admin-bar .xv-ab-title{font-weight:600;margin-right:24px;}'
            . '#xv-admin-bar .xv-ab-right{margin-left:auto;display:flex;align-items:center;gap:12px;}'
            . '#xv-admin-bar form{display:inline;margin:0;}'
            . '#xv-admin-bar button{background:none;border:none;color:#fff;cursor:pointer;font-size:13px;padding:0;}'
            . '#xv-admin-bar button:hover{color:#72aee6;}'
            . '#xv-admin-bar .xv-ab-menu{position:relative;}'
            . '#xv-admin-bar .xv-ab-menu>summary{list-style:none;cursor:pointer;color:#fff;margin-right:16px;}'
            . '#xv-admin-bar .xv-ab-menu>summary::-webkit-details-marker{display:none;}'
            . '#xv-admin-bar .xv-ab-menu[open]>summary{color:#72aee6;}'
            . '#xv-admin-bar .xv-ab-sub{position:absolute;top:28px;left:0;background:#1d2327;border:1px solid #3c434a;border-radius:4px;min-width:220px;padding:6px 0;z-index:100000;display:flex;flex-direction:column;}'
            . '#xv-admin-bar .xv-ab-sub a{padding:6px 12px;margin:0;white-space:nowrap;}'
            . '#xv-admin-bar .xv-ab-sep{height:1px;background:#3c434a;margin:4px 0;}'
            . '</style>'
            . '<div id="xv-admin-bar">'
            . '<a class="xv-ab-title" href="/dashboard">Xanhvina Admin</a>'
            . '<a href="/dashboard">Bảng điều khiển</a>'
            . $editMenu
            . '<a href="/builder/' . htmlspecialchars($templateId, ENT_QUOTES) . '">Sửa layout</a>'
            . '<a href="/">Xem trang</a>'
            . '<div class="xv-ab-right"><span>Xin chào, ' . $name . '</span>'
            . '<form method="post" action="/logout"><button type="submit">Đăng xuất</button></form></div>'
            . '</div>';
    }

    private function buildLogo(string $dirPath): string
    {
        $row = null;
        try {
            $db = $this->dbal->database();
            $cats = $db->select()->from('categories')
                ->where('position', 'LIKE', '%:logosite:%')
                ->fetchAll();
            $catIds = array_map(static fn ($c) => (int) $c['id'], $cats);
            if ($catIds !== []) {
                $rows = $db->select()->from('banners')
                    ->where('is_active', 1)
                    ->where('category_id', 'IN', $catIds)
                    ->orderBy('sort_order', 'ASC')
                    ->orderBy('title', 'ASC')
                    ->limit(1)
                    ->fetchAll();
                $row = isset($rows[0]) ? \App\Support\Legacy::map($rows[0], 'logo') : null;
            }
        } catch (\Throwable) {
            $row = null;
        }
        if ($row === null || empty($row['image'])) {
            return '';
        }

        $name = htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES);
        $image = htmlspecialchars((string) $row['image'], ENT_QUOTES);

        return '<a href="/"><img src="' . $image . '" alt="' . $name . '" style="max-width:100%; margin:0 auto"  /></a>';
    }

    /**
     * Build the header menu byte-exactly like the legacy site (same markup,
     * indentation, tabs and blank lines as live-mirror): top-level items from
     * vitri LIKE '%:menubar:%', 2 submenu levels, `active` on the current
     * branch (levels 1-2 only, as in legacy).
     */
    private function buildMenubar(): string
    {
        try {
            $items = $this->dbal->database()
                ->select()->from('categories')
                ->where('is_active', 1)
                ->where('position', 'LIKE', '%:menubar:%')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->fetchAll();
            $items = \App\Support\Legacy::mapAll($items, 'category');
        } catch (\Throwable) {
            return '';
        }

        $chain = $this->branchChain();

        $out = "<ul class=\"nav  hide-on-tab hide-on-mobile\">\n\n\n";
        $last = count($items) - 1;
        foreach ($items as $i => $rs) {
            if ((int) ($rs['id_category'] ?? 0) <= 0) {
                continue;
            }
            $idc = (int) $rs['id_category'];
            $imageadv = trim((string) ($rs['imageadv'] ?? ''));
            $link = $this->menuLink((string) ($rs['url'] ?? ''));
            $target = (int) ($rs['target'] ?? 0) === 1 ? " target='_blank'" : '';
            $active = in_array($idc, $chain, true) ? 'active ' : ' ';

            $submenu = $this->menuChildren($idc);
            $hasSub = count($submenu) > 0 ? $this->renderSubMenu($submenu, $chain) : '';

            $img = $imageadv !== ''
                ? '<img class="flas-sales" src="' . htmlspecialchars($imageadv, ENT_QUOTES) . '"  width="100%">'
                : '';

            $out .= '    <li class="' . $active . '" style=" " >  <a href="' . htmlspecialchars($link, ENT_QUOTES) . '"' . $target . '  class="">' . $img . ' ' . htmlspecialchars(strip_tags((string) $rs['name']), ENT_QUOTES) . ' </a>' . "\n"
                . "\t\t\n\t\t\n\t\t\n\t\t\n"
                . $hasSub
                . "\n\n\n\n"
                . '    </li>' . "\n";
            if ($i !== $last) {
                $out .= "\n";
            }
        }
        $out .= "\t\n\t\n</ul> " . str_repeat("\n", 24);

        return $out;
    }

    /**
     * Mobile slide menu (`<nav id="menu">`) — byte-exact replica of the legacy
     * menu markup: menubar categories plus their whole subtree, depth up to 4.
     */
    private function buildMenuMobile(): string
    {
        try {
            $items = $this->dbal->database()
                ->select()->from('categories')
                ->where('is_active', 1)
                ->where('position', 'LIKE', '%:menubar:%')
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->fetchAll();
            $items = \App\Support\Legacy::mapAll($items, 'category');
        } catch (\Throwable) {
            return '';
        }

        $parts = [];
        foreach ($items as $rs) {
            $parts[] = $this->menuMobileItem($rs, 0);
        }

        return "<ul>\n\n        \n        "
            . implode("\n        ", $parts)
            . "\n    </ul>";
    }

    /** @param array<string, mixed> $rs */
    private function menuMobileItem(array $rs, int $depth): string
    {
        $url = htmlspecialchars($this->menuLink((string) ($rs['url'] ?? '')), \ENT_QUOTES);
        $name = htmlspecialchars(strip_tags((string) ($rs['name'] ?? '')), \ENT_QUOTES);
        $children = $depth < 3 ? $this->menuChildren((int) ($rs['id_category'] ?? 0)) : [];

        if ($depth === 0) {
            $a = '<a class="" href="' . $url . '">' . $name . '</a>';
            if ($children === []) {
                return '<li>' . $a . "\n\n\n\n\n        </li>";
            }
            $sub = [];
            foreach ($children as $c) {
                $sub[] = $this->menuMobileItem($c, 1);
            }

            return '<li>' . $a . "\n\n\n            <ul>\n\n                "
                . implode("\n                ", $sub)
                . "\n\n            </ul>\n\n\n        </li>";
        }

        if ($depth === 1) {
            $a = '<a  href="' . $url . '">' . $name . '</a>';
            if ($children === []) {
                return '<li>' . $a . "\n\n                </li>";
            }
            $sub = [];
            foreach ($children as $c) {
                $sub[] = $this->menuMobileItem($c, 2);
            }

            return '<li>' . $a . "\n                    <ul>\n                        "
                . implode("\n                        ", $sub)
                . "\n                    </ul>\n\n                </li>";
        }

        if ($depth === 2) {
            if ($children === []) {
                return '<li><a href="' . $url . '">' . '- ' . $name . "</a>\n                        </li>";
            }
            $a = '<a href="' . $url . '">' . '- ' . $name . '</a>';
            $sub = [];
            foreach ($children as $c) {
                $sub[] = $this->menuMobileItem($c, 3);
            }

            return '<li>' . $a . "\n                            <ul>\n                                "
                . implode("\n                                ", $sub)
                . "\n                            </ul>\n                        </li>";
        }

        return '<li><a href="' . $url . '">' . $name . '</a></li>';
    }

    /**
     * @param array<int, array<string, mixed>> $submenu
     * @param array<int, int> $chain current category id + ancestors
     */
    private function renderSubMenu(array $submenu, array $chain): string
    {
        $out = "        <ul class=\"\">\n";
        foreach ($submenu as $rs1) {
            if ((int) ($rs1['id_category'] ?? 0) <= 0) {
                continue;
            }
            $idc1 = (int) $rs1['id_category'];
            $t1 = (int) ($rs1['target'] ?? 0) === 1 ? " target='_blank'" : '';
            $cls = in_array($idc1, $chain, true) ? 'active' : '';
            $out .= '            <li class="' . $cls . '"><a href="' . htmlspecialchars($this->menuLink((string) $rs1['url']), ENT_QUOTES) . '"' . $t1 . ' >' . htmlspecialchars(strip_tags((string) $rs1['name']), ENT_QUOTES) . '</a>' . "\n";
            $sub2 = $this->menuChildren($idc1);
            if (count($sub2) > 0) {
                $out .= "                <ul>\n";
                foreach ($sub2 as $rs2) {
                    $t2 = (int) ($rs2['target'] ?? 0) === 1 ? " target='_blank'" : '';
                    $out .= '                    <li class=""><a href="' . htmlspecialchars($this->menuLink((string) $rs2['url']), ENT_QUOTES) . '"' . $t2 . ' >' . htmlspecialchars(strip_tags((string) $rs2['name']), ENT_QUOTES) . '</a> </li>' . "\n";
                }
                $out .= "                </ul>\n";
            }
            $out .= "            </li>\n";
        }

        return $out . "        </ul>\n";
    }

    private function menuLink(string $url): string
    {
        if (str_starts_with($url, '//') || str_starts_with($url, 'http')) {
            return $url;
        }

        return '/' . ltrim($url, '/');
    }

    /**
     * Current category id derived from the request path (first segment),
     * plus its ancestors — used for the menu `active` state.
     *
     * @return array<int, int>
     */
    private function branchChain(): array
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $path = parse_url($uri, PHP_URL_PATH);
        $seg = explode('/', trim(is_string($path) ? $path : '', '/'))[0] ?? '';
        if ($seg === '') {
            return [];
        }
        try {
            $rows = $this->dbal->database()
                ->select()->from('categories')
                ->where('url', '/' . $seg . '/')
                ->limit(1)
                ->fetchAll();
        } catch (\Throwable) {
            return [];
        }
        $id = (int) ($rows[0]['id'] ?? 0);

        $chain = [];
        $guard = 0;
        while ($id > 0 && $guard++ < 10 && !in_array($id, $chain, true)) {
            $chain[] = $id;
            try {
                $rows = $this->dbal->database()
                    ->select()->from('categories')
                    ->where('id', $id)
                    ->limit(1)
                    ->fetchAll();
            } catch (\Throwable) {
                break;
            }
            $id = (int) ($rows[0]['parent_id'] ?? 0);
        }

        return $chain;
    }

    /**
     * Read a value from the merged `settings` KV table (legacy `static` rows
     * were stored as a JSON object per key).
     */
    private function staticValue(string $inwhere, string $column): string
    {
        try {
            $rows = $this->dbal->database()
                ->select()->from('settings')
                ->where('name', $inwhere)
                ->limit(1)
                ->fetchAll();
            $j = json_decode((string) ($rows[0]['value'] ?? ''), true);

            return is_array($j) ? (string) ($j[$column] ?? '') : '';
        } catch (\Throwable) {
            return '';
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function menuChildren(int $idc): array
    {
        try {
            $rows = $this->dbal->database()
                ->select()->from('categories')
                ->where('is_active', 1)
                ->where('parent_id', $idc)
                ->orderBy('sort_order', 'ASC')
                ->orderBy('name', 'ASC')
                ->limit(100)
                ->fetchAll();

            return \App\Support\Legacy::mapAll($rows, 'category');
        } catch (\Throwable) {
            return [];
        }
    }

}