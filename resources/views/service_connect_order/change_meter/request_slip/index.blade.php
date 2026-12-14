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

  <!-- Toolbar: title, actions, search + filter -->
  <div class="cmd-toolbar">
    <div class="cmd-toolbar-top">
        <h1 class="cmd-toolbar-title">Change Meter Request Slips</h1>
        <div class="cmd-toolbar-actions">
          <a class="btn btn-sm btn-success" href="{{ route('change-meter-request-slip.viewReport') }}" target="_blank"><i class="fa fa-download"></i> Generate Report</a>
          <a class="btn btn-sm btn-success" href="{{ route('change-meter-request.index') }}" target="_blank"><i class="fa fa-file-alt"></i> CM Requests</a>
          @can('change-meter-request-slip-create')
            <a class="btn btn-sm ui-btn-cta" href="{{ route('change-meter-request-slip.create') }}"><i class="fa fa-save"></i> Create New Slip</a>
          @endcan
        </div>
    </div>
    <form action="{{ route('change-meter-request-slip.search') }}" method="GET">
      <div class="cmd-toolbar-filters">
        <div class="cmd-search">
            <input type="text" placeholder="Search by Control No. / Name / Account No. / Meter No." id="search" name="search" class="form-control" value="{{ request('search') }}">
        </div>
        <div class="cmd-status-select">
          <select class="form-select" name="status" onchange="this.form.submit()">
              <option value="" {{ request('status') == '' ? 'selected' : '' }}>All</option>
              <option value="1" {{ request('status') == '1' ? 'selected' : '' }}>Pending</option>
              <option value="2" {{ request('status') == '2' ? 'selected' : '' }}>Accepted</option>
              <option value="3" {{ request('status') == '3' ? 'selected' : '' }}>Rejected</option>
          </select>
        </div>
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-info"><i class="fa fa-search"></i></button>
          @if(request('search') || request('status'))
            <a href="{{ route('change-meter-request-slip.index') }}" class="btn btn-outline-secondary" title="Clear All Filters">
                <i class="fas fa-times"></i> Clear All
            </a>
          @endif
        </div>
      </div>
    </form>
  </div>

  <!-- Data Table -->
  <div class="row justify-content-center">
      <div class="col-lg-12">
          <div class="card">
            <div class="card-header">
              <div class="row align-items-center">
                  <div class="col-lg-6">
                      <span class="mb-0 align-middle fs-3">Request Slip Records</span>
                  </div>
              </div>
            </div>
            <div class="card-body">
              <table class="table table-striped table-bordered border-primary">
                <thead>
                  <tr>
                    <th>Control No.</th>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Contact No.</th>
                    <th>Account No.</th>
                    <th>Meter No.</th>
                    <th>Reason for Change Meter</th>
                    <th>Status</th>
                    <th>Rejection Remarks</th>
                    <th>CM Control No.</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody id="show_data">
                  @forelse ($changeMeterRequestSlips as $requestSlip)
                    <tr>
                      <td>{{ $requestSlip->control_no }}</td>
                      <td>{{ $requestSlip->complete_name }}</td>
                      <td>{{ $requestSlip->address }}</td>
                      <td>{{ $requestSlip->contact_no }}</td>
                      <td>{{ $requestSlip->account_number }}</td>
                      <td>{{ $requestSlip->meter_no }}</td>
                      <td>{{ $requestSlip->reason_for_change_meter }}</td>
                      <th>
                        @if($requestSlip->status == 2)
                          <span class="badge bg-success p-2">Accepted</span>
                        @elseif($requestSlip->status == 3)
                          <span class="badge bg-danger p-2">Rejected</span>
                        @else
                          <span class="badge bg-warning p-2">Pending</span>
                        @endif
                      </th>
                      <td>{{ $requestSlip->status == 3 ? $requestSlip->rejection_remarks ?? 'N/A' : 'N/A' }}</td>
                      <td>{{ $requestSlip->change_meter_request_id ? $requestSlip->changeMeterRequest->control_no : 'N/A' }}</td>
                      <td>
                        <div class="dropdown">
                          <button class="btn btn-sm btn-secondary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                            Actions
                          </button>
                          <div class="dropdown-menu dropdown-menu-end p-2">
                            <div class="d-grid gap-2">
                              @if($requestSlip->status == 1 && $requestSlip->change_meter_request_id == null)
                                @canany(['change-meter-request-edit', 'change-meter-request-delete', 'change-meter-request-slip-edit'])
                                  <button type="button" class="btn btn-sm btn-info text-white review-cm-slip" data-bs-toggle="modal" data-bs-target="#slipActionModal"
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
                                    <i class="fas fa-clipboard-check"></i> Review Request
                                  </button>
                                @endcanany
                                @can('change-meter-request-slip-edit')
                                  <a href="{{ route('change-meter-request-slip.edit', $requestSlip->id) }}" class="btn btn-sm btn-primary"><i class="fas fa-edit"></i> Edit</a>
                                @endcan
                                @can('change-meter-request-slip-delete')
                                  <form method="POST" action="{{ route('change-meter-request-slip.destroy', $requestSlip) }}" data-delete-confirmation="Slip" data-record-name="{{ $requestSlip->control_no }}" class="d-grid">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger"><i class="fas fa-trash"></i> Delete</button>
                                  </form>
                                @endcan
                              @endif
                              <a class="btn btn-sm btn-secondary view-cm-slip" data-slip-id="{{ $requestSlip->id }}" href="#" data-bs-toggle="modal" data-bs-target="#viewCmSlipModal"><i class="fas fa-eye"></i> View</a>
                            </div>
                          </div>
                        </div>
                      </td>
                    </tr>
                  @empty
                    <tr>
                      <td colspan="11" class="text-center text-muted py-4">No request slips found.</td>
                    </tr>
                  @endforelse
                </tbody>
               </table>
               <div id="pagination">{{ $changeMeterRequestSlips->links() }}</div>
              @include('service_connect_order.change_meter.request_slip.modals.slip-action-modal')
            </div>
          </div>
        </div>
      </div>
    </div>
    @include('service_connect_order.change_meter.request_slip.modals.view-slip-modal')
  @endsection
  @section('style')
  <link rel="stylesheet" href="{{ asset('css/ui-form-design.css') }}">
  <link rel="stylesheet" href="{{ asset('css/change-meter-dashboard.css') }}">
  <style>
    .badge{
      line-height: 0.3;
    }
    /* a#disabled {
      pointer-events: none;
    } */
    a#disabled:hover {
      cursor: not-allowed !important;
    }
  </style>
  @endsection
  @section('script')
  @include('service_connect_order.change_meter.request_slip.modals.cms-index-script')
  @endsection