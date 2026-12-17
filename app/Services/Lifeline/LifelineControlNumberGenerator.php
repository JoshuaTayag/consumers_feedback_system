<?php

namespace App\Services\Lifeline;

use App\Services\Numbering\DocumentNumberSequence;
use Carbon\CarbonInterface;

/**
 * Lifeline control numbers, e.g. "2026-0001", from a counter that restarts every year.
 */
class LifelineControlNumberGenerator
{
    public const DOCUMENT_TYPE = 'lifeline_application';

    public function __construct(private readonly DocumentNumberSequence $documentNumberSequence)
    {
    }

    public function next(CarbonInterface $createdAt): string
    {
        $year = (int) $createdAt->format('Y');

        return sprintf('%d-%04d', $year, $this->documentNumberSequence->next(self::DOCUMENT_TYPE, $year));
    }
}
