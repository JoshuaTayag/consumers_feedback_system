<?php

namespace App\Http\Controllers\Lifeline;

use App\Http\Controllers\Controller;
use App\Models\Lifeline;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

/** Certification of Lifeline Coverage (approved) or of un-tagging (un-tagged). */
class LifelineCertificateController extends Controller
{
    public function __construct()
    {
        $this->middleware(LifelineController::LIST_PERMISSIONS);
    }

    public function __invoke(Lifeline $lifeline): Response|RedirectResponse
    {
        $certificateView = match (true) {
            $lifeline->isApproved() && $lifeline->isFourPs() => 'lifeline.pppps_certification_of_lifeline_coverage_pdf',
            $lifeline->isApproved() => 'lifeline.non_pppps_certification_of_lifeline_coverage_pdf',
            $lifeline->isUntagged() => 'lifeline.untaging_certification_of_lifeline_coverage_pdf',
            default => null,
        };

        if ($certificateView === null) {
            return redirect()->route('lifeline.index')->withError('A certificate is only available once the lifeline is approved.');
        }

        $lifeline->load(['district', 'municipality', 'barangay']);

        return Pdf::loadView($certificateView, ['data' => $lifeline])->stream("lifeline-{$lifeline->control_no}.pdf");
    }
}
