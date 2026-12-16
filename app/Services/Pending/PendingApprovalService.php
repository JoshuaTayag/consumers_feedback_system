<?php

namespace App\Services\Pending;

use App\Exceptions\Pending\PendingActionRefused;
use App\Models\Pending;
use App\Models\User;
use App\Services\Pending\Handlers\CompletedThroughDetailsForm;
use App\Services\Pending\Handlers\KwhMeterRequestApprovalHandler;
use App\Services\Pending\Handlers\MaterialRequisitionFormApprovalHandler;
use App\Services\Pending\Handlers\MaterialRequisitionFormLiquidationApprovalHandler;
use App\Services\Pending\Handlers\MaterialRequisitionFormProcessingHandler;
use App\Services\Pending\Handlers\PendingApprovalHandler;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one place approvals are decided, whatever module the Pending row belongs to.
 * To add a module: write a PendingApprovalHandler and list it in HANDLERS.
 */
class PendingApprovalService
{
    private const HANDLERS = [
        KwhMeterRequestApprovalHandler::class,
        MaterialRequisitionFormApprovalHandler::class,
        MaterialRequisitionFormLiquidationApprovalHandler::class,
        MaterialRequisitionFormProcessingHandler::class,
    ];

    /** @var array<string, PendingApprovalHandler> keyed by transaction name */
    private array $handlersByTransaction = [];

    public function __construct(Container $container)
    {
        foreach (self::HANDLERS as $handlerClass) {
            $handler = $container->make($handlerClass);
            foreach ($handler->transactions() as $transaction) {
                $this->handlersByTransaction[$transaction] = $handler;
            }
        }
    }

    public function approve(int $pendingId, User $approver): Pending
    {
        return DB::transaction(function () use ($pendingId, $approver) {
            $pending = $this->lockWaitingRowFor($pendingId, $approver);

            $pending->update(['status' => Pending::STATUS_APPROVED]);
            $this->handlerFor($pending)?->approve($pending, $approver);

            return $pending;
        });
    }

    public function disapprove(int $pendingId, User $approver, string $remarks): Pending
    {
        return DB::transaction(function () use ($pendingId, $approver, $remarks) {
            $pending = $this->lockWaitingRowFor($pendingId, $approver);

            $pending->update(['status' => Pending::STATUS_DISAPPROVED, 'remarks' => $remarks]);
            $this->handlerFor($pending)?->disapprove($pending, $approver, $remarks);

            return $pending;
        });
    }

    /**
     * @param  Collection<int, Pending>  $pendings
     * @return array<int, array{reference: ?string, requester: ?string}> keyed by pending id
     */
    public function summaries(Collection $pendings): array
    {
        $summaries = [];

        foreach ($pendings->groupBy('transaction') as $transaction => $transactionPendings) {
            $handler = $this->handlersByTransaction[$transaction] ?? null;
            $summaries += $handler ? $handler->summaries($transactionPendings) : [];
        }

        return $summaries;
    }

    /** Rows of these transactions are completed with a form in the details popup, not approved or disapproved. */
    public function transactionsCompletedThroughForm(): array
    {
        return array_keys(array_filter(
            $this->handlersByTransaction,
            fn (PendingApprovalHandler $handler) => $handler instanceof CompletedThroughDetailsForm
        ));
    }

    /** @return array{view: string, data: array} */
    public function details(Pending $pending): array
    {
        return $this->handlerFor($pending)?->details($pending)
            ?? ['view' => 'pending.details.generic', 'data' => []];
    }

    private function lockWaitingRowFor(int $pendingId, User $approver): Pending
    {
        $pending = Pending::lockForUpdate()->find($pendingId);

        if (! $pending) {
            throw new PendingActionRefused('Pending transaction not found.', 404);
        }

        if ((int) $pending->recipient_user_id !== (int) $approver->id) {
            throw new PendingActionRefused('You are not authorized to act on this transaction.', 403);
        }

        if (! $pending->isWaiting()) {
            throw new PendingActionRefused('This transaction was already acted on.', 409);
        }

        return $pending;
    }

    private function handlerFor(Pending $pending): ?PendingApprovalHandler
    {
        return $this->handlersByTransaction[$pending->transaction] ?? null;
    }
}
