@extends('layouts.app')

@section('style')
<style>
  .meter-stat-card .stat-value { font-size: 2rem; font-weight: 700; line-height: 1.1; }
  .meter-actions { display: flex; flex-wrap: wrap; gap: .25rem; justify-content: center; }
  .meter-actions form { display: inline; }
  .live-check { font-size: .85rem; min-height: 1.1rem; }
  .live-check.is-ok { color: #198754; }
  .live-check.is-taken { color: #dc3545; }
</style>
@endsection

@section('content')
@php
  $canCreate = auth()->user()->can('kwh-meter-create');
  $canEdit = auth()->user()->can('kwh-meter-edit');
  $canDelete = auth()->user()->can('kwh-meter-delete');
  $canAssign = auth()->user()->can('kwh-meter-assign');
@endphp
<div class="container-fluid px-2 px-md-4">
  {{-- Stock summary --}}
  <div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
      <div class="card border-success shadow-sm h-100 meter-stat-card">
        <div class="card-body bg-success bg-opacity-10">
          <div class="text-success small fw-semibold text-uppercase">Available to promise</div>
          <div class="stat-value text-success">{{ number_format($summary['available']) }}</div>
          <hr class="my-2">
          <div class="d-flex justify-content-between small"><span>In stock</span><strong>{{ number_format($summary['in_stock']) }}</strong></div>
          <div class="d-flex justify-content-between small"><span>Assigned</span><strong>{{ number_format($summary['assigned']) }}</strong></div>
          <div class="d-flex justify-content-between small"><span>Meter types</span><strong>{{ number_format($summary['meter_type_count']) }}</strong></div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card border-warning shadow-sm h-100 meter-stat-card">
        <div class="card-body bg-warning bg-opacity-10">
          <div class="text-warning small fw-semibold text-uppercase">Reserved</div>
          <div class="stat-value text-warning">{{ number_format($summary['reserved']) }}</div>
          <hr class="my-2">
          <div class="small text-muted">Meters still owed to approved or waiting kWh meter requests.</div>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-4">
      <div class="card border-primary shadow-sm h-100 meter-stat-card">
        <div class="card-body bg-primary bg-opacity-10">
          <div class="text-primary small fw-semibold text-uppercase">Total meters</div>
          <div class="stat-value text-primary">{{ number_format($summary['total_meters']) }}</div>
          <hr class="my-2">
          <div class="progress mb-2" style="height: 10px;" role="img" aria-label="Available and reserved share of all meters">
            <div class="progress-bar bg-success" style="width: {{ min(100, $summary['available_percentage']) }}%"></div>
            <div class="progress-bar bg-warning" style="width: {{ min(100, $summary['reserved_percentage']) }}%"></div>
          </div>
          <div class="d-flex justify-content-between small">
            <span class="text-success">{{ $summary['available_percentage'] }}% available</span>
            <span class="text-warning">{{ $summary['reserved_percentage'] }}% reserved</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm">
    <div class="card-header bg-primary text-white">
      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <h4 class="mb-0"><i class="fas fa-tachometer-alt"></i> kWh Meter Inventory</h4>
        <div class="d-flex flex-wrap gap-2">
          @if ($canAssign)
            <a class="btn btn-light btn-sm" href="{{ route('meters.massAssignmentIndex') }}"><i class="fas fa-tasks"></i> Mass Assignment</a>
          @endif
          @if ($canCreate)
            <button type="button" class="btn btn-success btn-sm" onclick="openMeterModal()"><i class="fas fa-plus"></i> Add Meter</button>
          @endif
        </div>
      </div>
    </div>

    <div class="card-body">
      <form method="GET" action="{{ route('meters.index') }}" class="row g-2 mb-3">
        <div class="col-12 col-md-7 col-lg-6">
          <div class="input-group">
            <span class="input-group-text"><i class="fas fa-search"></i></span>
            <input type="text" class="form-control" name="search" value="{{ $searchTerm }}"
                   placeholder="Serial, seal, control or account no., brand or code">
            <button class="btn btn-outline-secondary" type="submit">Search</button>
          </div>
        </div>
        <div class="col-8 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All meters</option>
            <option value="available" @selected($statusFilter === 'available')>Available</option>
            <option value="assigned" @selected($statusFilter === 'assigned')>Assigned</option>
            <option value="unavailable" @selected($statusFilter === 'unavailable')>Unavailable</option>
          </select>
        </div>
        @if ($searchTerm !== '' || $statusFilter !== '')
          <div class="col-4 col-md-2">
            <a href="{{ route('meters.index') }}" class="btn btn-outline-danger w-100"><i class="fas fa-times"></i> Clear</a>
          </div>
        @endif
      </form>

      @if ($searchTerm !== '' || $statusFilter !== '')
        <p class="text-muted small mb-2">
          {{ $meters->total() }} {{ Str::plural('result', $meters->total()) }}
          @if ($searchTerm !== '') for "<em>{{ $searchTerm }}</em>" @endif
          @if ($statusFilter !== '') &middot; {{ ucfirst($statusFilter) }} meters @endif
        </p>
      @endif

      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-dark">
            <tr>
              <th>Meter Type</th>
              <th>Status</th>
              <th>Serial No.</th>
              <th class="d-none d-lg-table-cell">L5 Seal</th>
              <th class="d-none d-lg-table-cell">ERC Seal</th>
              <th class="d-none d-md-table-cell">Transaction</th>
              <th>Control No.</th>
              <th class="d-none d-md-table-cell">Account No.</th>
              <th class="d-none d-xl-table-cell">Added</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($meters as $meter)
              @php($status = $meter->statusLabel())
              <tr>
                <td><span class="badge bg-{{ $status['tone'] }} {{ $status['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $meter->meterType->meter_code ?? 'N/A' }}</span></td>
                <td><small class="text-{{ $status['tone'] }}">{{ $status['label'] }}</small></td>
                <td class="fw-bold">{{ $meter->serial_number }}</td>
                <td class="d-none d-lg-table-cell">{{ $meter->leyeco_seal_number }}</td>
                <td class="d-none d-lg-table-cell">{{ $meter->erc_seal_number }}</td>
                <td class="d-none d-md-table-cell"><span class="badge bg-secondary">{{ $meter->control_type ?: 'N/A' }}</span></td>
                <td>
                  @if ($meter->changeMeterRequest && $meter->control_type === \App\Models\Meter::CONTROL_TYPE_CHANGE_METER)
                    <a class="text-decoration-none" href="{{ route('viewCM', $meter->changeMeterRequest->id) }}">{{ $meter->control_no }}</a>
                  @elseif ($meter->kwhMeterRequest)
                    <a class="text-decoration-none" href="{{ route('kwh-meter-request.show', $meter->kwhMeterRequest->id) }}">{{ $meter->control_no ?: $meter->kwhMeterRequest->control_no }}</a>
                  @else
                    <code>{{ $meter->control_no ?: '-' }}</code>
                  @endif
                </td>
                <td class="d-none d-md-table-cell text-muted">{{ $meter->account_number ?: 'N/A' }}</td>
                <td class="d-none d-xl-table-cell"><small class="text-muted">{{ $meter->created_at?->format('M d, Y') }}</small></td>
                <td>
                  <div class="meter-actions">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('meters.show', $meter) }}" title="View"><i class="fas fa-eye"></i></a>
                    @if ($canEdit && $meter->isAvailable())
                      <button type="button" class="btn btn-sm btn-outline-warning" onclick="openMeterModal({{ $meter->id }})" title="Edit"><i class="fas fa-edit"></i></button>
                    @endif
                    @if ($canAssign && $meter->isAvailable())
                      <button type="button" class="btn btn-sm btn-outline-success" onclick="openAssignModal({{ $meter->id }})" data-serial="{{ $meter->serial_number }}" data-type="{{ $meter->meterType->meter_code ?? '' }}" title="Assign"><i class="fas fa-link"></i></button>
                    @endif
                    @if ($canAssign && $meter->isAssigned())
                      <button type="button" class="btn btn-sm btn-outline-secondary" onclick="returnMeter({{ $meter->id }})" data-serial="{{ $meter->serial_number }}" title="Return"><i class="fas fa-undo"></i></button>
                    @endif
                    <button type="button" class="btn btn-sm btn-outline-info" onclick="showAuditLogs({{ $meter->id }})" title="Change history"><i class="fas fa-history"></i></button>
                    @if ($canDelete && $meter->isAvailable())
                      <form method="POST" action="{{ route('meters.destroy', $meter) }}" data-delete-confirmation="Meter" data-record-name="{{ $meter->serial_number }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                      </form>
                    @endif
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="10" class="text-center py-4 text-muted">
                  <i class="fas fa-inbox fa-2x mb-2 d-block"></i>No meters found.
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>

      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <small class="text-muted">Showing {{ $meters->firstItem() ?? 0 }} to {{ $meters->lastItem() ?? 0 }} of {{ $meters->total() }}</small>
        {{ $meters->links() }}
      </div>
    </div>
  </div>
