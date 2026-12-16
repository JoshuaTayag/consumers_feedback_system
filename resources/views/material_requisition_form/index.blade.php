@extends('layouts.app')

@section('content')
@php($allRequesters = \App\Http\Controllers\MaterialRequisitionForm\MaterialRequisitionFormController::ALL_REQUESTERS)
<div class="container">
  @if ($requestBlockReason)
    <div class="alert alert-danger mb-3">
      {{ $requestBlockReason }}
      @if ($overdueForms->isNotEmpty())
        <div class="mt-1">
          @foreach ($overdueForms as $overdueForm)
            <strong class="d-inline-block me-2">MER # {{ $overdueForm->mer_number }}</strong>
          @endforeach
        </div>
      @endif
    </div>
  @endif

  <x-list.card title="Material/Equipment Requisition" icon="fa-dolly" :paginator="$materialRequisitionForms">
    <x-slot:actions>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('mrfLiquidationReport') }}" target="_blank"><i class="fas fa-print"></i> Liquidation Report</a>
      @can('material-requisition-form-create')
        @unless ($requestBlockReason)
          <a class="btn btn-success btn-sm" href="{{ route('material-requisition-form.create') }}"><i class="fas fa-plus"></i> Create New Request</a>
        @endunless
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('material-requisition-form.index')" :value="$searchText" placeholder="Project name or MER No."
                     :clear-url="route('material-requisition-form.index')" :is-filtered="$searchText !== '' || $requestedByFilter !== (string) auth()->id()">
        <div class="col-8 col-md-3 col-lg-3">
          <select name="requested_by" class="form-select" aria-label="Requested by" onchange="this.form.submit()">
            <option value="{{ $allRequesters }}" @selected($requestedByFilter === $allRequesters)>All requesters</option>
            @if (! $requesterOptions->has(auth()->id()))
              <option value="{{ auth()->id() }}" @selected($requestedByFilter === (string) auth()->id())>{{ auth()->user()->name }} (me)</option>
            @endif
            @foreach ($requesterOptions as $requesterId => $requesterName)
              <option value="{{ $requesterId }}" @selected($requestedByFilter === (string) $requesterId)>{{ $requesterName }}{{ $requesterId === auth()->id() ? ' (me)' : '' }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>MER #</th>
            <th>Project Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th class="d-none d-md-table-cell">Requested By</th>
            <th class="d-none d-md-table-cell">Date Requested</th>
            <th class="d-none d-lg-table-cell">References</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($materialRequisitionForms as $materialRequisitionForm)
            @php($status = $materialRequisitionForm->statusLabel())
            <tr>
              <td class="fw-bold text-nowrap">{{ $materialRequisitionForm->mer_number }}</td>
              <td>{{ $materialRequisitionForm->project_name }}</td>
              <td class="d-none d-lg-table-cell">
                {{ collect([$materialRequisitionForm->barangay?->barangay_name, $materialRequisitionForm->municipality?->municipality_name, $materialRequisitionForm->district?->district_name])->filter()->implode(', ') }}
              </td>
              <td class="d-none d-md-table-cell">{{ $materialRequisitionForm->requested_name }}</td>
              <td class="d-none d-md-table-cell text-nowrap">{{ $materialRequisitionForm->requested_by ? \Carbon\Carbon::parse($materialRequisitionForm->requested_by)->format('M d, Y') : '' }}</td>
              <td class="d-none d-lg-table-cell text-nowrap">
                @forelse ($materialRequisitionForm->references as $reference)
                  <span class="d-block">{{ $reference->type }}# {{ $reference->type_number }}</span>
                @empty
                  <span class="text-muted">None</span>
                @endforelse
              </td>
              <td>
                <span class="badge cmd-badge cmd-badge--{{ $status['tone'] }} p-2">{{ $status['label'] }}</span>
                @if ($returnReason = $materialRequisitionForm->returnReason())
                  <small class="d-block text-danger mt-1" style="max-width: 180px; white-space: normal;">
                    <strong>{{ $materialRequisitionForm->status == \App\Models\MaterialRequisitionForm::STATUS_DISAPPROVED ? 'Reason' : 'Liquidation returned' }}:</strong> {{ $returnReason }}
                  </small>
                @endif
              </td>
              <td>
                <div class="list-actions">
                  @if ($materialRequisitionForm->hasLiquidation())
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('mrfLiquidationApprovalView', $materialRequisitionForm) }}" title="View Liquidation"><i class="fas fa-eye"></i></a>
                  @elseif (auth()->user()->can('update', $materialRequisitionForm))
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('material-requisition-form.edit', $materialRequisitionForm) }}" title="View / Edit"><i class="fas fa-edit"></i></a>
                  @else
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('material-requisition-form.edit', $materialRequisitionForm) }}" title="View"><i class="fas fa-eye"></i></a>
                  @endif
                  @can('liquidate', $materialRequisitionForm)
                    <a class="btn btn-sm btn-outline-success" href="{{ route('mrfLiquidate', $materialRequisitionForm) }}" title="Liquidate"><i class="fas fa-pencil-alt"></i></a>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('mrfPrintPdf', $materialRequisitionForm) }}" target="_blank" title="Print MRF"><i class="fas fa-print"></i></a>
                  @endcan
                  @can('delete', $materialRequisitionForm)
                    <form method="POST" action="{{ route('material-requisition-form.destroy', $materialRequisitionForm) }}"
                          data-delete-confirmation="MRF" data-record-name="{{ $materialRequisitionForm->mer_number }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="8" message="No MRFs found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection

@section('style')
<link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
@endsection
