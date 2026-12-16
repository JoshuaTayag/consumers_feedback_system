<?php

namespace Tests\Feature\Electrician;

use App\Models\BarangayElectrician\ElectricianActivity;
use App\Models\DataManagement\District;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesElectricianRecords;
use Tests\DatabaseTestCase;

class ElectricianActivityTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesElectricianRecords;

    private function validPayload(array $attendeeIds, array $overrides = []): array
    {
        return array_merge([
            'name_of_activity' => 'Wiring Seminar',
            'conducted_by' => 'ISD',
            'date_of_activity_start' => '2026-12-10',
            'date_of_activity_end' => '2026-12-11',
            'time_conducted_start' => '08:00',
            'time_conducted_end' => '17:00',
            'venue' => 'Main Office',
            'participants' => District::factory()->create()->id,
            'attendees' => $attendeeIds,
        ], $overrides);
    }

    public function test_index_lists_all_activities_and_searches(): void
    {
        $this->actingAsUserWithPermissions(['electrician-list']);
        foreach (range(1, 12) as $number) {
            $this->createActivity(['activity_name' => "Seminar {$number}", 'date_conducted_from' => "2026-11-{$number}"]);
        }
        $this->createActivity(['activity_name' => 'Unique Meeting', 'venue' => 'Palo Branch', 'date_conducted_from' => '2026-12-15']);

        $this->get(route('electricianActivityIndex'))->assertOk()->assertSee('Unique Meeting');
        $this->get(route('electricianActivityIndex', ['page' => 2]))->assertOk()->assertSee('Seminar 1');
        $this->get(route('electricianActivityIndex', ['search' => 'Palo']))->assertOk()->assertSee('Unique Meeting')->assertDontSee('Seminar 2');
    }

    public function test_store_saves_the_activity_with_its_attendees(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);
        $attendees = [$this->createElectrician()->id, $this->createElectrician()->id];

        $this->get(route('electricianActivityCreate'))->assertOk();
        $this->post(route('electricianActivityStore'), $this->validPayload($attendees))->assertRedirect(route('electricianActivityIndex'));

        $activity = ElectricianActivity::firstOrFail();
        $this->assertSame('Wiring Seminar', $activity->activity_name);
        $this->assertSame('2026-12-11', $activity->date_conducted_to->format('Y-m-d'));
        $this->assertEqualsCanonicalizing($attendees, $activity->attendees()->pluck('barangay_electricians.id')->all());
    }

    public function test_activity_rules(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);
        $deletedElectrician = $this->createElectrician();
        $deletedElectrician->delete();

        $this->post(route('electricianActivityStore'), $this->validPayload([]))->assertSessionHasErrors('attendees');
        $this->post(route('electricianActivityStore'), $this->validPayload([$deletedElectrician->id]))->assertSessionHasErrors('attendees.0');
        $this->post(route('electricianActivityStore'), $this->validPayload([$this->createElectrician()->id], ['date_of_activity_end' => '2026-12-01']))->assertSessionHasErrors('date_of_activity_end');
        $this->post(route('electricianActivityStore'), $this->validPayload([$this->createElectrician()->id], ['participants' => 999]))->assertSessionHasErrors('participants');

        $this->assertSame(0, ElectricianActivity::count());
    }

    public function test_all_districts_is_accepted_as_participants(): void
    {
        $this->actingAsUserWithPermissions(['electrician-create']);

        $this->post(route('electricianActivityStore'), $this->validPayload([$this->createElectrician()->id], ['participants' => ElectricianActivity::ALL_DISTRICTS]))
            ->assertSessionHasNoErrors();

        $this->assertSame('All districts', ElectricianActivity::firstOrFail()->targetParticipantsLabel());
    }

    public function test_update_replaces_the_attendees(): void
    {
        $this->actingAsUserWithPermissions(['electrician-edit']);
        $activity = $this->createActivity();
        $activity->attendees()->attach($this->createElectrician()->id);
        $newAttendee = $this->createElectrician();

        $this->get(route('electricianActivityEdit', $activity))->assertOk();
        $this->put(route('electricianActivityUpdate', $activity), $this->validPayload([$newAttendee->id], ['venue' => 'New Venue']))
            ->assertRedirect(route('electricianActivityIndex'));

        $activity->refresh();
        $this->assertSame('New Venue', $activity->venue);
        $this->assertSame([$newAttendee->id], $activity->attendees()->pluck('barangay_electricians.id')->all());
    }

    public function test_destroy_removes_the_activity_and_its_attendance(): void
    {
        $this->actingAsUserWithPermissions(['electrician-delete']);
        $activity = $this->createActivity();
        $activity->attendees()->attach($this->createElectrician()->id);

        $this->delete(route('electricianActivityDelete', $activity))->assertRedirect(route('electricianActivityIndex'));

        $this->assertSame(0, DB::table('electrician_attendance')->where('activity_id', $activity->id)->count());
        $this->assertNull(ElectricianActivity::find($activity->id));
    }

    public function test_date_range_migration_copies_the_old_single_date_and_time(): void
    {
        Schema::table('electrician_activities', function (Blueprint $table) {
            $table->dropColumn(['date_conducted_from', 'date_conducted_to', 'time_conducted_from', 'time_conducted_to']);
        });
        Schema::table('electrician_activities', function (Blueprint $table) {
            $table->date('date_conducted')->nullable();
            $table->time('time_conducted')->nullable();
        });
        DB::table('electrician_activities')->insert([
            'activity_name' => 'Old Activity', 'facilited_by' => 'ISD', 'venue' => 'Hall', 'target_participants' => 100, 'status' => 0,
            'date_conducted' => '2025-03-04', 'time_conducted' => '09:30:00',
        ]);

        (require database_path('migrations/2026_12_18_100000_add_date_range_columns_to_electrician_activities_table.php'))->up();

        $this->assertFalse(Schema::hasColumn('electrician_activities', 'date_conducted'));
        $this->assertFalse(Schema::hasColumn('electrician_activities', 'time_conducted'));
        $row = DB::table('electrician_activities')->where('activity_name', 'Old Activity')->first();
        $this->assertSame('2025-03-04', $row->date_conducted_from);
        $this->assertSame('2025-03-04', $row->date_conducted_to);
        $this->assertStringStartsWith('09:30', $row->time_conducted_from);
        $this->assertStringStartsWith('09:30', $row->time_conducted_to);
    }
}
