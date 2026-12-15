<?php

namespace App\Console\Commands;

use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Console\Command;

class SyncMaterialRequisitionFormPendingApprovals extends Command
{
    protected $signature = 'mrf:sync-pending-approvals';

    protected $description = 'Add the missing Pending rows for MRFs waiting for approval or liquidation approval (safe to run again).';

    public function handle(MaterialRequisitionFormPendingService $materialRequisitionFormPendingService): int
    {
        $counts = $materialRequisitionFormPendingService->backfillWaitingApprovals();

        $this->info("MRF requests sent to their approver: {$counts['requests']}");
        $this->info("MRF liquidations sent to the confirmer: {$counts['liquidation_confirmations']}");
        $this->info("MRF liquidations sent to the auditor: {$counts['liquidation_audits']}");

        if ($counts['skipped_without_approver'] > 0) {
            $this->warn("Skipped {$counts['skipped_without_approver']} MRF(s) with no approver: set MRF_LIQUIDATION_CONFIRMER_USER_ID / MRF_LIQUIDATION_AUDITOR_USER_ID in .env, then run this command again.");
        }

        return self::SUCCESS;
    }
}
