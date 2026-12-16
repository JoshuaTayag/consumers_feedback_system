@extends('layouts.app')

@section('content')
@php($dateTimeOf = fn ($value) => $value ? \Carbon\Carbon::parse($value)->format('M d, Y h:i A') : '')
<div class="container ui-form-page">
  @include('material_requisition_form._page_header', [
    'icon' => 'fa-clipboard-check',
    'title' => 'MRF Liquidation',
    'materialRequisitionForm' => $materialRequisitionForm,
  ])

  <div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm btn-outline-primary" href="{{ route('material-requisition-form.edit', $materialRequisitionForm) }}"><i class="fa fa-file-alt me-1"></i> View Request</a>
    <a class="btn btn-sm btn-outline-secondary" href="{{ route('mrfPrintPdf', $materialRequisitionForm) }}" target="_blank"><i class="fa fa-print me-1"></i> Print</a>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
      <div class="card ui-card h-100">
        <div class="card-header ui-card-header"><i class="fas fa-clipboard-list me-2"></i>Project</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12 col-md-6"><div class="ui-label">Project</div><div>{{ $materialRequisitionForm->project_name }}</div></div>
            <div class="col-12 col-md-6"><div class="ui-label">Area</div><div>{{ $materialRequisitionForm->areaName() ?? '—' }}</div></div>
            <div class="col-12">
              <div class="ui-label">Address</div>
              <div>{{ collect([$materialRequisitionForm->sitio, $materialRequisitionForm->barangay?->barangay_name, $materialRequisitionForm->municipality?->municipality_name])->filter()->implode(', ') ?: '—' }}</div>
            </div>
            <div class="col-12 col-md-6">
              <div class="ui-label">Work Done</div>
              <div>
                {{ $materialRequisitionForm->date_acted ? \Carbon\Carbon::parse($materialRequisitionForm->date_acted)->format('M d, Y') : '—' }}
                – {{ $materialRequisitionForm->date_finished ? \Carbon\Carbon::parse($materialRequisitionForm->date_finished)->format('M d, Y') : '—' }}
              </div>
            </div>
            <div class="col-12 col-md-6"><div class="ui-label">Lineman/s</div><div>{{ $materialRequisitionForm->linemans ?: '—' }}</div></div>
            <div class="col-12"><div class="ui-label">Request Remarks</div><div>{{ $materialRequisitionForm->remarks ?: '—' }}</div></div>
            <div class="col-12"><div class="ui-label">Liquidation Remarks</div><div>{{ $materialRequisitionForm->liquidation_remarks ?: '—' }}</div></div>
          </div>
        </div>
      </div>
    </div>
    <div class="col-12 col-lg-6">
      <div class="card ui-card h-100">
        <div class="card-header ui-card-header"><i class="fas fa-users me-2"></i>People &amp; References</div>
        <div class="card-body">
          <div class="row g-3">
            <div class="col-12 col-md-6">
              <div class="ui-label">Requested By</div>
              <div>{{ $materialRequisitionForm->requested_name }}</div>
              <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->requested_by) }}</small>
            </div>
            <div class="col-12 col-md-6">
              <div class="ui-label">Approved By</div>
              <div>{{ $materialRequisitionForm->approver?->name ?? '—' }}</div>
              <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->approved_by) }}</small>
            </div>
            <div class="col-12 col-md-6">
              <div class="ui-label">Confirmed By</div>
              <div>{{ $materialRequisitionForm->confirmer?->name ?? '—' }}</div>
              <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->confirmed_date) }}</small>
            </div>
            <div class="col-12 col-md-6">
              <div class="ui-label">Audited By</div>
              <div>{{ $materialRequisitionForm->auditor?->name ?? '—' }}</div>
              <small class="text-muted">{{ $dateTimeOf($materialRequisitionForm->audited_date) }}</small>
            </div>
            <div class="col-12 col-md-6">
              <div class="ui-label">MRV / SERIV</div>
              @forelse ($materialRequisitionForm->references as $reference)
                <div>{{ $reference->type }}# {{ $reference->type_number }}</div>
              @empty
                <div>—</div>
              @endforelse
            </div>
            <div class="col-12 col-md-6"><div class="ui-label">WO No.</div><div>{{ $materialRequisitionForm->with_wo ?: '—' }}</div></div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="card ui-card mb-3">
    <div class="card-header ui-card-header"><i class="fas fa-boxes me-2"></i>Requested Items</div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-sm table-bordered align-middle mb-0">
          <thead class="table-light">
            <tr>
              <th>NEA Code</th>
              <th>Description</th>
              <th class="text-end">Cost</th>
              <th class="text-end text-nowrap">Qty Requested</th>
              <th class="text-end text-nowrap">Qty Used</th>
              <th class="text-end text-nowrap">Qty to Return</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($materialRequisitionForm->items as $requisitionItem)
              @php($quantityToReturn = (int) $requisitionItem->quantity - (int) $requisitionItem->liquidation_quantity)
              <tr>
                <td class="text-nowrap">{{ $requisitionItem->nea_code }}</td>
                <td>{{ $requisitionItem->item?->description }}</td>
                <td class="text-end">{{ number_format((float) $requisitionItem->unit_cost, 2) }}</td>
                <td class="text-end">{{ $requisitionItem->quantity }}</td>
                <td class="text-end">{{ $requisitionItem->liquidation_quantity ?? '—' }}</td>
                <td class="text-end fw-bold text-{{ $quantityToReturn === 0 ? 'success' : 'danger' }}">{{ $quantityToReturn }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
      @include('material_requisition_form._warehouse_document', ['title' => 'MCRT (Returned Materials)', 'icon' => 'fa-undo-alt', 'document' => $mcrt])
    </div>
    <div class="col-12 col-lg-6">
      @include('material_requisition_form._warehouse_document', ['title' => 'MST (Salvaged Materials)', 'icon' => 'fa-recycle', 'document' => $mst])
    </div>
  </div>

  <div class="card ui-card mb-3">
    <div class="card-header ui-card-header"><i class="fas fa-images me-2"></i>Photos</div>
    <div class="card-body">
      <div class="row g-3">
        @foreach ([\App\Models\MaterialRequisitionForm::IMAGE_BEFORE => 'Before', \App\Models\MaterialRequisitionForm::IMAGE_AFTER => 'After'] as $imageType => $imageLabel)
          <div class="col-12 col-lg-6">
            <div class="ui-label mb-2">{{ $imageLabel }}</div>
            <div class="d-flex flex-wrap gap-2">
              @forelse ($materialRequisitionForm->images->where('type', $imageType) as $image)
                <a href="{{ asset($image->image_path) }}" target="_blank"><img src="{{ asset($image->image_path) }}" class="mrf-image rounded border" alt="{{ $imageLabel }} photo"></a>
              @empty
                <p class="text-muted mb-0">No photos.</p>
              @endforelse
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>

  <p class="text-muted small mb-4"><i class="fa fa-info-circle me-1"></i>Liquidations are approved or returned on the Pending page.</p>
</div>
@endsection

@section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
  <link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
  @include('material_requisition_form._styles')
@endsection
