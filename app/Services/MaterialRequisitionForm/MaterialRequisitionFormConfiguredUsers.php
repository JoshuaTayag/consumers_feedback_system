<?php

namespace App\Services\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\User;

/**
 * The people set by user id in config/material_requisition_form.php (from .env):
 * the two CETD processors and the two liquidation approvers.
 */
class MaterialRequisitionFormConfiguredUsers
{
    private const SETTINGS = [
        'request_type_assigner' => ['processors.request_type_assigner_user_id', 'MRF_REQUEST_TYPE_ASSIGNER_USER_ID', 'MRF request type assigner (CETD SPRC)'],
        'processor' => ['processors.processor_user_id', 'MRF_PROCESSOR_USER_ID', 'MRF processor (CETD)'],
        'liquidation_confirmer' => ['liquidation_approvers.confirmer_user_id', 'MRF_LIQUIDATION_CONFIRMER_USER_ID', 'MRF liquidation approver'],
        'liquidation_auditor' => ['liquidation_approvers.auditor_user_id', 'MRF_LIQUIDATION_AUDITOR_USER_ID', 'MRF liquidation approver'],
    ];

    public function requestTypeAssignerId(): ?int
    {
        return $this->userId('request_type_assigner');
    }

    public function processorId(): ?int
    {
        return $this->userId('processor');
    }

    public function liquidationConfirmerId(): ?int
    {
        return $this->userId('liquidation_confirmer');
    }

    public function liquidationAuditorId(): ?int
    {
        return $this->userId('liquidation_auditor');
    }

    /** @throws PendingActionRefused when the setting is missing or not an existing user */
    public function requireRequestTypeAssignerId(): int
    {
        return $this->requireUserId('request_type_assigner');
    }

    /** @throws PendingActionRefused when the setting is missing or not an existing user */
    public function requireProcessorId(): int
    {
        return $this->requireUserId('processor');
    }

    /** @throws PendingActionRefused when the setting is missing or not an existing user */
    public function requireLiquidationConfirmerId(): int
    {
        return $this->requireUserId('liquidation_confirmer');
    }

    /** @throws PendingActionRefused when the setting is missing or not an existing user */
    public function requireLiquidationAuditorId(): int
    {
        return $this->requireUserId('liquidation_auditor');
    }

    /** True for anyone set in one of the four settings (they may open any MRF they act on). */
    public function isConfiguredUser(User $user): bool
    {
        return in_array($user->id, array_filter([
            $this->requestTypeAssignerId(),
            $this->processorId(),
            $this->liquidationConfirmerId(),
            $this->liquidationAuditorId(),
        ]), true);
    }

    private function requireUserId(string $setting): int
    {
        $userId = $this->userId($setting);

        if ($userId === null) {
            [, $envName, $description] = self::SETTINGS[$setting];

            throw new PendingActionRefused("The {$description} is not set up yet. Please ask the administrator to set {$envName}.");
        }

        return $userId;
    }

    /** The configured user id, or null when it is missing or not an existing user. */
    private function userId(string $setting): ?int
    {
        $userId = (int) config('material_requisition_form.'.self::SETTINGS[$setting][0]);

        return $userId > 0 && User::whereKey($userId)->exists() ? $userId : null;
    }
}
