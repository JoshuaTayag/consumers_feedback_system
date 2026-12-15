<?php

namespace App\Services\Pending\Handlers;

use App\Models\KwhMeterRequest;
use App\Models\Pending;
use App\Models\User;
use App\Services\PendingTransactionService;
use Illuminate\Support\Collection;

/** KWH Meter Request approval and its 3-step liquidation approval (behavior unchanged from before). */
class KwhMeterRequestApprovalHandler implements PendingApprovalHandler
{
    public const TRANSACTION_REQUEST = 'KWH Meter Request';

    public const TRANSACTION_LIQUIDATION = 'KWH Meter Request Liquidation';

    public function __construct(private readonly PendingTransactionService $pendingTransactionService)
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

    public function disapprove(Pending $pending, User $approver, string $remarks): void
    {
        KwhMeterRequest::whereKey($pending->table_id)->update(['disapproved_at' => now()]);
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
        $this->sendLiquidationStep($kwhMeterRequest, $approver, $kwhMeterRequest->audited_by, 2);
    }

    private function confirmLiquidationAudit(KwhMeterRequest $kwhMeterRequest, User $approver): void
    {
        $kwhMeterRequest->forceFill(['audited_at' => now()])->save();
        $this->sendLiquidationStep($kwhMeterRequest, $approver, $kwhMeterRequest->approved_liquidation_by, 3);
    }

    private function sendLiquidationStep(KwhMeterRequest $kwhMeterRequest, User $sender, $recipientUserId, int $approvalStep): void
    {
        $this->pendingTransactionService->createPendingTransaction([
            'transaction' => self::TRANSACTION_LIQUIDATION,
            'table_name' => 'kwh_meter_requests',
            'url' => route('kwh-meter-request.show', $kwhMeterRequest->id),
            'table_id' => $kwhMeterRequest->id,
            'sender_user_id' => $sender->id,
            'recipient_user_id' => $recipientUserId,
            'approval_step' => $approvalStep,
            'status' => Pending::STATUS_PENDING,
        ]);
    }
}
