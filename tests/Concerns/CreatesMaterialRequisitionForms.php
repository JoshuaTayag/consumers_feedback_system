<?php

namespace Tests\Concerns;

use App\Models\DataManagement\Municipality;
use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

trait CreatesMaterialRequisitionForms
{
    protected function createMaterialRequisitionForm(array $attributes = []): MaterialRequisitionForm
    {
        $municipality = Municipality::factory()->create();

        $materialRequisitionForm = new MaterialRequisitionForm;
        $materialRequisitionForm->forceFill($attributes + [
            'project_name' => 'LINE EXTENSION',
            'district_id' => $municipality->district_id,
            'municipality_id' => $municipality->id,
            'status' => MaterialRequisitionForm::STATUS_PENDING,
            'requested_id' => User::factory()->create()->id,
            'requested_by' => now(),
            'approved_id' => User::factory()->create()->id,
            'area_id' => 1,
        ])->save();

        return $materialRequisitionForm->refresh();
    }

    protected function createMaterialRequisitionFormPending(MaterialRequisitionForm $materialRequisitionForm, string $transaction, int $recipientUserId, int $approvalStep = 1): Pending
    {
        return Pending::create([
            'transaction' => $transaction,
            'table_name' => 'material_requisition_forms',
            'url' => 'http://localhost',
            'table_id' => $materialRequisitionForm->id,
            'sender_user_id' => $materialRequisitionForm->requested_id,
            'recipient_user_id' => $recipientUserId,
            'approval_step' => $approvalStep,
            'status' => Pending::STATUS_PENDING,
        ]);
    }

    /** Points both MRF liquidation steps at real users; returns [confirmer, auditor]. */
    protected function configureLiquidationApprovers(): array
    {
        $confirmer = User::factory()->create();
        $auditor = User::factory()->create();

        config([
            'material_requisition_form.liquidation_approvers.confirmer_user_id' => $confirmer->id,
            'material_requisition_form.liquidation_approvers.auditor_user_id' => $auditor->id,
        ]);

        return [$confirmer, $auditor];
    }

    /** The legacy Prism item table the MRF item descriptions come from. */
    protected function createPrismItemTable(): void
    {
        Schema::connection('prismWarehouseConnection')->create('item', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('description')->nullable();
            $table->integer('unit_id')->nullable();
        });
    }

    protected function waitingRowsFor(MaterialRequisitionForm $materialRequisitionForm, string $transaction = MaterialRequisitionFormPendingService::TRANSACTION_REQUEST)
    {
        return Pending::where('table_name', 'material_requisition_forms')
            ->where('table_id', $materialRequisitionForm->id)
            ->where('transaction', $transaction)
            ->waiting();
    }
}
