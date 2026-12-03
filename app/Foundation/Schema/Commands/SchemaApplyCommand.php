<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

/**
 * `php witals schema:apply` — run the declarative diff against the database.
 *
 * Default is additive only (CREATE TABLE / ADD COLUMN / ADD INDEX).
 * `--force` additionally runs MODIFY/RENAME/DROP statements. Drops of columns
 * that are simply *undeclared* are never generated — those go through a
 * migration so they stay versioned and reversible.
 */
class SchemaApplyCommand extends SchemaCommand
{
    protected string $name = 'schema:apply';
    protected string $description = 'Apply the declared schema diff to the database (additive by default)';
    protected array $options = [
        '--module=<name>' => 'Limit to a single module',
        '--force'         => 'Also apply destructive statements (MODIFY/DROP/RENAME)',
        '--dry-run'       => 'Print the SQL without executing it',
    ];

    public function handle(array $args): int
    {
        $this->boot();

        $manager = $this->manager();
        $modules = $this->modules($args);
        $force = $this->hasOption($args, 'force');
        $dryRun = $this->hasOption($args, 'dry-run');
        $applied = 0;

        foreach ($modules as $module) {
            $diff = $manager->diffModule($this->modulePath($module));

            if ($diff === null || $diff->isEmpty()) {
                continue;
            }

            $this->line(sprintf("\033[36m▸ %s\033[0m", $module->getName()));

            $skipped = $diff->destructiveOperations();

            if (!$force && $skipped !== []) {
                $this->warn(sprintf('  %d destructive statement(s) skipped (use --force):', \count($skipped)));
                $this->printOperations($skipped, '    ');
            }

            try {
                $statements = $manager->applyDiff($diff, $force, $dryRun);
            } catch (\Throwable $e) {
                $this->error('  ' . $e->getMessage());

                return 1;
            }

            if ($statements === []) {
                $this->line('    nothing to apply');
                continue;
            }

            $this->printStatements($statements, $dryRun ? 'Would run:' : 'Running:');

            if (!$dryRun) {
                $applied += \count($statements);
                $this->info(sprintf('    %d statement(s) applied', \count($statements)));
            }

            $this->line('');
        }

        $dryRun
            ? $this->comment('Dry run — nothing was executed.')
            : $this->info(sprintf('Done — %d statement(s) executed.', $applied));

        return 0;
    }
}
