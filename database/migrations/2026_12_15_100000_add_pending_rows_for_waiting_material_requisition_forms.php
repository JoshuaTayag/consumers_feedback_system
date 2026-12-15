<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Artisan;

/**
 * MRF approvals moved to the Pending page. MRFs that were already waiting before this release
 * get their Pending rows here, so approvers still see them. Safe to run again (skips existing rows).
 */
return new class extends Migration
{
    public function up(): void
    {
        Artisan::call('mrf:sync-pending-approvals');

        echo Artisan::output();
    }

    /** Only adds approval rows; nothing to undo. */
    public function down(): void
    {
    }
};
