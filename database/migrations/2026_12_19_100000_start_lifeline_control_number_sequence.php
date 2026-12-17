<?php

use App\Services\Lifeline\LifelineControlNumberGenerator;
use App\Services\Numbering\DocumentNumberSequence;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Lifeline control numbers ("2026-0001") now come from the shared yearly counter. The counter
 * starts after the highest number already used each year, deleted applications included.
 */
return new class extends Migration
{
    public function up(): void
    {
        $highestNumberPerYear = [];

        DB::table('lifelines')
            ->select('id', 'control_no')
            ->orderBy('id')
            ->chunk(500, function ($rows) use (&$highestNumberPerYear) {
                foreach ($rows as $row) {
                    if (preg_match('/^(\d{4})-(\d+)$/', trim((string) $row->control_no), $parts)) {
                        $year = (int) $parts[1];
                        $highestNumberPerYear[$year] = max($highestNumberPerYear[$year] ?? 0, (int) $parts[2]);
                    }
                }
            });

        $documentNumberSequence = app(DocumentNumberSequence::class);

        foreach ($highestNumberPerYear as $year => $highestNumber) {
            $documentNumberSequence->raiseTo(LifelineControlNumberGenerator::DOCUMENT_TYPE, $year, $highestNumber);
        }
    }

    public function down(): void
    {
        DB::table(DocumentNumberSequence::TABLE)->where('document_type', LifelineControlNumberGenerator::DOCUMENT_TYPE)->delete();
    }
};
