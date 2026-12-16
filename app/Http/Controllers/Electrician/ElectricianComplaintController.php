<?php

namespace App\Http\Controllers\Electrician;

use App\Http\Controllers\Controller;
use App\Http\Requests\Electrician\ElectricianComplaintRequest;
use App\Models\BarangayElectrician\ElectricianComplaint;
use App\Models\DataManagement\Barangay;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Municipality;
use App\Models\Electrician;
use App\Services\Electrician\ComplaintAttachmentStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ElectricianComplaintController extends Controller
{
    public function __construct(private readonly ComplaintAttachmentStorage $complaintAttachmentStorage)
    {
        $this->middleware(ElectricianController::LIST_PERMISSIONS, ['only' => ['index', 'attachment']]);
        $this->middleware('permission:electrician-create', ['only' => ['create', 'store']]);
        $this->middleware('permission:electrician-edit', ['only' => ['edit', 'update']]);
        $this->middleware('permission:electrician-delete', ['only' => ['destroy']]);
    }

    public function index(Request $request): View
    {
        $searchText = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');

        $electricianComplaints = ElectricianComplaint::query()
            ->with('electrician')
            ->when($searchText !== '', function ($query) use ($searchText) {
                $query->where(function ($searchQuery) use ($searchText) {
                    $searchQuery->where('control_number', 'LIKE', "%{$searchText}%")
                        ->orWhere('complainant_name', 'LIKE', "%{$searchText}%")
                        ->orWhereHas('electrician', function ($electricianQuery) use ($searchText) {
                            $electricianQuery->where('first_name', 'LIKE', "%{$searchText}%")
                                ->orWhere('last_name', 'LIKE', "%{$searchText}%");
                        });
                });
            })
            ->when(array_key_exists((int) $statusFilter, ElectricianComplaint::STATUS_LABELS), fn ($query) => $query->where('status_of_complaint', (int) $statusFilter))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return view('electrician.complaint.index', compact('electricianComplaints', 'searchText', 'statusFilter'));
    }

    public function create(): View
    {
        return view('electrician.complaint.create', $this->formOptions(new ElectricianComplaint()));
    }

    public function store(ElectricianComplaintRequest $request): RedirectResponse
    {
        $attachmentPath = $request->hasFile('attached_file') ? $this->complaintAttachmentStorage->store($request->file('attached_file')) : null;

        try {
            DB::transaction(function () use ($request, $attachmentPath) {
                ElectricianComplaint::create($this->complaintAttributes($request->validated()) + ['file_path' => $attachmentPath]);
            });
        } catch (\Throwable $exception) {
            $this->complaintAttachmentStorage->delete($attachmentPath);

            throw $exception;
        }

        return redirect()->route('electricianComplaintIndex')->withSuccess('Record Successfully created!');
    }

    public function edit(ElectricianComplaint $electricianComplaint): View
    {
        return view('electrician.complaint.edit', $this->formOptions($electricianComplaint));
    }

    public function update(ElectricianComplaintRequest $request, ElectricianComplaint $electricianComplaint): RedirectResponse
    {
        $previousAttachmentPath = $electricianComplaint->file_path;
        $newAttachmentPath = $request->hasFile('attached_file') ? $this->complaintAttachmentStorage->store($request->file('attached_file')) : null;

        try {
            DB::transaction(function () use ($request, $electricianComplaint, $newAttachmentPath, $previousAttachmentPath) {
                $electricianComplaint->update($this->complaintAttributes($request->validated()) + [
                    'file_path' => $newAttachmentPath ?? $previousAttachmentPath,
                ]);
            });
        } catch (\Throwable $exception) {
            $this->complaintAttachmentStorage->delete($newAttachmentPath);

            throw $exception;
        }

        if ($newAttachmentPath !== null) {
            $this->complaintAttachmentStorage->delete($previousAttachmentPath);
        }

        return redirect()->route('electricianComplaintIndex')->withSuccess('Record Successfully updated!');
    }

    public function destroy(ElectricianComplaint $electricianComplaint): RedirectResponse
    {
        $electricianComplaint->delete();

        return redirect()->route('electricianComplaintIndex')->withSuccess('Record Successfully deleted!');
    }

    /** Opens the complaint's PDF; the file itself is not reachable without logging in. */
    public function attachment(ElectricianComplaint $electricianComplaint): BinaryFileResponse
    {
        $absolutePath = $this->complaintAttachmentStorage->absolutePath($electricianComplaint->file_path);

        abort_if($absolutePath === null, 404, 'The attached file was not found.');

        return response()->file($absolutePath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="complaint-'.$electricianComplaint->control_number.'.pdf"',
        ]);
    }

    private function complaintAttributes(array $validated): array
    {
        $isOtherNature = $validated['nature_of_complaint'] === ElectricianComplaint::OTHER_NATURE;
        $sanctionType = (int) $validated['sanction_type'];
        $isUnresolved = (int) $validated['status_of_complaint'] === ElectricianComplaint::STATUS_UNRESOLVED;

        return [
            'date' => $validated['complaint_date'],
            'complainant_name' => $validated['complainant'],
            'complainant_contact_no' => $validated['contact_no'] ?? null,
            'complainant_district_id' => $validated['district'],
            'complainant_municipality_id' => $validated['municipality'],
            'complainant_barangay_id' => $validated['barangay'],
            'electrician_id' => $validated['electrician'],
            'nature_of_complaint' => $isOtherNature ? null : (int) $validated['nature_of_complaint'],
            'other_nature_of_complaint' => $isOtherNature ? $validated['other_complaint'] : null,
            'act_of_misconduct' => $validated['act_of_misconduct'],
            'sanction_type' => $sanctionType,
            'date_of_suspension_from' => $sanctionType === ElectricianComplaint::SANCTION_SUSPENSION ? $validated['suspension_from'] : null,
            'date_of_suspension_to' => $sanctionType === ElectricianComplaint::SANCTION_SUSPENSION ? $validated['suspension_to'] : null,
            'revocation_date' => $sanctionType === ElectricianComplaint::SANCTION_REVOCATION ? $validated['revocation_date'] : null,
            'sanction_remarks' => $validated['sanction_remarks'] ?? null,
            'status_of_complaint' => $validated['status_of_complaint'],
            'status_explanation' => $isUnresolved ? $validated['status_explanation'] : null,
            'remarks' => $validated['remarks'] ?? null,
        ];
    }

    private function formOptions(ElectricianComplaint $electricianComplaint): array
    {
        $selectedDistrictId = old('district', $electricianComplaint->complainant_district_id);
        $selectedMunicipalityId = old('municipality', $electricianComplaint->complainant_municipality_id);

        return [
            'electricianComplaint' => $electricianComplaint,
            'electricians' => Electrician::approved()
                ->when($electricianComplaint->electrician_id, fn ($query) => $query->orWhere('id', $electricianComplaint->electrician_id))
                ->orderBy('last_name')->orderBy('first_name')
                ->get(['id', 'first_name', 'middle_name', 'last_name', 'name_ext']),
            'districts' => District::orderBy('district_name')->get(),
            'municipalities' => $selectedDistrictId ? Municipality::where('district_id', $selectedDistrictId)->orderBy('municipality_name')->get() : collect(),
            'barangays' => $selectedMunicipalityId ? Barangay::where('municipality_id', $selectedMunicipalityId)->orderBy('barangay_name')->get() : collect(),
        ];
    }
}
