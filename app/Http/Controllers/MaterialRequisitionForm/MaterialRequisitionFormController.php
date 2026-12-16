<?php

namespace App\Http\Controllers\MaterialRequisitionForm;

use App\Exceptions\Pending\PendingActionRefused;
use App\Http\Controllers\Controller;
use App\Http\Requests\MaterialRequisitionForm\MaterialRequisitionFormRequest;
use App\Models\DataManagement\District;
use App\Models\DataManagement\Structure;
use App\Models\MaterialRequisitionForm;
use App\Models\User;
use App\Policies\MaterialRequisitionFormPolicy;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormItemList;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormLiquidationReport;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormRequestLimit;
use App\Services\MaterialRequisitionForm\MaterialRequisitionFormService;
use Illuminate\Http\Request;
use PDF;

class MaterialRequisitionFormController extends Controller
{
    /** Value of the "Requested by" filter that shows every requester. */
    public const ALL_REQUESTERS = 'all';

    public function __construct(
        private readonly MaterialRequisitionFormService $materialRequisitionFormService,
        private readonly MaterialRequisitionFormRequestLimit $requestLimit,
    ) {
        $this->middleware('permission:'.implode('|', MaterialRequisitionFormPolicy::MODULE_PERMISSIONS), ['only' => ['index', 'liquidationReport']]);
        $this->middleware('permission:material-requisition-form-create', ['only' => ['create', 'store']]);
    }

    /** Every MRF, filtered by requester (the logged-in user by default) and by project name or MER no. */
    public function index(Request $request)
    {
        $requestedByFilter = (string) $request->input('requested_by', (string) $request->user()->id);
        $searchText = trim((string) $request->input('search', ''));

        $materialRequisitionForms = MaterialRequisitionForm::with(['district', 'municipality', 'barangay', 'references', 'latestDisapproval', 'requester.employee'])
            ->when($requestedByFilter !== self::ALL_REQUESTERS, fn ($query) => $query->where('requested_id', (int) $requestedByFilter))
            ->when($searchText !== '', fn ($query) => $query->where(fn ($searchQuery) => $searchQuery
                ->where('project_name', 'like', '%'.$searchText.'%')
                ->orWhere('mer_number', 'like', '%'.$searchText.'%')))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $requesterOptions = User::whereIn('id', MaterialRequisitionForm::select('requested_id'))
            ->orderBy('name')
            ->pluck('name', 'id');

        return view('material_requisition_form.index', [
            'materialRequisitionForms' => $materialRequisitionForms,
            'requesterOptions' => $requesterOptions,
            'requestedByFilter' => $requestedByFilter,
            'searchText' => $searchText,
            'requestBlockReason' => $this->requestLimit->blockReasonFor($request->user()),
            'overdueForms' => $this->requestLimit->overdueFormsOf($request->user()),
        ]);
    }

    public function create(Request $request)
    {
        $requestBlockReason = $this->requestLimit->blockReasonFor($request->user());

        if ($requestBlockReason !== null) {
            return redirect()->route('material-requisition-form.index')->withWarning($requestBlockReason);
        }

        return view('material_requisition_form.create', $this->formOptions() + [
            'draftItems' => MaterialRequisitionFormItemList::forDraftOf($request->user()->id)->items(),
        ]);
    }

    public function store(MaterialRequisitionFormRequest $request)
    {
        $requestBlockReason = $this->requestLimit->blockReasonFor($request->user());

        if ($requestBlockReason !== null) {
            return redirect()->route('material-requisition-form.index')->withWarning($requestBlockReason);
        }

        $materialRequisitionForm = $this->materialRequisitionFormService->create($request->user(), $request->formAttributes(), $request->uploadedImages());

        return redirect()->route('material-requisition-form.index')
            ->withSuccess('Record Successfully Created!<br>MER No. '.$materialRequisitionForm->mer_number);
    }

    /** The MRF page: editable by the requester while it waits for approval, read-only for everyone else. */
    public function edit(Request $request, MaterialRequisitionForm $materialRequisitionForm)
    {
        $this->authorize('view', $materialRequisitionForm);

        $materialRequisitionForm->load(['items.item', 'references', 'images', 'district', 'municipality', 'barangay', 'requester.employee', 'approver.employee', 'confirmer', 'auditor']);

        return view('material_requisition_form.edit', $this->formOptions() + [
            'materialRequisitionForm' => $materialRequisitionForm,
            'canEdit' => $request->user()->can('update', $materialRequisitionForm),
            'canDelete' => $request->user()->can('delete', $materialRequisitionForm),
        ]);
    }

    public function update(MaterialRequisitionFormRequest $request, MaterialRequisitionForm $materialRequisitionForm)
    {
        $this->authorize('update', $materialRequisitionForm);

        try {
            $this->materialRequisitionFormService->update($materialRequisitionForm, $request->user(), $request->formAttributes(), $request->uploadedImages());
        } catch (PendingActionRefused $refusal) {
            return redirect()->route('material-requisition-form.index')->withError($refusal->getMessage());
        }

        return redirect()->route('material-requisition-form.index')->withSuccess('Record Successfully Updated!');
    }

    public function destroy(MaterialRequisitionForm $materialRequisitionForm)
    {
        $this->authorize('delete', $materialRequisitionForm);

        try {
            $this->materialRequisitionFormService->delete($materialRequisitionForm);
        } catch (PendingActionRefused $refusal) {
            return redirect()->route('material-requisition-form.index')->withError($refusal->getMessage());
        }

        return redirect()->route('material-requisition-form.index')->withSuccess('Record Successfully deleted!');
    }

    public function printPdf(MaterialRequisitionForm $materialRequisitionForm)
    {
        $this->authorize('view', $materialRequisitionForm);

        $materialRequisitionForm->load(['items.item', 'references', 'district', 'municipality', 'barangay', 'requester.employee', 'approver.employee', 'processor.employee', 'requestTypeAssignee.employee']);

        return PDF::loadView('material_requisition_form.pdf', ['materialRequisitionForm' => $materialRequisitionForm])->stream();
    }

    public function liquidationReport(MaterialRequisitionFormLiquidationReport $liquidationReport)
    {
        return PDF::loadView('material_requisition_form.liquidation_report_pdf', ['reportRows' => $liquidationReport->rows()])->stream();
    }

    private function formOptions(): array
    {
        return [
            'structures' => Structure::orderByDesc('id')->get(['id', 'structure_code']),
            'approverOptions' => User::with('roles:id,name')->orderBy('name')->get(['id', 'name']),
            'districts' => District::orderBy('district_name')->get(['id', 'district_name']),
        ];
    }
}
