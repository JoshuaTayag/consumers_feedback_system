<?php

namespace Tests\Feature\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Models\MaterialRequisitionFormLiquidation;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\DatabaseTestCase;

class MaterialRequisitionFormProcessingTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMaterialRequisitionForms;

    private const PROCESSING = MaterialRequisitionFormPendingService::TRANSACTION_PROCESSING;

    /** An approved MRF with its step-1 Pending row, as the approval handler leaves it. */
    private function approvedFormWaitingForCetd(): MaterialRequisitionForm
    {
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_APPROVED, 'approved_by' => now()]);
        app(MaterialRequisitionFormPendingService::class)->approvedForProcessing($materialRequisitionForm, User::find($materialRequisitionForm->approved_id));

        return $materialRequisitionForm;
    }

    public function test_cetd_processes_the_mrf_in_two_steps_from_the_pending_page(): void
    {
        [$requestTypeAssigner, $processor] = $this->configureProcessors();
        $materialRequisitionForm = $this->approvedFormWaitingForCetd();

        $firstStepRow = $this->waitingRowsFor($materialRequisitionForm, self::PROCESSING)->firstOrFail();
        $this->assertSame($requestTypeAssigner->id, (int) $firstStepRow->recipient_user_id);

        $this->actingAs($requestTypeAssigner)->get(route('pending.details', $firstStepRow))
            ->assertOk()
            ->assertSee('Step 1: Request Type')
            ->assertSee('mrfProcessForm', false);

        $this->actingAs($requestTypeAssigner)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['req_type' => 1, 'cetd_remarks' => 'OK'])
            ->assertOk()
            ->assertJson(['success' => true, 'finished' => true]);

        $materialRequisitionForm->refresh();
        $this->assertSame(1, (int) $materialRequisitionForm->req_type);
        $this->assertSame($requestTypeAssigner->id, (int) $materialRequisitionForm->req_type_assignee);
        $this->assertSame(Pending::STATUS_APPROVED, (int) $firstStepRow->fresh()->status);

        $secondStepRow = $this->waitingRowsFor($materialRequisitionForm, self::PROCESSING)->firstOrFail();
        $this->assertSame($processor->id, (int) $secondStepRow->recipient_user_id);

        // WO only: the MRF stays approved and the row keeps waiting.
        $this->actingAs($processor)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['wo_no' => 'WO-55'])
            ->assertOk()
            ->assertJson(['finished' => false]);
        $this->assertSame(MaterialRequisitionForm::STATUS_APPROVED, (int) $materialRequisitionForm->fresh()->status);
        $this->assertTrue($secondStepRow->fresh()->isWaiting());

        $this->actingAs($processor)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['wo_no' => 'WO-55', 'mrvs' => ['MRV-1'], 'serivs' => ['SERIV-1']])
            ->assertOk()
            ->assertJson(['finished' => true]);

        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_FOR_LIQUIDATION, (int) $materialRequisitionForm->status);
        $this->assertSame('WO-55', $materialRequisitionForm->with_wo);
        $this->assertSame($processor->id, (int) $materialRequisitionForm->processed_id);
        $this->assertSame(['MRV-1', 'SERIV-1'], $materialRequisitionForm->references()->orderBy('type')->pluck('type_number')->all());
        $this->assertSame(Pending::STATUS_APPROVED, (int) $secondStepRow->fresh()->status);
        $this->assertSame(0, $this->waitingRowsFor($materialRequisitionForm, self::PROCESSING)->count());
    }

    public function test_construction_work_order_needs_a_wo_number(): void
    {
        [$requestTypeAssigner] = $this->configureProcessors();
        $materialRequisitionForm = $this->approvedFormWaitingForCetd();

        $this->actingAs($requestTypeAssigner)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['req_type' => 2])
            ->assertStatus(422)
            ->assertJsonValidationErrors('wo_no');

        $this->assertNull($materialRequisitionForm->fresh()->req_type);
    }

    public function test_only_the_configured_user_of_the_waiting_step_can_process(): void
    {
        [$requestTypeAssigner, $processor] = $this->configureProcessors();
        $materialRequisitionForm = $this->approvedFormWaitingForCetd();
        $otherCetdUser = $this->actingAsUserWithPermissions(['material-requisition-form-process']);

        $this->actingAs($otherCetdUser)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['req_type' => 1])
            ->assertForbidden();

        // The step-2 processor cannot do step 1.
        $this->actingAs($processor)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['req_type' => 1])
            ->assertForbidden();

        // Without the permission, even the configured user is refused.
        $requestTypeAssigner->revokePermissionTo('material-requisition-form-process');
        $this->actingAs($requestTypeAssigner->fresh())
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['req_type' => 1])
            ->assertForbidden();

        $this->assertNull($materialRequisitionForm->fresh()->req_type);
    }

    public function test_an_mrv_already_used_on_another_mrf_is_refused(): void
    {
        [, $processor] = $this->configureProcessors();
        $otherForm = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION]);
        MaterialRequisitionFormLiquidation::create(['user_id' => $otherForm->requested_id, 'material_requisition_form_id' => $otherForm->id, 'type' => 'MRV', 'type_number' => 'MRV-1', 'date_acted' => now(), 'date_finished' => now()]);
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_APPROVED, 'req_type' => 1]);

        $this->actingAs($processor)
            ->putJson(route('material-requisition-form.process', $materialRequisitionForm), ['mrvs' => ['MRV-1']])
            ->assertStatus(422);

        $this->assertSame(MaterialRequisitionForm::STATUS_APPROVED, (int) $materialRequisitionForm->fresh()->status);
        $this->assertSame(0, $materialRequisitionForm->references()->count());
    }

    public function test_an_mrf_not_waiting_for_cetd_cannot_be_processed(): void
    {
        [$requestTypeAssigner] = $this->configureProcessors();
        $waitingForApproval = $this->createMaterialRequisitionForm();

        $this->actingAs($requestTypeAssigner)
            ->putJson(route('material-requisition-form.process', $waitingForApproval), ['req_type' => 1])
            ->assertStatus(409);
    }

    public function test_the_processing_row_cannot_be_approved_with_the_approve_button(): void
    {
        [$requestTypeAssigner] = $this->configureProcessors();
        $materialRequisitionForm = $this->approvedFormWaitingForCetd();
        $firstStepRow = $this->waitingRowsFor($materialRequisitionForm, self::PROCESSING)->firstOrFail();

        $this->actingAs($requestTypeAssigner)->postJson(route('pending.approve'), ['pending_id' => $firstStepRow->id])->assertStatus(422);
        $this->assertTrue($firstStepRow->fresh()->isWaiting());

        $this->actingAs($requestTypeAssigner)->get(route('pending.index'))
            ->assertOk()
            ->assertSee('Process');
    }

    public function test_backfill_adds_processing_rows_for_approved_mrfs(): void
    {
        [$requestTypeAssigner, $processor] = $this->configureProcessors();
        $needsRequestType = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_APPROVED]);
        $needsReferences = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_APPROVED, 'req_type' => 1]);

        $this->artisan('mrf:sync-pending-approvals')->assertSuccessful();
        $this->artisan('mrf:sync-pending-approvals')->assertSuccessful();

        $this->assertSame([$requestTypeAssigner->id], $this->waitingRowsFor($needsRequestType, self::PROCESSING)->pluck('recipient_user_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame([$processor->id], $this->waitingRowsFor($needsReferences, self::PROCESSING)->pluck('recipient_user_id')->map(fn ($id) => (int) $id)->all());
    }
}
