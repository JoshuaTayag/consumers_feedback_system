<?php

namespace App\Http\Controllers\Lifeline;

use App\Http\Controllers\Controller;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Lifeline;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Number of registered (approved) and delisted (un-tagged) marginalized end-users, 4Ps and
 * non-4Ps. Pending applications are not counted.
 */
class LifelineReportController extends Controller
{
    public function __construct()
    {
        $this->middleware(LifelineController::LIST_PERMISSIONS);
    }

    public function index(): View
    {
        return view('lifeline.report.index', ['districts' => District::orderBy('district_name')->get()]);
    }

    public function pdf(Request $request): Response
    {
        $filters = $request->validate([
            'date_from' => ['required', 'date'],
            'date_to' => ['required', 'date', 'after_or_equal:date_from'],
            'status_type' => ['nullable', Rule::in([Lifeline::STATUS_APPROVED, Lifeline::STATUS_UNTAGGED])],
            'district' => ['nullable', 'integer', Rule::exists('districts', 'id')],
            'municipality' => ['nullable', 'integer', Rule::exists('municipalities', 'id')],
        ]);

        $applications = Lifeline::query()
            ->whereBetween('date_of_application', [$filters['date_from'], $filters['date_to']])
            ->whereIn('application_status', isset($filters['status_type']) ? [(int) $filters['status_type']] : [Lifeline::STATUS_APPROVED, Lifeline::STATUS_UNTAGGED])
            ->when($filters['district'] ?? null, fn ($query, $districtId) => $query->where('district_id', $districtId))
            ->when($filters['municipality'] ?? null, fn ($query, $municipalityId) => $query->where('municipality_id', $municipalityId));

        $fourPsCount = (clone $applications)->whereNotNull('pppp_id')->where('pppp_id', '<>', '')->count();
        $nonFourPsCount = (clone $applications)->where(fn ($typeQuery) => $typeQuery->whereNull('pppp_id')->orWhere('pppp_id', ''))->count();

        return Pdf::loadView('lifeline.report.generate_report_qualified', [
            'dateFrom' => $filters['date_from'],
            'dateTo' => $filters['date_to'],
            'statusType' => isset($filters['status_type']) ? (int) $filters['status_type'] : null,
            'districtName' => isset($filters['district']) ? District::find($filters['district'])?->district_name : null,
            'municipalityName' => isset($filters['municipality']) ? Municipality::find($filters['municipality'])?->municipality_name : null,
            'fourPsCount' => $fourPsCount,
            'nonFourPsCount' => $nonFourPsCount,
        ])->stream('lifeline-report.pdf');
    }
}
