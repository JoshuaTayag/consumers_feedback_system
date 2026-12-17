<?php

namespace Tests\Concerns;

use App\Models\Membership;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

trait CreatesMembershipRecords
{
    /** Adds the legacy member columns to the test copy of "Consumer Masterdatabase Table". */
    protected function addLegacyMemberColumns(): void
    {
        Schema::connection('sqlSrvMembership')->table('Consumer Masterdatabase Table', function (Blueprint $table) {
            $table->string('OR No')->nullable();
            $table->dateTime('OR No Issued')->nullable();
            foreach (['First Name', 'Middle Name', 'Last Name', 'Joint Name', 'Sitio', 'Municipality', 'Brgy', 'District', 'Status', 'MemType', 'Celphone', 'Remarks'] as $column) {
                $table->string($column)->nullable();
            }
            $table->boolean('Joint')->nullable();
            $table->dateTime('DateBirth')->nullable();
            // The real table has these; the 2023 timestamp migration skips existing tables.
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /** A member as the old system saves it: fixed-size columns padded with spaces. */
    protected function createLegacyMember(array $attributes = []): Membership
    {
        $memberId = DB::connection('sqlSrvMembership')->table('Consumer Masterdatabase Table')->insertGetId($attributes + [
            'OR No' => 'A1234567',
            'OR No Issued' => '2019-06-30 00:00:00',
            'First Name' => str_pad('MARIA', 25),
            'Middle Name' => str_pad('LOPEZ', 15),
            'Last Name' => str_pad('SANTOS', 25),
            'District' => 'District I    ',
            'Municipality' => 'Palo',
            'Brgy' => 'San Jose',
            'Status' => str_pad('Cancelled/Deceased', 30),
            'MemType' => str_pad('Residential', 20),
            'Joint' => 0,
            'DateBirth' => '1970-02-01 00:00:00',
        ]);

        return Membership::findOrFail($memberId);
    }
}
