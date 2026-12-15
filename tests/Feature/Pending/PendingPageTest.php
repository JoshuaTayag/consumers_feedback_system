<?php

namespace Tests\Feature\Pending;

use App\Models\KwhMeterRequest;
use App\Models\KwhMeterRequestSerialNumber;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\Concerns\InsertsPlaceholderRows;
use Tests\DatabaseTestCase;

class PendingPageTest extends DatabaseTestCase
{
    use CreatesMaterialRequisitionForms, InsertsPlaceholderRows;

    private function createKwhMeterRequest(array $attributes = []): KwhMeterRequest
    {
        $this->insertPlaceholderRow('kwh_meter_requests', $attributes + [
            'user_id' => User::factory()->create()->id,
            'control_no' => 'MR-26-00001',
            'is_liquidated' => false,
        ]);

        return KwhMeterRequest::latest('id')->first();
    }

    private function createKwhPending(KwhMeterRequest $kwhMeterRequest, User $recipient, string $transaction = 'KWH Meter Request', int $approvalStep = 1): Pending
    {
        return Pending::create([
            'transaction' => $transaction,
            'table_name' => 'kwh_meter_requests',
            'url' => 'http://localhost',
            'table_id' => $kwhMeterRequest->id,
            'sender_user_id' => $kwhMeterRequest->user_id,
            'recipient_user_id' => $recipient->id,
            'approval_step' => $approvalStep,
            'status' => Pending::STATUS_PENDING,
        ]);
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get(route('pending.index'))->assertRedirect(route('login'));
    }

