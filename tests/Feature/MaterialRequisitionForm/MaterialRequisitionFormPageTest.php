<?php

namespace Tests\Feature\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Models\MaterialRequisitionFormItems;
use App\Models\Temporary\TempMaterialRequisitionFormItem;
use App\Models\User;
use Tests\Concerns\ActsAsUserWithPermissions;
use Tests\Concerns\CreatesMaterialRequisitionForms;
use Tests\DatabaseTestCase;

class MaterialRequisitionFormPageTest extends DatabaseTestCase
{
    use ActsAsUserWithPermissions, CreatesMaterialRequisitionForms;

    public function test_guests_are_sent_to_login_and_users_without_mrf_permissions_are_refused(): void
    {
        $this->get(route('material-requisition-form.index'))->assertRedirect(route('login'));

        $this->actingAsUserWithPermissions([]);
        $this->get(route('material-requisition-form.index'))->assertForbidden();
    }

    public function test_the_list_shows_my_mrfs_by_default_and_everyones_when_asked(): void
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-list']);
        $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'project_name' => 'MY PROJECT']);
        $otherRequester = User::factory()->create(['name' => 'OTHER REQUESTER']);
        $this->createMaterialRequisitionForm(['requested_id' => $otherRequester->id, 'project_name' => 'OTHER PROJECT']);

        $this->get(route('material-requisition-form.index'))
            ->assertOk()
            ->assertSee('MY PROJECT')
            ->assertDontSee('OTHER PROJECT');

        $this->get(route('material-requisition-form.index', ['requested_by' => 'all']))
            ->assertSee('MY PROJECT')
            ->assertSee('OTHER PROJECT');

        $this->get(route('material-requisition-form.index', ['requested_by' => $otherRequester->id]))
            ->assertDontSee('MY PROJECT')
            ->assertSee('OTHER PROJECT');
    }

    public function test_creating_moves_the_draft_items_onto_the_new_mrf(): void
    {
        $this->useTemporaryImageFolder();
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create']);

        $this->post(route('material-requisition-form.store'), $this->validMaterialRequisitionFormInput($requester))
            ->assertSessionHasNoErrors();

        $materialRequisitionForm = MaterialRequisitionForm::firstOrFail();
        $this->assertSame($requester->id, (int) $materialRequisitionForm->requested_id);
        $this->assertSame(1, $materialRequisitionForm->items()->count());
        $this->assertSame(1, $materialRequisitionForm->images()->where('type', MaterialRequisitionForm::IMAGE_BEFORE)->count());
        $this->assertSame(0, TempMaterialRequisitionFormItem::where('user_id', $requester->id)->count());
    }

    public function test_creating_needs_at_least_one_item_and_a_real_address(): void
    {
        $this->useTemporaryImageFolder();
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create']);
        $input = $this->validMaterialRequisitionFormInput($requester, ['municipality' => 999999]);
        TempMaterialRequisitionFormItem::where('user_id', $requester->id)->delete();

        $this->post(route('material-requisition-form.store'), $input)
            ->assertSessionHasErrors(['items', 'municipality']);

        $this->assertSame(0, MaterialRequisitionForm::count());
    }

    public function test_only_the_requester_can_edit_and_only_while_waiting_for_approval(): void
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-edit']);
        $input = $this->validMaterialRequisitionFormInput($requester, ['project_name' => 'RENAMED']);
        unset($input['image_path']);

        $someoneElsesForm = $this->createMaterialRequisitionForm();
        $this->put(route('material-requisition-form.update', $someoneElsesForm), $input)->assertForbidden();

        $approvedForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_APPROVED]);
        $this->put(route('material-requisition-form.update', $approvedForm), $input)->assertForbidden();

        $waitingForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id]);
        $this->put(route('material-requisition-form.update', $waitingForm), $input)->assertSessionHasNoErrors();

        $this->assertSame('RENAMED', $waitingForm->fresh()->project_name);
        $this->assertSame('LINE EXTENSION', $someoneElsesForm->fresh()->project_name);
        $this->assertSame('LINE EXTENSION', $approvedForm->fresh()->project_name);
    }

    public function test_item_changes_only_touch_my_draft_or_my_waiting_mrf(): void
    {
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create', 'material-requisition-form-edit']);
        $someoneElsesDraftItem = $this->addDraftItem(User::factory()->create(), 3);
        $approvedForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_APPROVED]);
        $approvedItem = $this->addRequisitionItem($approvedForm, 5);
        $waitingForm = $this->createMaterialRequisitionForm(['requested_id' => $requester->id]);
        $waitingItem = $this->addRequisitionItem($waitingForm, 5);

        $this->post(route('updateItemQuantity'), ['pk' => $someoneElsesDraftItem->id, 'value' => 99])->assertNotFound();
        $this->post(route('updateItemQuantity'), ['mrf_id' => $approvedForm->id, 'pk' => $approvedItem->id, 'value' => 99])->assertForbidden();
        $this->post(route('updateItemQuantity'), ['mrf_id' => $waitingForm->id, 'pk' => $waitingItem->id, 'value' => -1])->assertSessionHasErrors('value');
        $this->post(route('updateItemQuantity'), ['mrf_id' => $waitingForm->id, 'pk' => $waitingItem->id, 'value' => 7])->assertOk();

        $this->assertSame(3, (int) $someoneElsesDraftItem->fresh()->quantity);
        $this->assertSame(5, (int) $approvedItem->fresh()->quantity);
        $this->assertSame(7, (int) $waitingItem->fresh()->quantity);

        $this->delete(route('removeItem'), ['mrf_id' => $approvedForm->id, 'item_id' => $approvedItem->id])->assertForbidden();
        $this->assertNotNull(MaterialRequisitionFormItems::find($approvedItem->id));
    }

    public function test_requesting_is_blocked_after_too_many_unliquidated_mrfs(): void
    {
        config(['material_requisition_form.request_limits.max_unliquidated_requests' => 2]);
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create', 'material-requisition-form-list']);
        $this->createMaterialRequisitionForm(['requested_id' => $requester->id]);
        $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_APPROVED]);
        $this->createMaterialRequisitionForm(['requested_id' => $requester->id, 'status' => MaterialRequisitionForm::STATUS_DISAPPROVED]);

        $this->get(route('material-requisition-form.create'))->assertRedirect(route('material-requisition-form.index'));
        $this->get(route('material-requisition-form.index'))->assertSee('You have 2 or more MRFs not yet liquidated.');
    }

    public function test_requesting_is_blocked_when_an_mrf_waits_for_liquidation_too_long(): void
    {
        config(['material_requisition_form.request_limits.liquidation_days' => 30]);
        $requester = $this->actingAsUserWithPermissions(['material-requisition-form-create', 'material-requisition-form-list']);
        $recentForm = $this->createMaterialRequisitionForm([
            'requested_id' => $requester->id,
            'status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION,
            'processed_by' => now()->subDays(29),
        ]);

        $this->get(route('material-requisition-form.create'))->assertOk();

        $recentForm->forceFill(['processed_by' => now()->subDays(31)])->save();

        $this->get(route('material-requisition-form.create'))->assertRedirect(route('material-requisition-form.index'));
        $this->get(route('material-requisition-form.index'))->assertSee($recentForm->mer_number);
    }

    public function test_the_print_and_liquidation_report_pages_render(): void
    {
        $this->createPrismItemTable();
        $this->actingAsUserWithPermissions(['material-requisition-form-list']);
        $materialRequisitionForm = $this->createMaterialRequisitionForm();
        $this->addRequisitionItem($materialRequisitionForm);

        $this->get(route('mrfPrintPdf', $materialRequisitionForm))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->get(route('mrfLiquidationReport'))->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
