<?php

namespace Tests\Feature\KwhMeterRequest;

use App\Models\DataManagement\MeterType;
use App\Models\KwhMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Meter;
use App\Models\Pending;
use App\Models\User;
use App\Services\KwhMeterRequest\KwhMeterRequestPendingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class KwhMeterRequestTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, InsertsPlaceholderRows;

    private const ALL_PERMISSIONS = ['kwh-meter-request-list', 'kwh-meter-request-create', 'kwh-meter-request-edit', 'kwh-meter-request-delete'];

    private function meterTypeWithStock(int $meterCount = 5): MeterType
    {
        $meterType = MeterType::factory()->create();

        for ($meterNumber = 1; $meterNumber <= $meterCount; $meterNumber++) {
            $this->insertPlaceholderRow('meters', [
                'meter_type_id' => $meterType->id,
                'serial_number' => "SN-{$meterType->id}-{$meterNumber}",
                'leyeco_seal_number' => "L5-{$meterType->id}-{$meterNumber}",
                'erc_seal_number' => "ERC-{$meterType->id}-{$meterNumber}",
                'status' => 0,
                'account_number' => null,
                'control_no' => null,
                'deleted_at' => null,
            ]);
        }

        return $meterType;
    }

    private function createKwhMeterRequest(array $attributes = []): KwhMeterRequest
    {
        $kwhMeterRequest = new KwhMeterRequest;
        $kwhMeterRequest->forceFill($attributes + [
            'user_id' => User::factory()->create()->id,
            'meter_code_id' => $this->meterTypeWithStock()->id,
            'quantity' => 2,
            'purpose' => 'CHANGE METER STOCK',
            'approved_by' => User::factory()->create()->id,
            'is_liquidated' => false,
        ])->save();

        return $kwhMeterRequest->refresh();
    }

    /** Gives the request its meters, each one already liquidated through a change meter request. */
    private function assignLiquidatedMeters(KwhMeterRequest $kwhMeterRequest): void
    {
        for ($meterNumber = 1; $meterNumber <= $kwhMeterRequest->quantity; $meterNumber++) {
            $this->insertPlaceholderRow('meters', [
                'meter_type_id' => $kwhMeterRequest->meter_code_id,
                'serial_number' => "ASSIGNED-{$kwhMeterRequest->id}-{$meterNumber}",
                'status' => 1,
            ]);

            KwhMeterRequestSerialNumber::create([
                'meter_id' => Meter::latest('id')->value('id'),
                'kwh_meter_request_id' => $kwhMeterRequest->id,
                'status' => KwhMeterRequest::ASSIGNMENT_LIQUIDATED,
            ]);
        }
    }

    private function validFormData(MeterType $meterType, array $overrides = []): array
    {
        return $overrides + [
            'user_id' => User::factory()->create()->id,
            'meter_code_id' => $meterType->id,
            'quantity' => 2,
            'approved_by' => User::factory()->create()->id,
            'purpose' => 'CHANGE METER STOCK',
        ];
    }

    private function waitingRow(KwhMeterRequest $kwhMeterRequest, string $transaction = KwhMeterRequestPendingService::TRANSACTION_REQUEST): ?Pending
    {
        return Pending::where('table_name', 'kwh_meter_requests')
            ->where('table_id', $kwhMeterRequest->id)
            ->where('transaction', $transaction)
            ->waiting()
            ->first();
    }

    public function test_creating_a_request_numbers_it_and_sends_it_to_the_approver(): void
    {
        $this->travelTo('2026-03-02 08:00:00');
        $this->actingAsUserWithPermissions(['kwh-meter-request-create']);
        $meterType = $this->meterTypeWithStock();
        $formData = $this->validFormData($meterType);

        $this->post(route('kwh-meter-request.store'), $formData)
            ->assertRedirect(route('kwh-meter-request.index'))
            ->assertSessionHas('success');

        $kwhMeterRequest = KwhMeterRequest::firstOrFail();
        $this->assertSame('MR-26-00001', $kwhMeterRequest->control_no);
        $this->assertSame($formData['approved_by'], (int) $this->waitingRow($kwhMeterRequest)->recipient_user_id);

        $this->post(route('kwh-meter-request.store'), $this->validFormData($meterType, ['quantity' => 1]));
        $this->assertSame('MR-26-00002', KwhMeterRequest::latest('id')->value('control_no'));
    }

    public function test_the_control_number_restarts_every_year_and_cannot_be_set_by_the_form(): void
    {
        $this->travelTo('2026-12-31 22:00:00');
        $this->createKwhMeterRequest();

        $this->travelTo('2027-01-02 08:00:00');
        $this->actingAsUserWithPermissions(['kwh-meter-request-create']);
        $this->post(route('kwh-meter-request.store'), $this->validFormData($this->meterTypeWithStock(), ['control_no' => 'MR-99-99999']));

        $this->assertSame('MR-27-00001', KwhMeterRequest::latest('id')->value('control_no'));
    }

    public function test_the_quantity_cannot_be_more_than_the_meters_available(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-request-create']);

        $this->post(route('kwh-meter-request.store'), $this->validFormData($this->meterTypeWithStock(2), ['quantity' => 3]))
            ->assertSessionHasErrors('quantity');

        $this->assertSame(0, KwhMeterRequest::count());
    }

    public function test_tsd_users_are_limited_in_open_requests_and_meters_per_request(): void
    {
        config([
            'kwh_meter_request.tsd_limits.max_open_requests' => 1,
            'kwh_meter_request.tsd_limits.max_meters_per_request' => 2,
        ]);
        $tsdUser = $this->actingAsUserWithPermissions(['kwh-meter-request-create']);
        $tsdUser->assignRole(Role::findOrCreate('TSD', 'web'));
        $meterType = $this->meterTypeWithStock(10);

        $this->post(route('kwh-meter-request.store'), $this->validFormData($meterType, ['quantity' => 3]))
            ->assertSessionHasErrors('quantity');

        $requester = User::factory()->create();
        $this->createKwhMeterRequest(['user_id' => $requester->id]);

        $this->post(route('kwh-meter-request.store'), $this->validFormData($meterType, ['user_id' => $requester->id, 'quantity' => 1]))
            ->assertSessionHasErrors('user_id');
    }

    public function test_editing_while_waiting_moves_the_approval_to_the_new_approver(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-request-edit']);
        $kwhMeterRequest = $this->createKwhMeterRequest();
        app(KwhMeterRequestPendingService::class)->requestSubmitted($kwhMeterRequest);
        $newApprover = User::factory()->create();

        $this->get(route('kwh-meter-request.edit', $kwhMeterRequest))->assertOk();
        $this->put(route('kwh-meter-request.update', $kwhMeterRequest), $this->validFormData($kwhMeterRequest->meterType, [
            'user_id' => $kwhMeterRequest->user_id,
            'approved_by' => $newApprover->id,
            'quantity' => 2,
        ]))->assertSessionHasNoErrors()->assertRedirect(route('kwh-meter-request.index'));

        $this->assertSame($newApprover->id, (int) $kwhMeterRequest->refresh()->approved_by);
        $this->assertSame($newApprover->id, (int) $this->waitingRow($kwhMeterRequest)->recipient_user_id);
        $this->assertSame(1, Pending::count());
    }

    public function test_an_approved_request_can_no_longer_be_edited(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-request-edit']);
        $kwhMeterRequest = $this->createKwhMeterRequest(['approved_at' => now()]);

        $this->get(route('kwh-meter-request.edit', $kwhMeterRequest))->assertRedirect(route('kwh-meter-request.index'));
        $this->put(route('kwh-meter-request.update', $kwhMeterRequest), $this->validFormData($kwhMeterRequest->meterType, ['purpose' => 'CHANGED']))
            ->assertSessionHas('alert.config');

        $this->assertSame('CHANGE METER STOCK', $kwhMeterRequest->refresh()->purpose);
    }

    public function test_the_seriv_number_is_set_only_once_liquidated_and_needs_the_edit_permission(): void
    {
        $kwhMeterRequest = $this->createKwhMeterRequest(['approved_at' => now()]);

        $this->actingAsUserWithPermissions(['kwh-meter-request-list']);
        $this->put(route('kwh-meter-request.assignSeriv', $kwhMeterRequest), ['seriv_number' => 'SERIV-1'])->assertForbidden();

        $this->actingAsUserWithPermissions(['kwh-meter-request-edit']);
        $this->put(route('kwh-meter-request.assignSeriv', $kwhMeterRequest), ['seriv_number' => 'SERIV-1']);
        $this->assertNull($kwhMeterRequest->refresh()->seriv_number);

        $kwhMeterRequest->forceFill(['is_liquidated' => true])->save();
        $this->put(route('kwh-meter-request.assignSeriv', $kwhMeterRequest), ['seriv_number' => 'SERIV-1'])
            ->assertRedirect(route('kwh-meter-request.show', $kwhMeterRequest));
        $this->assertSame('SERIV-1', $kwhMeterRequest->refresh()->seriv_number);

        $otherRequest = $this->createKwhMeterRequest(['approved_at' => now(), 'is_liquidated' => true]);
        $this->put(route('kwh-meter-request.assignSeriv', $otherRequest), ['seriv_number' => 'SERIV-1'])->assertSessionHasErrors('seriv_number');
    }

    public function test_liquidating_sends_it_to_the_warehouse_checker_once(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-request-create']);
        $kwhMeterRequest = $this->createKwhMeterRequest(['approved_at' => now()]);
        [$checker, $auditor, $manager] = User::factory()->count(3)->create();
        $liquidationData = ['checked_by' => $checker->id, 'audited_by' => $auditor->id, 'approved_by_liquidation' => $manager->id];

        // Not ready yet: no meters liquidated.
        $this->post(route('kwh-meter-request.liquidate', $kwhMeterRequest), $liquidationData);
        $this->assertNull($kwhMeterRequest->refresh()->liquidated_at);

        $this->assignLiquidatedMeters($kwhMeterRequest);
        $this->post(route('kwh-meter-request.liquidate', $kwhMeterRequest), $liquidationData)
            ->assertRedirect(route('kwh-meter-request.index'));

        $waitingLiquidation = $this->waitingRow($kwhMeterRequest, KwhMeterRequestPendingService::TRANSACTION_LIQUIDATION);
        $this->assertSame($checker->id, (int) $waitingLiquidation->recipient_user_id);
        $this->assertSame(1, (int) $waitingLiquidation->approval_step);
        $this->assertNotNull($kwhMeterRequest->refresh()->liquidated_at);

        $this->post(route('kwh-meter-request.liquidate', $kwhMeterRequest), $liquidationData);
        $this->assertSame(1, Pending::where('transaction', KwhMeterRequestPendingService::TRANSACTION_LIQUIDATION)->count());
    }

    public function test_only_a_waiting_request_without_meters_can_be_deleted(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-request-delete']);
        $approvedRequest = $this->createKwhMeterRequest(['approved_at' => now()]);
        $waitingRequest = $this->createKwhMeterRequest();
        app(KwhMeterRequestPendingService::class)->requestSubmitted($waitingRequest);

        $this->delete(route('kwh-meter-request.destroy', $approvedRequest));
        $this->assertNotSoftDeleted($approvedRequest);

        $this->delete(route('kwh-meter-request.destroy', $waitingRequest))->assertRedirect(route('kwh-meter-request.index'));
        $this->assertSoftDeleted($waitingRequest);
        $this->assertSame(0, Pending::count());
    }

    public function test_the_view_page_is_for_kwh_users_the_requester_and_its_approvers(): void
    {
        $kwhMeterRequest = $this->createKwhMeterRequest(['approved_at' => now()]);
        $this->insertPlaceholderRow('meters', ['serial_number' => 'NOT-ON-A-CM-REQUEST', 'status' => 1]);
        KwhMeterRequestSerialNumber::create(['meter_id' => Meter::latest('id')->value('id'), 'kwh_meter_request_id' => $kwhMeterRequest->id, 'status' => 0]);

        $this->actingAs(User::factory()->create())->get(route('kwh-meter-request.show', $kwhMeterRequest))->assertForbidden();

        $this->actingAs(User::find($kwhMeterRequest->approved_by))->get(route('kwh-meter-request.show', $kwhMeterRequest))
            ->assertOk()
            ->assertSee($kwhMeterRequest->control_no)
            ->assertSeeInOrder(['NOT-ON-A-CM-REQUEST', 'Unassigned']);

        $this->actingAsUserWithPermissions(['kwh-meter-request-list']);
        $this->get(route('kwh-meter-request.show', $kwhMeterRequest))->assertOk();
    }

    public function test_the_list_shows_requests_and_only_allowed_buttons(): void
    {
        $this->createKwhMeterRequest();

        $this->actingAsUserWithPermissions(['kwh-meter-request-list']);
        $this->get(route('kwh-meter-request.index'))
            ->assertOk()
            ->assertSee('MR-')
            ->assertDontSee('Create New Request')
            ->assertDontSee('Delete Request');

        $this->actingAsUserWithPermissions(self::ALL_PERMISSIONS);
        $this->get(route('kwh-meter-request.index'))
            ->assertSee('Create New Request')
            ->assertSee('Delete Request')
            ->assertSee('Edit Request');
    }

    public function test_the_report_is_validated_and_includes_the_whole_last_day(): void
    {
        $this->actingAsUserWithPermissions(['kwh-meter-request-list']);
        $requester = User::factory()->create();

        $this->get(route('KwhMeterPdfReport', ['requesitioner' => $requester->id, 'date_from' => '2026-05-10', 'date_to' => '2026-05-01']))
            ->assertSessionHasErrors('date_to');

        $this->travelTo('2026-05-10 17:30:00');
        $kwhMeterRequest = $this->createKwhMeterRequest(['user_id' => $requester->id]);
        $this->insertPlaceholderRow('meters', ['serial_number' => 'LAST-DAY-METER', 'status' => 1]);
        KwhMeterRequestSerialNumber::create(['meter_id' => Meter::latest('id')->value('id'), 'kwh_meter_request_id' => $kwhMeterRequest->id, 'status' => 0]);

        $reportAssignments = null;
        View::composer('power_house.warehousing.kwh_meter_request.pdf_report', function ($view) use (&$reportAssignments) {
            $reportAssignments = $view->getData()['assignments'];
        });

        $response = $this->get(route('KwhMeterPdfReport', ['requesitioner' => $requester->id, 'date_from' => '2026-05-01', 'date_to' => '2026-05-10']));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertSame(['LAST-DAY-METER'], $reportAssignments->map(fn ($assignment) => $assignment->meter->serial_number)->all());
    }

    public function test_the_shared_counter_migration_keeps_mrf_counters_and_continues_after_existing_kwh_numbers(): void
    {
        $this->travelTo('2026-06-01 08:00:00');
        DB::table('document_number_sequences')->delete();
        Schema::drop('document_number_sequences');
        Schema::create('material_requisition_form_number_sequences', function ($table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
        DB::table('material_requisition_form_number_sequences')->insert(['year' => 2026, 'last_number' => 7]);
        $this->insertPlaceholderRow('kwh_meter_requests', ['control_no' => 'MR-26-00041', 'user_id' => User::factory()->create()->id]);
        $this->insertPlaceholderRow('kwh_meter_requests', ['control_no' => 'MR-25-00003', 'user_id' => User::factory()->create()->id]);

        $migration = require base_path('database/migrations/2026_12_16_090000_create_document_number_sequences_table.php');
        $migration->up();

        $this->assertSame(7, (int) DB::table('document_number_sequences')->where(['document_type' => 'material_requisition_form', 'year' => 2026])->value('last_number'));
        $this->assertSame(3, (int) DB::table('document_number_sequences')->where(['document_type' => 'kwh_meter_request', 'year' => 2025])->value('last_number'));
        $this->assertFalse(Schema::hasTable('material_requisition_form_number_sequences'));
        $this->assertSame('MR-26-00042', $this->createKwhMeterRequest()->control_no);
    }
}
