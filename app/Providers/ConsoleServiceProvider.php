<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\ServiceProvider;
use Witals\Framework\Console\Kernel;

/**
 * Registers the app-level `schema:*` commands with the Witals CLI kernel.
 *
 * Only runs under the CLI SAPI so web requests never build the console kernel.
 */
class ConsoleServiceProvider extends ServiceProvider
{
    /** @var list<class-string> */
    private const COMMANDS = [
        \App\Foundation\Schema\Commands\SchemaStatusCommand::class,
        \App\Foundation\Schema\Commands\SchemaDiffCommand::class,
        \App\Foundation\Schema\Commands\SchemaApplyCommand::class,
        \App\Foundation\Schema\Commands\SchemaMigrateCommand::class,
        \App\Foundation\Schema\Commands\SchemaRollbackCommand::class,
        \App\Foundation\Schema\Commands\SchemaMakeCommand::class,
    ];

    public function boot(): void
    {
        if (!\in_array(\PHP_SAPI, ['cli', 'phpdbg'], true)) {
            return;
        }

        if (!$this->app->has(Kernel::class)) {
            return;
        }

        $kernel = $this->app->make(Kernel::class);

        foreach (self::COMMANDS as $command) {
            $kernel->register($command);
        }
    }
}
