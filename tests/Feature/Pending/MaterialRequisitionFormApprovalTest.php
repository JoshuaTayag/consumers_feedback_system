<?php

namespace Tests\Feature\Pending;

use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\DatabaseTestCase;

class MaterialRequisitionFormApprovalTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMaterialRequisitionForms;

    public function test_saving_an_mrf_sends_it_to_the_chosen_approver(): void
    {
        $this->useTemporaryImageFolder();
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create']);
        $approver = User::factory()->create();

        $this->post(route('material-requisition-form.store'), $this->validMaterialRequisitionFormInput($requester, ['approved_by' => $approver->id]))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('material-requisition-form.index'));

        $materialRequisitionForm = MaterialRequisitionForm::firstOrFail();
        $pending = $this->waitingRowsFor($materialRequisitionForm)->firstOrFail();
        $this->assertSame($approver->id, (int) $pending->recipient_user_id);
        $this->assertSame($requester->id, (int) $pending->sender_user_id);
    }

    public function test_approving_from_the_pending_page_approves_the_mrf_and_sends_it_to_cetd(): void
    {
        [$requestTypeAssigner] = $this->configureProcessors();
        $approver = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['approved_id' => $approver->id]);
        $pending = $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $approver->id);

        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => $pending->id])->assertOk();

        $materialRequisitionForm->refresh();
        $this->assertSame(MaterialRequisitionForm::STATUS_APPROVED, (int) $materialRequisitionForm->status);
        $this->assertNotNull($materialRequisitionForm->approved_by);
        $processingRow = $this->waitingRowsFor($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_PROCESSING)->firstOrFail();
        $this->assertSame($requestTypeAssigner->id, (int) $processingRow->recipient_user_id);
    }

    public function test_approving_is_refused_when_the_cetd_processors_are_not_set(): void
    {
        config([
            'material_requisition_form.processors.request_type_assigner_user_id' => null,
            'material_requisition_form.processors.processor_user_id' => null,
        ]);
        $approver = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['approved_id' => $approver->id]);
        $pending = $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $approver->id);

        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => $pending->id])
            ->assertStatus(422)
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'MRF_REQUEST_TYPE_ASSIGNER_USER_ID'));

        $this->assertSame(MaterialRequisitionForm::STATUS_PENDING, (int) $materialRequisitionForm->fresh()->status);
        $this->assertTrue($pending->fresh()->isWaiting());
    }

    public function test_disapproving_shows_the_reason_on_the_requesters_list(): void
    {
        $approver = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['approved_id' => $approver->id]);
        $pending = $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $approver->id);

        $this->actingAs($approver)->postJson(route('pending.disapprove'), ['pending_id' => $pending->id, 'remarks' => 'Please split into two projects.'])->assertOk();

        $this->assertSame(MaterialRequisitionForm::STATUS_DISAPPROVED, (int) $materialRequisitionForm->fresh()->status);

        $requester = User::find($materialRequisitionForm->requested_id);
        $requester->givePermissionTo(\Spatie\Permission\Models\Permission::findOrCreate('material-requisition-form-list', 'web'));
        $this->actingAs($requester)->get(route('material-requisition-form.index'))
            ->assertOk()
            ->assertSee('Please split into two projects.');
    }

    public function test_an_mrf_acted_on_elsewhere_cannot_be_approved_again(): void
    {
        $approver = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['approved_id' => $approver->id, 'status' => MaterialRequisitionForm::STATUS_APPROVED]);
        $pending = $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $approver->id);

        $this->actingAs($approver)->postJson(route('pending.approve'), ['pending_id' => $pending->id])
            ->assertStatus(409)
            ->assertJson(['message' => 'This MRF was already acted on.']);

        $this->assertTrue($pending->fresh()->isWaiting(), 'the Pending row must be rolled back too');
    }

    public function test_changing_the_approver_moves_the_pending_row(): void
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-edit']);
        $firstApprover = User::factory()->create();
        $newApprover = User::factory()->create();
        $materialRequisitionForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'approved_id' => $firstApprover->id]);
        $this->createMaterialRequisitionFormPending($materialRequisitionForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $firstApprover->id);

        $input = $this->validMaterialRequisitionFormInput($requester, ['approved_by' => $newApprover->id]);
        unset($input['image_path']);

        $this->put(route('material-requisition-form.update', $materialRequisitionForm->id), $input)
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('material-requisition-form.index'));

        $this->assertSame([$newApprover->id], $this->waitingRowsFor($materialRequisitionForm)->pluck('recipient_user_id')->map(fn ($id) => (int) $id)->all());
    }

    public function test_deleting_a_waiting_mrf_removes_its_pending_row_and_approved_ones_cannot_be_deleted(): void
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-delete']);
        $waitingForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id]);
        $this->createMaterialRequisitionFormPending($waitingForm, MaterialRequisitionFormPendingService::TRANSACTION_REQUEST, $waitingForm->approved_id);
        $approvedForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_APPROVED]);

        $this->delete(route('material-requisition-form.destroy', $waitingForm->id))->assertRedirect(route('material-requisition-form.index'));
        $this->assertNull(MaterialRequisitionForm::find($waitingForm->id));
        $this->assertSame(0, Pending::where('table_name', 'material_requisition_forms')->where('table_id', $waitingForm->id)->count());

        $this->delete(route('material-requisition-form.destroy', $approvedForm->id))->assertForbidden();
        $this->assertNotNull(MaterialRequisitionForm::find($approvedForm->id));
    }
}
