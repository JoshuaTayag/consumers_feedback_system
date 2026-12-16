@extends('layouts.app')

@section('content')
@php($dateTimeOf = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('M d, Y h:i A') : '')
<div class="container ui-form-page">
  @include('material_requisition_form._page_header', [
    'icon' => 'fa-dolly',
    'title' => $canEdit ? 'Edit Material/Equipment Request' : 'Material/Equipment Request',
    'materialRequisitionForm' => $materialRequisitionForm,
  ])

  @if ($returnReason = $materialRequisitionForm->returnReason())
    <div class="alert alert-danger mb-3">
      <strong>{{ $materialRequisitionForm->status == \App\Models\MaterialRequisitionForm::STATUS_DISAPPROVED ? 'Disapproved' : 'Liquidation returned' }}:</strong> {{ $returnReason }}
    </div>
  @endif

  <div class="d-flex flex-wrap gap-2 mb-3">
    @can('liquidate', $materialRequisitionForm)
      <a class="btn btn-sm ui-btn-cta" href="{{ route('mrfLiquidate', $materialRequisitionForm) }}"><i class="fa fa-pencil-alt me-1"></i> Liquidate</a>
    @endcan
    @if ($materialRequisitionForm->hasLiquidation())
      <a class="btn btn-sm btn-info" href="{{ route('mrfLiquidationApprovalView', $materialRequisitionForm) }}"><i class="fa fa-eye me-1"></i> View Liquidation</a>
    @endif
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('mrfPrintPdf', $materialRequisitionForm) }}" target="_blank"><i class="fa fa-print me-1"></i> Print</a>
  </div>

  @unless ($materialRequisitionForm->isWaitingForApproval())
    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-cogs me-2"></i>Approval &amp; CETD Processing</div>
      <div class="card-body">
        <div class="row g-3">
          <div class="col-12 col-md-6 col-lg-3">
            <div class="ui-label">Approved By</div>
            <div>{{ $materialRequisitionForm->approved_name ?? '—' }}</div>
            <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->approved_by) }}</small>
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <div class="ui-label">Request Type</div>
            <div>{{ $materialRequisitionForm->requestTypeName() ?? 'Not set yet' }}</div>
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <div class="ui-label">WO No.</div>
            <div>{{ $materialRequisitionForm->with_wo ?: 'None' }}</div>
          </div>
          <div class="col-12 col-md-6 col-lg-3">
            <div class="ui-label">MRV / SERIV</div>
            @forelse ($materialRequisitionForm->references as $reference)
              <div>{{ $reference->type }}# {{ $reference->type_number }}</div>
            @empty
              <div>None yet</div>
            @endforelse
          </div>
          <div class="col-12">
            <div class="ui-label">CETD Remarks</div>
            <div>{{ $materialRequisitionForm->cetd_remarks ?: '—' }}</div>
          </div>
          @if ($materialRequisitionForm->confirmed_by)
            <div class="col-12 col-md-6">
              <div class="ui-label">Liquidation Confirmed By</div>
              <div>{{ $materialRequisitionForm->confirmer?->name }} <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->confirmed_date) }}</small></div>
            </div>
          @endif
          @if ($materialRequisitionForm->audit_by)
            <div class="col-12 col-md-6">
              <div class="ui-label">Liquidation Approved By</div>
              <div>{{ $materialRequisitionForm->auditor?->name }} <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->audited_date) }}</small></div>
            </div>
          @endif
        </div>
      </div>
    </div>
  @endunless

  <form id="materialRequisitionFormEditForm" action="{{ route('material-requisition-form.update', $materialRequisitionForm) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('material_requisition_form._form', [
      'isEditable' => $canEdit,
      'requisitionItems' => $materialRequisitionForm->items,
    ])
  </form>

  @if ($materialRequisitionForm->images->isNotEmpty())
    <div class="card ui-card mb-3">
      <div class="card-header ui-card-header"><i class="fas fa-images me-2"></i>Photos</div>
      <div class="card-body">
        <div class="row g-3">
          @foreach ([\App\Models\MaterialRequisitionForm::IMAGE_BEFORE => 'Before', \App\Models\MaterialRequisitionForm::IMAGE_AFTER => 'After'] as $imageType => $imageLabel)
            @php($typedImages = $materialRequisitionForm->images->where('type', $imageType))
            @if ($typedImages->isNotEmpty())
              <div class="col-12 col-lg-6">
                <div class="ui-label mb-2">{{ $imageLabel }}</div>
                <div class="d-flex flex-wrap gap-2">
                  @foreach ($typedImages as $image)
                    <a href="{{ asset($image->image_path) }}" target="_blank"><img src="{{ asset($image->image_path) }}" class="mrf-image rounded border" alt="{{ $imageLabel }} photo"></a>
                  @endforeach
                </div>
              </div>
            @endif
          @endforeach
        </div>
      </div>
    </div>
  @endif

  @if ($canEdit || $canDelete)
    <div class="ui-form-actions d-flex flex-column-reverse flex-md-row justify-content-between gap-2 mb-4">
      <div>
        @if ($canDelete)
          <form method="POST" action="{{ route('material-requisition-form.destroy', $materialRequisitionForm) }}"
                data-delete-confirmation="MRF" data-record-name="{{ $materialRequisitionForm->mer_number }}" class="d-grid d-md-block">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-outline-danger"><i class="fa fa-trash me-1"></i> Delete Request</button>
          </form>
        @endif
      </div>
      @if ($canEdit)
        <button type="submit" form="materialRequisitionFormEditForm" class="btn ui-btn-cta"><i class="fa fa-save me-1"></i> Save Changes</button>
      @endif
    </div>
  @endif
</div>
@endsection

@section('script')
  @include('material_requisition_form._form_scripts', ['isEditable' => $canEdit])
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
  <link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
  @include('material_requisition_form._styles')
@endsection
