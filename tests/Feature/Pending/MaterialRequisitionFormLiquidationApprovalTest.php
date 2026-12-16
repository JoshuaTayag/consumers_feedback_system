<?php

namespace Tests\Feature\Pending;

use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Http\UploadedFile;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\DatabaseTestCase;

class MaterialRequisitionFormLiquidationApprovalTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMaterialRequisitionForms;

    private const LIQUIDATION = MaterialRequisitionFormPendingService::TRANSACTION_LIQUIDATION;

    /** The requester liquidates an MRF that is "For Liquidation"; returns the MRF. */
    private function liquidate(?MaterialRequisitionForm $materialRequisitionForm = null)
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create']);
        $materialRequisitionForm ??= $this->createMaterialRequisitionForm([
            'requested_id' => $requester->id,
            'status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION,
        ]);
        if ((int) $materialRequisitionForm->requested_id !== $requester->id) {
            $materialRequisitionForm->forceFill(['requested_id' => $requester->id])->save();
        }
        $this->useTemporaryImageFolder();
        $requisitionItem = $materialRequisitionForm->items()->first() ?? $this->addRequisitionItem($materialRequisitionForm);

        $response = $this->put(route('mrfLiquidationCreate', $materialRequisitionForm->id), [
            'used_quantity' => [$requisitionItem->id => 4],
            'date_acted' => '2026-12-01',
            'date_finished' => '2026-12-02',
            'lineman' => 'J. DELA CRUZ',
            'remarks' => 'Done',
            'mcrt_no' => 'MCRT-1',
            'image_path' => [UploadedFile::fake()->image('after.jpg', 800, 600)],
        ]);

        return [$materialRequisitionForm->refresh(), $response];
    }

    public function test_liquidating_is_refused_when_the_approvers_are_not_set(): void
    {
        [$materialRequisitionForm, $response] = $this->liquidate();

        $response->assertRedirect();
        $this->assertSame(MaterialRequisitionForm::STATUS_FOR_LIQUIDATION, (int) $materialRequisitionForm->status);
        $this->assertSame(0, $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->count());
    }

    public function test_liquidation_goes_to_the_confirmer_then_the_auditor(): void
    {
        [$confirmer, $auditor] = $this->configureLiquidationApprovers();
        [$materialRequisitionForm] = $this->liquidate();

        $this->assertSame(MaterialRequisitionForm::STATUS_LIQUIDATED, (int) $materialRequisitionForm->status);
        $confirmPending = $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->firstOrFail();
        $this->assertSame($confirmer->id, (int) $confirmPending->recipient_user_id);

        $this->actingAs($confirmer)->postJson(route('pending.approve'), ['pending_id' => $confirmPending->id])->assertOk();
        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_LIQUIDATION_CONFIRMED, (int) $materialRequisitionForm->status);
        $this->assertSame($confirmer->id, (int) $materialRequisitionForm->confirmed_by);

        $auditPending = $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->firstOrFail();
        $this->assertSame($auditor->id, (int) $auditPending->recipient_user_id);
        $this->assertSame(2, (int) $auditPending->approval_step);

        $this->actingAs($auditor)->postJson(route('pending.approve'), ['pending_id' => $auditPending->id])->assertOk();
        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_LIQUIDATION_AUDITED, (int) $materialRequisitionForm->status);
        $this->assertSame($auditor->id, (int) $materialRequisitionForm->audit_by);
    }

    public function test_disapproving_returns_the_mrf_for_liquidation_with_the_reason(): void
    {
        [$confirmer, $auditor] = $this->configureLiquidationApprovers();
        [$materialRequisitionForm] = $this->liquidate();
        $confirmPending = $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->firstOrFail();

        $this->actingAs($confirmer)->postJson(route('pending.disapprove'), ['pending_id' => $confirmPending->id, 'remarks' => 'MCRT quantities do not match.'])->assertOk();

        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_FOR_LIQUIDATION, (int) $materialRequisitionForm->status);
        $this->assertSame('MCRT quantities do not match.', $materialRequisitionForm->warehouse_remarks);
        $this->assertNull($materialRequisitionForm->mcrt_no);
        $this->assertSame('MCRT quantities do not match.', $materialRequisitionForm->latestDisapproval->remarks);
    }

    public function test_the_auditor_disapproving_saves_the_iad_remark(): void
    {
        [$confirmer, $auditor] = $this->configureLiquidationApprovers();
        [$materialRequisitionForm] = $this->liquidate();
        $this->actingAs($confirmer)->postJson(route('pending.approve'), ['pending_id' => $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->value('id')])->assertOk();

        $auditPendingId = $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->value('id');
        $this->actingAs($auditor)->postJson(route('pending.disapprove'), ['pending_id' => $auditPendingId, 'remarks' => 'Missing photos of the after state.'])->assertOk();

        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_FOR_LIQUIDATION, (int) $materialRequisitionForm->status);
        $this->assertSame('Missing photos of the after state.', $materialRequisitionForm->iad_remarks);
        $this->assertNull($materialRequisitionForm->confirmed_by);
    }

    public function test_liquidating_again_after_a_return_leaves_one_waiting_row(): void
    {
        [$confirmer] = $this->configureLiquidationApprovers();
        [$materialRequisitionForm] = $this->liquidate();
        $this->actingAs($confirmer)->postJson(route('pending.disapprove'), ['pending_id' => $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->value('id'), 'remarks' => 'Please attach the MST.'])->assertOk();

        [$materialRequisitionForm] = $this->liquidate($materialRequisitionForm->refresh());

        $this->assertSame(MaterialRequisitionForm::STATUS_LIQUIDATED, (int) $materialRequisitionForm->status);
        $this->assertSame(1, $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->count());
    }

    public function test_details_popup_shows_the_liquidation(): void
    {
        $this->createPrismItemTable();
        [$confirmer] = $this->configureLiquidationApprovers();
        [$materialRequisitionForm] = $this->liquidate();
        $confirmPending = $this->waitingRowsFor($materialRequisitionForm, self::LIQUIDATION)->firstOrFail();

        $this->actingAs($confirmer)->get(route('pending.details', $confirmPending))
            ->assertOk()
            ->assertSee('Step 1 of 2')
            ->assertSee('J. DELA CRUZ')
            ->assertSee(route('mrfLiquidationApprovalView', $materialRequisitionForm->id));
    }

    public function test_backfill_adds_rows_for_mrfs_already_waiting_and_is_safe_to_run_again(): void
    {
        $waitingRequest = $this->createMaterialRequisitionForm();
        $waitingConfirmation = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_LIQUIDATED, 'liquidated_id' => User::factory()->create()->id]);
        $waitingAudit = $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_LIQUIDATION_CONFIRMED, 'confirmed_by' => User::factory()->create()->id]);
        $this->createMaterialRequisitionForm(['status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION]);

        // Without the approver ids, only the request gets its row; the liquidations are reported as skipped.
        // Cleared here so ids set in a local .env don't change the result.
        config([
            'material_requisition_form.liquidation_approvers.confirmer_user_id' => null,
            'material_requisition_form.liquidation_approvers.auditor_user_id' => null,
        ]);
        $this->artisan('mrf:sync-pending-approvals')->expectsOutputToContain('Skipped 2 MRF(s)')->assertSuccessful();
        $this->assertSame(1, Pending::count());

        [$confirmer, $auditor] = $this->configureLiquidationApprovers();
        $this->artisan('mrf:sync-pending-approvals')->expectsOutputToContain('sent to the auditor: 1')->assertSuccessful();
        $this->artisan('mrf:sync-pending-approvals')->expectsOutputToContain('sent to the auditor: 0')->assertSuccessful();

        $this->assertSame(3, Pending::count());
        $this->assertSame((int) $waitingRequest->approved_id, (int) $this->waitingRowsFor($waitingRequest)->value('recipient_user_id'));
        $this->assertSame($confirmer->id, (int) $this->waitingRowsFor($waitingConfirmation, self::LIQUIDATION)->value('recipient_user_id'));
        $this->assertSame($auditor->id, (int) $this->waitingRowsFor($waitingAudit, self::LIQUIDATION)->value('recipient_user_id'));
        $this->assertSame(2, (int) $this->waitingRowsFor($waitingAudit, self::LIQUIDATION)->value('approval_step'));
    }
}
