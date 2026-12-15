<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

/**
 * `php witals schema:rollback` — run the `down()` path of applied migrations,
 * newest first.
 */
class SchemaRollbackCommand extends SchemaCommand
{
    protected string $name = 'schema:rollback';
    protected string $description = 'Roll back the last applied module migrations (downgrade path)';
    protected array $options = [
        '--module=<name>' => 'Limit to a single module',
        '--steps=<n>'     => 'Number of migrations to roll back (default 1)',
        '--dry-run'       => 'Print the SQL without executing it',
        '--to=<file>'     => 'Roll back down to (and including) this migration file',
    ];

    public function handle(array $args): int
    {
        $this->boot();

        $manager = $this->manager();
        $modules = $this->modules($args);
        $dryRun = $this->hasOption($args, 'dry-run');
        $steps = $this->getOption($args, 'steps');
        $steps = is_numeric($steps) ? (int) $steps : 1;
        $to = $this->getOption($args, 'to');
        $rolled = 0;

        foreach ($modules as $module) {
            $name = $module->getName();
            $migrations = $manager->runner()->discover($this->modulePath($module));
            $applied = $manager->repository()->applied($name);

            if ($applied === []) {
                continue;
            }

            $count = $steps;

            if (\is_string($to) && $to !== '') {
                $index = array_search($to, $applied, true);

                if ($index === false) {
                    $this->warn("{$name}: '{$to}' is not an applied migration — skipped.");
                    continue;
                }

                $count = \count($applied) - $index;
            }

            $this->line(sprintf(
                "\033[36m▸ %s\033[0m rolling back %d of %d applied",
                $name,
                min($count, \count($applied)),
                \count($applied),
            ));

            try {
                $executed = $manager->runner()->rollback($name, $migrations, $count, $dryRun);
            } catch (\Throwable $e) {
                $this->error('  ' . $e->getMessage());

                return 1;
            }

            foreach ($executed as $result) {
                $this->line(sprintf('    %s — %s', $result['name'], $result['description']));
                $this->printStatements($result['statements'], '      SQL:');
            }

            $rolled += \count($executed);
            $this->line('');
        }

        if ($rolled === 0) {
            $this->info('Nothing to roll back.');
        } else {
            $dryRun
                ? $this->comment("Dry run — {$rolled} migration(s) would roll back.")
                : $this->info("Done — {$rolled} migration(s) rolled back.");
        }

        return 0;
    }
}
