<?php

namespace Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

/**
 * Base class for tests that need a database.
 *
 * Our migrations only create the tables this app owns. Some tables live in the
 * external Membership database and already exist in production, so they are
 * created here (before the migrations run) to mirror production.
 */
abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        $this->createMembershipDatabaseTables();
    }

    private function createMembershipDatabaseTables(): void
    {
        // Altered (not created) by 2023_07_13_094038_add_timestamp_column_to_membership_table.
        Schema::connection('sqlSrvMembership')->create('Consumer Masterdatabase Table', function (Blueprint $table) {
            $table->id();
        });
    }
}
