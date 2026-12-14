<?php

namespace Tests\Feature\Membership;

use App\Models\DataManagement\Barangay;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\DatabaseTestCase;

/**
 * 2026_12_14_110000_move_pre_membership_to_main_database copies pre_membership from the
 * Membership database into the main database with the same ids and foreign keys.
 */
class MovePreMembershipMigrationTest extends DatabaseTestCase
{
    private Migration $movePreMembershipMigration;

    private Barangay $barangay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->movePreMembershipMigration = require database_path('migrations/2026_12_14_110000_move_pre_membership_to_main_database.php');
        $this->barangay = Barangay::factory()->create();

        // Start like production: the table only exists in the Membership database, with its real columns.
        $this->movePreMembershipMigration->down();
        Schema::connection('sqlSrvMembership')->dropIfExists('pre_membership');
        $this->createMembershipPreMembershipTable();
    }

    public function test_it_copies_every_row_with_the_same_ids_and_values(): void
    {
        $this->insertMembershipPreMember(['id' => 7, 'first_name' => 'Juan', 'juridical' => 1]);
        $this->insertMembershipPreMember(['id' => 43638, 'first_name' => 'Maria', 'barangay_id' => null, 'middle_name' => null, 'deleted_at' => now()]);

        $this->movePreMembershipMigration->up();

        $this->assertSame([7, 43638], DB::table('pre_membership')->orderBy('id')->pluck('id')->all());
        $this->assertSame('Juan', DB::table('pre_membership')->where('id', 7)->value('first_name'));
        $this->assertSame(1, (int) DB::table('pre_membership')->where('id', 7)->value('juridical'));
        $this->assertNull(DB::table('pre_membership')->where('id', 43638)->value('barangay_id'));
        $this->assertNotNull(DB::table('pre_membership')->where('id', 43638)->value('deleted_at'), 'soft-deleted rows keep deleted_at');
    }

    public function test_foreign_keys_reject_an_unknown_municipality(): void
    {
        $this->movePreMembershipMigration->up();

        $this->expectException(QueryException::class);

        DB::table('pre_membership')->insert($this->preMemberRow(['id' => 1, 'municipality_id' => 999]));
    }

    public function test_it_stops_before_changing_anything_when_a_row_points_to_a_missing_barangay(): void
    {
        $this->insertMembershipPreMember(['id' => 7, 'barangay_id' => 404]);

        try {
            $this->movePreMembershipMigration->up();
            $this->fail('The migration should have refused to run.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('barangay_id values missing from barangays: 404', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasTable('pre_membership'));
    }

    public function test_it_stops_when_the_membership_table_has_a_column_it_would_not_copy(): void
    {
        Schema::connection('sqlSrvMembership')->table('pre_membership', function (Blueprint $table) {
            $table->string('email')->nullable();
        });

        $this->expectExceptionMessage('pre_membership has columns this migration does not copy: email');

        $this->movePreMembershipMigration->up();
    }

    /**
     * Same columns as the production Membership table (checked 2026-12-14).
     */
    private function createMembershipPreMembershipTable(): void
    {
        Schema::connection('sqlSrvMembership')->create('pre_membership', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('spouse')->nullable();
            $table->integer('joint');
            $table->integer('single');
            $table->date('date_of_birth');
            $table->string('contact_no')->nullable();
            $table->integer('district_id');
            $table->integer('municipality_id');
            $table->integer('barangay_id')->nullable();
            $table->string('sitio')->nullable();
            $table->dateTime('date_and_time_conducted');
            $table->string('pms_conductor');
            $table->string('place_conducted');
            $table->integer('juridical')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    private function insertMembershipPreMember(array $attributes): void
    {
        DB::connection('sqlSrvMembership')->table('pre_membership')->insert($this->preMemberRow($attributes));
    }

    private function preMemberRow(array $attributes): array
    {
        return array_merge([
            'first_name' => 'Juan',
            'middle_name' => 'Santos',
            'last_name' => 'Dela Cruz',
            'joint' => 0,
            'single' => 1,
            'date_of_birth' => '1990-01-01',
            'district_id' => $this->barangay->municipality->district_id,
            'municipality_id' => $this->barangay->municipality_id,
            'barangay_id' => $this->barangay->id,
            'date_and_time_conducted' => '2026-12-01 09:00:00',
            'pms_conductor' => 'Conductor',
            'place_conducted' => 'Main Office',
        ], $attributes);
    }
}
