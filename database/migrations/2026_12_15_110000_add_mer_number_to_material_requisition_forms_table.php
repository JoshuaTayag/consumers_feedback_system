<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Stores the MER number (e.g. "26-00001") on each MRF, with a counter per year.
 * Existing MRFs keep the number they always showed (year created + id).
 * Self-contained on purpose: the counter later moved to document_number_sequences.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_requisition_form_number_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::table('material_requisition_forms', function (Blueprint $table) {
            $table->string('mer_number', 10)->nullable()->after('id');
        });

        $highestNumberPerYear = [];

        DB::table('material_requisition_forms')
            ->whereNull('mer_number')
            ->select('id', 'created_at')
            ->chunkById(500, function ($materialRequisitionForms) use (&$highestNumberPerYear) {
                foreach ($materialRequisitionForms as $materialRequisitionForm) {
                    $year = $materialRequisitionForm->created_at
                        ? (int) date('Y', strtotime($materialRequisitionForm->created_at))
                        : (int) date('Y');

                    DB::table('material_requisition_forms')
                        ->where('id', $materialRequisitionForm->id)
                        ->update(['mer_number' => sprintf('%02d-%05d', $year % 100, $materialRequisitionForm->id)]);

                    $highestNumberPerYear[$year] = max($highestNumberPerYear[$year] ?? 0, (int) $materialRequisitionForm->id);
                }
            });

        foreach ($highestNumberPerYear as $year => $highestNumber) {
            DB::table('material_requisition_form_number_sequences')->insert([
                'year' => $year,
                'last_number' => $highestNumber,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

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

        Schema::dropIfExists('material_requisition_form_number_sequences');
    }
};
