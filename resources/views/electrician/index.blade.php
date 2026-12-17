@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Barangay Electricians" icon="fa-helmet-safety" :paginator="$electricians">
    <x-slot:actions>
      <a class="btn btn-outline-secondary btn-sm" href="{{ route('electricianMasterlistReport') }}"><i class="fas fa-print"></i> Masterlist Report</a>
      @can('electrician-create')
        <a class="btn btn-success btn-sm" href="{{ route('electrician.create') }}"><i class="fas fa-plus"></i> New Application</a>
      @endcan
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('electrician.index')" :value="$searchText" placeholder="Application no., first or last name"
                     :clear-url="route('electrician.index')" :is-filtered="$searchText !== '' || $statusFilter !== '' || $validityFilter !== ''">
        <div class="col-8 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All status</option>
            @foreach (\App\Models\Electrician::STATUS_LABELS as $statusValue => $statusName)
              <option value="{{ $statusValue }}" @selected($statusFilter === (string) $statusValue)>{{ $statusName }}</option>
            @endforeach
          </select>
        </div>
        <div class="col-8 col-md-3 col-lg-2">
          <select class="form-select" name="validity" onchange="this.form.submit()" aria-label="Validity">
            <option value="">Any validity</option>
            @foreach (\App\Models\Electrician::VALIDITY_FILTER_LABELS as $validityValue => $validityName)
              <option value="{{ $validityValue }}" @selected($validityFilter === $validityValue)>{{ $validityName }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Application No.</th>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Address</th>
            <th class="d-none d-md-table-cell">Contact No.</th>
            <th class="d-none d-md-table-cell">Expires On</th>
            <th>Status</th>
            <th class="text-center">Complaints</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($electricians as $electrician)
            @php($status = $electrician->statusLabel())
            <tr>
              <td class="fw-bold text-nowrap">{{ $electrician->control_number }}</td>
              <td>{{ $electrician->last_name }}, {{ $electrician->first_name }}</td>
              <td class="d-none d-lg-table-cell">{{ $electrician->address?->fullAddress() }}</td>
              <td class="d-none d-md-table-cell text-nowrap">
                {{ $electrician->primary_contact_no }}
                @if ($electrician->secondary_contact_no)<br><small class="text-muted">{{ $electrician->secondary_contact_no }}</small>@endif
              </td>
              <td class="d-none d-md-table-cell text-nowrap">
                @if ($electrician->expiresOn())
                  <span class="badge bg-{{ $electrician->expiryTone() }} {{ $electrician->expiryTone() === 'warning' ? 'text-dark' : '' }}">{{ $electrician->expiresOn()->format('M d, Y') }}</span>
                @else
                  <span class="text-muted">N/A</span>
                @endif
              </td>
              <td><span class="badge bg-{{ $status['tone'] }} {{ $status['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $status['label'] }}</span></td>
              <td class="text-center">
                @if ($electrician->complaints_count > 0)
                  <a class="badge bg-danger text-decoration-none" href="{{ route('electricianComplaintView', $electrician) }}" title="View complaints">{{ $electrician->complaints_count }}</a>
                @else
                  <span class="text-muted">None</span>
                @endif
              </td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-primary" href="{{ route('electricianComplaintView', $electrician) }}" title="View"><i class="fas fa-eye"></i></a>
                  @can('electrician-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('electrician.edit', $electrician) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('electrician-delete')
                    <form method="POST" action="{{ route('electrician.destroy', $electrician) }}" data-delete-confirmation="Electrician" data-record-name="{{ $electrician->control_number }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="8" message="No electricians found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
