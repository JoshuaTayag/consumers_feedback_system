<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Models\ChangeMeterRequestSlip;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\DataManagement\Municipality;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class ChangeMeterRequestSlipReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:change-meter-request-slip-list|change-meter-request-slip-create|change-meter-request-slip-edit|change-meter-request-slip-delete');
    }

    public function filters(): View
    {
        $municipalities = Municipality::orderBy('municipality_name')->get();
        $damageMeterCauses = KwhMeterDamageCauseType::orderBy('name')->pluck('name', 'id');

        return view('service_connect_order.change_meter.request_slip.report', compact('municipalities', 'damageMeterCauses'));
    }

    public function pdf(Request $request): Response
    {
        $filters = $request->validate([
            'app_status' => ['nullable', 'integer'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'municipality' => ['nullable', 'integer'],
            'barangay' => ['nullable', 'integer'],
            'damage_cause' => ['nullable', 'string'],
        ]);

        $changeMeterRequestSlips = ChangeMeterRequestSlip::query()
            ->with(['municipality', 'barangay', 'changeMeterRequest'])
            ->when($filters['app_status'] ?? null, fn (Builder $query, $status) => $query->where('status', $status))
            ->when($filters['date_from'] ?? null, fn (Builder $query, $dateFrom) => $query->where('created_at', '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn (Builder $query, $dateTo) => $query->where('created_at', '<=', Carbon::parse($dateTo)->endOfDay()))
            ->when($filters['municipality'] ?? null, fn (Builder $query, $municipalityId) => $query->where('municipality_id', $municipalityId))
            ->when($filters['barangay'] ?? null, fn (Builder $query, $barangayId) => $query->where('barangay_id', $barangayId))
            ->when($filters['damage_cause'] ?? null, fn (Builder $query, $damageCause) => $query->where('reason_for_change_meter', $damageCause))
            ->orderBy('created_at')
            ->get();

        view()->share('datas', $changeMeterRequestSlips);

        return Pdf::loadView('service_connect_order.change_meter.request_slip.pdf_report')
            ->setPaper('legal', 'landscape')
            ->stream();
    }
}
