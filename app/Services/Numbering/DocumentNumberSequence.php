<?php

namespace App\Services\Numbering;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Yearly counters for numbered documents, kept in document_number_sequences
 * (one row per document type and year). The row is locked while a number is taken,
 * so two documents saved at the same moment never get the same number.
 */
class DocumentNumberSequence
{
    public const TABLE = 'document_number_sequences';

    /** Takes the next number of the year for this document type: 1, 2, 3... restarting every year. */
    public function next(string $documentType, int $year): int
    {
        return DB::transaction(function () use ($documentType, $year) {
            $sequence = $this->lockedSequence($documentType, $year);
            $nextNumber = (int) $sequence->last_number + 1;

            $this->rowFor($documentType, $year)->update([
                'last_number' => $nextNumber,
                'updated_at' => now(),
            ]);

            return $nextNumber;
        });
    }

    /** Makes sure the counter is at least $number, so numbers already used are never handed out again. */
    public function raiseTo(string $documentType, int $year, int $number): void
    {
        DB::transaction(function () use ($documentType, $year, $number) {
            $sequence = $this->lockedSequence($documentType, $year);

            if ((int) $sequence->last_number < $number) {
                $this->rowFor($documentType, $year)->update([
                    'last_number' => $number,
                    'updated_at' => now(),
                ]);
            }
        });
    }

    private function lockedSequence(string $documentType, int $year): object
    {
        $sequence = $this->rowFor($documentType, $year)->lockForUpdate()->first();

        if ($sequence !== null) {
            return $sequence;
        }

        // First document of the year. If another request creates the row at the same moment,
        // the insert fails on the primary key and we read the row it made instead.
        try {
            DB::table(self::TABLE)->insert([
                'document_type' => $documentType,
                'year' => $year,
                'last_number' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException) {
            // created by a concurrent request
        }

        return $this->rowFor($documentType, $year)->lockForUpdate()->first();
    }

    private function rowFor(string $documentType, int $year)
    {
        return DB::table(self::TABLE)->where('document_type', $documentType)->where('year', $year);
    }
}
