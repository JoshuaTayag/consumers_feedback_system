<?php

namespace App\Services\Electrician;

use App\Services\Numbering\DocumentNumberSequence;
use Carbon\CarbonInterface;

/**
 * Numbers for electrician applications and complaints, e.g. "2026-0001".
 * Each kind has its own counter, restarting every year.
 */
class ElectricianDocumentNumberGenerator
{
    public const APPLICATION = 'electrician_application';

    public const COMPLAINT = 'electrician_complaint';

    public function __construct(private readonly DocumentNumberSequence $documentNumberSequence)
    {
    }

    public function next(string $documentType, CarbonInterface $createdAt): string
    {
        $year = (int) $createdAt->format('Y');

        return sprintf('%d-%04d', $year, $this->documentNumberSequence->next($documentType, $year));
    }
}
