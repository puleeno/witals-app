<?php

declare(strict_types=1);

namespace App\Foundation\Schema\Commands;

use App\Foundation\Database\ModuleSchemaManager;
use App\Foundation\Module\Module;
use App\Foundation\Module\ModuleManager;
use App\Foundation\Schema\SchemaOperation;
use Witals\Framework\Console\Command;

/**
 * Shared plumbing for the `schema:*` commands.
 */
abstract class SchemaCommand extends Command
{
    protected function manager(): ModuleSchemaManager
    {
        return $this->app->make(ModuleSchemaManager::class);
    }

    /** Enabled modules, optionally filtered by `--module=name`. */
    protected function modules(array $args): array
    {
        /** @var ModuleManager $moduleManager */
        $moduleManager = $this->app->make(ModuleManager::class);
        $filter = $this->getOption($args, 'module');
        $modules = [];

        foreach ($moduleManager->allSorted() as $module) {
            if (!$module->isEnabled()) {
                continue;
            }

            if (\is_string($filter) && $filter !== '' && $module->getName() !== $filter) {
                continue;
            }

            $modules[] = $module;
        }

        if (\is_string($filter) && $filter !== '' && $modules === []) {
            $this->warn("Module '{$filter}' not found or disabled.");
        }

        return $modules;
    }

    protected function modulePath(Module $module): string
    {
        return $module->getPath();
    }

    /** Non-flag arguments, in order. */
    protected function positional(array $args): array
    {
        return array_values(array_filter(
            $args,
            static fn (string $arg): bool => !str_starts_with($arg, '-'),
        ));
    }

    /**
     * Print operations grouped by table, marking the destructive ones.
     *
     * @param list<SchemaOperation> $operations
     */
    protected function printOperations(array $operations, string $indent = '    '): void
    {
        $byTable = [];

        foreach ($operations as $operation) {
            $byTable[$operation->table][] = $operation;
        }

        ksort($byTable);

        foreach ($byTable as $table => $tableOperations) {
            $this->line("{$indent}`{$table}`");

            foreach ($tableOperations as $operation) {
                $this->printOperation($operation, $indent . '  ');
            }
        }
    }

    protected function printOperation(SchemaOperation $operation, string $indent): void
    {
        $marker = $operation->destructive ? "\033[33m!\033[0m" : "\033[32m+\033[0m";
        $suffix = $operation->destructive ? "  \033[33m(destructive)\033[0m" : '';
        $reason = $operation->reason !== '' ? "  \033[90m{$operation->reason}\033[0m" : '';

        $this->line(sprintf('%s %s%s%s', $marker, $this->describeOperation($operation), $suffix, $reason));
    }

    protected function describeOperation(SchemaOperation $operation): string
    {
        return match ($operation->type) {
            SchemaOperation::CREATE_TABLE => sprintf(
                'CREATE TABLE (%d columns)',
                \count($operation->payload->columns),
            ),
            SchemaOperation::DROP_TABLE => 'DROP TABLE',
            SchemaOperation::ADD_COLUMN => sprintf(
                'ADD COLUMN `%s` %s',
                $operation->payload->name,
                $operation->payload->describe(),
            ),
            SchemaOperation::CHANGE_COLUMN => sprintf(
                'MODIFY COLUMN `%s` %s',
                $operation->payload->name,
                $operation->payload->describe(),
            ),
            SchemaOperation::RENAME_COLUMN => sprintf(
                'RENAME COLUMN `%s` → `%s`',
                $operation->payload->renameFrom,
                $operation->payload->name,
            ),
            SchemaOperation::DROP_COLUMN => sprintf('DROP COLUMN `%s`', $operation->payload),
            SchemaOperation::ADD_INDEX => sprintf(
                '%sINDEX (%s)',
                $operation->payload->unique ? 'UNIQUE ' : '',
                implode(', ', $operation->payload->columns),
            ),
            SchemaOperation::DROP_INDEX => sprintf('DROP INDEX `%s`', $operation->payload),
            SchemaOperation::RENAME_TABLE => sprintf('RENAME TABLE → `%s`', $operation->payload),
            SchemaOperation::RAW => (string) $operation->payload,
            default => $operation->type,
        };
    }

    /**
     * @param list<string> $statements
     */
    protected function printStatements(array $statements, string $header = 'SQL:'): void
    {
        if ($statements === []) {
            return;
        }

        $this->comment($header);

        foreach ($statements as $statement) {
            $this->line('  ' . $statement . ';');
        }
    }

    protected function boot(): void
    {
        $this->app->boot();
    }
}
