<?php

use App\Services\MaterialRequisitionForm\MerNumberGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Stores the MER number (e.g. "26-00001") on each MRF, with a counter per year.
 * Existing MRFs keep the number they always showed (year created + id).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create(MerNumberGenerator::SEQUENCES_TABLE, function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::table('material_requisition_forms', function (Blueprint $table) {
            $table->string('mer_number', 10)->nullable()->after('id');
        });

        app(MerNumberGenerator::class)->backfillMissing();

        // Added after the backfill: SQL Server allows only one NULL in a unique index.
        Schema::table('material_requisition_forms', function (Blueprint $table) {
            $table->unique('mer_number');
        });
    }

    public function down(): void
    {
        Schema::table('material_requisition_forms', function (Blueprint $table) {
            $table->dropUnique(['mer_number']);
            $table->dropColumn('mer_number');
        });

        Schema::dropIfExists(MerNumberGenerator::SEQUENCES_TABLE);
    }
};
