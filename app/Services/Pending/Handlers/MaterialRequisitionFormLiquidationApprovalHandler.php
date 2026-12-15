<?php

namespace App\Services\Pending\Handlers;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Support\Collection;

/**
 * Two-step approval of an MRF liquidation:
 * step 1 the warehouse custodian confirms, step 2 the auditor approves (both set in config/material_requisition_form.php).
 */
class MaterialRequisitionFormLiquidationApprovalHandler implements PendingApprovalHandler
{
    public function __construct(private readonly MaterialRequisitionFormPendingService $materialRequisitionFormPendingService)
    {
    }

    public function transactions(): array
    {
        return [MaterialRequisitionFormPendingService::TRANSACTION_LIQUIDATION];
    }

    public function approve(Pending $pending, User $approver): void
    {
        $materialRequisitionForm = $this->liquidationWaitingFor($pending);

        if ($this->isAuditStep($pending)) {
            $materialRequisitionForm->forceFill([
                'status' => MaterialRequisitionForm::STATUS_LIQUIDATION_AUDITED,
                'audit_by' => $approver->id,
                'audited_date' => now(),
            ])->save();

            return;
        }

        $materialRequisitionForm->forceFill([
            'status' => MaterialRequisitionForm::STATUS_LIQUIDATION_CONFIRMED,
            'confirmed_by' => $approver->id,
            'confirmed_date' => now(),
        ])->save();

        $this->materialRequisitionFormPendingService->sendLiquidationToAuditor($materialRequisitionForm, $approver);
    }

    /** Sends the MRF back to "For Liquidation" so the requester can liquidate again. */
    public function disapprove(Pending $pending, User $approver, string $remarks): void
    {
        $materialRequisitionForm = $this->liquidationWaitingFor($pending);

        $materialRequisitionForm->forceFill([
            'status' => MaterialRequisitionForm::STATUS_FOR_LIQUIDATION,
            'confirmed_by' => null,
            'confirmed_date' => null,
            'audit_by' => null,
            'audited_date' => null,
            'mcrt_no' => null,
            'mst_no' => null,
            $this->isAuditStep($pending) ? 'iad_remarks' : 'warehouse_remarks' => $remarks,
        ])->save();
    }

    public function summaries(Collection $pendings): array
    {
        return MaterialRequisitionFormSummaries::for($pendings);
    }

    public function details(Pending $pending): array
    {
        return [
            'view' => 'pending.details.material_requisition_form_liquidation',
            'data' => [
                'materialRequisitionForm' => MaterialRequisitionForm::with(['items.item', 'municipality', 'barangay', 'mrf_liquidations'])->find($pending->table_id),
            ],
        ];
    }

    private function liquidationWaitingFor(Pending $pending): MaterialRequisitionForm
    {
        $materialRequisitionForm = MaterialRequisitionForm::lockForUpdate()->find($pending->table_id);

        if (! $materialRequisitionForm) {
            throw new PendingActionRefused('This MRF no longer exists.', 404);
        }

        $expectedStatus = $this->isAuditStep($pending)
            ? MaterialRequisitionForm::STATUS_LIQUIDATION_CONFIRMED
            : MaterialRequisitionForm::STATUS_LIQUIDATED;

        if ((int) $materialRequisitionForm->status !== $expectedStatus) {
            throw new PendingActionRefused('This MRF liquidation was already acted on.', 409);
        }

        return $materialRequisitionForm;
    }

    private function isAuditStep(Pending $pending): bool
    {
        return (int) $pending->approval_step === MaterialRequisitionFormPendingService::LIQUIDATION_STEP_AUDIT;
    }
}