    public function test_list_shows_only_my_rows_with_reference_and_requester(): void
    {
        $approver = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['approved_id' => $approver->id, 'project_name' => 'BARANGAY ROAD LINE']);
        $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $approver->id);
        $someoneElsesRequest = $this->createKwhMeterRequest(['control_no' => 'MR-26-99999']);
        $this->createKwhPending($someoneElsesRequest, User::factory()->create());

        $this->actingAs($approver)->get(route('pending.index', ['status' => 0]))
            ->assertOk()
            ->assertSee($materialRequisitionForm->mer_number)
            ->assertSee($materialRequisitionForm->requested_name)
            ->assertDontSee('MR-26-99999');
    }

    public function test_bell_counts_only_my_waiting_rows(): void
    {
        $approver = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest();
        $this->createKwhPending($kwhMeterRequest, $approver);
        $this->createKwhPending($kwhMeterRequest, User::factory()->create());
        $this->createKwhPending($kwhMeterRequest, $approver)->update(['status' => Pending::STATUS_APPROVED]);

        $this->actingAs($approver)->get(route('pending.index'))
            ->assertOk()
            ->assertSee('1 unread notifications');
    }

    public function test_approving_a_kwh_meter_request(): void
    {
        $approver = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest();
        $pending = $this->createKwhPending($kwhMeterRequest, $approver);

        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => $pending->id])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(Pending::STATUS_APPROVED, (int) $pending->fresh()->status);
        $this->assertNotNull($kwhMeterRequest->fresh()->approved_at);
    }

    public function test_kwh_liquidation_goes_through_its_three_steps(): void
    {
        $checker = User::factory()->create();
        $auditor = User::factory()->create();
        $finalApprover = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest(['checked_by' => $checker->id, 'audited_by' => $auditor->id, 'approved_liquidation_by' => $finalApprover->id]);
        $checkPending = $this->createKwhPending($kwhMeterRequest, $checker, 'KWH Meter Request Liquidation', 1);

        $this->actingAs($checker)->postJson(route('pending.approve'), ['pending_id' => $checkPending->id])->assertOk();
        $auditPending = Pending::where('recipient_user_id', $auditor->id)->where('approval_step', 2)->firstOrFail();
        $this->assertNotNull($kwhMeterRequest->fresh()->checked_at);

        $this->actingAs($auditor)->postJson(route('pending.approve'), ['pending_id' => $auditPending->id])->assertOk();
        $finalPending = Pending::where('recipient_user_id', $finalApprover->id)->where('approval_step', 3)->firstOrFail();

        $this->actingAs($finalApprover)->postJson(route('pending.approve'), ['pending_id' => $finalPending->id])->assertOk();
        $this->assertTrue($kwhMeterRequest->fresh()->is_liquidated);
    }

    public function test_disapproving_a_kwh_liquidation_step_reopens_the_liquidation(): void
    {
        $auditor = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest([
            'approved_at' => now(),
            'liquidated_at' => now(),
            'checked_by' => User::factory()->create()->id,
            'checked_at' => now(),
            'audited_by' => $auditor->id,
            'approved_liquidation_by' => User::factory()->create()->id,
            'liquidation_remarks' => 'ALL METERS INSTALLED',
        ]);
        $auditPending = $this->createKwhPending($kwhMeterRequest, $auditor, 'KWH Meter Request Liquidation', 2);

        $this->actingAs($auditor)->postJson(route('pending.disapprove'), ['pending_id' => $auditPending->id, 'remarks' => 'Two seals do not match.'])->assertOk();

        $kwhMeterRequest->refresh();
        $this->assertNull($kwhMeterRequest->disapproved_at);
        $this->assertNotNull($kwhMeterRequest->approved_at);
        $this->assertNull($kwhMeterRequest->liquidated_at);
        $this->assertNull($kwhMeterRequest->checked_by);
        $this->assertNull($kwhMeterRequest->audited_by);
        $this->assertSame('Approved', $kwhMeterRequest->statusLabel()['label']);
        $this->assertSame('Two seals do not match.', $auditPending->fresh()->remarks);
    }

    public function test_disapproving_a_kwh_request_marks_it_disapproved(): void
    {
        $approver = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest();
        $pending = $this->createKwhPending($kwhMeterRequest, $approver);

        $this->actingAs($approver)->postJson(route('pending.disapprove'), ['pending_id' => $pending->id, 'remarks' => 'Not needed this month.'])->assertOk();

        $this->assertNotNull($kwhMeterRequest->fresh()->disapproved_at);
    }

    public function test_repair_migration_reopens_liquidations_wrongly_marked_disapproved(): void
    {
        $checker = User::factory()->create();
        $markedRequest = $this->createKwhMeterRequest(['approved_at' => now(), 'disapproved_at' => now(), 'liquidated_at' => now(), 'checked_by' => $checker->id]);
        $resubmittedRequest = $this->createKwhMeterRequest(['control_no' => 'MR-26-00002', 'approved_at' => now(), 'disapproved_at' => now(), 'liquidated_at' => now(), 'checked_by' => $checker->id]);
        $this->createKwhPending($resubmittedRequest, $checker, 'KWH Meter Request Liquidation', 1);
        $disapprovedRequest = $this->createKwhMeterRequest(['control_no' => 'MR-26-00003', 'disapproved_at' => now()]);

        $migration = require base_path('database/migrations/2026_12_16_100000_reopen_kwh_liquidations_marked_disapproved.php');
        ob_start();
        $migration->up();
        ob_end_clean();

        $this->assertNull($markedRequest->fresh()->disapproved_at);
        $this->assertNull($markedRequest->fresh()->liquidated_at);
        $this->assertNull($resubmittedRequest->fresh()->disapproved_at);
        $this->assertNotNull($resubmittedRequest->fresh()->liquidated_at);
        $this->assertNotNull($disapprovedRequest->fresh()->disapproved_at);
    }

    public function test_cannot_act_on_someone_elses_row_a_handled_row_or_a_missing_row(): void
    {
        $approver = User::factory()->create();
        $pending = $this->createKwhPending($this->createKwhMeterRequest(), $approver);

        $this->actingAs(User::factory()->create())->postJson(route('pending.approve'), ['pending_id' => $pending->id])->assertForbidden();
        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => 999999])->assertNotFound();

        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => $pending->id])->assertOk();
        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => $pending->id])
            ->assertStatus(409)
            ->assertJson(['success' => false, 'message' => 'This transaction was already acted on.']);
    }

    public function test_disapproving_needs_a_reason_of_at_least_ten_characters(): void
    {
        $approver = User::factory()->create();
        $pending = $this->createKwhPending($this->createKwhMeterRequest(), $approver);

        $this->actingAs($approver)->postJson(route('pending.disapprove'), ['pending_id' => $pending->id, 'remarks' => 'too short'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('remarks');

        $this->actingAs($approver)->postJson(route('pending.disapprove'), ['pending_id' => $pending->id, 'remarks' => 'Wrong meter type requested.'])
            ->assertOk();

        $this->assertSame('Wrong meter type requested.', $pending->fresh()->remarks);
        $this->assertSame(Pending::STATUS_DISAPPROVED, (int) $pending->fresh()->status);
    }

    public function test_statistics_count_my_rows_by_status(): void
    {
        $approver = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest();
        $this->createKwhPending($kwhMeterRequest, $approver);
        $this->createKwhPending($kwhMeterRequest, $approver)->update(['status' => Pending::STATUS_APPROVED]);
        $this->createKwhPending($kwhMeterRequest, User::factory()->create());

        $this->actingAs($approver)->getJson(route('pending.statistics'))
            ->assertOk()
            ->assertJson(['data' => ['total' => 2, 'pending' => 1, 'approved' => 1, 'disapproved' => 0]]);
    }

    public function test_details_are_only_for_the_recipient(): void
    {
        $this->createPrismItemTable();
        $approver = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['approved_id' => $approver->id, 'project_name' => 'BARANGAY ROAD LINE']);
        $pending = $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $approver->id);

        $this->actingAs(User::factory()->create())->get(route('pending.details', $pending))->assertForbidden();

        $this->actingAs($approver)->get(route('pending.details', $pending))
            ->assertOk()
            ->assertSee('BARANGAY ROAD LINE')
            ->assertSee($materialRequisitionForm->mer_number);
    }

    public function test_kwh_details_show_meters_without_a_change_meter_request(): void
    {
        $approver = User::factory()->create();
        $kwhMeterRequest = $this->createKwhMeterRequest();
        $pending = $this->createKwhPending($kwhMeterRequest, $approver);

        $this->insertPlaceholderRow('meters', ['serial_number' => 'UNASSIGNED-001']);
        $this->insertPlaceholderRow('meters', ['serial_number' => 'ARCHIVED-002']);
        $this->insertPlaceholderRow('change_meter_requests', ['deleted_at' => now()]);
        $unassignedMeterId = DB::table('meters')->where('serial_number', 'UNASSIGNED-001')->value('id');
        $archivedMeterId = DB::table('meters')->where('serial_number', 'ARCHIVED-002')->value('id');
        $archivedChangeMeterRequestId = DB::table('change_meter_requests')->max('id');

        KwhMeterRequestSerialNumber::insert([
            ['meter_id' => $unassignedMeterId, 'kwh_meter_request_id' => $kwhMeterRequest->id, 'change_meter_request_id' => null, 'status' => 0],
            ['meter_id' => $archivedMeterId, 'kwh_meter_request_id' => $kwhMeterRequest->id, 'change_meter_request_id' => $archivedChangeMeterRequestId, 'status' => 1],
        ]);

        $this->actingAs($approver)->get(route('pending.details', $pending))
            ->assertOk()
            ->assertSeeInOrder(['UNASSIGNED-001', 'Unassigned', 'ARCHIVED-002', 'Request Archived']);
    }

    public function test_old_mrf_approval_pages_redirect_to_pending(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/mrf-approval')->assertRedirect('/pending-transactions?status=0');
        $this->get('/mrf-approval/liquidation')->assertRedirect('/pending-transactions?status=0');
    }
}
