<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

/**
 * `php witals schema:migrate` — run pending versioned migrations (up path).
 *
 * Each `modules/<name>/migrations/NNNN_description.php` runs once and is
 * recorded in `schema_migrations`.
 */
class SchemaMigrateCommand extends SchemaCommand
{
    protected string $name = 'schema:migrate';
    protected string $description = 'Run pending module migrations (upgrade path)';
    protected array $options = [
        '--module=<name>' => 'Limit to a single module',
        '--steps=<n>'     => 'Run at most n migrations per module',
        '--dry-run'       => 'Print the SQL without executing it',
        '--pending'       => 'Only list pending migrations',
    ];

    public function handle(array $args): int
    {
        $this->boot();

        $manager = $this->manager();
        $modules = $this->modules($args);
        $dryRun = $this->hasOption($args, 'dry-run');
        $listOnly = $this->hasOption($args, 'pending');
        $steps = $this->getOption($args, 'steps');
        $steps = is_numeric($steps) ? (int) $steps : null;
        $ran = 0;

        foreach ($modules as $module) {
            $name = $module->getName();
            $migrations = $manager->runner()->discover($this->modulePath($module));

            if ($migrations === []) {
                continue;
            }

            $pending = $manager->runner()->pending($name, $migrations);

            if ($pending === []) {
                continue;
            }

            $this->line(sprintf(
                "\033[36m▸ %s\033[0m %d pending: %s",
                $name,
                \count($pending),
                implode(', ', array_keys($pending)),
            ));

            if ($listOnly) {
                foreach ($pending as $key => $migration) {
                    $this->line("    {$key} — {$migration->description}");
                }
                continue;
            }

            try {
                $executed = $manager->runner()->migrate($name, $migrations, $dryRun, $steps);
            } catch (\Throwable $e) {
                $this->error('  ' . $e->getMessage());

                return 1;
            }

            foreach ($executed as $result) {
                $this->line(sprintf('    %s — %s', $result['name'], $result['description']));
                $this->printStatements($result['statements'], '      SQL:');
            }

            $ran += \count($executed);
            $this->line('');
        }

        if ($ran === 0 && !$listOnly) {
            $this->info('Nothing to migrate — all migrations are applied.');
        } else {
            $dryRun
                ? $this->comment("Dry run — {$ran} migration(s) would run.")
                : $this->info("Done — {$ran} migration(s) applied.");
        }

        return 0;
    }
}
