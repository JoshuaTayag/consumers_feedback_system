@if ($materialRequisitionForm)
    @php
        $formatDate = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('M d, Y') : 'N/A';
    @endphp
    <div class="container-fluid px-0">
        <div class="card border-0">
            <div class="card-header bg-light">
                <h5 class="mb-0">
                    <i class="fas fa-clipboard-check me-2 text-success"></i>MRF Liquidation
                    <span class="badge bg-secondary ms-1">Step {{ (int) $pending->approval_step }} of 2</span>
                </h5>
            </div>
            <div class="card-body px-2 px-md-3">
                @include('pending.details.partials.material_requisition_form_summary')

                <div class="row g-3 mt-1">
                    <div class="col-12 col-md-6">
                        <table class="table table-borderless table-sm mb-0">
                            <tbody>
                                <tr>
                                    <th class="text-nowrap">Date Acted:</th>
                                    <td>{{ $formatDate($materialRequisitionForm->date_acted) }}</td>
                                </tr>
                                <tr>
                                    <th class="text-nowrap">Date Finished:</th>
                                    <td>{{ $formatDate($materialRequisitionForm->date_finished) }}</td>
                                </tr>
                                <tr>
                                    <th class="text-nowrap">Linemen:</th>
                                    <td>{{ $materialRequisitionForm->linemans ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="col-12 col-md-6">
                        <table class="table table-borderless table-sm mb-0">
                            <tbody>
                                <tr>
                                    <th class="text-nowrap">MRV / SERIV:</th>
                                    <td>
                                        @forelse ($materialRequisitionForm->mrf_liquidations as $liquidationDocument)
                                            <span class="badge bg-info text-dark">{{ $liquidationDocument->type }}# {{ $liquidationDocument->type_number }}</span>
                                        @empty
                                            None
                                        @endforelse
                                    </td>
                                </tr>
                                <tr>
                                    <th class="text-nowrap">MCRT No.:</th>
                                    <td>{{ $materialRequisitionForm->mcrt_no ?? 'None' }}</td>
                                </tr>
                                <tr>
                                    <th class="text-nowrap">MST No.:</th>
                                    <td>{{ $materialRequisitionForm->mst_no ?? 'None' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($materialRequisitionForm->liquidation_remarks)
                    <div class="mt-3">
                        <h6><i class="fas fa-comment me-2"></i>Liquidation Remarks:</h6>
                        <p class="border rounded p-2 mb-0 bg-light">{{ $materialRequisitionForm->liquidation_remarks }}</p>
                    </div>
                @endif

                <h6 class="mt-4"><i class="fas fa-list me-2"></i>Items:</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered align-middle">
                        <thead class="table-dark">
                            <tr>
                                <th>NEA Code</th>
                                <th>Description</th>
                                <th class="text-end">Requested</th>
                                <th class="text-end">Used</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($materialRequisitionForm->items as $requisitionItem)
                                <tr>
                                    <td class="text-nowrap">{{ $requisitionItem->nea_code }}</td>
                                    <td>{{ $requisitionItem->item?->description ?? 'N/A' }}</td>
                                    <td class="text-end">{{ $requisitionItem->quantity }}</td>
                                    <td class="text-end">{{ $requisitionItem->liquidation_quantity ?? 'N/A' }}</td>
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
                    <a href="{{ route('mrfLiquidationApprovalView', $materialRequisitionForm->id) }}" target="_blank" class="btn btn-outline-primary btn-sm">
                        <i class="fas fa-external-link-alt me-1"></i> Open full liquidation view (MCRT / MST items, photos)
                    </a>
                </div>
            </div>
        </div>
    </div>
@else
    @include('pending.details.not_found')
@endif
