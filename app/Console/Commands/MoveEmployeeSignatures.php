<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Services\UserManagement\EmployeeSignatureStorage;
use Illuminate\Console\Command;

/**
 * One-time move of employee signatures from public/images/signatures into private storage.
 * Team lead signatures in the same folder are left alone.
 */
class MoveEmployeeSignatures extends Command
{
    protected $signature = 'employee:move-signatures';

    protected $description = 'Move employee signature images out of the public folder into private storage';

    public function handle(EmployeeSignatureStorage $signatureStorage): int
    {
        $movedCount = 0;
        $missingFilePaths = [];

        Employee::query()
            ->where('signature_path', 'LIKE', EmployeeSignatureStorage::LEGACY_FOLDER.'/%')
            ->orderBy('id')
            ->each(function (Employee $employee) use ($signatureStorage, &$movedCount, &$missingFilePaths) {
                $legacyPath = $employee->signature_path;
                $newPath = $signatureStorage->moveLegacyFile($legacyPath);

                if ($newPath === null) {
                    $missingFilePaths[] = "#{$employee->id} {$legacyPath}";

                    return;
                }

                // Saved without touching updated_at: only the storage place changed.
                Employee::whereKey($employee->id)->toBase()->update(['signature_path' => $newPath]);
                $signatureStorage->deleteLegacyFileIfUnused($legacyPath);
                $movedCount++;
            });

        $this->info("Moved {$movedCount} employee ".str('signature')->plural($movedCount).' to private storage.');

        if ($missingFilePaths !== []) {
            $this->warn(count($missingFilePaths).' '.str('file')->plural(count($missingFilePaths)).' could not be found and were left as they are:');
            foreach ($missingFilePaths as $missingFilePath) {
                $this->line("  {$missingFilePath}");
            }
        }

        return self::SUCCESS;
    }
}
