{{-- Project, address and requester of an MRF; shared by the request and liquidation popups. --}}
@php
    $areaName = config('constants.area_id.'.($materialRequisitionForm->area_id - 1).'.name');
    $addressParts = array_filter([
        $materialRequisitionForm->sitio,
        $materialRequisitionForm->barangay?->barangay_name,
        $materialRequisitionForm->municipality?->municipality_name,
    ]);
@endphp
<div class="row g-3">
    <div class="col-12 col-md-6">
        <table class="table table-borderless table-sm mb-0">
            <tbody>
                <tr>
                    <th class="text-nowrap">MER No.:</th>
                    <td class="text-danger fw-bold">{{ $materialRequisitionForm->mer_number }}</td>
                </tr>
                <tr>
                    <th class="text-nowrap">Project:</th>
                    <td>{{ $materialRequisitionForm->project_name }}</td>
                </tr>
                <tr>
                    <th class="text-nowrap">Area:</th>
                    <td>{{ $areaName ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th class="text-nowrap">Address:</th>
                    <td>{{ $addressParts ? implode(', ', $addressParts) : 'N/A' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="col-12 col-md-6">
        <table class="table table-borderless table-sm mb-0">
            <tbody>
                <tr>
                    <th class="text-nowrap">Requested By:</th>
                    <td>{{ $materialRequisitionForm->requested_name ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <th class="text-nowrap">Date Requested:</th>
                    <td>{{ $materialRequisitionForm->requested_by ? \Carbon\Carbon::parse($materialRequisitionForm->requested_by)->format('M d, Y') : 'N/A' }}</td>
                </tr>
                <tr>
                    <th class="text-nowrap">Approver:</th>
                    <td>{{ $materialRequisitionForm->approved_name ?? 'N/A' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

@if ($materialRequisitionForm->remarks)
    <div class="mt-3">
        <h6><i class="fas fa-clipboard me-2"></i>Remarks:</h6>
        <p class="border rounded p-2 mb-0 bg-light">{{ $materialRequisitionForm->remarks }}</p>
    </div>
@endif
