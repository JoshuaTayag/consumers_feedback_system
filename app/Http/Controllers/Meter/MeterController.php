<?php

namespace App\Http\Controllers\Meter;

use App\Http\Controllers\Controller;
use App\Http\Requests\Meter\CheckMeterNumberRequest;
use App\Http\Requests\Meter\MeterRequest;
use App\Models\DataManagement\MeterType;
use App\Models\Meter;
use App\Models\User;
use App\Services\Meter\MeterAvailabilityService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MeterController extends Controller
{
    private const ANY_METER_PERMISSION = 'permission:kwh-meter-list|kwh-meter-create|kwh-meter-edit|kwh-meter-delete|kwh-meter-assign';

    private const STATUS_FILTERS = [
        'available' => Meter::STATUS_AVAILABLE,
        'assigned' => Meter::STATUS_ASSIGNED,
        'unavailable' => Meter::STATUS_UNAVAILABLE,
    ];

    public function __construct(private readonly MeterAvailabilityService $meterAvailabilityService)
    {
        $this->middleware(self::ANY_METER_PERMISSION, ['only' => ['index', 'show', 'auditLogs', 'search']]);
        $this->middleware('permission:kwh-meter-create', ['only' => ['store']]);
        $this->middleware('permission:kwh-meter-create|kwh-meter-edit', ['only' => ['checkSerialNumber', 'checkErcSeal', 'checkLeyecoSeal']]);
        $this->middleware('permission:kwh-meter-edit', ['only' => ['update']]);
        $this->middleware('permission:kwh-meter-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request)
    {
        $searchTerm = trim((string) $request->input('search'));
        $statusFilter = self::STATUS_FILTERS[$request->input('status')] ?? null;

        $meters = Meter::with(['meterType', 'changeMeterRequest:id,control_no,status', 'kwhMeterRequest:id,control_no'])
            ->when($searchTerm !== '', fn (Builder $query) => $query->where(function (Builder $query) use ($searchTerm) {
                $likeTerm = '%'.$searchTerm.'%';
                $query->where('control_no', 'like', $likeTerm)
                    ->orWhere('serial_number', 'like', $likeTerm)
                    ->orWhere('leyeco_seal_number', 'like', $likeTerm)
                    ->orWhere('erc_seal_number', 'like', $likeTerm)
                    ->orWhere('account_number', 'like', $likeTerm)
                    ->orWhereHas('meterType', fn (Builder $meterTypeQuery) => $meterTypeQuery
                        ->where('meter_brand', 'like', $likeTerm)
                        ->orWhere('meter_code', 'like', $likeTerm)
                        ->orWhere('meter_description', 'like', $likeTerm));
            }))
            ->when($statusFilter !== null, fn (Builder $query) => $query->where('status', $statusFilter))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $canAssign = $request->user()->can('kwh-meter-assign');

        return view('power_house.warehousing.data_management.meters.index', [
            'meters' => $meters,
            'meterTypes' => MeterType::orderBy('meter_code')->get(),
            'summary' => $this->meterAvailabilityService->summary(),
            'withdrawers' => $canAssign ? User::orderBy('name')->get(['id', 'name']) : collect(),
            'serivNumbers' => $canAssign ? $this->approvedSerivNumbers() : collect(),
            'transactionTypes' => Meter::controlTypes(),
            'searchTerm' => $searchTerm,
            'statusFilter' => array_key_exists((string) $request->input('status'), self::STATUS_FILTERS) ? $request->input('status') : '',
        ]);
    }

    public function search(Request $request)
    {
        return redirect()->route('meters.index', $request->only(['search', 'status']));
    }

    public function store(MeterRequest $request)
    {
        $meter = Meter::create($request->validated() + ['status' => Meter::STATUS_AVAILABLE]);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Meter added.', 'data' => $meter->load('meterType')], 201);
        }

        return redirect()->route('meters.index')->withSuccess('Meter added.');
    }

    public function show(Request $request, Meter $meter)
    {
        $meter->load(['meterType', 'withdrawnBy:id,name', 'kwhMeterRequest:id,control_no', 'changeMeterRequest:id,control_no,status']);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'data' => $meter]);
        }

        $audits = $meter->audits()->with('user:id,name')->latest()->get();

        return view('power_house.warehousing.data_management.meters.show', compact('meter', 'audits'));
    }

    public function update(MeterRequest $request, Meter $meter)
    {
        if (! $meter->isAvailable()) {
            return $this->refuse($request, 'Only an Available meter can be edited. Return it first.');
        }

        $meter->update($request->validated());

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Meter updated.', 'data' => $meter->load('meterType')]);
        }

        return redirect()->route('meters.index')->withSuccess('Meter updated.');
    }

    public function destroy(Request $request, Meter $meter)
    {
        if (! $meter->isAvailable()) {
            return $this->refuse($request, "Meter {$meter->serial_number} is {$meter->statusLabel()['label']}. Only an Available meter can be deleted.");
        }

        $meter->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Meter deleted.']);
        }

        return redirect()->route('meters.index')->withSuccess('Meter deleted.');
    }

    public function auditLogs(Meter $meter): JsonResponse
    {
        $audits = $meter->audits()->with('user:id,name')->latest()->get()
            ->map(fn ($audit) => [
                'date' => $audit->created_at?->format('M d, Y h:i A'),
                'user' => $audit->user?->name ?? 'System',
                'event' => $audit->event,
                'changes' => $audit->new_values ?: (object) [],
            ]);

        return response()->json(['success' => true, 'data' => $audits]);
    }

    public function checkSerialNumber(CheckMeterNumberRequest $request): JsonResponse
    {
        return $this->checkUnique($request, 'serial_number', 'Serial number');
    }

    public function checkErcSeal(CheckMeterNumberRequest $request): JsonResponse
    {
        return $this->checkUnique($request, 'erc_seal_number', 'ERC seal number');
    }

    public function checkLeyecoSeal(CheckMeterNumberRequest $request): JsonResponse
    {
        return $this->checkUnique($request, 'leyeco_seal_number', 'LEYECO V seal number');
    }

    private function checkUnique(CheckMeterNumberRequest $request, string $column, string $label): JsonResponse
    {
        $value = trim((string) $request->validated($column));

        if ($value === '') {
            return response()->json(['valid' => true, 'message' => '']);
        }

        $exists = Meter::where($column, $value)
            ->when($request->validated('meter_id'), fn (Builder $query, $meterId) => $query->whereKeyNot($meterId))
            ->exists();

        return response()->json([
            'valid' => ! $exists,
            'message' => $exists ? "{$label} already exists." : "{$label} is available.",
        ]);
    }

    private function refuse(Request $request, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return redirect()->route('meters.index')->withError($message);
    }

    /** Latest approved SERIV numbers from Prism for the assign popup; an empty list if Prism cannot be reached. */
    private function approvedSerivNumbers()
    {
        try {
            return DB::connection('prismWarehouseConnection')->table('seriv')
                ->where('approval_status', 2)
                ->orderByDesc('created_at')
                ->limit(1000)
                ->pluck('seriv_number');
        } catch (Throwable $exception) {
            Log::warning('Loading SERIV numbers for the Meters page failed', ['error' => $exception->getMessage()]);

            return collect();
        }
    }
}
