<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * Index declaration — matched during a diff by column set + uniqueness,
 * so legacy indexes with different names are never mistaken for drift.
 */
final class IndexDefinition
{
    /** @param list<string> $columns */
    public function __construct(
        public readonly array $columns,
        public readonly bool $unique = false,
        public readonly ?string $name = null,
    ) {
    }

    /** Identity used when comparing declared vs live indexes. */
    public function signature(): string
    {
        $columns = array_map(
            static fn (string $column): string => strtolower(trim($column, '` ')),
            $this->columns,
        );

        return ($this->unique ? 'u' : 'i') . ':' . implode(',', $columns);
    }

    /** Explicit name, or a deterministic `idx_<table>_<cols>` one. */
    public function nameFor(string $table): string
    {
        if ($this->name !== null && $this->name !== '') {
            return $this->name;
        }

        $prefix = $this->unique ? 'uniq_' : 'idx_';
        $raw = strtolower($prefix . $table . '_' . implode('_', $this->columns));
        $raw = (string) preg_replace('/[^a-z0-9_]+/', '_', $raw);
        $raw = trim($raw, '_');

        // MySQL index names are limited to 64 characters.
        if (\strlen($raw) <= 60) {
            return $raw;
        }

        return substr($raw, 0, 52) . '_' . substr(md5($raw), 0, 7);
    }

    public function toArray(): array
    {
        return [
            'columns' => $this->columns,
            'unique'  => $this->unique,
            'name'    => $this->name,
        ];
    }
}
