<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;

trait InsertsPlaceholderRows
{
    /**
     * Insert a row filling every required column with a placeholder value, overridden by $attributes.
     * Handy for "record is still referenced" tests on wide legacy tables without a model factory.
     */
    protected function insertPlaceholderRow(string $tableName, array $attributes, ?string $connectionName = null): void
    {
        $connection = DB::connection($connectionName);

        $placeholderValues = collect($connection->select("PRAGMA table_info('{$tableName}')"))
            ->filter(fn ($column) => $column->notnull && $column->dflt_value === null && ! $column->pk)
            ->mapWithKeys(fn ($column) => [$column->name => str_contains(strtolower($column->type), 'int') ? 1 : 'test']);

        $connection->table($tableName)->insert(array_merge($placeholderValues->all(), $attributes));
    }
}
