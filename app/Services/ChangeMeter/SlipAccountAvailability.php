<?php

namespace App\Services\ChangeMeter;

use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestSlip;

/**
 * Decides whether a new change meter request slip may be created for an account.
 *
 * Blocked while the account has a pending slip, or a change meter request that
 * the crew has not acted on yet (pending or dispatched), whether or not it came
 * from a slip. Allowed once earlier slips are rejected, or accepted and their
 * change meter request is acted (completed or not completed).
 */
class SlipAccountAvailability
{
    /**
     * @return string|null why a new slip is not allowed, or null when it is
     */
    public function blockingReason(string $accountNumber): ?string
    {
        $pendingSlip = ChangeMeterRequestSlip::pending()->where('account_number', $accountNumber)->first();

        if ($pendingSlip !== null) {
            return "This account number already has a pending change meter request slip ({$pendingSlip->control_no}).";
        }

        $unactedChangeMeterRequest = ChangeMeterRequest::notYetActed()->where('account_number', $accountNumber)->first();

        if ($unactedChangeMeterRequest !== null) {
            $requestState = (int) $unactedChangeMeterRequest->status === ChangeMeterRequest::STATUS_DISPATCHED ? 'dispatched' : 'pending';

            return "This account number already has a {$requestState} change meter request ({$unactedChangeMeterRequest->control_no}).";
        }

        $acceptedSlipStillInProgress = ChangeMeterRequestSlip::where('account_number', $accountNumber)
            ->where('status', ChangeMeterRequestSlip::STATUS_ACCEPTED)
            ->whereHas('changeMeterRequest', fn ($query) => $query->notYetActed())
            ->first();

        if ($acceptedSlipStillInProgress !== null) {
            return "This account number already has an accepted slip ({$acceptedSlipStillInProgress->control_no}) whose change meter request is not acted yet.";
        }

        return null;
    }
}
