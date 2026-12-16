@extends('layouts.app')

@section('content')
<div class="container">
  <!-- Dashboard for slip status -->
  <div class="row cmd-stats">
      <!-- Pending Slips Card -->
      <div class="col-xl-3 col-md-6 mb-3">
          <div class="cmd-stat-card cmd-stat-card--unacted">
              <div class="cmd-stat-icon"><i class="fas fa-hourglass-half"></i></div>
              <div class="flex-grow-1 text-center">
                  <div class="cmd-stat-label">Pending Slips</div>
                  <div class="cmd-stat-value">{{ $slipStatusCounts['total']['pending'] ?? 0 }}</div>
                  <div class="cmd-stat-breakdown justify-content-between">
                      <span>Today<strong>{{ $slipStatusCounts['today']['pending'] ?? 0 }}</strong></span>
                      <span>Yesterday<strong>{{ $slipStatusCounts['yesterday']['pending'] ?? 0 }}</strong></span>
                      <span>Older<strong>{{ $slipStatusCounts['old_transactions']['pending'] ?? 0 }}</strong></span>
                  </div>
              </div>
          </div>
      </div>

      <!-- Accepted Slips Card -->
      <div class="col-xl-3 col-md-6 mb-3">
          <div class="cmd-stat-card cmd-stat-card--completed">
              <div class="cmd-stat-icon"><i class="fas fa-check-circle"></i></div>
              <div class="flex-grow-1 text-center">
                  <div class="cmd-stat-label">Accepted Slips</div>
                  <div class="cmd-stat-value">{{ $slipStatusCounts['total']['accepted'] ?? 0 }}</div>
                  <div class="cmd-stat-breakdown justify-content-between">
                      <span>Today<strong>{{ $slipStatusCounts['today']['accepted'] ?? 0 }}</strong></span>
                      <span>Yesterday<strong>{{ $slipStatusCounts['yesterday']['accepted'] ?? 0 }}</strong></span>
                      <span>Older<strong>{{ $slipStatusCounts['old_transactions']['accepted'] ?? 0 }}</strong></span>
                  </div>
              </div>
          </div>
      </div>

      <!-- Rejected Slips Card -->
      <div class="col-xl-3 col-md-6 mb-3">
          <div class="cmd-stat-card cmd-stat-card--progress">
              <div class="cmd-stat-icon"><i class="fas fa-times-circle"></i></div>
              <div class="flex-grow-1 text-center">
                  <div class="cmd-stat-label">Rejected Slips</div>
                  <div class="cmd-stat-value">{{ $slipStatusCounts['total']['rejected'] ?? 0 }}</div>
                  <div class="cmd-stat-breakdown justify-content-between">
                      <span>Today<strong>{{ $slipStatusCounts['today']['rejected'] ?? 0 }}</strong></span>
                      <span>Yesterday<strong>{{ $slipStatusCounts['yesterday']['rejected'] ?? 0 }}</strong></span>
                      <span>Older<strong>{{ $slipStatusCounts['old_transactions']['rejected'] ?? 0 }}</strong></span>
                  </div>
              </div>
          </div>
      </div>

      <!-- Total Slips Card -->
      <div class="col-xl-3 col-md-6 mb-3">
          <div class="cmd-stat-card cmd-stat-card--dispatched">
              <div class="cmd-stat-icon"><i class="fas fa-list"></i></div>
              <div class="flex-grow-1 text-center">
                  <div class="cmd-stat-label">Total Slips</div>
                  <div class="cmd-stat-value">{{ ($slipStatusCounts['total']['pending'] ?? 0) + ($slipStatusCounts['total']['accepted'] ?? 0) + ($slipStatusCounts['total']['rejected'] ?? 0) }}</div>
                  <div class="cmd-stat-breakdown justify-content-between">
                      <span>Today<strong>{{ ($slipStatusCounts['today']['pending'] ?? 0) + ($slipStatusCounts['today']['accepted'] ?? 0) + ($slipStatusCounts['today']['rejected'] ?? 0) }}</strong></span>
                      <span>Yesterday<strong>{{ ($slipStatusCounts['yesterday']['pending'] ?? 0) + ($slipStatusCounts['yesterday']['accepted'] ?? 0) + ($slipStatusCounts['yesterday']['rejected'] ?? 0) }}</strong></span>
                      <span>Older<strong>{{ ($slipStatusCounts['old_transactions']['pending'] ?? 0) + ($slipStatusCounts['old_transactions']['accepted'] ?? 0) + ($slipStatusCounts['old_transactions']['rejected'] ?? 0) }}</strong></span>
                  </div>
              </div>
          </div>
      </div>
  </div>

  <x-list.card title="Change Meter Request Slips" icon="fa-clipboard-list" :paginator="$changeMeterRequestSlips">
    <x-slot:actions>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('change-meter-request-slip.viewReport') }}" target="_blank"><i class="fas fa-download"></i> Generate Report</a>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('change-meter-request.index') }}" target="_blank"><i class="fas fa-file-alt"></i> CM Requests</a>
      @can('change-meter-request-slip-create')
        <a class="btn btn-success btn-sm" href="{{ route('change-meter-request-slip.create') }}"><i class="fas fa-plus"></i> Create New Slip</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('change-meter-request-slip.search')" :value="request('search')"
                     placeholder="Control no., name, account no. or meter no."
                     :clear-url="route('change-meter-request-slip.index')" :is-filtered="request()->filled('search') || request()->filled('status')">
        <div class="col-8 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All slips</option>
            <option value="1" @selected(request('status') == '1')>Pending</option>
            <option value="2" @selected(request('status') == '2')>Accepted</option>
            <option value="3" @selected(request('status') == '3')>Rejected</option>
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Control No.</th>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th class="d-none d-md-table-cell">Contact No.</th>
            <th>Account No.</th>
            <th class="d-none d-md-table-cell">Meter No.</th>
            <th class="d-none d-xl-table-cell">Reason for Change Meter</th>
            <th>Status</th>
            <th class="d-none d-xl-table-cell">Rejection Remarks</th>
            <th class="d-none d-lg-table-cell">CM Control No.</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody id="show_data">
          @forelse ($changeMeterRequestSlips as $requestSlip)
            <tr>
              <td class="fw-bold text-nowrap">{{ $requestSlip->control_no }}</td>
              <td>{{ $requestSlip->complete_name }}</td>
              <td class="d-none d-lg-table-cell">{{ $requestSlip->address }}</td>
              <td class="d-none d-md-table-cell">{{ $requestSlip->contact_no }}</td>
              <td class="text-nowrap">{{ $requestSlip->account_number }}</td>
              <td class="d-none d-md-table-cell">{{ $requestSlip->meter_no }}</td>
              <td class="d-none d-xl-table-cell">{{ $requestSlip->reason_for_change_meter }}</td>
              <td>
                @if ($requestSlip->status == 2)
                  <span class="badge bg-success">Accepted</span>
                @elseif ($requestSlip->status == 3)
                  <span class="badge bg-danger">Rejected</span>
                @else
                  <span class="badge bg-warning text-dark">Pending</span>
                @endif
              </td>
              <td class="d-none d-xl-table-cell">{{ $requestSlip->status == 3 ? $requestSlip->rejection_remarks ?? 'N/A' : 'N/A' }}</td>
              <td class="d-none d-lg-table-cell text-nowrap">{{ $requestSlip->change_meter_request_id ? $requestSlip->changeMeterRequest->control_no : 'N/A' }}</td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-primary view-cm-slip" data-slip-id="{{ $requestSlip->id }}" href="#" data-bs-toggle="modal" data-bs-target="#viewCmSlipModal" title="View"><i class="fas fa-eye"></i></a>
                  @if ($requestSlip->status == 1 && $requestSlip->change_meter_request_id == null)
                    @canany(['change-meter-request-edit', 'change-meter-request-delete', 'change-meter-request-slip-edit'])
                      <button type="button" class="btn btn-sm btn-outline-success review-cm-slip" data-bs-toggle="modal" data-bs-target="#slipActionModal" title="Review Request"
                        data-slip-id="{{ $requestSlip->id }}"
                        data-reject-action="{{ route('change-meter-request-slip.reject') }}"
                        data-control-no="{{ $requestSlip->control_no }}"
                        data-created-at="{{ optional($requestSlip->created_at)->format('M d, Y') }}"
                        data-reason="{{ $requestSlip->reason_for_change_meter }}"
                        data-requested-by="{{ $requestSlip->requested_by }}"
                        data-created-by="{{ $requestSlip->created_name }}"
                        data-full-name="{{ $requestSlip->complete_name }}"
                        data-account-number="{{ $requestSlip->account_number }}"
                        data-first-name="{{ $requestSlip->first_name }}"
                        data-last-name="{{ $requestSlip->last_name }}"
                        data-contact-no="{{ $requestSlip->contact_no }}"
                        data-meter-no="{{ $requestSlip->meter_no }}"
                        data-municipality-id="{{ $requestSlip->municipality_id }}"
                        data-municipality="{{ optional($requestSlip->municipality)->municipality_name }}"
                        data-barangay-id="{{ $requestSlip->barangay_id }}"
                        data-barangay="{{ optional($requestSlip->barangay)->barangay_name }}"
                        data-sitio="{{ $requestSlip->sitio }}"
                        data-reading="{{ $requestSlip->reading }}"
                        data-landmark="{{ $requestSlip->landmark }}">
                        <i class="fas fa-clipboard-check"></i>
                      </button>
                    @endcanany
                    @can('change-meter-request-slip-edit')
                      <a href="{{ route('change-meter-request-slip.edit', $requestSlip->id) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fas fa-edit"></i></a>
                    @endcan
                    @can('change-meter-request-slip-delete')
                      <form method="POST" action="{{ route('change-meter-request-slip.destroy', $requestSlip) }}" data-delete-confirmation="Slip" data-record-name="{{ $requestSlip->control_no }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                      </form>
                    @endcan
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="11" message="No request slips found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>

  @include('service_connect_order.change_meter.request_slip.modals.slip-action-modal')
  @include('service_connect_order.change_meter.request_slip.modals.view-slip-modal')
</div>
@endsection

@section('style')
<link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
<link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
@endsection

@section('script')
@include('service_connect_order.change_meter.request_slip.modals.cms-index-script')
@endsection