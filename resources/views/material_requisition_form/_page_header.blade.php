{{--
  Page header shared by the MER pages.
  $icon, $title, optional $subtitle; optional $materialRequisitionForm adds the MER no. and status.
--}}
<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
  <div class="min-w-0">
    <h4 class="ui-form-title mb-1"><i class="fas {{ $icon }} me-2"></i>{{ $title }}</h4>
    @isset($materialRequisitionForm)
      @php($status = $materialRequisitionForm->statusLabel())
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="fw-bold text-danger">MER # {{ $materialRequisitionForm->mer_number }}</span>
        <span class="badge cmd-badge cmd-badge--{{ $status['tone'] }}">{{ $status['label'] }}</span>
      </div>
    @endisset
    @isset($subtitle)
      <small class="text-muted">{{ $subtitle }}</small>
    @endisset
  </div>
  <a class="btn btn-sm btn-outline-secondary" href="{{ route('material-requisition-form.index') }}">
    <i class="fas fa-arrow-left me-1"></i> Back to List
  </a>
</div>
