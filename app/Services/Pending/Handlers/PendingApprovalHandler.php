<?php

namespace App\Services\Pending\Handlers;

use App\Models\Pending;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Applies an approval decision to the record a Pending row points to.
 * Each module that sends rows to the Pending page has one handler.
 */
interface PendingApprovalHandler
{
    /** @return string[] the Pending `transaction` names this handler answers for */
    public function transactions(): array;

    public function approve(Pending $pending, User $approver): void;

    public function disapprove(Pending $pending, User $approver, string $remarks): void;

    /**
     * Reference number and requester name for each row, for the Pending list.
     *
     * @param  Collection<int, Pending>  $pendings
     * @return array<int, array{reference: ?string, requester: ?string}> keyed by pending id
     */
    public function summaries(Collection $pendings): array;

    /** @return array{view: string, data: array} the details popup partial */
    public function details(Pending $pending): array;
}
