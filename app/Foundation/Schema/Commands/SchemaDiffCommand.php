<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

/**
 * `php witals schema:diff` — declared schema vs. live database.
 *
 * Safe operations (CREATE TABLE / ADD COLUMN / ADD INDEX) are marked `+`,
 * destructive ones (MODIFY …) `!`. Undeclared columns/indexes are only listed
 * with `--all` — they are never dropped by an apply.
 */
class SchemaDiffCommand extends SchemaCommand
{
    protected string $name = 'schema:diff';
    protected string $description = 'Diff declared module schemas against the live database';
    protected array $options = [
        '--module=<name>' => 'Limit to a single module',
        '--sql'           => 'Print the SQL that schema:apply would run',
        '--all'           => 'Also show undeclared columns/indexes and full SQL',
        '--force'         => 'Include destructive statements in --sql',
    ];

    public function handle(array $args): int
    {
        $this->boot();

        $manager = $this->manager();
        $modules = $this->modules($args);
        $withSql = $this->hasOption($args, 'sql') || $this->hasOption($args, 'all');
        $showAll = $this->hasOption($args, 'all');
        $force = $this->hasOption($args, 'force');

        $totalSafe = 0;
        $totalDanger = 0;

        foreach ($modules as $module) {
            $diff = $manager->diffModule($this->modulePath($module));

            if ($diff === null) {
                continue;
            }

            $safe = $diff->countSafe();
            $danger = $diff->countDestructive();
            $totalSafe += $safe;
            $totalDanger += $danger;

            if (($safe + $danger) === 0 && !$showAll) {
                continue;
            }

            $this->line(sprintf("\033[36m▸ %s\033[0m", $module->getName()));

            if ($safe + $danger > 0) {
                $this->printOperations($diff->operations);
            }

            if ($showAll) {
                foreach ($diff->info as $note) {
                    $this->line("    \033[90m· {$note}\033[0m");
                }
            }

            if ($withSql) {
                $statements = $manager->compiler()->compile(
                    $force ? $diff->operations : $diff->safeOperations()
                );
                $this->printStatements($statements);
            }

            $this->line('');
        }

        $this->line(str_repeat('-', 72));
        $this->info(sprintf('Drift: %d safe, %d destructive', $totalSafe, $totalDanger));

        if ($totalDanger > 0) {
            $this->warn('Destructive changes are never applied implicitly.');
            $this->line('  apply safe only : php witals schema:apply');
            $this->line('  apply everything : php witals schema:apply --force');
        } elseif ($totalSafe > 0) {
            $this->line('Next: php witals schema:apply');
        } else {
            $this->info('Schema is up to date.');
        }

        return 0;
    }
}
