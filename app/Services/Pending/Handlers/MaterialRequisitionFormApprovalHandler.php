<?php

namespace App\Services\Pending\Handlers;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Support\Collection;

/** Approval of a new Material Requisition Form by the approver the requester picked. */
class MaterialRequisitionFormApprovalHandler implements PendingApprovalHandler
{
    public function __construct(private readonly MaterialRequisitionFormPendingService $materialRequisitionFormPendingService)
    {
    }

    public function transactions(): array
    {
        return [MaterialRequisitionFormPendingService::TRANSACTION_REQUEST];
    }

    /** Approving sends the MRF to CETD for processing (request type first). */
    public function approve(Pending $pending, User $approver): void
    {
        $materialRequisitionForm = $this->waitingRequestFor($pending);

        $materialRequisitionForm
            ->forceFill(['status' => MaterialRequisitionForm::STATUS_APPROVED, 'approved_by' => now()])
            ->save();

        $this->materialRequisitionFormPendingService->approvedForProcessing($materialRequisitionForm, $approver);
    }

    public function disapprove(Pending $pending, User $approver, string $remarks): void
    {
        $this->waitingRequestFor($pending)
            ->forceFill(['status' => MaterialRequisitionForm::STATUS_DISAPPROVED, 'approved_by' => now()])
            ->save();
    }

    public function summaries(Collection $pendings): array
    {
        return MaterialRequisitionFormSummaries::for($pendings);
    }

    public function details(Pending $pending): array
    {
        return [
            'view' => 'pending.details.material_requisition_form',
            'data' => [
                'materialRequisitionForm' => MaterialRequisitionForm::with(['items.item', 'municipality', 'barangay'])->find($pending->table_id),
            ],
        ];
    }

    private function waitingRequestFor(Pending $pending): MaterialRequisitionForm
    {
        $materialRequisitionForm = MaterialRequisitionForm::lockForUpdate()->find($pending->table_id);

        if (! $materialRequisitionForm) {
            throw new PendingActionRefused('This MRF no longer exists.', 404);
        }

        if ((int) $materialRequisitionForm->status !== MaterialRequisitionForm::STATUS_PENDING) {
            throw new PendingActionRefused('This MRF was already acted on.', 409);
        }

        return $materialRequisitionForm;
    }
}
