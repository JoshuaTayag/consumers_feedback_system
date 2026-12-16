<?php

namespace App\Http\Controllers\Electrician;

use App\Http\Controllers\Controller;
use App\Models\DataManagement\District;
use App\Models\Electrician;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The masterlist of barangay electricians, by district, application date and status. */
class ElectricianReportController extends Controller
{
    public const ALL_DISTRICTS = 'all';

    public function __construct()
    {
        $this->middleware(ElectricianController::LIST_PERMISSIONS);
    }

    public function index(): View
    {
        return view('electrician.report', [
            'districts' => District::orderBy('district_name')->get(),
        ]);
    }

    public function pdf(Request $request): Response
    {
        $filters = $request->validate([
            'district' => ['required', function (string $attribute, mixed $value, \Closure $fail) {
                if ($value !== self::ALL_DISTRICTS && ! District::whereKey($value)->exists()) {
                    $fail('Please choose a district.');
                }
            }],
            'date_of_application_from' => ['nullable', 'date'],
            'date_of_application_to' => ['nullable', 'date', 'after_or_equal:date_of_application_from'],
            'application_status' => ['required', Rule::in(array_keys(Electrician::STATUS_LABELS))],
        ]);

        $electricians = Electrician::query()
            ->with(['address.district', 'address.municipality', 'address.barangay'])
            ->when($filters['district'] !== self::ALL_DISTRICTS, fn ($query) => $query->whereHas('address', fn ($addressQuery) => $addressQuery->where('district_id', $filters['district'])))
            ->when($filters['date_of_application_from'] ?? null, fn ($query, $dateFrom) => $query->whereDate('date_of_application', '>=', $dateFrom))
            ->when($filters['date_of_application_to'] ?? null, fn ($query, $dateTo) => $query->whereDate('date_of_application', '<=', $dateTo))
            ->where('application_status', $filters['application_status'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->sortBy(fn (Electrician $electrician) => $electrician->address?->municipality_id)
            ->values();

        return Pdf::loadView('electrician.masterlist_pdf', [
            'electricians' => $electricians,
            'dateOfApplicationFrom' => $filters['date_of_application_from'] ?? null,
            'dateOfApplicationTo' => $filters['date_of_application_to'] ?? null,
        ])->setPaper('a4', 'landscape')->stream('electrician_masterlist_report.pdf');
    }
}
