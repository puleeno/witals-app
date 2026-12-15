<?php

declare(strict_types=1);

namespace App\Foundation\Admin;

use App\Foundation\Application;
use App\Foundation\Database\ModuleSchemaManager;
use Cycle\Database\DatabaseProviderInterface;
use Witals\Framework\Http\Request;
use Witals\Framework\Http\Response;

/**
 * ModuleCrudController — a generic, schema-driven CRUD backend for data modules.
 *
 * Any module that declares an `admin.crud` block in module.json is
 * automatically manageable from the dashboard with zero per-module code:
 *
 *   "admin": {
 *     "group": "Nội dung",
 *     "nav":  { "label": "Newsletter", "url": "/dashboard/newsletter", "icon": "✉️" },
 *     "crud": { "table": "newsletter", "title_field": "email",
 *               "list_fields": ["email", "created_at"] }
 *   }
 *
 * Routes (registered by ModuleCrudServiceProvider):
 *   GET  /dashboard/{module}              list
 *   GET  /dashboard/{module}/create       create form
 *   POST /dashboard/{module}              insert
 *   GET  /dashboard/{module}/{id}/edit    edit form
 *   POST /dashboard/{module}/{id}         update
 *   POST /dashboard/{module}/{id}/delete  delete
 *   GET  /api/{module}                    JSON list
 */
class ModuleCrudController extends AdminController
{
    public function __construct(
        Application $app,
        private readonly DatabaseProviderInterface $dbal,
    ) {
        parent::__construct($app);
    }

