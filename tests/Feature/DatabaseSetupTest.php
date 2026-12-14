<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\DatabaseTestCase;

class DatabaseSetupTest extends DatabaseTestCase
{
    public function test_every_connection_uses_sqlite_in_memory(): void
    {
        foreach (array_keys(config('database.connections')) as $connectionName) {
            $this->assertSame('sqlite', DB::connection($connectionName)->getDriverName(), $connectionName);
            $this->assertSame(':memory:', config("database.connections.{$connectionName}.database"), $connectionName);
        }
    }

    public function test_migrations_create_the_app_tables(): void
    {
        foreach (['users', 'areas', 'feeders', 'kwh_meter_damage_cause_types', 'change_meter_requests', 'permissions'] as $tableName) {
            $this->assertTrue(Schema::hasTable($tableName), "Missing table {$tableName}");
        }
    }
}
