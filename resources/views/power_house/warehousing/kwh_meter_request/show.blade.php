@extends('layouts.app')

@section('content')
@php
    $status = $kwhMeterRequest->statusLabel();
    $statusBadges = ['success' => 'bg-success', 'warning' => 'bg-warning text-dark', 'info' => 'bg-info text-dark', 'danger' => 'bg-danger', 'neutral' => 'bg-secondary'];
    $liquidationSteps = [
        ['title' => 'Checked By (Warehouse)', 'icon' => 'fa-warehouse', 'user' => $kwhMeterRequest->checkedBy, 'date' => $kwhMeterRequest->checked_at, 'waiting' => 'Not yet checked'],
        ['title' => 'Audited By (IAD)', 'icon' => 'fa-magnifying-glass', 'user' => $kwhMeterRequest->auditedBy, 'date' => $kwhMeterRequest->audited_at, 'waiting' => 'Not yet audited'],
        ['title' => 'Approved By (Manager)', 'icon' => 'fa-user-tie', 'user' => $kwhMeterRequest->liquidatedBy, 'date' => $kwhMeterRequest->approved_liquidation_at, 'waiting' => 'Not yet approved'],
    ];
    $pendingStatuses = [
        0 => ['label' => 'Pending', 'badge' => 'bg-warning text-dark', 'icon' => 'fa-clock'],
        1 => ['label' => 'Approved', 'badge' => 'bg-success', 'icon' => 'fa-check'],
        2 => ['label' => 'Disapproved', 'badge' => 'bg-danger', 'icon' => 'fa-times'],
    ];
