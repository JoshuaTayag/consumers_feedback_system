<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication {
        createApplication as bootApplication;
    }

    /**
     * Boot the application and point every database connection at SQLite in-memory,
     * so a test can never read from or write to the real SQL Server / PostgreSQL / MySQL servers.
     */
    public function createApplication(): Application
    {
        $application = $this->bootApplication();

        $inMemorySqliteConnection = [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ];

        foreach (array_keys($application['config']->get('database.connections')) as $connectionName) {
            $application['config']->set("database.connections.{$connectionName}", $inMemorySqliteConnection);
        }

        $application['config']->set('database.default', 'sqlite');

        return $application;
    }
}
