<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * CETD processing of approved MRFs moved to the Pending page. MRFs already approved and
 * waiting for CETD get their Pending row here (request type first, or MRV/SERIV when the
 * request type is already set). Safe to run again (skips existing rows).
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('mrf:sync-pending-approvals');

        if (! app()->runningUnitTests()) {
            echo Artisan::output();
        }
    }

    /** Only adds Pending rows; nothing to undo. */
    public function down(): void
    {
    }
};
