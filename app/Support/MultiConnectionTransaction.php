<?php

namespace App\Support;

use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Runs a callback inside one transaction per database connection.
 *
 * All connections are committed only after the callback finishes without an
 * exception; any exception rolls every connection back. This keeps the main
 * database and the legacy Billing / Housewiring databases in step.
 */
class MultiConnectionTransaction
{
    /**
     * @param  array<int, string|null>  $connectionNames  null means the default connection
     */
    public function run(array $connectionNames, callable $callback): mixed
    {
        /** @var array<int, ConnectionInterface> $openConnections */
        $openConnections = [];

        try {
            foreach ($connectionNames as $connectionName) {
                $connection = DB::connection($connectionName);
                $connection->beginTransaction();
                $openConnections[] = $connection;
            }

            $result = $callback();

            while ($connection = array_pop($openConnections)) {
                $connection->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            foreach (array_reverse($openConnections) as $connection) {
                if ($connection->transactionLevel() > 0) {
                    $connection->rollBack();
                }
            }

            throw $exception;
        }
    }
}
