@if ($kwhMeterRequest)
    {{-- KWH Meter Request Details --}}
    <div class="container-fluid">
        <div class="row">
            <div class="col-12">
                <div class="card border-0">
                    <div class="card-header bg-light">
                        <h5 class="mb-0">
                            <i class="fas fa-bolt me-2 text-warning"></i>KWH Meter Request Details
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tbody>
                                        <tr>
                                            <td><strong>Control No.:</strong></td>
                                            <td class="text-danger fw-bold">{{ $kwhMeterRequest->control_no ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Requested By:</strong></td>
                                            <td>{{ $kwhMeterRequest->user->name ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Meter Type:</strong></td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    {{ $kwhMeterRequest->meterType->meter_code ?? 'N/A' }}
                                                </span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Quantity:</strong></td>
                                            <td>
                                                <span class="badge bg-info">{{ $kwhMeterRequest->quantity ?? 0 }}</span>
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Request Date:</strong></td>
                                            <td>{{ $kwhMeterRequest->created_at ? $kwhMeterRequest->created_at->format('M d, Y H:i A') : 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-6">
                                <table class="table table-borderless">
                                    <tbody>
                                        <tr>
                                            <td><strong>Status:</strong></td>
                                            <td>
                                                @if($kwhMeterRequest->is_liquidated)
                                                    <span class="badge bg-success">Liquidated</span>
                                                @else
                                                    <span class="badge bg-warning text-dark">Not Liquidated</span>
                                                @endif
                                            </td>
                                        </tr>
                                        <tr>
                                            <td><strong>Approved By:</strong></td>
                                            <td>{{ $kwhMeterRequest->approvedBy->name ?? 'Pending' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Created By:</strong></td>
                                            <td>{{ $kwhMeterRequest->created_by ?? 'N/A' }}</td>
                                        </tr>
                                        <tr>
                                            <td><strong>Updated:</strong></td>
                                            <td>{{ $kwhMeterRequest->updated_at ? $kwhMeterRequest->updated_at->format('M d, Y H:i A') : 'N/A' }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        @if($kwhMeterRequest->purpose)
                        <div class="row mt-3">
                            <div class="col-12">
                                <h6><i class="fas fa-clipboard me-2"></i>Purpose:</h6>
                                <textarea name="purpose" id="purpose" class="form-control" rows="3" readonly>{{ $kwhMeterRequest->purpose }}</textarea>
                            </div>
                        </div>
                        @endif

                        {{-- Serial Numbers Section --}}
                        @if($kwhMeterRequest->kwhMeterRequestSerialNumbers && $kwhMeterRequest->kwhMeterRequestSerialNumbers->count() > 0)
                        <div class="row mt-4">
                            <div class="col-12">
                                <h6><i class="fas fa-list me-2"></i>Assigned Meters:</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>No.</th>
                                                <th>CM Control No.</th>
                                                <th>Old Meter No.</th>
                                                <th>New Meter No.</th>
                                                <th>Date Installed</th>
                                                <th>Status</th>
                                                <th>Acknowledged by</th>
                                                <th>Signature</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($kwhMeterRequest->kwhMeterRequestSerialNumbers as $assignment)
                                            @php
                                                // A meter may not be on a change meter request yet, or its request may have been archived.
                                                $changeMeterRequest = $assignment->changeMeterRequest;
                                                $customerSignature = $changeMeterRequest?->customerSignature;

                                                if ($changeMeterRequest === null) {
                                                    [$assignmentStatus, $assignmentBadge] = $assignment->change_meter_request_id
                                                        ? ['Request Archived', 'bg-secondary']
                                                        : ['Unassigned', 'bg-warning'];
                                                } elseif ($changeMeterRequest->status == 2) {
                                                    [$assignmentStatus, $assignmentBadge] = ['Installed', 'bg-success'];
                                                } elseif ($changeMeterRequest->status == 1) {
                                                    [$assignmentStatus, $assignmentBadge] = ['Acted-Not Completed', 'bg-danger'];
                                                } else {
                                                    [$assignmentStatus, $assignmentBadge] = ['Unacted', 'bg-warning'];
                                                }
                                            @endphp
                                            <tr>
                                                <td>{{ $loop->iteration }}</td>
                                                <td>{{ $changeMeterRequest?->control_no ?? 'N/A' }}</td>
                                                <td class="text-danger fw-bold">{{ $changeMeterRequest?->old_meter_no ?? 'N/A' }}</td>
                                                <td>{{ $assignment->meter->serial_number ?? 'N/A' }}</td>
                                                <td>{{ $changeMeterRequest?->date_time_acted?->format('M d, Y') ?? 'N/A' }}</td>
                                                <td>
                                                    <span class="badge {{ $assignmentBadge }}">{{ $assignmentStatus }}</span>
                                                </td>
                                                <td>{{ $customerSignature?->signatory_name ?? 'N/A' }}</td>
                                                <td class="signature-cell">

                                                    @if($customerSignature?->signature_image_url)
                                                        <img src="{{ $customerSignature->signature_image_url }}"
                                                            alt="{{ $customerSignature->signatory_name ?? 'Signature' }}"
                                                            class="signature-image"
                                                            style="max-height: 40px; max-width: 50px; display: block; margin: 0 auto;">
                                                    @else
                                                        <small>No Signature</small>
                                                    @endif
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

@else
    @include('pending.details.not_found')
@endif
