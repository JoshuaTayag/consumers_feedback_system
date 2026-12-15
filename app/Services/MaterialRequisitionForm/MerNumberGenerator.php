<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Gives each MRF its MER number, e.g. "26-00001". The counter restarts at 00001 every year.
 * The last number used per year is kept in material_requisition_form_number_sequences,
 * and that row is locked while a number is taken, so two MRFs saved at once never share a number.
 */
class MerNumberGenerator
{
    public const SEQUENCES_TABLE = 'material_requisition_form_number_sequences';

    public function next(CarbonInterface $createdAt): string
    {
        $year = (int) $createdAt->format('Y');

        return DB::transaction(function () use ($year) {
            $sequence = $this->lockedSequenceFor($year);
            $nextNumber = $sequence->last_number + 1;

            DB::table(self::SEQUENCES_TABLE)->where('year', $year)->update([
                'last_number' => $nextNumber,
                'updated_at' => now(),
            ]);

            return self::format($year, $nextNumber);
        });
    }

    public static function format(int $year, int $number): string
    {
        return sprintf('%02d-%05d', $year % 100, $number);
    }

    /**
     * Gives a number to every MRF that has none, keeping the number they always showed
     * (year created + id), then sets each year's counter past the highest number used.
     * Used once by the migration; safe to run again.
     *
     * @return int how many MRFs got a number
     */
    public function backfillMissing(): int
    {
        $filledCount = 0;

        MaterialRequisitionForm::query()
            ->whereNull('mer_number')
            ->select('id', 'created_at')
            ->chunkById(500, function ($materialRequisitionForms) use (&$filledCount) {
                foreach ($materialRequisitionForms as $materialRequisitionForm) {
                    $year = (int) ($materialRequisitionForm->created_at ?? now())->format('Y');

                    DB::table('material_requisition_forms')
                        ->where('id', $materialRequisitionForm->id)
                        ->update(['mer_number' => self::format($year, $materialRequisitionForm->id)]);

                    $filledCount++;
                }
            });

        $this->syncSequencesWithExistingNumbers();

        return $filledCount;
    }

    private function syncSequencesWithExistingNumbers(): void
    {
        $highestNumberPerYear = [];

        DB::table('material_requisition_forms')
            ->whereNotNull('mer_number')
            ->select('id', 'mer_number', 'created_at')
            ->orderBy('id')
            ->chunk(500, function ($rows) use (&$highestNumberPerYear) {
                foreach ($rows as $row) {
                    [$yearSuffix, $number] = array_map('intval', explode('-', $row->mer_number) + [1 => 0]);
                    $year = 2000 + $yearSuffix;
                    $highestNumberPerYear[$year] = max($highestNumberPerYear[$year] ?? 0, $number);
                }
            });

        foreach ($highestNumberPerYear as $year => $highestNumber) {
            $sequence = DB::table(self::SEQUENCES_TABLE)->where('year', $year)->first();

            if ($sequence === null) {
                DB::table(self::SEQUENCES_TABLE)->insert([
                    'year' => $year,
                    'last_number' => $highestNumber,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } elseif ($sequence->last_number < $highestNumber) {
                DB::table(self::SEQUENCES_TABLE)->where('year', $year)->update([
                    'last_number' => $highestNumber,
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function lockedSequenceFor(int $year): object
    {
        $sequence = DB::table(self::SEQUENCES_TABLE)->where('year', $year)->lockForUpdate()->first();

        if ($sequence !== null) {
            return $sequence;
        }

        // First MRF of the year. If another request creates the row at the same moment,
        // the insert fails on the primary key and we read the row it made instead.
        try {
            DB::table(self::SEQUENCES_TABLE)->insert([
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            // created by a concurrent request
        }

        return DB::table(self::SEQUENCES_TABLE)->where('year', $year)->lockForUpdate()->first();
    }
}
