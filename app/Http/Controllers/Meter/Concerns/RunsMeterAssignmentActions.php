<?php

namespace App\Http\Controllers\Meter\Concerns;

use App\Services\Meter\MeterAssignmentException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Runs an assign/return action for the Meters and Mass Assignment pages and turns the result into JSON:
 * a refused rule gives its message (422); anything unexpected is logged and the user gets a plain message (500).
 */
trait RunsMeterAssignmentActions
{
    /** @param  callable(): array  $action  returns the response "data" */
    protected function runAssignmentAction(callable $action, string $successMessage, string $failureMessage): JsonResponse
    {
        try {
            $data = $action();
        } catch (MeterAssignmentException $exception) {
            return response()->json(['success' => false, 'message' => $exception->getMessage()], 422);
        } catch (Throwable $exception) {
            Log::error($failureMessage, ['error' => $exception->getMessage()]);

            return response()->json(['success' => false, 'message' => $failureMessage.' Please try again.'], 500);
        }

        return response()->json(['success' => true, 'message' => $successMessage, 'data' => $data]);
    }
}
