<?php

use App\Services\Electrician\ElectricianDocumentNumberGenerator;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Electrician application numbers and complaint numbers ("2026-0001") now come from the
 * shared yearly counters. Each counter starts after the highest number already used that
 * year, soft-deleted records included, so no number is ever handed out twice.
 */
return new class extends Migration
{
    private const TABLES = [
        ElectricianDocumentNumberGenerator::APPLICATION => 'barangay_electricians',
        ElectricianDocumentNumberGenerator::COMPLAINT => 'barangay_electrician_complaints',
    ];

    public function up(): void
    {
        foreach (self::TABLES as $documentType => $tableName) {
            $highestNumberPerYear = [];

            DB::table($tableName)
                ->select('id', 'control_number')
                ->orderBy('id')
                ->chunk(500, function ($rows) use (&$highestNumberPerYear) {
                    foreach ($rows as $row) {
                        if (preg_match('/^(\d{4})-(\d+)$/', trim((string) $row->control_number), $parts)) {
                            $year = (int) $parts[1];
                            $highestNumberPerYear[$year] = max($highestNumberPerYear[$year] ?? 0, (int) $parts[2]);
                        }
                    }
                });

            foreach ($highestNumberPerYear as $year => $highestNumber) {
                $existingSequence = DB::table('document_number_sequences')
                    ->where('document_type', $documentType)
                    ->where('year', $year)
                    ->first();

                if ($existingSequence === null) {
                    DB::table('document_number_sequences')->insert([
                        'document_type' => $documentType,
                        'year' => $year,
                        'last_number' => $highestNumber,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif ((int) $existingSequence->last_number < $highestNumber) {
                    DB::table('document_number_sequences')
                        ->where('document_type', $documentType)
                        ->where('year', $year)
                        ->update(['last_number' => $highestNumber, 'updated_at' => now()]);
                }
            }
        }
    }

    public function down(): void
    {
        DB::table('document_number_sequences')->whereIn('document_type', array_keys(self::TABLES))->delete();
    }
};
