<?php

namespace App\Policies;

use App\Models\MaterialRequisitionForm;
use App\Models\User;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormConfiguredUsers;

/** Who may open or change an MRF. Processing (CETD) is checked by MaterialRequisitionFormProcessingService. */
class MaterialRequisitionFormPolicy
{
    public const MODULE_PERMISSIONS = [
        'material-requisition-form-list',
        'material-requisition-form-create',
        'material-requisition-form-edit',
        'material-requisition-form-delete',
        'material-requisition-form-process',
    ];

    public function __construct(private readonly MaterialRequisitionFormConfiguredUsers $configuredUsers)
    {
    }

    /** Anyone with an MRF permission, plus the MRF's approver and the people set in config (they open it from Pending). */
    public function view(User $user, MaterialRequisitionForm $materialRequisitionForm): bool
    {
        return $user->canAny(self::MODULE_PERMISSIONS)
            || (int) $materialRequisitionForm->approved_id === $user->id
            || $this->configuredUsers->isConfiguredUser($user);
    }

    /** Only the requester, only while the MRF waits for approval. */
    public function update(User $user, MaterialRequisitionForm $materialRequisitionForm): bool
    {
        return $user->can('material-requisition-form-edit')
            && $this->isRequester($user, $materialRequisitionForm)
            && $materialRequisitionForm->isWaitingForApproval();
    }

    /** Only the requester, only while the MRF waits for approval. */
    public function delete(User $user, MaterialRequisitionForm $materialRequisitionForm): bool
    {
        return $user->can('material-requisition-form-delete')
            && $this->isRequester($user, $materialRequisitionForm)
            && $materialRequisitionForm->isWaitingForApproval();
    }

    /** Only the requester, only when the MRF is "For Liquidation". */
    public function liquidate(User $user, MaterialRequisitionForm $materialRequisitionForm): bool
    {
        return $user->can('material-requisition-form-create')
            && $this->isRequester($user, $materialRequisitionForm)
            && $materialRequisitionForm->isForLiquidation();
    }

    private function isRequester(User $user, MaterialRequisitionForm $materialRequisitionForm): bool
    {
        return (int) $materialRequisitionForm->requested_id === $user->id;
    }
}