    // ---------------------------------------------------------------------
    // HTML: list
    // ---------------------------------------------------------------------
    public function index(Request $request, string $module): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::html($this->adminPage('Không tìm thấy', '<p>Module không hợp lệ.</p>'), 404);
        }

        $rows = $this->rows($def['table'], $def['filters'] ?? []);
        $cols = $def['list_fields'];

        $imageCol = $this->imageColumn($def);
        $parentCol = $this->hasColumn($def, 'parent_id') ? 'parent_id'
            : ($this->hasColumn($def, 'parentid') ? 'parentid' : null);
        $titleField = (string) ($def['title_field'] ?? ($cols[0] ?? 'name'));
        $depths = $parentCol !== null ? $this->depthMap($rows, $parentCol) : [];

        $head = $imageCol !== null ? '<th>Ảnh</th>' : '';
        foreach ($cols as $c) {
            $head .= '<th>' . htmlspecialchars($c, ENT_QUOTES) . '</th>';
        }
        $head .= '<th>Thao tác</th>';

        $body = '';
        foreach ($rows as $row) {
            $body .= '<tr>';
            if ($imageCol !== null) {
                $src = trim((string) ($row[$imageCol] ?? ''));
                $body .= '<td><img class="admin-thumb" src="' . htmlspecialchars($src, ENT_QUOTES) . '" alt=""></td>';
            }
            foreach ($cols as $c) {
                $val = (string) ($row[$c] ?? '');
                if ($parentCol !== null && $c === $titleField && ($depths[$row[$def['pk']] ?? 0] ?? 0) > 0) {
                    $val = str_repeat('— ', (int) $depths[$row[$def['pk']]]) . $val;
                }
                $body .= '<td>' . htmlspecialchars($val, ENT_QUOTES) . '</td>';
            }
            $id = (int) ($row[$def['pk']] ?? 0);
            $base = '/dashboard/' . $module;
            $body .= '<td class="admin-row-actions">'
                . '<a href="' . $base . '/' . $id . '/edit" class="admin-btn admin-btn-sm">Sửa</a> '
                . '<form method="post" action="' . $base . '/' . $id . '/delete" style="display:inline" onsubmit="return confirm(\'Xóa?\')">'
                . '<button class="admin-btn admin-btn-sm admin-btn-danger">Xóa</button></form>'
                . '</td>';
            $body .= '</tr>';
        }

        if ($body === '') {
            $body = '<tr><td colspan="' . (count($cols) + ($imageCol !== null ? 2 : 1)) . '" style="text-align:center;color:var(--text-dim)">Chưa có dữ liệu</td></tr>';
        }

        $content = '<div class="admin-table-wrap"><table class="admin-table"><thead><tr>'
            . $head . '</tr></thead><tbody>' . $body . '</tbody></table></div>';

        return Response::html($this->adminPage($def['title'], $content, [
            'new_url' => '/dashboard/' . $module . '/create',
        ]));
    }

    // ---------------------------------------------------------------------
    // HTML: create / edit form
    // ---------------------------------------------------------------------
    public function create(Request $request, string $module): Response
    {
        return $this->form($module, [], '/dashboard/' . $module, 'Thêm mới');
    }

    public function edit(Request $request, string $module, int $id): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::html($this->adminPage('Không tìm thấy', '<p>Module không hợp lệ.</p>'), 404);
        }
        $row = $this->find($def['table'], $def['pk'], $id);

        return $this->form($module, $row, '/dashboard/' . $module . '/' . $id, 'Cập nhật');
    }

    private function form(string $module, array $row, string $action, string $label): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::html($this->adminPage('Không tìm thấy', '<p>Module không hợp lệ.</p>'), 404);
        }

        $fields = '';
        $allowed = is_array($def['form_fields']) ? $def['form_fields'] : null;
        foreach ($def['columns'] as $col) {
            $name = $col['name'];
            if (in_array($name, [$def['pk'], 'created_at', 'updated_at'], true)) {
                continue;
            }
            if ($allowed !== null && !in_array($name, $allowed, true)) {
                continue;
            }
            $rawValue = (string) ($row[$name] ?? '');
            $value = htmlspecialchars($rawValue, ENT_QUOTES);
            $type = $col['type'];
            $isLongText = in_array($type, ['longtext', 'mediumtext'], true)
                || in_array($name, ['content', 'intro', 'description', 'body'], true);
            $input = match (true) {
                $isLongText => $this->markdownEditor($name, $rawValue),
                $type === 'text' || $type === 'textarea' =>
                    '<textarea name="' . $name . '" class="admin-input" rows="3">' . $value . '</textarea>',
                $type === 'boolean' || $type === 'bool' =>
                    '<select name="' . $name . '" class="admin-input"><option value="0"' . ($value === '1' ? '' : ' selected') . '>Không</option><option value="1"' . ($value === '1' ? ' selected' : '') . '>Có</option></select>',
                $type === 'integer' || $type === 'biginteger' || $type === 'tinyint' || $type === 'smallint' || $type === 'decimal' || $type === 'float' =>
                    '<input type="number" name="' . $name . '" value="' . $value . '" class="admin-input">',
                $type === 'datetime' || $type === 'date' || $type === 'timestamp' =>
                    '<input type="datetime-local" name="' . $name . '" value="' . $value . '" class="admin-input">',
                default =>
                    '<input type="text" name="' . $name . '" value="' . $value . '" class="admin-input">',
            };
            $fields .= '<div class="admin-field"><label>' . htmlspecialchars($name, ENT_QUOTES) . '</label>' . $input . '</div>';
        }

        $content = '<form method="post" action="' . $action . '" class="admin-form">'
            . $fields
            . '<div class="admin-form-actions"><button class="admin-btn admin-btn-primary">' . $label . '</button>'
            . '<a href="/dashboard/' . $module . '" class="admin-btn">Hủy</a></div>'
            . '</form>';

        return Response::html($this->adminPage($def['title'], $content, [
            'breadcrumbs' => ['Dashboard' => '/dashboard', $def['title'] => '/dashboard/' . $module],
        ]));
    }

    /**
     * Milkdown (Crepe) WYSIWYG editor — markdown by default, loads HTML.
     * A hidden textarea (same field name) is synced with the editor's
     * markdown on change/submit. Existing HTML content is converted to
     * markdown (Turndown) before loading. Display renders markdown via
     * Markdown::render (HTML also passes through).
     */
    private function markdownEditor(string $name, string $value): string
    {
        static $assets = false;
        $inject = '';
        if (!$assets) {
            $assets = true;
            $inject = self::markdownAssets();
        }

        $safeName = htmlspecialchars($name, ENT_QUOTES);

        return $inject
            . '<div class="md-editor" data-md-editor>'
            . '<div class="md-toolbar">'
            . '<button type="button" data-cmd="bold" title="Đậm"><b>B</b></button>'
            . '<button type="button" data-cmd="italic" title="Nghiêng"><i>I</i></button>'
            . '<button type="button" data-cmd="underline" title="Gạch chân"><u>U</u></button>'
            . '<button type="button" data-cmd="strikeThrough" title="Gạch ngang"><s>S</s></button>'
            . '<span class="md-sep"></span>'
            . '<button type="button" data-cmd="formatBlock" data-val="h2" title="Tiêu đề">H</button>'
            . '<button type="button" data-cmd="formatBlock" data-val="p" title="Đoạn văn">&#182;</button>'
            . '<button type="button" data-cmd="formatBlock" data-val="blockquote" title="Trích dẫn">&#8220;</button>'
            . '<span class="md-sep"></span>'
            . '<button type="button" data-cmd="insertUnorderedList" title="Danh sách &#8226;">&#8226;</button>'
            . '<button type="button" data-cmd="insertOrderedList" title="Danh sách 1.">1.</button>'
            . '<span class="md-sep"></span>'
            . '<button type="button" data-cmd="createLink" title="Liên kết">&#128279;</button>'
            . '<button type="button" data-cmd="removeFormat" title="Xoá định dạng">&#9003;</button>'
            . '<button type="button" data-cmd="undo" title="Hoàn tác">&#8630;</button>'
            . '<button type="button" data-cmd="redo" title="Làm lại">&#8635;</button>'
            . '<span class="md-hint">Markdown</span>'
            . '</div>'
            . '<div class="md-milkdown"></div>'
            . '<textarea name="' . $safeName . '" class="md-sync md-source" rows="12">' . htmlspecialchars($value, ENT_QUOTES) . '</textarea>'
            . '</div>';
    }

    private static function markdownAssets(): string
    {
        return <<<'HTML'
<link rel="stylesheet" href="/js/milkdown-editor.css?v=20261129c"/>
<style>
.md-editor{border:1px solid var(--ant-border-secondary,#e5e7eb);border-radius:8px;overflow:hidden;background:#fff}
.md-toolbar{display:flex;flex-wrap:wrap;align-items:center;gap:2px;padding:7px 8px;background:linear-gradient(180deg,#ffffff,#f7f9fc);border-bottom:1px solid var(--ant-border-secondary,#e5e7eb);box-shadow:0 1px 2px rgba(0,0,0,.03)}
.md-toolbar button{border:1px solid var(--ant-border-secondary,#e5e7eb);background:#fff;border-radius:6px;min-width:32px;height:32px;padding:0 8px;cursor:pointer;font-size:13px;font-weight:600;line-height:1;color:var(--ant-text,#1f2937);display:inline-flex;align-items:center;justify-content:center;transition:all .15s;box-shadow:0 1px 1px rgba(0,0,0,.04)}
.md-toolbar button:hover{background:#e6f4ff;color:var(--ant-primary,#1677ff);border-color:#91caff;box-shadow:0 1px 3px rgba(22,119,255,.2)}
.md-toolbar button:active{background:#bae0ff;transform:translateY(1px)}
.md-toolbar .md-sep{width:1px;height:22px;background:var(--ant-border-secondary,#e5e7eb);margin:0 4px}
.md-toolbar .md-hint{margin-left:auto;font-size:12px;color:#9ca3af;padding:0 8px;font-weight:500}
.md-milkdown{min-height:200px}
.md-milkdown .ProseMirror{outline:none;min-height:200px;padding:12px 14px}
.md-source{display:block;width:100%;min-height:200px;border:none;outline:none;padding:12px 14px;font-family:var(--font-mono,monospace);font-size:13.5px;box-sizing:border-box}
.md-editor.md-enhanced .md-source{display:none}
</style>
<script src="/js/milkdown-editor.js?v=20261129c" defer></script>
HTML;
    }

    // ---------------------------------------------------------------------
    // HTML: write actions
    // ---------------------------------------------------------------------
    public function store(Request $request, string $module): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::html('<p>Module không hợp lệ.</p>', 404);
        }
        $data = $this->filterData($def, (array) $request->post());
        $data = $this->applyFilters($def, $data);
        if ($this->hasColumn($def, 'created_at')) {
            $data['created_at'] = new \DateTimeImmutable('now');
        }
        $this->insert($def['table'], $data);

        return Response::redirect('/dashboard/' . $module);
    }

    public function update(Request $request, string $module, int $id): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::html('<p>Module không hợp lệ.</p>', 404);
        }
        $data = $this->filterData($def, (array) $request->post());
        $data = $this->applyFilters($def, $data);
        if ($this->hasColumn($def, 'updated_at')) {
            $data['updated_at'] = new \DateTimeImmutable('now');
        }
        $this->updateRow($def['table'], $def['pk'], $id, $data);

        return Response::redirect('/dashboard/' . $module);
    }

    public function destroy(Request $request, string $module, int $id): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::html('<p>Module không hợp lệ.</p>', 404);
        }
        $this->delete($def['table'], $def['pk'], $id);

        return Response::redirect('/dashboard/' . $module);
    }

    // ---------------------------------------------------------------------
    // JSON API
    // ---------------------------------------------------------------------
    public function apiList(Request $request, string $module): Response
    {
        $def = $this->resolve($module);
        if ($def === null) {
            return Response::json(['error' => 'module not found'], 404);
        }

        return Response::json(['data' => $this->rows($def['table'])]);
    }

    // ---------------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------------

    /**
     * Resolve module definition from module.json + schema (schema.php or
     * legacy schema.json).
     *
     * @return array{table:string,title:string,list_fields:array,columns:array}|null
     */
    private function resolve(string $module): ?array
    {
        $metaFile = $this->app->basePath('modules/' . $module . '/module.json');
        if (!is_file($metaFile)) {
            return null;
        }
        $meta = json_decode((string) file_get_contents($metaFile), true);
        $crud = is_array($meta) ? ($meta['admin']['crud'] ?? null) : null;
        if (!is_array($crud) || empty($crud['table'])) {
            return null;
        }

        $logical = (string) $crud['table'];
        $override = $this->app->config('database.tables.' . $logical);
        $table = is_string($override) && $override !== '' ? $override : $logical;

        $columns = $this->declaredColumns($module, $logical);

        $listFields = $crud['list_fields'] ?? array_slice(array_column($columns, 'name'), 0, 4);

        return [
            'table'       => $table,
            'pk'          => (string) ($crud['pk'] ?? 'id'),
            'title'       => (string) ($crud['title'] ?? $meta['admin']['nav']['label'] ?? $module),
            'title_field' => (string) ($crud['title_field'] ?? ''),
            'list_fields' => $listFields,
            'form_fields' => $crud['form_fields'] ?? null,
            'filters'     => is_array($crud['filters'] ?? null) ? $crud['filters'] : [],
            'columns'     => $columns,
        ];
    }

    /**
     * Column list for the CRUD form: prefers the PHP schema declaration
     * (schema.php), falls back to the legacy schema.json.
     *
     * @return array<int, array<string, mixed>>
     */
    private function declaredColumns(string $module, string $logical): array
    {
        try {
            $schema = $this->app->make(ModuleSchemaManager::class)
                ->loadSchema($this->app->basePath('modules/' . $module));

            if ($schema !== null && isset($schema->tables[$logical])) {
                $columns = [];

                foreach ($schema->tables[$logical]->columns as $column) {
                    $columns[] = [
                        'name' => $column->name,
                        'type' => self::formType($column->type),
                    ];
                }

                return $columns;
            }
        } catch (\Throwable) {
            // fall through to schema.json
        }

        $schemaFile = $this->app->basePath('modules/' . $module . '/schema.json');
        if (is_file($schemaFile)) {
            $data = json_decode((string) file_get_contents($schemaFile), true);
            foreach ($data['tables'] ?? [] as $t) {
                if (($t['name'] ?? '') === $logical) {
                    return $t['columns'] ?? [];
                }
            }
        }

        // The module manages a table owned by another module (e.g. news →
        // content): fall back to the live table columns so the form still
        // renders every field.
        try {
            $inspector = $this->app->make(ModuleSchemaManager::class)->inspector();
            $live = $inspector->inspect([$logical])[$logical] ?? null;
            if ($live !== null) {
                $columns = [];
                foreach ($live->columns as $column) {
                    $columns[] = [
                        'name' => $column->name,
                        'type' => self::formType($column->type),
                    ];
                }

                return $columns;
            }
        } catch (\Throwable) {
            // fall through
        }

        return [];
    }

    /** Map a ColumnDefinition type to the type the form renderer understands. */
    private static function formType(string $type): string
    {
        return match ($type) {
            'int', 'bigint', 'smallint', 'mediumint' => 'integer',
            'bool' => 'boolean',
            'text', 'longtext', 'mediumtext', 'tinytext' => 'text',
            'datetime', 'timestamp' => 'datetime',
            default => $type,
        };
    }

    /**
     * Rows for the list view: configured filters (e.g. {type: news}) plus
     * the legacy ordering column of the table (sort_order → thu_tu → none).
     *
     * @param  array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    private function rows(string $table, array $filters = []): array
    {
        $build = function () use ($table, $filters) {
            $q = $this->dbal->database()->select()->from($table);
            foreach ($filters as $col => $value) {
                $q = $q->where((string) $col, $value);
            }

            return $q;
        };

        foreach (['sort_order', 'thu_tu'] as $orderCol) {
            try {
                return $build()->orderBy($orderCol, 'ASC')->fetchAll();
            } catch (\Throwable) {
                // column missing on this table — try the next one
            }
        }

        try {
            return $build()->fetchAll();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Inject configured filters into insert/update payloads so every row of
     * a filtered CRUD (news → content, contact → form_submissions …) keeps
     * its discriminator value.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    private function applyFilters(array $def, array $data): array
    {
        foreach (($def['filters'] ?? []) as $col => $value) {
            $data[(string) $col] = $value;
        }

        return $data;
    }

    /** @return array<string, mixed>|null */
    private function find(string $table, string $pk, int $id): ?array
    {
        try {
            $rows = $this->dbal->database()->select()->from($table)->where($pk, $id)->limit(1)->fetchAll();

            return $rows[0] ?? null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function insert(string $table, array $data): void
    {
        try {
            $this->dbal->database()->insert($table)->values($data)->run();
        } catch (\Throwable) {
        }
    }

    private function updateRow(string $table, string $pk, int $id, array $data): void
    {
        try {
            $this->dbal->database()->update($table, $data, [$pk => $id])->run();
        } catch (\Throwable) {
        }
    }

    private function delete(string $table, string $pk, int $id): void
    {
        try {
            $this->dbal->database()->delete($table, [$pk => $id])->run();
        } catch (\Throwable) {
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, int>
     */
    private function depthMap(array $rows, string $parentCol): array
    {
        $byId = [];
        foreach ($rows as $r) {
            $id = (int) ($r['id_category'] ?? $r['id'] ?? 0);
            $byId[$id] = (int) ($r[$parentCol] ?? 0);
        }
        $depths = [];
        foreach ($rows as $r) {
            $id = (int) ($r['id_category'] ?? $r['id'] ?? 0);
            $d = 0; $pid = (int) ($r[$parentCol] ?? 0); $g = 0;
            while ($pid > 0 && $g++ < 20 && isset($byId[$pid])) {
                $d++; $pid = $byId[$pid];
            }
            $depths[$id] = $d;
        }

        return $depths;
    }

    /**
     * @param array<string, mixed> $def
     */
    private function imageColumn(array $def): ?string
    {
        foreach ($def['columns'] as $col) {
            $name = (string) ($col['name'] ?? '');
            if ($name !== '' && preg_match('/(image|thumb|avatar|photo|cover)/i', $name)) {
                return $name;
            }
        }

        return null;
    }

    /**
     * @param array<string, mixed> $def
     */
    private function hasColumn(array $def, string $name): bool
    {
        foreach ($def['columns'] as $col) {
            if (($col['name'] ?? '') === $name) {
                return true;
            }
        }

        return false;
    }

    /**
     * Keep only writable columns present in the request.
     *
     * @param  array<string, mixed> $input
     * @return array<string, mixed>
     */
    private function filterData(array $def, array $input): array
    {
        $skip = [$def['pk'], 'created_at', 'updated_at'];
        $out = [];
        foreach ($def['columns'] as $col) {
            $name = $col['name'];
            if (in_array($name, $skip, true) || !array_key_exists($name, $input)) {
                continue;
            }
            $out[$name] = is_string($input[$name]) ? trim($input[$name]) : $input[$name];
        }

        return $out;
    }
}