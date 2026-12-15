<?php

namespace App\Services\KwhMeterRequest;

use App\Services\Numbering\DocumentNumberSequence;
use Carbon\CarbonInterface;

/** Gives each KWH meter request its control number, e.g. "MR-26-00001". Restarts at 00001 every year. */
class KwhMeterRequestControlNumberGenerator
{
    public const DOCUMENT_TYPE = 'kwh_meter_request';

    public function __construct(private readonly DocumentNumberSequence $documentNumberSequence)
    {
    }

    public function next(CarbonInterface $createdAt): string
    {
        $year = (int) $createdAt->format('Y');

        return sprintf('MR-%02d-%05d', $year % 100, $this->documentNumberSequence->next(self::DOCUMENT_TYPE, $year));
    }
}
