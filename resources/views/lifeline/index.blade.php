@extends('layouts.app')

@section('content')
<div class="container">
  @php
    $canApprove = auth()->user()->can('lifeline-approve');
    $isPendingFilter = $statusFilter === (string) \App\Models\Lifeline::STATUS_PENDING;
    $showApproveSelected = $canApprove && $isPendingFilter && $isApprovalWindowOpen;
    $closedWindowTitle = 'Approvals and un-tagging are only allowed on '.$approvalWindowDescription.'.';
  @endphp

  <x-list.card title="Lifeline Applications" icon="fa-hand-holding-heart" :paginator="$lifelines">
    <x-slot:actions>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('lifeline.report') }}"><i class="fas fa-print"></i> Reports</a>
      @if ($canApprove)
        @if ($isApprovalWindowOpen && $pendingCount > 0)
          <form method="POST" action="{{ route('uploadLifeline') }}" class="d-inline" data-lifeline-confirmation="Approve all {{ $pendingCount }} pending application(s) and flag their accounts in Billing?">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm"><i class="fas fa-upload"></i> Upload ({{ $pendingCount }} pending)</button>
          </form>
        @else
          <span class="d-inline-block" tabindex="0" title="{{ $isApprovalWindowOpen ? 'No pending applications.' : $closedWindowTitle }}">
            <button type="button" class="btn btn-outline-primary btn-sm" disabled><i class="fas fa-upload"></i> Upload ({{ $pendingCount }} pending)</button>
          </span>
        @endif
      @endif
      @can('lifeline-create')
        <a class="btn btn-success btn-sm" href="{{ route('lifeline.create') }}"><i class="fas fa-plus"></i> New Application</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('lifeline.index')" :value="$searchText" placeholder="Control no., name or account no."
                     :clear-url="route('lifeline.index')" :is-filtered="$searchText !== '' || $statusFilter !== '' || $typeFilter !== '' || $validityFilter !== ''">
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All status</option>
            @foreach (\App\Models\Lifeline::STATUS_LABELS as $statusValue => $statusName)
              <option value="{{ $statusValue }}" @selected($statusFilter === (string) $statusValue)>{{ $statusName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="type" onchange="this.form.submit()" aria-label="Applicant type">
            <option value="">All types</option>
            @foreach (\App\Models\Lifeline::TYPE_LABELS as $typeValue => $typeName)
              <option value="{{ $typeValue }}" @selected($typeFilter === $typeValue)>{{ $typeName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-6 col-md-3 col-lg-2">
          <select class="form-select" name="validity" onchange="this.form.submit()" aria-label="Validity">
            <option value="">Any validity</option>
            @foreach (\App\Models\Lifeline::VALIDITY_FILTER_LABELS as $validityValue => $validityName)
              <option value="{{ $validityValue }}" @selected($validityFilter === $validityValue)>{{ $validityName }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>

      @if ($canApprove && ! $isApprovalWindowOpen)
        <div class="alert alert-info py-2 mt-2 mb-0"><i class="fas fa-calendar-day me-1"></i> {{ $closedWindowTitle }}</div>
      @endif
    </x-slot:filters>

    @if ($showApproveSelected)
      <form method="POST" action="{{ route('lifeline.approve.selected') }}" id="approve_selected_form" data-lifeline-confirmation="Approve the selected application(s) and flag their accounts in Billing?">
        @csrf
      </form>
      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
        <button type="submit" form="approve_selected_form" class="btn btn-success btn-sm" id="approve_selected_button" disabled>
          <i class="fas fa-check-double"></i> Approve selected (<span id="selected_count">0</span>)
        </button>
      </div>
    @endif

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            @if ($showApproveSelected)
              <th class="text-center"><input type="checkbox" class="form-check-input" id="select_all" aria-label="Select all"></th>
            @endif
            <th>Control No.</th>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th class="d-none d-md-table-cell">Account No.</th>
            <th class="d-none d-md-table-cell">Type</th>
            <th class="d-none d-sm-table-cell">Valid Until</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($lifelines as $lifeline)
            @php($status = $lifeline->statusLabel())
            @php($validity = $lifeline->validity())
            <tr>
              @if ($showApproveSelected)
                <td class="text-center">
                  @if ($lifeline->isPending())
                    <input type="checkbox" class="form-check-input lifeline-checkbox" name="lifeline_ids[]" value="{{ $lifeline->id }}" form="approve_selected_form" aria-label="Select {{ $lifeline->control_no }}">
                  @endif
                </td>
              @endif
              <td class="fw-bold text-nowrap">{{ $lifeline->control_no }}</td>
              <td>
                {{ $lifeline->last_name }}, {{ $lifeline->first_name }} {{ $lifeline->middle_name }}
                <div class="d-md-none small text-muted">
                  {{ $lifeline->account_no }} · {{ \App\Models\Lifeline::TYPE_LABELS[$lifeline->applicantType()] }}
                  @if ($validity['hint'])<span class="d-sm-none fw-bold text-{{ $validity['tone'] === 'warning' ? 'body' : $validity['tone'] }}"> · {{ $validity['hint'] }} {{ $validity['label'] }}</span>@endif
                </div>
              </td>
              <td class="d-none d-lg-table-cell">{{ $lifeline->fullAddress() }}</td>
              <td class="d-none d-md-table-cell text-nowrap">{{ $lifeline->account_no }}</td>
              <td class="d-none d-md-table-cell">{{ \App\Models\Lifeline::TYPE_LABELS[$lifeline->applicantType()] }}</td>
              <td class="d-none d-sm-table-cell text-nowrap">
                <span class="badge bg-{{ $validity['tone'] }} {{ in_array($validity['tone'], ['warning', 'light']) ? 'text-dark' : '' }}">{{ $validity['label'] }}</span>
                @if ($validity['hint'])<div class="small text-{{ $validity['tone'] === 'warning' ? 'body' : $validity['tone'] }}">{{ $validity['hint'] }}</div>@endif
              </td>
              <td><span class="badge bg-{{ $status['tone'] }}">{{ $status['label'] }}</span></td>
              <td>
                <div class="list-actions">
                  @if ($lifeline->isPending())
                    @if ($canApprove && $isApprovalWindowOpen)
                      <form method="POST" action="{{ route('lifeline.approve', $lifeline) }}" data-lifeline-confirmation="Approve {{ $lifeline->control_no }} and flag account {{ $lifeline->account_no }} in Billing?">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success" title="Approve"><i class="fas fa-check"></i></button>
                      </form>
                    @endif
                    @can('lifeline-edit')
                      <a class="btn btn-sm btn-outline-warning" href="{{ route('lifeline.edit', $lifeline) }}" title="Edit"><i class="fas fa-edit"></i></a>
                    @endcan
                  @else
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('lifelineCoverageCertificate', $lifeline) }}" target="_blank" title="Print certificate"><i class="fas fa-print"></i></a>
                  @endif
                  @if ($lifeline->isApproved() && $canApprove && $isApprovalWindowOpen)
                    <form method="POST" action="{{ route('lifeline.untag', $lifeline) }}" data-lifeline-confirmation="Un-tag {{ $lifeline->control_no }} and remove the lifeline flag of account {{ $lifeline->account_no }} in Billing?">
                      @csrf
                      <button type="submit" class="btn btn-sm btn-outline-warning" title="Un-tag"><i class="fas fa-unlink"></i></button>
                    </form>
                  @endif
                  @if (! $lifeline->isApproved())
                    @can('lifeline-delete')
                      <form method="POST" action="{{ route('lifeline.destroy', $lifeline) }}" data-delete-confirmation="Lifeline application" data-record-name="{{ $lifeline->control_no }}">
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
            <x-list.empty-row :colspan="$showApproveSelected ? 9 : 8" message="No lifeline applications found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection

@section('script')
<script>
  $(function () {
    // Approve, Approve selected, Upload and Un-tag ask first, since they write to Billing.
    $(document).on('submit', 'form[data-lifeline-confirmation]', function (event) {
      const form = this;
      if (form.dataset.confirmed === '1') {
        return;
      }
      event.preventDefault();
      Swal.fire({
        title: form.dataset.lifelineConfirmation,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Yes, continue',
      }).then(function (result) {
        if (result.isConfirmed) {
          form.dataset.confirmed = '1';
          form.submit();
        }
      });
    });

    // "Approve selected" counts the ticked pending rows.
    const showSelectedCount = function () {
      const selectedCount = $('.lifeline-checkbox:checked').length;
      $('#selected_count').text(selectedCount);
      $('#approve_selected_button').prop('disabled', selectedCount === 0);
    };
    $('#select_all').on('change', function () {
      $('.lifeline-checkbox').prop('checked', this.checked);
      showSelectedCount();
    });
    $(document).on('change', '.lifeline-checkbox', showSelectedCount);
  });
</script>
@endsection
