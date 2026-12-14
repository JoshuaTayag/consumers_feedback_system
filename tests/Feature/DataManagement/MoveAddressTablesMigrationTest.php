<?php

namespace Tests\Feature\DataManagement;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\DatabaseTestCase;

/**
 * 2026_12_14_100000_move_address_tables_to_main_database copies districts, municipalities and barangays
 * from the Membership database into the main database with the same ids.
 */
class MoveAddressTablesMigrationTest extends DatabaseTestCase
{
    private Migration $moveAddressTablesMigration;

    protected function setUp(): void
    {
        parent::setUp();

        $this->moveAddressTablesMigration = require database_path('migrations/2026_12_14_100000_move_address_tables_to_main_database.php');

        // Start like production: tables only exist in the Membership database.
        $this->moveAddressTablesMigration->down();
        $this->createMembershipAddressTables();
    }

    public function test_it_copies_every_row_with_the_same_ids(): void
    {
        $this->seedMembershipAddressTables();

        $this->moveAddressTablesMigration->up();

        $this->assertSame([3, 8], DB::table('districts')->orderBy('id')->pluck('id')->all());
        $this->assertSame('District III', DB::table('districts')->where('id', 3)->value('district_name'));
        $this->assertSame(37, (int) DB::table('districts')->where('id', 3)->value('province_id'));

        $this->assertSame([5, 12], DB::table('municipalities')->orderBy('id')->pluck('id')->all());
        $this->assertNotNull(DB::table('municipalities')->where('id', 12)->value('deleted_at'), 'soft-deleted rows keep deleted_at');

        $this->assertSame([40, 41], DB::table('barangays')->orderBy('id')->pluck('id')->all());
        $this->assertSame(5, (int) DB::table('barangays')->where('id', 41)->value('municipality_id'));
    }

    public function test_new_rows_get_ids_after_the_copied_ones(): void
    {
        $this->seedMembershipAddressTables();
        $this->moveAddressTablesMigration->up();

        $newBarangayId = DB::table('barangays')->insertGetId(['municipality_id' => 5, 'barangay_name' => 'New Barangay']);

        $this->assertGreaterThan(41, $newBarangayId);
    }

    public function test_foreign_keys_reject_a_barangay_with_an_unknown_municipality(): void
    {
        $this->moveAddressTablesMigration->up();

        $this->expectException(QueryException::class);

        DB::table('barangays')->insert(['municipality_id' => 999, 'barangay_name' => 'Nowhere']);
    }

    public function test_it_stops_before_changing_anything_when_a_barangay_has_no_municipality(): void
    {
        $this->seedMembershipAddressTables();
        DB::connection('sqlSrvMembership')->table('barangays')->insert(['id' => 99, 'municipality_id' => 404, 'barangay_name' => 'Orphan']);

        try {
            $this->moveAddressTablesMigration->up();
            $this->fail('The migration should have refused to run.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('barangays with a missing municipality (ids): 99', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasTable('barangays'));
    }

    public function test_it_stops_when_the_membership_table_has_a_column_it_would_not_copy(): void
    {
        Schema::connection('sqlSrvMembership')->table('barangays', function (Blueprint $table) {
            $table->string('psgc_code')->nullable();
        });

        $this->expectExceptionMessage('barangays has columns this migration does not copy: psgc_code');

        $this->moveAddressTablesMigration->up();
    }

    /**
     * Same columns as the production Membership tables (checked 2026-12-14).
     */
    private function createMembershipAddressTables(): void
    {
        $membershipSchema = Schema::connection('sqlSrvMembership');

        $membershipSchema->create('districts', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->integer('province_id');
            $table->string('district_name');
            $table->timestamps();
        });

        $membershipSchema->create('municipalities', function (Blueprint $table) {
            $table->id();
            $table->integer('district_id');
            $table->string('municipality_name');
            $table->timestamps();
            $table->softDeletes();
        });

        $membershipSchema->create('barangays', function (Blueprint $table) {
            $table->id();
            $table->integer('municipality_id');
            $table->string('barangay_name');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function seedMembershipAddressTables(): void
    {
        $membershipDatabase = DB::connection('sqlSrvMembership');

        $membershipDatabase->table('districts')->insert([
            ['id' => 3, 'province_id' => 37, 'district_name' => 'District III'],
            ['id' => 8, 'province_id' => 37, 'district_name' => 'District VIII'],
        ]);

        $membershipDatabase->table('municipalities')->insert([
            ['id' => 5, 'district_id' => 3, 'municipality_name' => 'Palo', 'deleted_at' => null],
            ['id' => 12, 'district_id' => 8, 'municipality_name' => 'Old Town', 'deleted_at' => now()],
        ]);

        $membershipDatabase->table('barangays')->insert([
            ['id' => 40, 'municipality_id' => 12, 'barangay_name' => 'San Roque'],
            ['id' => 41, 'municipality_id' => 5, 'barangay_name' => 'San Jose'],
        ]);
    }
}
