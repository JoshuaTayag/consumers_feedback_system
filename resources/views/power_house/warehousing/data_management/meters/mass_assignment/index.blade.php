@extends('layouts.app')

@section('style')
<style>
  .kwh-request-item { cursor: pointer; }
  .kwh-request-item.active { background-color: #cff4fc; color: #055160; border-color: #0d6efd; }
  #serialScanner { font-family: 'Courier New', monospace; font-weight: bold; }
  #assignedMetersContainer { max-height: 400px; overflow-y: auto; }
</style>
@endsection

@section('content')
<div class="container-fluid px-2 px-md-4">
  <div class="card shadow-sm">
    <div class="card-header">
      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-qrcode me-2"></i>Mass Assignment - kWh Meter Requests</h4>
        <a href="{{ route('meters.index') }}" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back to Meters</a>
      </div>
    </div>
    <div class="card-body">
      <div id="alertContainer"></div>

      <div class="row g-3">
        <div class="col-12 col-lg-6">
          <div class="card border-primary">
            <div class="card-header bg-primary text-white"><h5 class="mb-0"><i class="fas fa-list me-2"></i>Requests that still need meters</h5></div>
            <div class="card-body">
              @if ($kwhMeterRequests->isEmpty())
                <div class="text-center py-4 text-muted">
                  <i class="fas fa-inbox fa-3x mb-3"></i>
                  <h5>No kWh meter requests need meters</h5>
                  <p class="mb-0">Every approved request is either complete or liquidated.</p>
                </div>
              @else
                <div class="list-group">
                  @foreach ($kwhMeterRequests as $kwhMeterRequest)
                    @php($assignedCount = $kwhMeterRequest->active_meter_assignments_count)
                    <button type="button" class="list-group-item list-group-item-action kwh-request-item text-start"
                            data-request-id="{{ $kwhMeterRequest->id }}"
                            data-control-no="{{ $kwhMeterRequest->control_no }}"
                            data-requested-by="{{ $kwhMeterRequest->user->name ?? 'Unknown requester' }}"
                            data-meter-type="{{ $kwhMeterRequest->meterType->meter_code }} - {{ $kwhMeterRequest->meterType->meter_description }}"
                            data-quantity="{{ $kwhMeterRequest->quantity }}"
                            data-assigned="{{ $assignedCount }}">
                      <div class="d-flex w-100 justify-content-between">
                        <h6 class="mb-1">{{ $kwhMeterRequest->control_no }}</h6>
                        <span class="badge bg-info request-progress">{{ $assignedCount }}/{{ $kwhMeterRequest->quantity }}</span>
                      </div>
                      <small>
                        <strong>Requested by:</strong> {{ $kwhMeterRequest->user->name ?? 'Unknown requester' }}<br>
                        <strong>Meter type:</strong> {{ $kwhMeterRequest->meterType->meter_code }} - {{ $kwhMeterRequest->meterType->meter_description }}<br>
                        <strong>Purpose:</strong> {{ $kwhMeterRequest->purpose }}<br>
                        <strong>Remaining:</strong> <span class="text-danger fw-bold request-remaining">{{ $kwhMeterRequest->quantity - $assignedCount }}</span> meter(s)
                      </small>
                    </button>
                  @endforeach
                </div>
              @endif
            </div>
          </div>
        </div>

        <div class="col-12 col-lg-6">
          <div id="assignmentPanel" class="card border-success d-none">
            <div class="card-header bg-success text-white"><h5 class="mb-0"><i class="fas fa-qrcode me-2"></i>Scan meters</h5></div>
            <div class="card-body">
              <div id="selectedRequestInfo" class="alert alert-info mb-3"></div>

              <div class="mb-3">
                <label for="massWithdrawnBy" class="form-label">Withdrawn By *</label>
                <select class="form-select" id="massWithdrawnBy" required>
                  <option value="">Select person</option>
                  @foreach ($withdrawers as $withdrawer)
                    <option value="{{ $withdrawer->id }}">{{ $withdrawer->name }}</option>
                  @endforeach
                </select>
              </div>

              <form id="scannerForm" class="mb-3">
                <label for="serialScanner" class="form-label">Serial Number</label>
                <div class="input-group input-group-lg">
                  <span class="input-group-text bg-primary text-white"><i class="fas fa-barcode"></i></span>
                  <input type="text" id="serialScanner" class="form-control" placeholder="Scan or type serial number" autocomplete="off">
                  <button type="submit" class="btn btn-success" id="scanButton" title="Assign"><i class="fas fa-plus"></i></button>
                </div>
                <small class="text-muted">Scan the meter barcode, or type the serial number and press Enter.</small>
              </form>

              <div class="mb-3">
                <div class="d-flex justify-content-between mb-1 small text-muted">
                  <span>Progress</span><span id="progressText">0/0</span>
                </div>
                <div class="progress"><div id="progressBar" class="progress-bar bg-success" role="progressbar" style="width: 0%"></div></div>
              </div>

              <div class="card">
                <div class="card-header"><h6 class="mb-0"><i class="fas fa-check-circle text-success me-2"></i>Assigned meters <span class="badge bg-success" id="assignedCount">0</span></h6></div>
                <div class="card-body p-0">
                  <div id="assignedMetersContainer" class="table-responsive">
                    <table class="table table-hover mb-0 align-middle">
                      <thead class="table-light sticky-top">
                        <tr><th>Serial No.</th><th class="d-none d-sm-table-cell">ERC Seal</th><th class="d-none d-sm-table-cell">L5 Seal</th><th>Assigned</th><th></th></tr>
                      </thead>
                      <tbody id="assignedMetersList"></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <div id="instructionPanel" class="card border-secondary">
            <div class="card-header bg-secondary text-white"><h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>How to use</h5></div>
            <div class="card-body">
              <ol class="mb-0">
                <li class="mb-2">Pick a kWh meter request from the list.</li>
                <li class="mb-2">Choose who is withdrawing the meters.</li>
                <li class="mb-2">Scan or type each meter's serial number. The meter must be Available and of the request's meter type.</li>
                <li class="mb-0">A meter that is already on a change meter request cannot be removed here.</li>
              </ol>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
$(function () {
  const routes = {
    assign: @json(route('meters.massAssignmentAssign')),
    assignedMeters: @json(route('meters.massAssignmentGetAssignedMeters')),
    remove: @json(route('meters.massAssignmentRemove')),
  };
  let selectedRequest = null;

  $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' } });

  function escapeHtml(value) {
    return $('<div>').text(value ?? '').html();
  }

  function showAlert(message, type) {
    const $alert = $(`<div class="alert alert-${type === 'error' ? 'danger' : type} alert-dismissible fade show" role="alert">
      ${escapeHtml(message)}<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>`);
    $('#alertContainer').prepend($alert);
    setTimeout(() => $alert.remove(), 5000);
  }

  function failureMessage(xhr, fallback) {
    const response = xhr.responseJSON;
    if (response?.errors) return Object.values(response.errors)[0][0];
    return response?.message || fallback;
  }

  function showProgress(assignedCount, quantity) {
    const remainingCount = Math.max(0, quantity - assignedCount);
    const percentage = quantity > 0 ? Math.round(assignedCount / quantity * 100) : 0;
    const $item = $(`.kwh-request-item[data-request-id="${selectedRequest.id}"]`);

    selectedRequest.assigned = assignedCount;
    $item.attr('data-assigned', assignedCount);
    $item.find('.request-progress').text(`${assignedCount}/${quantity}`);
    $item.find('.request-remaining').text(remainingCount);
    $('#progressBar').css('width', percentage + '%');
    $('#progressText').text(`${assignedCount}/${quantity}`);
    $('#selectedRequestInfo').html(`<strong>${escapeHtml(selectedRequest.controlNo)}</strong><br>
      Requested by: ${escapeHtml(selectedRequest.requestedBy)}<br>
      Meter type: ${escapeHtml(selectedRequest.meterType)}<br>
      Remaining: <span class="text-danger fw-bold">${remainingCount}</span> meter(s)`);
  }

  function loadAssignedMeters() {
    $.get(routes.assignedMeters, { kwh_meter_request_id: selectedRequest.id })
      .done((response) => {
        const rows = response.data.map((meter) => `<tr>
          <td class="fw-bold">${escapeHtml(meter.serial_number)}</td>
          <td class="d-none d-sm-table-cell">${escapeHtml(meter.erc_seal || 'N/A')}</td>
          <td class="d-none d-sm-table-cell">${escapeHtml(meter.leyeco_seal || 'N/A')}</td>
          <td><small class="text-muted">${escapeHtml(meter.assigned_at)}</small></td>
          <td>${meter.is_on_change_meter_request
            ? '<small class="text-muted">On a change meter request</small>'
            : `<button type="button" class="btn btn-sm btn-outline-danger remove-meter" data-assignment-id="${meter.id}" title="Remove"><i class="fas fa-trash"></i></button>`}</td>
        </tr>`);

        $('#assignedMetersList').html(rows.length ? rows.join('') : '<tr><td colspan="5" class="text-center text-muted py-4">No meters assigned yet</td></tr>');
        $('#assignedCount').text(response.data.length);
      })
      .fail(() => showAlert('The assigned meters could not be loaded.', 'error'));
  }

  $('.kwh-request-item').on('click', function () {
    const $item = $(this);
    selectedRequest = {
      id: $item.data('request-id'),
      controlNo: $item.data('control-no'),
      requestedBy: $item.data('requested-by'),
      meterType: $item.data('meter-type'),
      quantity: Number($item.data('quantity')),
      assigned: Number($item.attr('data-assigned')),
    };

    $('.kwh-request-item').removeClass('active');
    $item.addClass('active');
    $('#instructionPanel').addClass('d-none');
    $('#assignmentPanel').removeClass('d-none');
    showProgress(selectedRequest.assigned, selectedRequest.quantity);
    loadAssignedMeters();
    $('#serialScanner').val('').trigger('focus');
  });

  $('#scannerForm').on('submit', function (event) {
    event.preventDefault();
    const serialNumber = $('#serialScanner').val().trim();
    const withdrawnBy = $('#massWithdrawnBy').val();

    if (!serialNumber) return showAlert('Scan or type a serial number.', 'warning');
    if (!withdrawnBy) return showAlert('Choose who is withdrawing the meter.', 'warning');

    $('#scanButton, #serialScanner').prop('disabled', true);

    $.post(routes.assign, { kwh_meter_request_id: selectedRequest.id, serial_number: serialNumber, withdrawn_by: withdrawnBy })
      .done((response) => {
        showAlert(`${response.data.meter_serial}: ${response.message}`, 'success');
        $('#serialScanner').val('');
        showProgress(response.data.assigned_count, response.data.quantity);
        loadAssignedMeters();

        if (response.data.is_complete) {
          showAlert(`${selectedRequest.controlNo} now has all its meters.`, 'success');
        }
      })
      .fail((xhr) => showAlert(failureMessage(xhr, 'The meter could not be assigned.'), 'error'))
      .always(() => {
        $('#scanButton, #serialScanner').prop('disabled', false);
        $('#serialScanner').trigger('focus');
      });
  });

  $(document).on('click', '.remove-meter', function () {
    const assignmentId = $(this).data('assignment-id');

    Swal.fire({
      title: 'Remove this meter?',
      text: 'It will be taken off the request and become available again.',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      confirmButtonText: 'Yes, remove it',
    }).then((result) => {
      if (!result.isConfirmed) return;

      $.ajax({ url: routes.remove, method: 'POST', data: { _method: 'DELETE', assignment_id: assignmentId } })
        .done((response) => {
          showAlert(response.message, 'success');
          showProgress(response.data.assigned_count, response.data.quantity);
          loadAssignedMeters();
        })
        .fail((xhr) => showAlert(failureMessage(xhr, 'The meter could not be removed.'), 'error'));
    });
  });
});
</script>
@endsection
