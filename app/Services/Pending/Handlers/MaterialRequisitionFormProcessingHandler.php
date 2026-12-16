<?php

namespace App\Services\Pending\Handlers;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\MaterialRequisitionForm;
use App\Models\Pending;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormProcessingService;
use Illuminate\Support\Collection;

/** CETD processing of an approved MRF: done with the form in the Pending details popup. */
class MaterialRequisitionFormProcessingHandler implements PendingApprovalHandler, CompletedThroughDetailsForm
{
    public function __construct(private readonly MaterialRequisitionFormProcessingService $materialRequisitionFormProcessingService)
    {
    }

    public function transactions(): array
    {
        return [MaterialRequisitionFormPendingService::TRANSACTION_PROCESSING];
    }

    public function approve(Pending $pending, User $approver): void
    {
        throw new PendingActionRefused('Open the details and use the Process form to process this MRF.');
    }

    public function disapprove(Pending $pending, User $approver, string $remarks): void
    {
        throw new PendingActionRefused('An approved MRF cannot be disapproved at processing.');
    }

    public function summaries(Collection $pendings): array
    {
        return MaterialRequisitionFormSummaries::for($pendings);
    }

    public function details(Pending $pending): array
    {
        $materialRequisitionForm = MaterialRequisitionForm::with(['items.item', 'municipality', 'barangay', 'references', 'requester.employee', 'approver.employee'])->find($pending->table_id);

        return [
            'view' => 'pending.details.material_requisition_form_processing',
            'data' => [
                'materialRequisitionForm' => $materialRequisitionForm,
                'processingStep' => (int) $pending->approval_step,
                'canProcess' => $materialRequisitionForm !== null
                    && $pending->isWaiting()
                    && $this->materialRequisitionFormProcessingService->waitingStepOf($materialRequisitionForm) === (int) $pending->approval_step
                    && $this->materialRequisitionFormProcessingService->canProcessNow($materialRequisitionForm, auth()->user()),
            ],
        ];
    }
}
