<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A meter that goes back to stock stays listed on its kWh meter request, marked "Returned to Stock",
 * so the request keeps its audit trail. Rows with returned_at set no longer hold the meter.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kwh_meter_request_serial_numbers', function (Blueprint $table) {
            $table->timestamp('returned_at')->nullable();
            $table->unsignedBigInteger('returned_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('kwh_meter_request_serial_numbers', function (Blueprint $table) {
            $table->dropColumn(['returned_at', 'returned_by']);
        });
    }
};
