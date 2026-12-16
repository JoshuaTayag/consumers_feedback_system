<?php

namespace Tests\Feature\Meter;

use App\Models\DataManagement\MeterType;
use App\Models\Meter;
use App\Services\Meter\MeterAvailabilityService;
use Illuminate\Support\Facades\View;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesChangeMeterRecords;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;
use Tests\Feature\Meter\Concerns\CreatesMeterRecords;

class MeterInventoryTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesChangeMeterRecords, CreatesMeterRecords, InsertsPlaceholderRows;

    private const ALL_PERMISSIONS = ['kwh-meter-list', 'kwh-meter-create', 'kwh-meter-edit', 'kwh-meter-delete', 'kwh-meter-assign'];

    private MeterType $meterType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpChangeMeterRecords();
        $this->meterType = MeterType::factory()->create();
    }

    private function meterFields(array $overrides = []): array
    {
        return $overrides + [
            'meter_type_id' => $this->meterType->id,
            'serial_number' => 'NEW-SERIAL',
            'erc_seal_number' => 'NEW-ERC',
            'leyeco_seal_number' => 'NEW-L5',
        ];
    }

    public function test_guests_are_sent_to_login_and_users_without_a_meter_permission_are_refused(): void
    {
        $this->get(route('meters.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions(['kwh-meter-request-list']);
        $this->get(route('meters.index'))->assertForbidden();
        $this->get(route('meters.show', $this->createMeter($this->meterType)))->assertForbidden();
    }

    public function test_a_user_who_can_only_assign_can_open_the_list(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-assign']);

        $this->get(route('meters.index'))->assertOk()->assertSee('Assign Meter');
    }

    public function test_the_list_filters_by_search_and_status(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-list']);
        $this->createMeter($this->meterType, ['serial_number' => 'ALPHA-1']);
        $this->createMeter($this->meterType, ['serial_number' => 'BETA-2', 'status' => Meter::STATUS_ASSIGNED, 'control_type' => 'New Connection', 'control_no' => 'NC-1']);

        $this->get(route('meters.index', ['search' => 'ALPHA']))->assertSee('ALPHA-1')->assertDontSee('BETA-2');
        $this->get(route('meters.index', ['status' => 'assigned']))->assertSee('BETA-2')->assertDontSee('ALPHA-1');
    }

    public function test_buttons_follow_the_users_permissions(): void
    {
        $this->createMeter($this->meterType);

        $this->actingAsUserWithPermissions(['kwh-meter-list']);
        $this->get(route('meters.index'))->assertDontSee('onclick="openMeterModal()"', false)->assertDontSee('title="Delete"', false)->assertDontSee(route('meters.massAssignmentIndex'));

        $this->actingAsUserWithPermissions(self::ALL_PERMISSIONS);
        $this->get(route('meters.index'))->assertSee('onclick="openMeterModal()"', false)->assertSee('title="Delete"', false)->assertSee(route('meters.massAssignmentIndex'));
    }

    public function test_the_summary_counts_stock_and_kwh_reservations_once(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-list']);
        foreach (range(1, 6) as $meterIndex) {
            $this->createMeter($this->meterType);
        }
        $this->createChangeMeterRequest(['type_of_meter' => $this->meterType->id]);
        $openRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 3]);
        $this->assignMeterToKwhMeterRequest($this->createMeter($this->meterType), $openRequest);
        $this->createKwhMeterRequest($this->meterType, ['quantity' => 5, 'is_liquidated' => true]);
        $this->createKwhMeterRequest($this->meterType, ['quantity' => 5, 'approved_at' => null, 'disapproved_at' => now()]);

        $summary = null;
        View::composer('power_house.warehousing.data_management.meters.index', function ($view) use (&$summary) {
            $summary = $view->getData()['summary'];
        });
        $this->get(route('meters.index'))->assertOk();

        $this->assertSame(7, $summary['total_meters']);
        $this->assertSame(6, $summary['in_stock']);
        $this->assertSame(1, $summary['assigned']);
        $this->assertSame(2, $summary['reserved'], 'Only the open kWh request reserves its 2 unassigned meters; change meter requests do not.');
        $this->assertSame(4, $summary['available']);
    }

    public function test_the_kwh_request_form_uses_the_same_count_and_skips_done_requests(): void
    {
        foreach (range(1, 4) as $meterIndex) {
            $this->createMeter($this->meterType);
        }
        $this->createKwhMeterRequest($this->meterType, ['quantity' => 2, 'is_liquidated' => true]);
        $editedRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 1]);

        $availability = app(MeterAvailabilityService::class);

        $this->assertSame(3, $availability->meterTypesWithAvailability()->firstWhere('id', $this->meterType->id)->available_count);
        $this->assertSame(4, $availability->meterTypesWithAvailability($editedRequest->id)->firstWhere('id', $this->meterType->id)->available_count);
    }

    public function test_a_meter_can_be_added(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-create']);

        $this->postJson(route('meters.store'), $this->meterFields())->assertCreated()->assertJson(['success' => true]);

        $meter = Meter::firstOrFail();
        $this->assertSame('NEW-SERIAL', $meter->serial_number);
        $this->assertTrue($meter->isAvailable());
    }

    public function test_adding_checks_required_fields_and_duplicates_but_ignores_deleted_meters(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-create']);
        $this->createMeter($this->meterType, ['serial_number' => 'TAKEN']);
        $this->createMeter($this->meterType, ['erc_seal_number' => 'OLD-ERC', 'deleted_at' => now()]);

        $this->postJson(route('meters.store'), [])->assertUnprocessable()->assertJsonValidationErrors(['meter_type_id', 'serial_number', 'erc_seal_number', 'leyeco_seal_number']);
        $this->postJson(route('meters.store'), $this->meterFields(['serial_number' => 'TAKEN']))->assertJsonValidationErrors('serial_number');
        $this->postJson(route('meters.store'), $this->meterFields(['erc_seal_number' => 'OLD-ERC']))->assertCreated();
    }

    public function test_an_available_meter_can_be_edited_and_keeps_its_own_numbers(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-edit']);
        $meter = $this->createMeter($this->meterType, ['serial_number' => 'KEEP-ME']);

        $this->putJson(route('meters.update', $meter), $this->meterFields(['serial_number' => 'KEEP-ME', 'erc_seal_number' => 'CHANGED']))
            ->assertOk();

        $this->assertSame('CHANGED', $meter->fresh()->erc_seal_number);
    }

    public function test_an_assigned_or_unavailable_meter_cannot_be_edited_or_deleted(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-edit', 'kwh-meter-delete']);
        $assignedMeter = $this->createMeter($this->meterType, ['status' => Meter::STATUS_ASSIGNED, 'control_type' => 'New Connection', 'control_no' => 'NC-1']);
        $unavailableMeter = $this->createMeter($this->meterType, ['status' => Meter::STATUS_UNAVAILABLE]);

        $this->putJson(route('meters.update', $assignedMeter), $this->meterFields())->assertUnprocessable();
        $this->putJson(route('meters.update', $unavailableMeter), $this->meterFields())->assertUnprocessable();
        $this->delete(route('meters.destroy', $assignedMeter))->assertRedirect(route('meters.index'));

        $this->assertNotSoftDeleted($assignedMeter);
    }

    public function test_editing_and_deleting_need_their_permissions(): void
    {
        $meter = $this->createMeter($this->meterType);
        $this->actingAsUserWithPermissions(['kwh-meter-create']);

        $this->putJson(route('meters.update', $meter), $this->meterFields())->assertForbidden();
        $this->delete(route('meters.destroy', $meter))->assertForbidden();
    }

    public function test_an_available_meter_can_be_deleted(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-delete']);
        $meter = $this->createMeter($this->meterType);

        $this->delete(route('meters.destroy', $meter))->assertRedirect(route('meters.index'));

        $this->assertSoftDeleted($meter);
    }

    public function test_the_live_checks_ignore_deleted_meters_and_the_meter_being_edited(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-edit']);
        $meter = $this->createMeter($this->meterType, ['serial_number' => 'MINE']);
        $this->createMeter($this->meterType, ['serial_number' => 'GONE', 'deleted_at' => now()]);
        $this->createMeter($this->meterType, ['serial_number' => 'OTHER']);

        $this->postJson(route('meters.validate-serial'), ['serial_number' => 'MINE', 'meter_id' => $meter->id])->assertJson(['valid' => true]);
        $this->postJson(route('meters.validate-serial'), ['serial_number' => 'GONE'])->assertJson(['valid' => true]);
        $this->postJson(route('meters.validate-serial'), ['serial_number' => 'OTHER', 'meter_id' => $meter->id])->assertJson(['valid' => false]);
    }

    public function test_the_view_page_json_and_change_history_load(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-list']);
        $meter = $this->createMeter($this->meterType, ['serial_number' => 'VIEW-ME']);

        $this->get(route('meters.show', $meter))->assertOk()->assertSee('VIEW-ME');
        $this->getJson(route('meters.show', $meter))->assertOk()->assertJsonPath('data.serial_number', 'VIEW-ME');
        $this->getJson(route('meters.audit-logs', $meter))->assertOk()->assertJson(['success' => true]);
    }

    public function test_the_old_meter_api_routes_are_gone(): void
    {
        $this->postJson('/api/meters/validate-serial', ['serial_number' => 'X'])->assertNotFound();
        $this->postJson('/api/meters/validate-erc-seal', ['erc_seal_number' => 'X'])->assertNotFound();
        $this->getJson('/api/meters')->assertNotFound();
    }
}
