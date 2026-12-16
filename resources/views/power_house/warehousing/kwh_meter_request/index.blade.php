@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="kWh Meter Request" icon="fa-tachometer-alt" :paginator="$kwhMeterRequests">
    <x-slot:actions>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('generateKwhMeterReport') }}" target="_blank"><i class="fas fa-print"></i> Generate Liquidation Report</a>
      @can('kwh-meter-request-create')
        <a class="btn btn-success btn-sm" href="{{ route('kwh-meter-request.create') }}"><i class="fas fa-plus"></i> Create New Request</a>
      @endcan
    </x-slot:actions>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Control No.</th>
            <th>Requested By</th>
            <th class="d-none d-lg-table-cell">Purpose</th>
            <th>Meter Type</th>
            <th>Qty Req</th>
            <th>Qty Assigned</th>
            <th class="d-none d-md-table-cell">Date Requested</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($kwhMeterRequests as $kwhMeterRequest)
            @php($status = $kwhMeterRequest->statusLabel())
            <tr>
              <td class="fw-bold text-nowrap">{{ $kwhMeterRequest->control_no }}</td>
              <td>{{ $kwhMeterRequest->user?->name ?? 'N/A' }}</td>
              <td class="d-none d-lg-table-cell">{{ $kwhMeterRequest->purpose }}</td>
              <td>{{ $kwhMeterRequest->meterType?->meter_code ?? 'N/A' }}</td>
              <td>{{ $kwhMeterRequest->quantity }}</td>
              <td>{{ $kwhMeterRequest->kwhMeterRequestSerialNumbers->count() }}</td>
              <td class="d-none d-md-table-cell">{{ $kwhMeterRequest->created_at?->format('m/d/Y') }}</td>
              <td><span class="badge cmd-badge cmd-badge--{{ $status['tone'] }} p-2">{{ $status['label'] }}</span></td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('kwh-meter-request.show', $kwhMeterRequest) }}" title="View Request"><i class="fas fa-eye"></i></a>
                  @if ($kwhMeterRequest->isWaitingForApproval())
                    @can('kwh-meter-request-edit')
                      <a class="btn btn-sm btn-outline-warning" href="{{ route('kwh-meter-request.edit', $kwhMeterRequest) }}" title="Edit Request"><i class="fas fa-edit"></i></a>
                    @endcan
                  @endif
                  @can('kwh-meter-request-create')
                    @if ($kwhMeterRequest->isLiquidationReady())
                      <button type="button" class="btn btn-sm btn-outline-success" title="Liquidate"
                              data-liquidate-url="{{ route('kwh-meter-request.liquidate', $kwhMeterRequest) }}"
                              data-control-no="{{ $kwhMeterRequest->control_no }}">
                        <i class="fas fa-check"></i>
                      </button>
                    @endif
                  @endcan
                  @can('kwh-meter-request-delete')
                    @if ($kwhMeterRequest->approved_at === null && ! $kwhMeterRequest->is_liquidated && $kwhMeterRequest->kwhMeterRequestSerialNumbers->isEmpty())
                      <form method="POST" action="{{ route('kwh-meter-request.destroy', $kwhMeterRequest) }}"
                            data-delete-confirmation="kWh Meter Request" data-record-name="{{ $kwhMeterRequest->control_no }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Request"><i class="fas fa-trash"></i></button>
                      </form>
                    @endif
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="9" message="No kWh meter requests yet." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>

@can('kwh-meter-request-create')
<div class="modal fade" id="liquidationModal" tabindex="-1" aria-labelledby="liquidationModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="liquidationModalLabel"><i class="fas fa-check-circle me-2"></i>Liquidate Request</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <form id="liquidationForm" method="POST">
        @csrf
        <div class="modal-body">
          <div class="alert alert-info">
            <i class="fas fa-info-circle me-2"></i>You are about to liquidate request: <strong id="liquidationControlNo"></strong>
          </div>

          <div class="row g-3">
            @foreach ([
                'checked_by' => ['label' => 'Checked By (Warehouse)', 'icon' => 'fa-warehouse', 'placeholder' => 'Select Warehouse Staff'],
                'audited_by' => ['label' => 'Audited By (IAD)', 'icon' => 'fa-pencil', 'placeholder' => 'Select IAD Staff'],
                'approved_by_liquidation' => ['label' => 'Approved By (Manager)', 'icon' => 'fa-user-tie', 'placeholder' => 'Select Manager'],
            ] as $fieldName => $field)
              <div class="col-12 col-md-4">
                <label for="{{ $fieldName }}" class="form-label">
                  <i class="fas {{ $field['icon'] }} me-1"></i>{{ $field['label'] }} <span class="text-danger">*</span>
                </label>
                <select class="form-select" id="{{ $fieldName }}" name="{{ $fieldName }}" required>
                  <option value="">{{ $field['placeholder'] }}</option>
                  @foreach ($users as $userId => $userName)
                    <option value="{{ $userId }}">{{ $userName }}</option>
                  @endforeach
                </select>
              </div>
            @endforeach

            <div class="col-12">
              <label for="liquidation_remarks" class="form-label"><i class="fas fa-comment me-1"></i>Remarks (Optional)</label>
              <textarea class="form-control" id="liquidation_remarks" name="liquidation_remarks" rows="3" maxlength="500"
                        placeholder="Enter any additional remarks for this liquidation..."></textarea>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><i class="fas fa-times me-1"></i>Cancel</button>
          <button type="submit" class="btn btn-success"><i class="fas fa-check me-1"></i>Confirm Liquidation</button>
        </div>
      </form>
    </div>
  </div>
</div>
@endcan
@endsection

@section('script')
<script>
  $(function () {
    const liquidationForm = document.getElementById('liquidationForm');
    if (!liquidationForm) {
      return;
    }

    $(document).on('click', '[data-liquidate-url]', function () {
      liquidationForm.reset();
      liquidationForm.classList.remove('was-validated');
      liquidationForm.action = this.dataset.liquidateUrl;
      document.getElementById('liquidationControlNo').textContent = this.dataset.controlNo;
      $('#liquidationModal').modal('show');
    });

    liquidationForm.addEventListener('submit', function (event) {
      event.preventDefault();

      if (!liquidationForm.checkValidity()) {
        liquidationForm.classList.add('was-validated');
        return;
      }

      Swal.fire({
        title: 'Confirm Liquidation',
        text: 'Are you sure you want to liquidate this request?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Yes, Liquidate!',
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ title: 'Processing...', allowOutsideClick: false, showConfirmButton: false, willOpen: () => Swal.showLoading() });
          liquidationForm.submit();
        }
      });
    });
  });
</script>
@endsection

@section('style')
<link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
<link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
@endsection
