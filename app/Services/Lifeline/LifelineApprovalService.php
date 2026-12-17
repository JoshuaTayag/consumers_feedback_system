<?php

namespace App\Services\Lifeline;

use App\Models\Lifeline;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Approves and un-tags lifeline applications. Both write the account's lifeline flag
 * (LFflag, LFdate, LFTag) to Billing's Consumers Table, so they are only allowed on the
 * configured days of the month.
 */
class LifelineApprovalService
{
    private const BILLING_CONNECTION = 'sqlSrvBilling';

    private const BILLING_TABLE = 'Consumers Table';

    public function isWindowOpen(?CarbonInterface $today = null): bool
    {
        $dayOfMonth = ($today ?? now())->day;

        return $dayOfMonth >= $this->windowStartDay() && $dayOfMonth <= $this->windowEndDay();
    }

    /** e.g. "days 7 to 10 of the month" */
    public function windowDescription(): string
    {
        return "days {$this->windowStartDay()} to {$this->windowEndDay()} of the month";
    }

    /**
     * Approves one pending application and flags its account in Billing.
     *
     * @throws LifelineApprovalException
     */
    public function approve(Lifeline $lifeline, int $approverId): void
    {
        $this->ensureWindowIsOpen();

        if (! $lifeline->isPending()) {
            throw new LifelineApprovalException("Lifeline {$lifeline->control_no} is not pending.");
        }

        if (! $this->approveOne($lifeline, $approverId)) {
            throw new LifelineApprovalException("Lifeline {$lifeline->control_no} was not approved: account {$lifeline->account_no} was not found in Billing.");
        }
    }

    /**
     * Approves the given pending applications. Applications whose account is not in Billing
     * stay pending and are returned as skipped.
     *
     * @param  Collection<int, Lifeline>  $lifelines
     * @return array{approved: int, skipped: list<string>}
     *
     * @throws LifelineApprovalException
     */
    public function approveMany(Collection $lifelines, int $approverId): array
    {
        $this->ensureWindowIsOpen();

        $approvedCount = 0;
        $skippedControlNumbers = [];

        foreach ($lifelines->filter(fn (Lifeline $lifeline) => $lifeline->isPending()) as $lifeline) {
            if ($this->approveOne($lifeline, $approverId)) {
                $approvedCount++;
            } else {
                $skippedControlNumbers[] = $lifeline->control_no;
            }
        }

        return ['approved' => $approvedCount, 'skipped' => $skippedControlNumbers];
    }

    /**
     * Un-tags an approved application and clears its account's lifeline flag in Billing.
     *
     * @throws LifelineApprovalException
     */
    public function untag(Lifeline $lifeline): void
    {
        $this->ensureWindowIsOpen();

        if (! $lifeline->isApproved()) {
            throw new LifelineApprovalException("Only approved lifelines can be un-tagged ({$lifeline->control_no}).");
        }

        $isUntagged = $this->updateWithBillingFlag($lifeline, [
            'application_status' => Lifeline::STATUS_UNTAGGED,
            'dis_approved_date' => now(),
        ], [
            'LFflag' => 'NO',
            'LFdate' => null,
            'LFTag' => null,
        ]);

        if (! $isUntagged) {
            throw new LifelineApprovalException("Lifeline {$lifeline->control_no} was not un-tagged: account {$lifeline->account_no} was not found in Billing.");
        }
    }

    private function approveOne(Lifeline $lifeline, int $approverId): bool
    {
        return $this->updateWithBillingFlag($lifeline, [
            'application_status' => Lifeline::STATUS_APPROVED,
            'approved_by' => $approverId,
            'approved_date' => now(),
        ], [
            'LFflag' => 'Yes',
            'LFdate' => $lifeline->date_of_application?->format('Y-m-d'),
            'LFTag' => Lifeline::BILLING_TAGS[$lifeline->applicantType()],
        ]);
    }

    /**
     * Saves the application, then writes the account's flag to Billing as the last step.
     * If Billing has no row for the account, the application change is rolled back and
     * false is returned.
     */
    private function updateWithBillingFlag(Lifeline $lifeline, array $applicationValues, array $billingFlagValues): bool
    {
        try {
            DB::transaction(function () use ($lifeline, $applicationValues, $billingFlagValues) {
                $lifeline->update($applicationValues);

                $updatedRowCount = DB::connection(self::BILLING_CONNECTION)
                    ->table(self::BILLING_TABLE)
                    ->where('Accnt No', trim((string) $lifeline->account_no))
                    ->update($billingFlagValues);

                if ($updatedRowCount === 0) {
                    throw new BillingAccountNotFoundException();
                }
            });
        } catch (BillingAccountNotFoundException) {
            $lifeline->refresh();

            return false;
        }

        return true;
    }

    /** @throws LifelineApprovalException */
    private function ensureWindowIsOpen(): void
    {
        if (! $this->isWindowOpen()) {
            throw new LifelineApprovalException("Lifeline approvals and un-tagging are only allowed on {$this->windowDescription()}.");
        }
    }

    private function windowStartDay(): int
    {
        return (int) config('lifeline.window_start_day', 7);
    }

    private function windowEndDay(): int
    {
        return (int) config('lifeline.window_end_day', 10);
    }
}
