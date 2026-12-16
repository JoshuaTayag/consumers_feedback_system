<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Whether a requester may submit a new MRF. Blocked while they have too many MRFs not yet
 * liquidated, or while one has been "For Liquidation" too long (both set in config).
 */
class MaterialRequisitionFormRequestLimit
{
    public function maxUnliquidatedRequests(): int
    {
        return max(1, (int) config('material_requisition_form.request_limits.max_unliquidated_requests', 10));
    }

    public function liquidationDays(): int
    {
        return max(1, (int) config('material_requisition_form.request_limits.liquidation_days', 30));
    }

    public function unliquidatedCountOf(User $requester): int
    {
        return MaterialRequisitionForm::where('requested_id', $requester->id)->notYetLiquidated()->count();
    }

    /**
     * MRFs of the requester still "For Liquidation" longer than the allowed days, counted from
     * processing (older MRFs without a processing date count from approval, then creation).
     *
     * @return Collection<int, MaterialRequisitionForm>
     */
    public function overdueFormsOf(User $requester): Collection
    {
        return MaterialRequisitionForm::where('requested_id', $requester->id)
            ->where('status', MaterialRequisitionForm::STATUS_FOR_LIQUIDATION)
            ->whereRaw('COALESCE(processed_by, approved_by, created_at) < ?', [now()->subDays($this->liquidationDays())])
            ->orderBy('id')
            ->get(['id', 'mer_number', 'processed_by', 'approved_by', 'created_at']);
    }

    public function isBlocked(User $requester): bool
    {
        return $this->blockReasonFor($requester) !== null;
    }

    /** A message saying why the requester cannot submit a new MRF, or null when they can. */
    public function blockReasonFor(User $requester): ?string
    {
        if ($this->overdueFormsOf($requester)->isNotEmpty()) {
            return "Please liquidate your MRFs that have been For Liquidation for {$this->liquidationDays()} days or more before submitting a new request.";
        }

        if ($this->unliquidatedCountOf($requester) >= $this->maxUnliquidatedRequests()) {
            return "You have {$this->maxUnliquidatedRequests()} or more MRFs not yet liquidated. Please liquidate at least one to submit a new request.";
        }

        return null;
    }
}