</div>

{{-- Add / edit meter --}}
@if ($canCreate || $canEdit)
<div class="modal fade" id="meterModal" tabindex="-1" aria-labelledby="meterModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="meterModalLabel">Add Meter</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <form id="meterForm" novalidate>
          <input type="hidden" id="meterId">
          <div class="mb-3">
            <label for="meterTypeId" class="form-label">Meter Type *</label>
            <select class="form-select" id="meterTypeId" name="meter_type_id" required>
              <option value="">Select meter type</option>
              @foreach ($meterTypes as $meterType)
                <option value="{{ $meterType->id }}" data-description="{{ $meterType->meter_brand }} - {{ $meterType->meter_code }} - {{ $meterType->meter_description }}">{{ $meterType->meter_brand }} ({{ $meterType->meter_code }})</option>
              @endforeach
            </select>
            <small class="text-muted" id="meterTypeDescription"></small>
            <div class="invalid-feedback" data-error-for="meter_type_id"></div>
          </div>
          <div class="mb-3">
            <label for="serialNumber" class="form-label">Serial Number *</label>
            <input type="text" class="form-control" id="serialNumber" name="serial_number" data-check-url="{{ route('meters.validate-serial') }}" required>
            <div class="invalid-feedback" data-error-for="serial_number"></div>
            <div class="live-check" data-check-for="serial_number"></div>
          </div>
          <div class="mb-3">
            <label for="ercSealNumber" class="form-label"><img src="{{ asset('images/erc_logo.png') }}" alt="" width="16" height="16"> ERC Seal Number *</label>
            <input type="text" class="form-control" id="ercSealNumber" name="erc_seal_number" data-check-url="{{ route('meters.validate-erc-seal') }}" required>
            <div class="invalid-feedback" data-error-for="erc_seal_number"></div>
            <div class="live-check" data-check-for="erc_seal_number"></div>
          </div>
          <div class="mb-1">
            <label for="leyecoSealNumber" class="form-label"><img src="{{ asset('images/logo.png') }}" alt="" width="16" height="16"> LEYECO V Seal Number *</label>
            <input type="text" class="form-control" id="leyecoSealNumber" name="leyeco_seal_number" data-check-url="{{ route('meters.validate-leyeco-seal') }}" required>
            <div class="invalid-feedback" data-error-for="leyeco_seal_number"></div>
            <div class="live-check" data-check-for="leyeco_seal_number"></div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="saveMeterButton" onclick="saveMeter()"><i class="fas fa-save"></i> Save</button>
      </div>
    </div>
  </div>
