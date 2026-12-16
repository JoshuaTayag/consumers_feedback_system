<?php

namespace App\Console\Commands;

use App\Services\MaterialRequisitionForm\MaterialRequisitionFormPendingService;
use Illuminate\Console\Command;

class SyncMaterialRequisitionFormPendingApprovals extends Command
{
    protected $signature = 'mrf:sync-pending-approvals';

    protected $description = 'Add the missing Pending rows for MRFs waiting for approval, CETD processing or liquidation approval (safe to run again).';

    public function handle(MaterialRequisitionFormPendingService $materialRequisitionFormPendingService): int
    {
        $counts = $materialRequisitionFormPendingService->backfillWaitingApprovals();

        $this->info("MRF requests sent to their approver: {$counts['requests']}");
        $this->info("Approved MRFs sent to CETD for the request type: {$counts['processing_request_types']}");
        $this->info("Approved MRFs sent to CETD for MRV/SERIV: {$counts['processing_references']}");
        $this->info("MRF liquidations sent to the confirmer: {$counts['liquidation_confirmations']}");
        $this->info("MRF liquidations sent to the auditor: {$counts['liquidation_audits']}");

        if ($counts['skipped_without_recipient'] > 0) {
            $this->warn("Skipped {$counts['skipped_without_recipient']} MRF(s) with nobody to send them to: set MRF_REQUEST_TYPE_ASSIGNER_USER_ID, MRF_PROCESSOR_USER_ID, MRF_LIQUIDATION_CONFIRMER_USER_ID and MRF_LIQUIDATION_AUDITOR_USER_ID in .env, then run `php artisan mrf:sync-pending-approvals`.");
        }

        return self::SUCCESS;
    }
}