@endphp
<div class="container">
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <span class="fs-4">kWh Meter Request <span class="text-danger fw-bold">{{ $kwhMeterRequest->control_no }}</span></span>
      <span class="badge fs-6 px-3 py-2 rounded-pill {{ $statusBadges[$status['tone']] }}">{{ $status['label'] }}</span>
    </div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6 col-lg-3">
          <div class="text-muted small">Requested By</div>
          <div class="fw-bold">{{ $kwhMeterRequest->user?->name ?? 'N/A' }}</div>
        </div>
        <div class="col-12 col-md-6 col-lg-3">
          <div class="text-muted small">Meter Type</div>
          <div class="fw-bold">{{ $kwhMeterRequest->meterType ? $kwhMeterRequest->meterType->meter_code.' - '.$kwhMeterRequest->meterType->meter_description : 'N/A' }}</div>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
          <div class="text-muted small">Quantity</div>
          <div class="fw-bold">{{ $kwhMeterRequest->quantity }}</div>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
          <div class="text-muted small">Date Requested</div>
          <div class="fw-bold">{{ $kwhMeterRequest->created_at?->format('m/d/Y') }}</div>
        </div>
        <div class="col-12 col-md-6 col-lg-2">
          <div class="text-muted small">
            @if ($kwhMeterRequest->approved_at)
              Approved By <span class="text-success fw-bold">{{ $kwhMeterRequest->approved_at->format('m/d/Y') }}</span>
            @elseif ($kwhMeterRequest->disapproved_at)
              Disapproved By <span class="text-danger fw-bold">{{ $kwhMeterRequest->disapproved_at->format('m/d/Y') }}</span>
            @else
              Approver
            @endif
          </div>
          <div class="fw-bold">{{ $kwhMeterRequest->approvedBy?->name ?? 'N/A' }}</div>
        </div>
        <div class="col-12">
          <div class="text-muted small">Purpose</div>
          <div class="border rounded p-2 bg-light">{{ $kwhMeterRequest->purpose }}</div>
        </div>

        <div class="col-12">
          <div class="text-muted small mb-1">SERIV Number</div>
          @if ($canAssignSeriv)
            <form method="POST" action="{{ route('kwh-meter-request.assignSeriv', $kwhMeterRequest) }}" class="row g-2 align-items-start">
              @csrf
              @method('PUT')
              <div class="col-12 col-md-6 col-lg-4">
                <select class="form-select @error('seriv_number') is-invalid @enderror" id="seriv_number" name="seriv_number" required>
                  <option value="">Select SERIV Number</option>
                  @foreach ($serivNumbers as $serivNumber)
                    <option value="{{ $serivNumber }}" @selected(old('seriv_number', $kwhMeterRequest->seriv_number) == $serivNumber)>{{ $serivNumber }}</option>
                  @endforeach
                </select>
                @error('seriv_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
              </div>
              <div class="col-12 col-md-auto">
                <button type="submit" class="btn btn-info w-100"><i class="fa fa-floppy-disk"></i> Save SERIV Number</button>
              </div>
            </form>
          @else
            <div class="fw-bold">{{ $kwhMeterRequest->seriv_number ?? 'Not yet assigned' }}</div>
          @endif
        </div>
      </div>

      <h5 class="text-primary fw-bold mt-4 mb-2"><i class="fas fa-check-circle me-2"></i>Liquidation Status</h5>
      <div class="row g-3">
        @foreach ($liquidationSteps as $liquidationStep)
          <div class="col-12 col-md-6 col-lg-3">
            <div class="border rounded-3 p-3 h-100 bg-light">
              <div class="d-flex align-items-center mb-2">
                <div class="bg-primary text-white rounded-circle py-1 px-2 me-2"><i class="fas {{ $liquidationStep['icon'] }}"></i></div>
                <h6 class="mb-0 text-muted">{{ $liquidationStep['title'] }}</h6>
              </div>
              <div class="fw-bold">
                {{ $liquidationStep['user'] ? ($liquidationStep['user']->employee?->full_name ?? $liquidationStep['user']->name) : $liquidationStep['waiting'] }}
              </div>
              <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>{{ $liquidationStep['date']?->format('M d, Y g:i A') ?? 'Pending' }}</small>
            </div>
          </div>
        @endforeach
        <div class="col-12 col-md-6 col-lg-3">
          <div class="border rounded-3 p-3 h-100 bg-light">
            <div class="d-flex align-items-center mb-2">
              <div class="bg-primary text-white rounded-circle py-1 px-2 me-2"><i class="fas fa-info-circle"></i></div>
              <h6 class="mb-0 text-muted">Liquidation Remarks</h6>
            </div>
            <div>{{ $kwhMeterRequest->liquidation_remarks ?: 'None' }}</div>
            @if ($kwhMeterRequest->liquidated_at)
              <small class="text-muted"><i class="fas fa-calendar-alt me-1"></i>Submitted {{ $kwhMeterRequest->liquidated_at->format('M d, Y g:i A') }}</small>
            @endif
          </div>
        </div>
      </div>

      <h5 class="text-primary fw-bold mt-4 mb-2">
        <i class="fas fa-bolt me-2"></i>Meter Serial Numbers
        @php($returnedMeterCount = $kwhMeterRequest->kwhMeterRequestSerialNumbers->filter->isReturned()->count())
        <span class="badge bg-primary">{{ $kwhMeterRequest->kwhMeterRequestSerialNumbers->count() - $returnedMeterCount }} / {{ $kwhMeterRequest->quantity }}</span>
        @if ($returnedMeterCount > 0)
          <span class="badge bg-secondary">{{ $returnedMeterCount }} returned to stock</span>
        @endif
      </h5>
      <div class="table-responsive">
        <table class="table table-striped table-bordered align-middle">
          <thead>
            <tr>
              <th>No.</th>
              <th>Meter No.</th>
              <th class="text-nowrap">Leyeco V Seal No.</th>
              <th class="text-nowrap">ERC Seal No.</th>
              <th class="text-nowrap">CM Control No.</th>
              <th>Meter Status</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($kwhMeterRequest->kwhMeterRequestSerialNumbers as $assignment)
              @php($assignmentStatus = $assignment->assignmentStatus())
              <tr>
                <td>{{ $loop->iteration }}</td>
                <td>{{ $assignment->meter?->serial_number ?? 'N/A' }}</td>
                <td>{{ $assignment->meter?->leyeco_seal_number ?? 'N/A' }}</td>
                <td>{{ $assignment->meter?->erc_seal_number ?? 'N/A' }}</td>
                <td>{{ $assignment->changeMeterRequest?->control_no ?? 'N/A' }}</td>
                <td>
                  <span class="badge {{ $assignmentStatus['badge'] }}">{{ $assignmentStatus['label'] }}</span>
                  @if ($assignment->isReturned())
                    <div class="small text-muted">{{ $assignment->returned_at->format('M d, Y h:i A') }}</div>
                  @endif
                </td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted">No meters assigned yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <h5 class="text-primary fw-bold mt-4 mb-2"><i class="fas fa-history me-2"></i>Audit Trail</h5>
      <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
          <thead class="table-dark">
            <tr>
              <th>Step</th>
              <th>Transaction</th>
              <th>From</th>
              <th>To</th>
              <th>Status</th>
              <th>Date</th>
              <th>Notes</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($auditTrail as $pending)
              @php($pendingStatus = $pendingStatuses[(int) $pending->status] ?? ['label' => 'Unknown', 'badge' => 'bg-secondary', 'icon' => 'fa-question'])
              <tr>
                <td class="fw-bold">{{ $pending->approval_step }}</td>
                <td class="fw-bold">{{ $pending->transaction }}</td>
                <td>{{ $pending->senderUser?->name ?? 'N/A' }}</td>
                <td>{{ $pending->recipientUser?->name ?? 'N/A' }}</td>
                <td><span class="badge {{ $pendingStatus['badge'] }} px-3 py-2"><i class="fas {{ $pendingStatus['icon'] }} me-1"></i>{{ $pendingStatus['label'] }}</span></td>
                <td class="text-nowrap">{{ $pending->created_at?->format('M d, Y g:i A') }}</td>
                <td>{{ $pending->remarks ?: '—' }}</td>
              </tr>
            @empty
              <tr><td colspan="7" class="text-center text-muted py-4">No audit trail records found.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="text-end mt-3">
        <a class="btn btn-sm btn-warning" href="{{ route('kwh-meter-request.index') }}"><i class="fa fa-arrow-left"></i> Back</a>
      </div>
    </div>
  </div>
</div>
@endsection