</div>
@endif

{{-- Assign meter --}}
@if ($canAssign)
<div class="modal fade" id="assignModal" tabindex="-1" aria-labelledby="assignModalLabel" aria-hidden="true" data-bs-backdrop="static">
  <div class="modal-dialog modal-dialog-scrollable modal-fullscreen-sm-down">
    <div class="modal-content">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="assignModalLabel">Assign Meter</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <div class="alert alert-light border py-2" id="assignMeterInfo"></div>
        <form id="assignForm" novalidate>
          <input type="hidden" id="assignMeterId">
          <div class="mb-3">
            <label for="assignControlType" class="form-label">Transaction Type *</label>
            <select class="form-select" id="assignControlType" name="control_type" required>
              <option value="">Select transaction type</option>
              @foreach ($transactionTypes as $transactionType)
                <option value="{{ $transactionType }}">{{ $transactionType }}</option>
              @endforeach
            </select>
            <div class="invalid-feedback" data-error-for="control_type"></div>
          </div>

          <div class="mb-3 d-none" id="changeMeterRequestField">
            <label for="assignChangeMeterRequest" class="form-label">Change Meter Request *</label>
            <select class="form-select" id="assignChangeMeterRequest"></select>
            <small class="text-muted">Pending requests for this meter type that still need a meter.</small>
          </div>
          <div class="mb-3 d-none" id="kwhMeterRequestField">
            <label for="assignKwhMeterRequest" class="form-label">kWh Meter Request *</label>
            <select class="form-select" id="assignKwhMeterRequest"></select>
            <small class="text-muted">Approved requests for this meter type that still need meters.</small>
          </div>
          <div class="mb-3 d-none" id="newConnectionField">
            <label for="assignNewConnectionControlNo" class="form-label">Control Number *</label>
            <input type="text" class="form-control" id="assignNewConnectionControlNo">
            <div class="live-check" id="controlNumberCheck"></div>
          </div>
          <div class="invalid-feedback d-block mb-2" data-error-for="control_no"></div>

          <div class="mb-3 d-none" id="accountNumberField">
            <label for="assignAccountNumber" class="form-label">Account Number</label>
            <input type="text" class="form-control" id="assignAccountNumber" name="account_number">
            <small class="text-muted d-none" id="accountNumberHint">Filled in from the change meter request.</small>
            <div class="invalid-feedback" data-error-for="account_number"></div>
          </div>

          <div class="mb-3">
            <label for="assignWithdrawnBy" class="form-label">Withdrawn By *</label>
            <select class="form-select" id="assignWithdrawnBy" name="withdrawn_by" required>
              <option value="">Select person</option>
              @foreach ($withdrawers as $withdrawer)
                <option value="{{ $withdrawer->id }}">{{ $withdrawer->name }}</option>
              @endforeach
            </select>
            <div class="invalid-feedback" data-error-for="withdrawn_by"></div>
          </div>
          <div class="mb-1">
            <label for="assignSerivNumber" class="form-label">SERIV Number *</label>
            <select class="form-select" id="assignSerivNumber" name="seriv_number" required>
              <option value="">Select SERIV number</option>
              @foreach ($serivNumbers as $serivNumber)
                <option value="{{ $serivNumber }}">{{ $serivNumber }}</option>
              @endforeach
            </select>
            @if ($serivNumbers->isEmpty())
              <small class="text-danger">No approved SERIV numbers could be loaded from Prism.</small>
            @endif
            <div class="invalid-feedback" data-error-for="seriv_number"></div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-success" id="assignButton" onclick="assignMeter()"><i class="fas fa-link"></i> Assign</button>
      </div>
    </div>
  </div>
