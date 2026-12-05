<?php

declare(strict_types=1);

namespace App\Foundation\Schema;

/**
 * A single schema change. Payload type depends on `type`:
 *
 *   create_table  payload: TableDefinition
 *   drop_table    payload: null
 *   add_column    payload: ColumnDefinition
 *   change_column payload: ColumnDefinition
 *   rename_column payload: ['from' => string, 'column' => ColumnDefinition]
 *   drop_column   payload: string (column name)
 *   add_index     payload: IndexDefinition
 *   drop_index    payload: string (index name)
 *   raw           payload: string (SQL)
 */
final class SchemaOperation
{
    public const CREATE_TABLE  = 'create_table';
    public const DROP_TABLE    = 'drop_table';
    public const ADD_COLUMN    = 'add_column';
    public const CHANGE_COLUMN = 'change_column';
    public const RENAME_COLUMN = 'rename_column';
    public const DROP_COLUMN   = 'drop_column';
    public const ADD_INDEX     = 'add_index';
    public const DROP_INDEX    = 'drop_index';
    public const RENAME_TABLE  = 'rename_table';
    public const RAW           = 'raw';

    public function __construct(
        public readonly string $type,
        public readonly string $table,
        public mixed $payload = null,
        public readonly bool $destructive = false,
    ) {
    }

    /** Why this operation exists — filled in by SchemaDiff, shown by the CLI. */
    public string $reason = '';
}
