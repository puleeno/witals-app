<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

use App\Foundation\Module\ModuleManager;

/**
 * `php witals schema:make <module> <description>` — scaffold the next
 * `migrations/NNNN_description.php` file with an up()/down() stub.
 */
class SchemaMakeCommand extends SchemaCommand
{
    protected string $name = 'schema:make';
    protected string $description = 'Create a new migration file for a module';
    protected array $arguments = [
        'module'      => 'Module name (e.g. banner-slider)',
        'description' => 'What the migration does (quoted if it contains spaces)',
    ];

    public function handle(array $args): int
    {
        $this->boot();

        $positionals = $this->positional($args);
        $moduleName = $positionals[0] ?? '';
        $description = $positionals[1] ?? '';

        if ($moduleName === '' || $description === '') {
            $this->error('Usage: php witals schema:make <module> "<description>"');

            return 1;
        }

        /** @var ModuleManager $moduleManager */
        $moduleManager = $this->app->make(ModuleManager::class);
        $module = $moduleManager->all()[$moduleName] ?? null;

        if ($module === null) {
            $path = $this->app->basePath('modules/' . $moduleName);
            if (!is_dir($path)) {
                $this->error("Module '{$moduleName}' not found.");

                return 1;
            }
        } else {
            $path = $module->getPath();
        }

        $dir = rtrim($path, '/') . '/migrations';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            $this->error("Cannot create directory {$dir}");

            return 1;
        }

        $existing = glob($dir . '/*.php') ?: [];
        $sequence = 1;

        foreach ($existing as $file) {
            if (preg_match('/^(\d+)_/', basename($file), $matches) === 1) {
                $sequence = max($sequence, (int) $matches[1]);
            }
        }

        $slug = strtolower((string) preg_replace('/[^a-zA-Z0-9]+/', '_', $description));
        $slug = trim($slug, '_');
        if ($slug === '') {
            $slug = 'migration';
        }
        $slug = substr($slug, 0, 48);

        $file = sprintf('%s/%04d_%s.php', $dir, $sequence, $slug);

        if (file_exists($file)) {
            $this->error("File already exists: {$file}");

            return 1;
        }

        $description = str_replace(["\\", "'"], ['', "\\'"], $description);

        $stub = <<<'STUB'
<?php

declare(strict_types=1);

use App\Foundation\Schema\Migration;
use App\Foundation\Schema\SchemaMigrator;
use App\Foundation\Schema\TableDefinition;

return Migration::make('__DESCRIPTION__')
    ->up(function (SchemaMigrator $m): void {
        // Schema (thay đổi cấu trúc bảng):
        //   $m->table('table')->addColumn('column')->string(191)->nullable();
        //   $m->table('table')->dropColumn('column');
        //   $m->createTable('table', function (TableDefinition $t): void {
        //       $t->id();
        //       $t->string('name', 191);
        //   });
        //
        // Data fix (chạy thẳng SQL, tham số $db là Cycle Database):
        //   $m->raw("UPDATE `table` SET `column` = '' WHERE `column` IS NULL");
    })
    ->down(function (SchemaMigrator $m): void {
        // Đảo ngược up() — bắt buộc nếu muốn rollback được.
    });

STUB;

        $stub = str_replace('__DESCRIPTION__', $description, $stub);

        if (file_put_contents($file, $stub) === false) {
            $this->error("Cannot write {$file}");

            return 1;
        }

        $this->info('Migration created: ' . str_replace($this->app->basePath(), '', $file));
        $this->line('  Next: edit up()/down(), then run `php witals schema:migrate`');

        return 0;
    }
}