</div>
@endif

{{-- Change history --}}
<div class="modal fade" id="auditLogsModal" tabindex="-1" aria-labelledby="auditLogsModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable modal-fullscreen-md-down">
    <div class="modal-content">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title" id="auditLogsModalLabel"><i class="fas fa-history"></i> Change History</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="auditLogsContent"></div>
    </div>
  </div>
</div>
@endsection

@section('script')
<script>
  const meterRoutes = {
    store: @json(route('meters.store')),
    meter: (meterId) => @json(url('meters')) + '/' + meterId,
    auditLogs: (meterId) => @json(url('meters')) + '/' + meterId + '/audit-logs',
    assign: (meterId) => @json(url('meters')) + '/' + meterId + '/assign',
    returnMeter: (meterId) => @json(url('meters')) + '/' + meterId + '/return',
    changeMeterRequests: @json(route('meters.change-meter-requests')),
    kwhMeterRequests: @json(route('meters.kwh-meter-requests')),
    validateControlNumber: @json(route('meters.validate-control-number')),
  };
  const transactionTypes = {
    changeMeter: @json(\App\Models\Meter::CONTROL_TYPE_CHANGE_METER),
    kwhMeterRequest: @json(\App\Models\Meter::CONTROL_TYPE_KWH_METER_REQUEST),
    newConnection: @json(\App\Models\Meter::CONTROL_TYPE_NEW_CONNECTION),
  };

  $.ajaxSetup({ headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content'), 'Accept': 'application/json' } });

  function escapeHtml(value) {
    return $('<div>').text(value ?? '').html();
  }

  function clearFormErrors($form) {
    $form.find('.is-invalid').removeClass('is-invalid');
    $form.find('[data-error-for]').text('');
  }

  function showFormErrors($form, errors) {
    Object.entries(errors || {}).forEach(([field, messages]) => {
      $form.find(`[name="${field}"]`).addClass('is-invalid');
      $form.find(`[data-error-for="${field}"]`).text(messages[0]);
    });
  }

  function failureMessage(xhr, fallback) {
    return xhr.responseJSON?.message || fallback;
  }

  // ---- Add / edit -------------------------------------------------------
  function showMeterTypeDescription() {
    $('#meterTypeDescription').text($('#meterTypeId option:selected').data('description') || '');
  }

  function openMeterModal(meterId = null) {
    const $form = $('#meterForm');
    $form[0].reset();
    clearFormErrors($form);
    $('.live-check').text('').removeClass('is-ok is-taken');
    $('#meterId').val(meterId || '');
    $('#meterModalLabel').text(meterId ? 'Edit Meter' : 'Add Meter');
    showMeterTypeDescription();

    if (!meterId) {
      $('#meterModal').modal('show');
      return;
    }

    $.get(meterRoutes.meter(meterId))
      .done((response) => {
        const meter = response.data;
        $('#meterTypeId').val(meter.meter_type_id);
        $('#serialNumber').val(meter.serial_number);
        $('#ercSealNumber').val(meter.erc_seal_number);
        $('#leyecoSealNumber').val(meter.leyeco_seal_number);
        showMeterTypeDescription();
        $('#meterModal').modal('show');
      })
      .fail((xhr) => Swal.fire('Error', failureMessage(xhr, 'The meter could not be loaded.'), 'error'));
  }

  function saveMeter() {
    const $form = $('#meterForm');
    const meterId = $('#meterId').val();
    const $button = $('#saveMeterButton').prop('disabled', true);
    clearFormErrors($form);

    $.ajax({
      url: meterId ? meterRoutes.meter(meterId) : meterRoutes.store,
      method: 'POST',
      data: $form.serialize() + (meterId ? '&_method=PUT' : ''),
    })
      .done((response) => {
        $('#meterModal').modal('hide');
        Swal.fire({ icon: 'success', title: response.message, timer: 1500, showConfirmButton: false })
          .then(() => window.location.reload());
      })
      .fail((xhr) => {
        if (xhr.status === 422 && xhr.responseJSON?.errors) {
          showFormErrors($form, xhr.responseJSON.errors);
        } else {
          Swal.fire('Error', failureMessage(xhr, 'The meter could not be saved.'), 'error');
        }
      })
      .always(() => $button.prop('disabled', false));
  }

  // Live "already exists" check on the serial and seal numbers
  $(document).on('blur', '#meterForm input[data-check-url]', function () {
    const $input = $(this);
    const fieldName = $input.attr('name');
    const $message = $(`[data-check-for="${fieldName}"]`);
    const value = $input.val().trim();

    if (!value) {
      $message.text('').removeClass('is-ok is-taken');
      return;
    }

    $.post($input.data('check-url'), { [fieldName]: value, meter_id: $('#meterId').val() || null })
      .done((response) => {
        $message.text(response.message).toggleClass('is-ok', response.valid).toggleClass('is-taken', !response.valid);
      });
  });

  $(document).on('change', '#meterTypeId', showMeterTypeDescription);

  // ---- Assign -----------------------------------------------------------
  function openAssignModal(meterId) {
    const $trigger = $(`button[onclick="openAssignModal(${meterId})"]`);
    const $form = $('#assignForm');
    $form[0].reset();
    clearFormErrors($form);
    $('#assignMeterId').val(meterId);
    $('#assignMeterInfo').html(`<strong>Serial No.:</strong> ${escapeHtml($trigger.data('serial'))} &middot; <strong>Type:</strong> ${escapeHtml($trigger.data('type'))}`);
    showTransactionFields('');
    $('#assignModal').modal('show');
  }

  function showTransactionFields(controlType) {
    $('#changeMeterRequestField').toggleClass('d-none', controlType !== transactionTypes.changeMeter);
    $('#kwhMeterRequestField').toggleClass('d-none', controlType !== transactionTypes.kwhMeterRequest);
    $('#newConnectionField').toggleClass('d-none', controlType !== transactionTypes.newConnection);
    $('#accountNumberField').toggleClass('d-none', controlType === '' || controlType === transactionTypes.kwhMeterRequest);
    $('#accountNumberHint').toggleClass('d-none', controlType !== transactionTypes.changeMeter);
    $('#assignAccountNumber').val('').prop('readonly', controlType === transactionTypes.changeMeter);
    $('#controlNumberCheck').text('').removeClass('is-ok is-taken');
  }

  function loadOptions($select, url, placeholder, toOption) {
    $select.html('<option value="">Loading...</option>');

    $.get(url, { meter_id: $('#assignMeterId').val() })
      .done((response) => {
        const options = response.data.map(toOption);
        $select.html(`<option value="">${options.length ? placeholder : 'Nothing to assign for this meter type'}</option>` + options.join(''));
      })
      .fail(() => $select.html('<option value="">The list could not be loaded</option>'));
  }

  $(document).on('change', '#assignControlType', function () {
    const controlType = $(this).val();
    showTransactionFields(controlType);

    if (controlType === transactionTypes.changeMeter) {
      loadOptions($('#assignChangeMeterRequest'), meterRoutes.changeMeterRequests, 'Select change meter request',
        (request) => `<option value="${escapeHtml(request.control_no)}" data-account="${escapeHtml(request.account_number)}">${escapeHtml(request.label)}</option>`);
    } else if (controlType === transactionTypes.kwhMeterRequest) {
      loadOptions($('#assignKwhMeterRequest'), meterRoutes.kwhMeterRequests, 'Select kWh meter request',
        (request) => `<option value="${request.id}">${escapeHtml(request.label)}</option>`);
    }
  });

  $(document).on('change', '#assignChangeMeterRequest', function () {
    $('#assignAccountNumber').val($(this).find('option:selected').data('account') || '');
  });

  $(document).on('blur', '#assignNewConnectionControlNo', function () {
    const controlNo = $(this).val().trim();
    const $message = $('#controlNumberCheck');

    if (!controlNo) {
      $message.text('').removeClass('is-ok is-taken');
      return;
    }

    $.post(meterRoutes.validateControlNumber, { control_no: controlNo, meter_id: $('#assignMeterId').val() })
      .done((response) => $message.text(response.message).toggleClass('is-ok', response.valid).toggleClass('is-taken', !response.valid));
  });

  function selectedControlNumber(controlType) {
    if (controlType === transactionTypes.changeMeter) return $('#assignChangeMeterRequest').val();
    if (controlType === transactionTypes.kwhMeterRequest) return $('#assignKwhMeterRequest').val();
    if (controlType === transactionTypes.newConnection) return $('#assignNewConnectionControlNo').val().trim();
    return '';
  }

  function assignMeter() {
    const $form = $('#assignForm');
    const controlType = $('#assignControlType').val();
    const $button = $('#assignButton').prop('disabled', true);
    clearFormErrors($form);

    $.ajax({
      url: meterRoutes.assign($('#assignMeterId').val()),
      method: 'POST',
      data: {
        _method: 'PUT',
        control_type: controlType,
        control_no: selectedControlNumber(controlType),
        account_number: $('#assignAccountNumber').val(),
        withdrawn_by: $('#assignWithdrawnBy').val(),
        seriv_number: $('#assignSerivNumber').val(),
      },
    })
      .done((response) => {
        $('#assignModal').modal('hide');
        Swal.fire({ icon: 'success', title: response.message, timer: 1500, showConfirmButton: false })
          .then(() => window.location.reload());
      })
      .fail((xhr) => {
        if (xhr.status === 422 && xhr.responseJSON?.errors) {
          showFormErrors($form, xhr.responseJSON.errors);
        } else {
          Swal.fire('Not assigned', failureMessage(xhr, 'The meter could not be assigned.'), 'error');
        }
      })
      .always(() => $button.prop('disabled', false));
  }

  // ---- Return -----------------------------------------------------------
  function returnMeter(meterId) {
    const serialNumber = $(`button[onclick="returnMeter(${meterId})"]`).data('serial');

    Swal.fire({
      title: 'Return this meter?',
      text: `Meter ${serialNumber} will be taken off its transaction and become available again.`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, return it',
    }).then((result) => {
      if (!result.isConfirmed) return;

      $.ajax({ url: meterRoutes.returnMeter(meterId), method: 'POST', data: { _method: 'PUT' } })
        .done((response) => Swal.fire({ icon: 'success', title: response.message, timer: 1500, showConfirmButton: false })
          .then(() => window.location.reload()))
        .fail((xhr) => Swal.fire('Not returned', failureMessage(xhr, 'The meter could not be returned.'), 'error'));
    });
  }

  // ---- Change history ---------------------------------------------------
  function showAuditLogs(meterId) {
    $('#auditLogsContent').html('<div class="text-center py-4"><div class="spinner-border" role="status"></div></div>');
    $('#auditLogsModal').modal('show');

    $.get(meterRoutes.auditLogs(meterId))
      .done((response) => {
        if (!response.data.length) {
          $('#auditLogsContent').html('<div class="alert alert-info mb-0">No changes recorded.</div>');
          return;
        }

        const badgeByEvent = { created: 'bg-success', updated: 'bg-warning text-dark', deleted: 'bg-danger' };
        const rows = response.data.map((audit) => {
          const changes = Object.entries(audit.changes)
            .map(([field, value]) => `<strong>${escapeHtml(field)}:</strong> ${escapeHtml(value)}`)
            .join('<br>') || 'No changes recorded';

          return `<tr>
            <td class="text-nowrap"><small>${escapeHtml(audit.date)}</small></td>
            <td><small>${escapeHtml(audit.user)}</small></td>
            <td><span class="badge ${badgeByEvent[audit.event] || 'bg-secondary'}">${escapeHtml(audit.event.toUpperCase())}</span></td>
            <td><small>${changes}</small></td>
          </tr>`;
        }).join('');

        $('#auditLogsContent').html(`<div class="table-responsive"><table class="table table-striped table-sm">
          <thead class="table-dark"><tr><th>Date</th><th>User</th><th>Event</th><th>Changes</th></tr></thead>
          <tbody>${rows}</tbody></table></div>`);
      })
      .fail(() => $('#auditLogsContent').html('<div class="alert alert-danger mb-0">The change history could not be loaded.</div>'));
  }

  // The meter view page's Edit button links here with ?edit=<id>
  $(function () {
    const meterIdToEdit = new URLSearchParams(window.location.search).get('edit');
    if (meterIdToEdit && typeof openMeterModal === 'function' && $('#meterModal').length) {
      openMeterModal(meterIdToEdit);
    }
  });
</script>
@endsection
