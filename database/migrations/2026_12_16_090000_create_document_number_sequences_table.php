<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One table of yearly counters for every numbered document (MER no., KWH request control no., ...).
 * The MRF counters move in with their current values; the KWH counters start after the
 * highest control number already used each year.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_number_sequences', function (Blueprint $table) {
            $table->string('document_type', 50);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->primary(['document_type', 'year']);
        });

        foreach (DB::table('material_requisition_form_number_sequences')->get() as $sequence) {
            DB::table('document_number_sequences')->insert([
                'document_type' => 'material_requisition_form',
                'year' => $sequence->year,
                'last_number' => $sequence->last_number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // KWH control numbers look like "MR-26-00012"; soft-deleted requests count too.
        $highestKwhNumberPerYear = [];

        DB::table('kwh_meter_requests')
            ->where('control_no', 'LIKE', 'MR-%')
            ->select('id', 'control_no')
            ->orderBy('id')
            ->chunk(500, function ($kwhMeterRequests) use (&$highestKwhNumberPerYear) {
                foreach ($kwhMeterRequests as $kwhMeterRequest) {
                    if (preg_match('/^MR-(\d{2})-(\d+)$/', trim($kwhMeterRequest->control_no), $parts)) {
                        $year = 2000 + (int) $parts[1];
                        $highestKwhNumberPerYear[$year] = max($highestKwhNumberPerYear[$year] ?? 0, (int) $parts[2]);
                    }
                }
            });

        foreach ($highestKwhNumberPerYear as $year => $highestNumber) {
            DB::table('document_number_sequences')->insert([
                'document_type' => 'kwh_meter_request',
                'year' => $year,
                'last_number' => $highestNumber,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::drop('material_requisition_form_number_sequences');
    }

    public function down(): void
    {
        Schema::create('material_requisition_form_number_sequences', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        foreach (DB::table('document_number_sequences')->where('document_type', 'material_requisition_form')->get() as $sequence) {
            DB::table('material_requisition_form_number_sequences')->insert([
                'year' => $sequence->year,
                'last_number' => $sequence->last_number,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::drop('document_number_sequences');
    }
};
