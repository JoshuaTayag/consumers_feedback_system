<?php

namespace App\Services\MaterialRequisitionForm;

use App\Models\MaterialRequisitionForm;
use App\Services\Numbering\DocumentNumberSequence;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/** Gives each MRF its MER number, e.g. "26-00001". The counter restarts at 00001 every year. */
class MerNumberGenerator
{
    public const DOCUMENT_TYPE = 'material_requisition_form';

    public function __construct(private readonly DocumentNumberSequence $documentNumberSequence)
    {
    }

    public function next(CarbonInterface $createdAt): string
    {
        $year = (int) $createdAt->format('Y');

        return self::format($year, $this->documentNumberSequence->next(self::DOCUMENT_TYPE, $year));
    }

    public static function format(int $year, int $number): string
    {
        return sprintf('%02d-%05d', $year % 100, $number);
    }

    /**
     * Gives a number to every MRF that has none, keeping the number it always showed
     * (year created + id), and moves each year's counter past it. Safe to run again.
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

                    $this->documentNumberSequence->raiseTo(self::DOCUMENT_TYPE, $year, $materialRequisitionForm->id);
                    $filledCount++;
                }
            });

        return $filledCount;
    }
}
