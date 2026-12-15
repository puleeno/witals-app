<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

/**
 * `php witals schema:status` — one line per module: declared version,
 * registry state, missing tables, migrations and drift counts.
 */
class SchemaStatusCommand extends SchemaCommand
{
    protected string $name = 'schema:status';
    protected string $description = 'Show declared vs. actual database schema state per module';
    protected array $options = [
        '--module=<name>' => 'Limit to a single module',
        '--drift'         => 'Also print every drift detail',
    ];

    public function handle(array $args): int
    {
        $this->boot();

        $manager = $this->manager();
        $modules = $this->modules($args);
        $showDrift = $this->hasOption($args, 'drift');

        if ($modules === []) {
            $this->warn('No enabled modules found.');

            return 0;
        }

        $this->info('Schema status');
        $this->line(str_repeat('=', 72));

        foreach ($modules as $module) {
            $schema = $manager->loadSchema($this->modulePath($module));

            if ($schema === null) {
                $this->line(sprintf('%-18s (no schema declaration)', $module->getName()));
                continue;
            }

            $name = $module->getName();
            $registry = $manager->registry()->get($name);
            $hash = $schema->hash();

            $registered = $registry['schema_version'] ?? '—';
            $hashState = $registry === null
                ? 'new'
                : (($registry['schema_hash'] ?? '') === $hash ? 'match' : 'changed');

            $this->line(sprintf(
                '%s %s declared v%s (registry v%s, hash %s)',
                "\033[36m▸\033[0m",
                $name,
                $schema->version,
                $registered,
                $hashState,
            ));

            $existing = $manager->inspector()->existingTables();
            $tables = array_keys($schema->tables);
            $missing = array_values(array_filter($tables, static fn (string $t): bool => !isset($existing[$t])));

            $this->line(sprintf(
                '    tables : %d/%d present%s',
                \count($tables) - \count($missing),
                \count($tables),
                $missing !== [] ? ' — missing: ' . implode(', ', $missing) : '',
            ));

            $migrations = $manager->runner()->discover($this->modulePath($module));
            $applied = $manager->repository()->applied($name);
            $pending = $manager->runner()->pending($name, $migrations);

            $this->line(sprintf(
                '    migrate: %d applied / %d pending%s',
                \count($applied),
                \count($pending),
                $pending !== [] ? ' — ' . implode(', ', array_keys($pending)) : '',
            ));

            $diff = $manager->diffModule($this->modulePath($module));

            if ($diff === null) {
                continue;
            }

            $safe = $diff->countSafe();
            $danger = $diff->countDestructive();
            $state = ($safe + $danger) === 0
                ? "\033[32mup to date\033[0m"
                : sprintf("\033[33m%d drift\033[0m (%d safe, %d destructive)", $safe + $danger, $safe, $danger);

            $this->line("    drift  : {$state}");

            if ($showDrift && ($safe + $danger) > 0) {
                $this->printOperations($diff->operations, '      ');
            }
        }

        $this->line(str_repeat('=', 72));
        $this->comment('Next: php witals schema:diff | schema:apply | schema:migrate');

        return 0;
    }
}
