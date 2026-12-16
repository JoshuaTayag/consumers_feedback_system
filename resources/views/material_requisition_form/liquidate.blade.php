@extends('layouts.app')

@section('content')
<div class="container ui-form-page">
  @include('material_requisition_form._page_header', [
    'icon' => 'fa-clipboard-check',
    'title' => 'Liquidate Material/Equipment Request',
    'materialRequisitionForm' => $materialRequisitionForm,
  ])

  @if ($returnReason = $materialRequisitionForm->returnReason())
    <div class="alert alert-danger mb-3"><strong>Liquidation returned:</strong> {{ $returnReason }}</div>
  @endif

  <div class="card ui-card mb-3">
    <div class="card-header ui-card-header"><i class="fas fa-clipboard-list me-2"></i>Request Summary</div>
    <div class="card-body">
      <div class="row g-3">
        <div class="col-12 col-md-6 col-lg-3">
          <div class="ui-label">Project</div>
          <div>{{ $materialRequisitionForm->project_name }}</div>
        </div>
        <div class="col-12 col-md-6 col-lg-3">
          <div class="ui-label">Address</div>
          <div>{{ collect([$materialRequisitionForm->sitio, $materialRequisitionForm->barangay?->barangay_name, $materialRequisitionForm->municipality?->municipality_name])->filter()->implode(', ') ?: '—' }}</div>
        </div>
        <div class="col-12 col-md-6 col-lg-3">
          <div class="ui-label">Approved By</div>
          <div>{{ $materialRequisitionForm->approved_name ?? '—' }}</div>
        </div>
        <div class="col-12 col-md-6 col-lg-3">
          <div class="ui-label">MRV / SERIV</div>
          <div>{{ $materialRequisitionForm->references->map(fn ($reference) => $reference->type.'# '.$reference->type_number)->implode(', ') ?: '—' }}</div>
        </div>
        <div class="col-12">
          <div class="ui-label">Request Remarks</div>
          <div>{{ $materialRequisitionForm->remarks ?: '—' }}</div>
        </div>
      </div>
    </div>
  </div>

  <form action="{{ route('mrfLiquidationCreate', $materialRequisitionForm) }}" method="POST" enctype="multipart/form-data" id="liquidationForm">
    @csrf
    @method('PUT')

    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-boxes me-2"></i>Items Used</div>
      <div class="card-body">
        @php($usedQuantityErrors = collect($errors->get('used_quantity*'))->flatten()->unique())
        @if ($usedQuantityErrors->isNotEmpty())
          <div class="alert alert-danger py-2">
            @foreach ($usedQuantityErrors as $usedQuantityError)
              <div>{{ $usedQuantityError }}</div>
            @endforeach
          </div>
        @endif
        <div class="table-responsive">
          <table class="table table-sm table-bordered align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>NEA Code</th>
                <th>Description</th>
                <th class="d-none d-md-table-cell">Unit</th>
                <th class="text-end text-nowrap">Qty Requested</th>
                <th class="text-nowrap" style="width: 9rem;">Qty Used <span class="text-danger">*</span></th>
              </tr>
            </thead>
            <tbody>
              @foreach ($materialRequisitionForm->items as $requisitionItem)
                <tr>
                  <td class="text-nowrap">{{ $requisitionItem->nea_code }}</td>
                  <td>{{ $requisitionItem->item?->description }}</td>
                  <td class="d-none d-md-table-cell">{{ $requisitionItem->item?->unit_name }}</td>
                  <td class="text-end">{{ $requisitionItem->quantity }}</td>
                  <td>
                    <input type="number" class="form-control form-control-sm @error('used_quantity.'.$requisitionItem->id) is-invalid @enderror"
                           name="used_quantity[{{ $requisitionItem->id }}]" min="0" max="{{ $requisitionItem->quantity }}" step="1"
                           value="{{ old('used_quantity.'.$requisitionItem->id, $requisitionItem->liquidation_quantity) }}" required>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-hard-hat me-2"></i>Work Done</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6 col-lg-3">
            <label for="date_acted" class="form-label ui-label">Date Acted <span class="text-danger">*</span></label>
            <input type="date" class="form-control @error('date_acted') is-invalid @enderror" id="date_acted" name="date_acted" value="{{ old('date_acted') }}" required>
            @error('date_acted')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <label for="date_finished" class="form-label ui-label">Date Finished <span class="text-danger">*</span></label>
            <input type="date" class="form-control @error('date_finished') is-invalid @enderror" id="date_finished" name="date_finished" value="{{ old('date_finished') }}" required>
            @error('date_finished')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <label for="lineman" class="form-label ui-label">Lineman/s <span class="text-danger">*</span></label>
            <input type="text" class="form-control @error('lineman') is-invalid @enderror" id="lineman" name="lineman" maxlength="255" value="{{ old('lineman') }}" required>
            @error('lineman')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <label for="image_path" class="form-label ui-label">Photos After (max {{ \App\Http\Requests\MaterialRequisitionForm\MaterialRequisitionFormRequest::MAX_IMAGES }}) <span class="text-danger">*</span></label>
            <input type="file" class="form-control @error('image_path') is-invalid @enderror @error('image_path.*') is-invalid @enderror" id="image_path" name="image_path[]" accept="image/*" multiple required>
            @error('image_path')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @error('image_path.*')<div class="invalid-feedback">{{ $message }}</div>@enderror
          </div>
          <div class="col-12">
            <label for="remarks" class="form-label ui-label">Remarks</label>
            <textarea class="form-control" name="remarks" id="remarks" rows="2" maxlength="1000">{{ old('remarks') }}</textarea>
          </div>
        </div>
      </div>
    </div>

    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-undo-alt me-2"></i>Returned &amp; Salvaged Materials</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-lg-6">
            <label for="mcrt_no" class="form-label ui-label">MCRT No.</label>
            <select id="mcrt_no" class="form-select @error('mcrt_no') is-invalid @enderror" name="mcrt_no" data-details-url="{{ url('fetch-mcrt') }}" data-details-target="#mcrt_details">
              <option value="">None</option>
              @foreach ($mcrtNumbers as $mcrtNumber)
                <option value="{{ $mcrtNumber }}" @selected(old('mcrt_no') == $mcrtNumber)>{{ $mcrtNumber }}</option>
              @endforeach
            </select>
            @error('mcrt_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div id="mcrt_details" class="mt-2"></div>
          </div>
          <div class="col-12 col-lg-6">
            <label for="mst_no" class="form-label ui-label">MST No.</label>
            <select id="mst_no" class="form-select @error('mst_no') is-invalid @enderror" name="mst_no" data-details-url="{{ url('fetch-mst') }}" data-details-target="#mst_details">
              <option value="">None</option>
              @foreach ($mstNumbers as $mstNumber)
                <option value="{{ $mstNumber }}" @selected(old('mst_no') == $mstNumber)>{{ $mstNumber }}</option>
              @endforeach
            </select>
            @error('mst_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div id="mst_details" class="mt-2"></div>
          </div>
        </div>
      </div>
    </div>

    <div class="ui-form-actions d-grid d-md-flex justify-content-md-end gap-2 mb-4">
      <button type="submit" class="btn ui-btn-cta"><i class="fa fa-check me-1"></i> Submit Liquidation</button>
    </div>
  </form>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
  <link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
  @include('material_requisition_form._styles')
@endsection

@section('script')
<script>
$(function () {
  const escapeHtml = function (text) { return $('<div>').text(text ?? '').html(); };

  const renderDocument = function (document) {
    const itemRows = document.items.length
      ? document.items.map(function (documentItem) {
          return '<tr><td class="text-nowrap">' + escapeHtml(documentItem.code) + '</td><td>' + escapeHtml(documentItem.description) + '</td><td class="text-end">' + documentItem.quantity + '</td></tr>';
        }).join('')
      : '<tr><td colspan="3" class="text-center text-muted">No items.</td></tr>';

    return '<div class="border rounded p-3 h-100">'
      + '<div class="row g-2 mb-2 small">'
      + '<div class="col-6"><span class="text-muted">Date:</span> ' + escapeHtml(document.date) + '</div>'
      + '<div class="col-6"><span class="text-muted">Returned By:</span> ' + escapeHtml(document.returned_by) + '</div>'
      + '<div class="col-12"><span class="text-muted">Note:</span> ' + escapeHtml(document.note) + '</div>'
      + '</div>'
      + '<div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead class="table-light"><tr><th>NEA Code</th><th>Description</th><th class="text-end">Qty</th></tr></thead><tbody>'
      + itemRows + '</tbody></table></div></div>';
  };

  $('#mcrt_no, #mst_no').on('change', function () {
    const target = $($(this).data('details-target'));
    if (!this.value) {
      target.empty();
      return;
    }
    $.getJSON($(this).data('details-url') + '/' + encodeURIComponent(this.value))
      .done(function (document) { target.html(renderDocument(document)); })
      .fail(function () { target.html('<div class="alert alert-warning py-2 mb-0">Details not found in Prism.</div>'); });
  }).trigger('change');

  $('#liquidationForm').on('submit', function (event) {
    const liquidationForm = this;
    if (liquidationForm.dataset.confirmed) {
      return;
    }
    event.preventDefault();
    Swal.fire({
      title: 'Submit liquidation?',
      text: 'It will be sent to the liquidation approvers.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, submit'
    }).then(function (result) {
      if (result.isConfirmed) {
        liquidationForm.dataset.confirmed = '1';
        liquidationForm.submit();
      }
    });
  });
});
</script>
@endsection
