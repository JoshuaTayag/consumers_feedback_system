<?php

namespace App\Services\Pending\Handlers;

use App\Models\KwhMeterRequest;
use App\Models\Pending;
use App\Models\User;
use App\Services\KwhMeterRequest\KwhMeterRequestPendingService;
use Illuminate\Support\Collection;

/** KWH Meter Request approval and its 3-step liquidation approval (behavior unchanged from before). */
class KwhMeterRequestApprovalHandler implements PendingApprovalHandler
{
    public const TRANSACTION_REQUEST = KwhMeterRequestPendingService::TRANSACTION_REQUEST;

    public const TRANSACTION_LIQUIDATION = KwhMeterRequestPendingService::TRANSACTION_LIQUIDATION;

    public function __construct(private readonly KwhMeterRequestPendingService $kwhMeterRequestPendingService)
    {
    }

    public function transactions(): array
    {
        return [self::TRANSACTION_REQUEST, self::TRANSACTION_LIQUIDATION];
    }

    public function approve(Pending $pending, User $approver): void
    {
        $kwhMeterRequest = KwhMeterRequest::find($pending->table_id);

        if (! $kwhMeterRequest) {
            return;
        }

        if ($pending->transaction === self::TRANSACTION_REQUEST) {
            $kwhMeterRequest->forceFill(['approved_at' => now()])->save();

            return;
        }

        match ((int) $pending->approval_step) {
            1 => $this->confirmLiquidationCheck($kwhMeterRequest, $approver),
            2 => $this->confirmLiquidationAudit($kwhMeterRequest, $approver),
            3 => $kwhMeterRequest->forceFill([
                'approved_liquidation_by' => $approver->id,
                'approved_liquidation_at' => now(),
                'is_liquidated' => true,
            ])->save(),
            default => null,
        };
    }

    /**
     * Disapproving the request itself marks it disapproved. Disapproving a liquidation step only
     * sends the liquidation back: the request stays approved and can be liquidated again
     * (the reason stays on the Pending row, shown in the request's audit trail).
     */
    public function disapprove(Pending $pending, User $approver, string $remarks): void
    {
        $kwhMeterRequest = KwhMeterRequest::find($pending->table_id);

        if (! $kwhMeterRequest) {
            return;
        }

        if ($pending->transaction === self::TRANSACTION_REQUEST) {
            $kwhMeterRequest->forceFill(['disapproved_at' => now()])->save();

            return;
        }

        $kwhMeterRequest->forceFill(KwhMeterRequest::LIQUIDATION_RESET)->save();
    }

    public function summaries(Collection $pendings): array
    {
        $kwhMeterRequests = KwhMeterRequest::with('user')
            ->whereIn('id', $pendings->pluck('table_id')->unique())
            ->get()
            ->keyBy('id');

        return $pendings->mapWithKeys(fn (Pending $pending) => [$pending->id => [
            'reference' => $kwhMeterRequests->get($pending->table_id)?->control_no,
            'requester' => $kwhMeterRequests->get($pending->table_id)?->user?->name,
        ]])->all();
    }

    public function details(Pending $pending): array
    {
        return [
            'view' => 'pending.details.kwh_meter_request',
            'data' => [
                'kwhMeterRequest' => KwhMeterRequest::with(['user', 'meterType', 'approvedBy'])->find($pending->table_id),
            ],
        ];
    }

    private function confirmLiquidationCheck(KwhMeterRequest $kwhMeterRequest, User $approver): void
    {
        $kwhMeterRequest->forceFill(['checked_at' => now()])->save();
        $this->kwhMeterRequestPendingService->sendLiquidationToStep($kwhMeterRequest, $approver->id, KwhMeterRequestPendingService::LIQUIDATION_STEP_AUDIT);
    }

    private function confirmLiquidationAudit(KwhMeterRequest $kwhMeterRequest, User $approver): void
    {
        $kwhMeterRequest->forceFill(['audited_at' => now()])->save();
        $this->kwhMeterRequestPendingService->sendLiquidationToStep($kwhMeterRequest, $approver->id, KwhMeterRequestPendingService::LIQUIDATION_STEP_APPROVE);
    }
}
