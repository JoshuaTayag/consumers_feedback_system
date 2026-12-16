<?php

namespace App\Console\Commands;

use App\Models\BarangayElectrician\ElectricianComplaint;
use App\Services\Electrician\ComplaintAttachmentStorage;
use Illuminate\Console\Command;

/** One-time move of complaint PDFs from public/pdf/complaints into private storage. */
class MoveElectricianComplaintAttachments extends Command
{
    protected $signature = 'electrician:move-complaint-attachments';

    protected $description = 'Move electrician complaint PDFs out of the public folder into private storage';

    public function handle(ComplaintAttachmentStorage $complaintAttachmentStorage): int
    {
        $movedCount = 0;
        $missingFilePaths = [];

        ElectricianComplaint::withTrashed()
            ->where('file_path', 'LIKE', ComplaintAttachmentStorage::LEGACY_FOLDER.'/%')
            ->orderBy('id')
            ->each(function (ElectricianComplaint $electricianComplaint) use ($complaintAttachmentStorage, &$movedCount, &$missingFilePaths) {
                $newPath = $complaintAttachmentStorage->moveLegacyFile($electricianComplaint->file_path);

                if ($newPath === null) {
                    $missingFilePaths[] = "#{$electricianComplaint->id} {$electricianComplaint->file_path}";

                    return;
                }

                // Saved without touching updated_at or the audit trail: only the storage place changed.
                ElectricianComplaint::withTrashed()->whereKey($electricianComplaint->id)->toBase()->update(['file_path' => $newPath]);
                $movedCount++;
            });

        $this->info("Moved {$movedCount} complaint ".str('attachment')->plural($movedCount).' to private storage.');

        if ($missingFilePaths !== []) {
            $this->warn(count($missingFilePaths).' '.str('file')->plural(count($missingFilePaths)).' could not be found and were left as they are:');
            foreach ($missingFilePaths as $missingFilePath) {
                $this->line("  {$missingFilePath}");
            }
        }

        return self::SUCCESS;
    }
}
