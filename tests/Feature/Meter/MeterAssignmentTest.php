<?php

namespace Tests\Feature\Meter;

use App\Models\ChangeMeterRequest;
use App\Models\DataManagement\MeterType;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesChangeMeterRecords;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;
use Tests\Feature\Meter\Concerns\CreatesMeterRecords;

class MeterAssignmentTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesChangeMeterRecords, CreatesMeterRecords, InsertsPlaceholderRows;

    private MeterType $meterType;

    private User $withdrawer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpChangeMeterRecords();
        $this->meterType = MeterType::factory()->create();
        $this->withdrawer = User::factory()->create();
        $this->actingAsUserWithPermissions(['kwh-meter-assign']);
    }

    private function assignFields(string $controlType, string|int $controlNo, array $overrides = []): array
    {
        return $overrides + [
            'control_type' => $controlType,
            'control_no' => $controlNo,
            'withdrawn_by' => $this->withdrawer->id,
            'seriv_number' => 'SERIV-26-001',
        ];
    }

    public function test_assigning_and_returning_need_the_assign_permission(): void
    {
        $meter = $this->createMeter($this->meterType);
        $this->actingAsUserWithPermissions(['kwh-meter-list', 'kwh-meter-create', 'kwh-meter-edit', 'kwh-meter-delete']);

        $this->putJson(route('meters.assign', $meter), $this->assignFields('New Connection', 'NC-1'))->assertForbidden();
        $this->putJson(route('meters.return', $meter))->assertForbidden();
        $this->putJson(route('meters.makeAvailable', $meter))->assertForbidden();
        $this->get(route('meters.massAssignmentIndex'))->assertForbidden();
        $this->getJson(route('meters.kwh-meter-requests'))->assertForbidden();
    }

    public function test_a_meter_is_assigned_to_a_pending_change_meter_request(): void
    {
        $meter = $this->createMeter($this->meterType);
        $changeMeterRequest = $this->createChangeMeterRequest(['type_of_meter' => $this->meterType->id]);

        $this->putJson(route('meters.assign', $meter), $this->assignFields('Change Meter', $changeMeterRequest->control_no, ['account_number' => 'IGNORED']))
            ->assertOk()->assertJson(['success' => true]);

        $meter->refresh();
        $this->assertTrue($meter->isAssigned());
        $this->assertSame($changeMeterRequest->control_no, $meter->control_no);
        $this->assertSame(self::ACCOUNT_NUMBER, $meter->account_number, 'The account number comes from the change meter request.');
        $this->assertSame('SERIV-26-001', $meter->seriv_number);
        $this->assertSame($meter->serial_number, $changeMeterRequest->fresh()->new_meter_no);
    }

    public function test_a_change_meter_request_of_another_type_or_already_dispatched_is_refused(): void
    {
        $meter = $this->createMeter($this->meterType);
        $otherTypeRequest = $this->createChangeMeterRequest(['type_of_meter' => MeterType::factory()->create()->id]);
        $dispatchedRequest = $this->createChangeMeterRequest(['type_of_meter' => $this->meterType->id, 'status' => ChangeMeterRequest::STATUS_DISPATCHED]);

        $this->putJson(route('meters.assign', $meter), $this->assignFields('Change Meter', $otherTypeRequest->control_no))
            ->assertUnprocessable()->assertJsonFragment(['success' => false]);
        $this->putJson(route('meters.assign', $meter), $this->assignFields('Change Meter', $dispatchedRequest->control_no))
            ->assertUnprocessable();

        $this->assertTrue($meter->fresh()->isAvailable());
        $this->assertNull($otherTypeRequest->fresh()->new_meter_no);
    }

    public function test_a_meter_is_assigned_to_an_approved_kwh_meter_request(): void
    {
        $meter = $this->createMeter($this->meterType);
        $kwhMeterRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 1]);

        $this->putJson(route('meters.assign', $meter), $this->assignFields('kWh Meter Request', $kwhMeterRequest->id))->assertOk();

        $meter->refresh();
        $this->assertSame($kwhMeterRequest->control_no, $meter->control_no);
        $this->assertSame($kwhMeterRequest->id, (int) $meter->kwh_meter_request_id);
        $this->assertTrue(KwhMeterRequestSerialNumber::where('meter_id', $meter->id)->where('kwh_meter_request_id', $kwhMeterRequest->id)->exists());

        $secondMeter = $this->createMeter($this->meterType);
        $this->putJson(route('meters.assign', $secondMeter), $this->assignFields('kWh Meter Request', $kwhMeterRequest->id))
            ->assertUnprocessable()->assertJsonFragment(['success' => false]);
    }

    public function test_a_kwh_meter_request_that_is_liquidated_not_approved_or_of_another_type_is_refused(): void
    {
        $meter = $this->createMeter($this->meterType);
        $liquidatedRequest = $this->createKwhMeterRequest($this->meterType, ['is_liquidated' => true]);
        $waitingRequest = $this->createKwhMeterRequest($this->meterType, ['approved_at' => null]);
        $otherTypeRequest = $this->createKwhMeterRequest(MeterType::factory()->create());

        foreach ([$liquidatedRequest, $waitingRequest, $otherTypeRequest] as $refusedRequest) {
            $this->putJson(route('meters.assign', $meter), $this->assignFields('kWh Meter Request', $refusedRequest->id))->assertUnprocessable();
        }

        $this->assertSame(0, KwhMeterRequestSerialNumber::count());
    }

    public function test_a_new_connection_needs_a_free_control_number(): void
    {
        $meter = $this->createMeter($this->meterType);
        $this->createMeter($this->meterType, ['status' => Meter::STATUS_ASSIGNED, 'control_type' => 'New Connection', 'control_no' => 'NC-TAKEN']);

        $this->putJson(route('meters.assign', $meter), $this->assignFields('New Connection', ''))->assertJsonValidationErrors('control_no');
        $this->putJson(route('meters.assign', $meter), $this->assignFields('New Connection', 'NC-TAKEN'))->assertUnprocessable();
        $this->putJson(route('meters.assign', $meter), $this->assignFields('New Connection', 'NC-NEW', ['account_number' => '0109999999']))->assertOk();

        $this->assertSame('0109999999', $meter->fresh()->account_number);
    }

    public function test_only_an_available_meter_can_be_assigned(): void
    {
        $meter = $this->createMeter($this->meterType, ['status' => Meter::STATUS_UNAVAILABLE]);

        $this->putJson(route('meters.assign', $meter), $this->assignFields('New Connection', 'NC-1'))->assertUnprocessable();
    }

    public function test_returning_a_change_meter_meter_clears_the_request_unless_it_is_dispatched(): void
    {
        $meter = $this->createMeter($this->meterType);
        $changeMeterRequest = $this->createChangeMeterRequest(['type_of_meter' => $this->meterType->id]);
        $this->putJson(route('meters.assign', $meter), $this->assignFields('Change Meter', $changeMeterRequest->control_no))->assertOk();

        $changeMeterRequest->update(['status' => ChangeMeterRequest::STATUS_DISPATCHED]);
        $this->putJson(route('meters.return', $meter))->assertUnprocessable();
        $this->assertTrue($meter->fresh()->isAssigned());

        $changeMeterRequest->update(['status' => null]);
        $this->putJson(route('meters.return', $meter))->assertOk();

        $meter->refresh();
        $this->assertTrue($meter->isAvailable());
        $this->assertNull($meter->control_no);
        $this->assertNull($changeMeterRequest->fresh()->new_meter_no);
    }

    public function test_returning_an_unused_kwh_meter_takes_it_off_an_open_request(): void
    {
        $kwhMeterRequest = $this->createKwhMeterRequest($this->meterType);
        $meter = $this->createMeter($this->meterType);
        $this->assignMeterToKwhMeterRequest($meter, $kwhMeterRequest);

        $this->putJson(route('meters.return', $meter))->assertOk();

        $this->assertTrue($meter->fresh()->isAvailable());
        $this->assertNull($meter->fresh()->kwh_meter_request_id);
        $this->assertSame(0, KwhMeterRequestSerialNumber::count(), 'A meter never used on a change meter request is simply taken off.');
    }

    public function test_a_meter_of_a_liquidated_kwh_request_can_be_returned_and_stays_listed(): void
    {
        $kwhMeterRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 1]);
        $meter = $this->createMeter($this->meterType);
        $this->assignMeterToKwhMeterRequest($meter, $kwhMeterRequest);
        $kwhMeterRequest->forceFill(['is_liquidated' => true])->save();

        $this->putJson(route('meters.return', $meter))->assertOk();

        $assignment = KwhMeterRequestSerialNumber::firstOrFail();
        $this->assertTrue($assignment->isReturned());
        $this->assertNotSoftDeleted($assignment);
        $this->assertTrue($meter->fresh()->isAvailable());
        $this->assertSame(100.0, (float) $kwhMeterRequest->fresh()->getLiquidationProgress()['progress_percentage'], 'A returned meter is accounted for.');
    }

    public function test_a_meter_from_a_not_completed_change_meter_request_goes_back_to_stock_and_can_be_reused(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        ['meter' => $meter, 'kwhMeterRequestId' => $kwhMeterRequestId] = $this->assignInventoryMeter($changeMeterRequest);
        $this->postAsNotCompleted($changeMeterRequest, $meter, $kwhMeterRequestId);
        DB::table('kwh_meter_requests')->where('id', $kwhMeterRequestId)->update(['is_liquidated' => true]);

        $this->putJson(route('meters.return', $meter))->assertOk();

        $assignment = KwhMeterRequestSerialNumber::firstOrFail();
        $this->assertTrue($assignment->isReturned());
        $this->assertSame(auth()->id(), (int) $assignment->returned_by);
        $this->assertSame('Returned to Stock', $assignment->assignmentStatus()['label']);
        $this->assertNull($changeMeterRequest->fresh()->new_meter_no);
        $this->assertTrue($meter->fresh()->isAvailable());
        $this->assertNull($meter->fresh()->kwh_meter_request_id);

        $newKwhMeterRequest = $this->createKwhMeterRequest($meter->meterType, ['quantity' => 1]);
        $this->putJson(route('meters.assign', $meter), $this->assignFields('kWh Meter Request', $newKwhMeterRequest->id))->assertOk();

        $this->assertSame(2, KwhMeterRequestSerialNumber::count());
        $this->assertSame($newKwhMeterRequest->id, (int) $meter->fresh()->currentKwhMeterRequest->id);
        $this->putJson(route('meters.return', $meter))->assertOk();
        $this->assertSame(1, KwhMeterRequestSerialNumber::count(), 'The returned line on the old request stays; the new unused one is taken off.');
    }

    public function test_a_returned_meter_frees_its_place_on_an_open_kwh_request(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        ['meter' => $meter, 'kwhMeterRequestId' => $kwhMeterRequestId] = $this->assignInventoryMeter($changeMeterRequest);
        $this->postAsNotCompleted($changeMeterRequest, $meter, $kwhMeterRequestId);

        $this->putJson(route('meters.return', $meter))->assertOk();

        $replacementMeter = $this->createMeter($meter->meterType);
        $kwhMeterRequest = \App\Models\KwhMeterRequest::findOrFail($kwhMeterRequestId);
        $this->putJson(route('meters.assign', $replacementMeter), $this->assignFields('kWh Meter Request', $kwhMeterRequest->id))->assertOk();
        $this->putJson(route('meters.return', $meter))->assertUnprocessable();
    }

    public function test_the_repair_releases_meters_the_old_return_button_left_linked(): void
    {
        $notCompletedRequest = $this->createChangeMeterRequest();
        ['meter' => $leftoverMeter, 'kwhMeterRequestId' => $kwhMeterRequestId] = $this->assignInventoryMeter($notCompletedRequest, 'LEFTOVER-1');
        $notCompletedRequest->update(['status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED]);
        $leftoverMeter->update(['status' => Meter::STATUS_AVAILABLE, 'control_type' => null, 'control_no' => null, 'account_number' => null, 'kwh_meter_request_id' => null]);

        $assignedMeter = $this->createMeter($this->meterType);
        $this->assignMeterToKwhMeterRequest($assignedMeter, $this->createKwhMeterRequest($this->meterType));

        $migration = require base_path('database/migrations/2026_12_16_110100_release_returned_meters_still_linked_to_kwh_requests.php');
        $migration->up();

        $this->assertNotNull(KwhMeterRequestSerialNumber::where('meter_id', $leftoverMeter->id)->value('returned_at'));
        $this->assertNull($notCompletedRequest->fresh()->new_meter_no);
        $this->assertNull(KwhMeterRequestSerialNumber::where('meter_id', $assignedMeter->id)->value('returned_at'), 'Meters still assigned are left alone.');

        $newKwhMeterRequest = $this->createKwhMeterRequest($leftoverMeter->meterType, ['quantity' => 1]);
        $this->putJson(route('meters.assign', $leftoverMeter), $this->assignFields('kWh Meter Request', $newKwhMeterRequest->id))->assertOk();
    }

    /** What posting "acted - not completed" leaves behind: the meter is back with its kWh meter request. */
    private function postAsNotCompleted(ChangeMeterRequest $changeMeterRequest, Meter $meter, int $kwhMeterRequestId): void
    {
        $changeMeterRequest->update(['status' => ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED]);
        KwhMeterRequestSerialNumber::where('meter_id', $meter->id)->update(['status' => 1, 'action_status' => false]);
        $meter->update([
            'status' => Meter::STATUS_ASSIGNED,
            'control_type' => Meter::CONTROL_TYPE_KWH_METER_REQUEST,
            'control_no' => DB::table('kwh_meter_requests')->where('id', $kwhMeterRequestId)->value('control_no'),
            'account_number' => null,
            'kwh_meter_request_id' => $kwhMeterRequestId,
        ]);
    }

    public function test_a_new_connection_meter_can_be_returned(): void
    {
        $meter = $this->createMeter($this->meterType, ['status' => Meter::STATUS_ASSIGNED, 'control_type' => 'New Connection', 'control_no' => 'NC-1', 'account_number' => '0101111111']);

        $this->putJson(route('meters.return', $meter))->assertOk();

        $this->assertTrue($meter->fresh()->isAvailable());
        $this->assertNull($meter->fresh()->account_number);
    }

    public function test_a_kwh_meter_on_a_change_meter_request_is_returned_from_that_request_instead(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        ['meter' => $meter] = $this->assignInventoryMeter($changeMeterRequest);
        $meter->update(['kwh_meter_request_id' => $changeMeterRequest->fresh()->kwh_meter_request_id, 'status' => Meter::STATUS_ASSIGNED]);

        $this->putJson(route('meters.return', $meter))->assertUnprocessable();

        $this->assertTrue($meter->fresh()->isAssigned());
        $this->assertSame($meter->serial_number, $changeMeterRequest->fresh()->new_meter_no);
    }

    public function test_an_unavailable_meter_can_be_made_available(): void
    {
        $unavailableMeter = $this->createMeter($this->meterType, ['status' => Meter::STATUS_UNAVAILABLE]);
        $availableMeter = $this->createMeter($this->meterType);

        $this->putJson(route('meters.makeAvailable', $unavailableMeter))->assertOk();
        $this->putJson(route('meters.makeAvailable', $availableMeter))->assertUnprocessable();

        $this->assertTrue($unavailableMeter->fresh()->isAvailable());
    }

    public function test_the_assign_popup_lists_only_requests_that_fit_the_meter(): void
    {
        $meter = $this->createMeter($this->meterType);
        $fittingChangeMeterRequest = $this->createChangeMeterRequest(['type_of_meter' => $this->meterType->id]);
        $this->createChangeMeterRequest(['type_of_meter' => MeterType::factory()->create()->id]);
        $openKwhMeterRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 2]);
        $fullKwhMeterRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 1]);
        $this->assignMeterToKwhMeterRequest($this->createMeter($this->meterType), $fullKwhMeterRequest);
        $this->createKwhMeterRequest($this->meterType, ['is_liquidated' => true]);

        $this->getJson(route('meters.change-meter-requests', ['meter_id' => $meter->id]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.control_no', $fittingChangeMeterRequest->control_no);
        $this->getJson(route('meters.kwh-meter-requests', ['meter_id' => $meter->id]))
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $openKwhMeterRequest->id);
    }

    public function test_mass_assignment_scans_meters_onto_a_request_and_removes_them(): void
    {
        $kwhMeterRequest = $this->createKwhMeterRequest($this->meterType, ['quantity' => 2]);
        $meter = $this->createMeter($this->meterType, ['serial_number' => 'SCAN-1']);

        $this->get(route('meters.massAssignmentIndex'))->assertOk()->assertSee($kwhMeterRequest->control_no);

        $this->postJson(route('meters.massAssignmentAssign'), ['kwh_meter_request_id' => $kwhMeterRequest->id, 'serial_number' => 'NOPE', 'withdrawn_by' => $this->withdrawer->id])
            ->assertUnprocessable();
        $this->postJson(route('meters.massAssignmentAssign'), ['kwh_meter_request_id' => $kwhMeterRequest->id, 'serial_number' => 'SCAN-1', 'withdrawn_by' => $this->withdrawer->id])
            ->assertOk()->assertJsonPath('data.assigned_count', 1)->assertJsonPath('data.remaining_count', 1);

        $this->assertSame($kwhMeterRequest->control_no, $meter->fresh()->control_no);

        $assignment = KwhMeterRequestSerialNumber::firstOrFail();
        $this->getJson(route('meters.massAssignmentGetAssignedMeters', ['kwh_meter_request_id' => $kwhMeterRequest->id]))
            ->assertOk()->assertJsonPath('data.0.serial_number', 'SCAN-1');
        $this->deleteJson(route('meters.massAssignmentRemove'), ['assignment_id' => $assignment->id])
            ->assertOk()->assertJsonPath('data.assigned_count', 0);

        $this->assertTrue($meter->fresh()->isAvailable());
    }

    public function test_mass_assignment_cannot_remove_a_meter_that_is_on_a_change_meter_request(): void
    {
        $changeMeterRequest = $this->createChangeMeterRequest();
        $this->assignInventoryMeter($changeMeterRequest);
        $assignment = KwhMeterRequestSerialNumber::firstOrFail();

        $this->deleteJson(route('meters.massAssignmentRemove'), ['assignment_id' => $assignment->id])->assertUnprocessable();

        $this->assertNotSoftDeleted($assignment);
    }
}
