@if ($materialRequisitionForm)
    <div class="container-fluid px-0">
        <div class="card border-0">
            <div class="card-header bg-light">
                <h5 class="mb-0"><i class="fas fa-boxes me-2 text-primary"></i>Material/Equipment Requisition Form</h5>
            </div>
            <div class="card-body px-2 px-md-3">
                @include('pending.details.partials.material_requisition_form_summary')

                <h6 class="mt-4"><i class="fas fa-list me-2"></i>Items:</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>NEA Code</th>
                                <th>Description</th>
                                <th class="text-end">Quantity</th>
                                <th class="text-end">Unit Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($materialRequisitionForm->items as $requisitionItem)
                                <tr>
                                    <td class="text-nowrap">{{ $requisitionItem->nea_code }}</td>
                                    <td>{{ $requisitionItem->item?->description ?? 'N/A' }}</td>
                                    <td class="text-end">{{ $requisitionItem->quantity }}</td>
                                    <td class="text-end">{{ number_format((float) $requisitionItem->unit_cost, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted">No items.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="text-end">
                    <a href="{{ route('material-requisition-form.edit', $materialRequisitionForm->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-external-link-alt me-1"></i> Open MRF
                    </a>
                </div>
            </div>
        </div>
    </div>
@else
    @include('pending.details.not_found')
@endif
