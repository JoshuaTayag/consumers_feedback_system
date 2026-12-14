<?php

namespace App\Http\Controllers\ChangeMeter;

use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeMeter\ChangeMeterReportRequest;
use App\Models\ChangeMeterLeadContractor;
use App\Models\ChangeMeterRequest;
use App\Models\ChangeMeterRequestContractor;
use App\Models\ChangeMeterSignature;
use App\Models\DataManagement\Area;
use App\Models\DataManagement\KwhMeterDamageCauseType;
use App\Models\DataManagement\Municipality;
use App\Models\Employee;
use App\Support\ChangeMeterPermissions;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class ChangeMeterRequestReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:'.ChangeMeterPermissions::ANY);
    }

    public function filters()
    {
        return view('service_connect_order.change_meter.report', [
            'municipalities' => Municipality::orderBy('municipality_name')->get(),
            'contractors' => ChangeMeterLeadContractor::pluck('contractor_team_leader_full_name', 'id'),
            'damageCauses' => KwhMeterDamageCauseType::pluck('name', 'id'),
            'areas' => Area::orderBy('id')->get(),
        ]);
    }

    public function pdf(ChangeMeterReportRequest $request)
    {
        $filters = $request->validated();
        $reportQuery = ChangeMeterRequest::query();

        // Each status is reported by the date of its own step; without a status, by request date.
        [$statusValue, $dateColumn] = match ((int) ($filters['app_status'] ?? 0)) {
            ChangeMeterReportRequest::STATUS_UNACTED => [null, 'created_at'],
            ChangeMeterReportRequest::STATUS_ACTED_COMPLETED => [ChangeMeterRequest::STATUS_ACTED_COMPLETED, 'date_time_acted'],
            ChangeMeterReportRequest::STATUS_ACTED_NOT_COMPLETED => [ChangeMeterRequest::STATUS_ACTED_NOT_COMPLETED, 'date_time_acted'],
            ChangeMeterReportRequest::STATUS_DISPATCHED => [ChangeMeterRequest::STATUS_DISPATCHED, 'dispatched_date'],
            default => [false, 'created_at'],
        };

        if ($statusValue === null) {
            $reportQuery->whereNull('status');
        } elseif ($statusValue !== false) {
            $reportQuery->where('status', $statusValue);
        }

        $reportQuery
            ->when($filters['date_from'] ?? null, fn ($query, $dateFrom) => $query->where($dateColumn, '>=', Carbon::parse($dateFrom)->startOfDay()))
            ->when($filters['date_to'] ?? null, fn ($query, $dateTo) => $query->where($dateColumn, '<=', Carbon::parse($dateTo)->endOfDay()))
            ->when($filters['area'] ?? null, fn ($query, $areaId) => $query->where('area_id', $areaId))
            ->when($filters['municipality'] ?? null, fn ($query, $municipalityId) => $query->where('municipality_id', $municipalityId))
            ->when($filters['barangay'] ?? null, fn ($query, $barangayId) => $query->where('barangay_id', $barangayId))
            ->when($filters['damage_cause'] ?? null, fn ($query, $damageCauseId) => $query->where('damage_cause', $damageCauseId));

        $teamLead = null;
        if (! empty($filters['contractor_id'])) {
            $teamLead = ChangeMeterLeadContractor::select('contractor_team_leader_full_name', 'signature_path')->find($filters['contractor_id']);
            $reportQuery->whereIn('crew', ChangeMeterRequestContractor::where('team_leader_id', $filters['contractor_id'])->select('id'));
        }

        $changeMeterRequests = (clone $reportQuery)
            ->with(['municipality', 'barangay', 'assignedMeter', 'postedMeterHistory'])
            ->get();

        // One query for every request's signatures (a subquery keeps SQL Server under its parameter limit)
        $signaturesByRequest = ChangeMeterSignature::whereIn('change_meter_request_id', (clone $reportQuery)->select('id'))
            ->with('creator:id,name')
            ->select('id', 'change_meter_request_id', 'signature_type', 'signatory_name', 'signatory_position', 'signature_data', 'created_by', 'created_at', 'latitude', 'longitude')
            ->latest()
            ->get()
            ->groupBy('change_meter_request_id');

        return Pdf::loadView('service_connect_order.change_meter.pdf_reports', [
            'changeMeterRequests' => $changeMeterRequests,
            'signaturesByRequest' => $signaturesByRequest,
            'contractor' => $teamLead,
            ...$this->signatories(),
        ])->setPaper('legal', 'landscape')->stream();
    }

    /**
     * @return array{checkedBy: ?Employee, notedBy: ?Employee, approvedBy: ?Employee}
     */
    private function signatories(): array
    {
        $signatoryFirstNames = config('change_meter.report_signatories');

        return [
            'checkedBy' => Employee::where('first_name', $signatoryFirstNames['checked_by'])->first(),
            'notedBy' => Employee::where('first_name', $signatoryFirstNames['noted_by'])->first(),
            'approvedBy' => Employee::where('first_name', $signatoryFirstNames['approved_by'])->first(),
        ];
    }
}
