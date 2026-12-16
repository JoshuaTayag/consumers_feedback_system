@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Electrician Complaints" icon="fa-exclamation-circle" :paginator="$electricianComplaints">
    @can('electrician-create')
      <x-slot:actions>
        <a class="btn btn-success btn-sm" href="{{ route('electricianComplaintCreate') }}"><i class="fas fa-plus"></i> New Complaint</a>
      </x-slot:actions>
    @endcan

    <x-slot:filters>
      <x-list.search :action="route('electricianComplaintIndex')" :value="$searchText" placeholder="Complaint no., complainant or electrician"
                     :clear-url="route('electricianComplaintIndex')" :is-filtered="$searchText !== '' || $statusFilter !== ''">
        <div class="col-8 col-md-3 col-lg-2">
          <select class="form-select" name="status" onchange="this.form.submit()" aria-label="Status">
            <option value="">All status</option>
            @foreach (\App\Models\BarangayElectrician\ElectricianComplaint::STATUS_LABELS as $statusValue => $statusName)
              <option value="{{ $statusValue }}" @selected($statusFilter === (string) $statusValue)>{{ $statusName }}</option>
            @endforeach
          </select>
        </div>
      </x-list.search>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Complaint No.</th>
            <th class="d-none d-md-table-cell">Date</th>
            <th>Complainant</th>
            <th>Electrician</th>
            <th class="d-none d-lg-table-cell">Nature of Complaint</th>
            <th class="d-none d-md-table-cell">Misconduct</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($electricianComplaints as $electricianComplaint)
            @php($misconduct = $electricianComplaint->misconductLabel())
            @php($complaintStatus = $electricianComplaint->statusLabel())
            <tr>
              <td class="fw-bold text-nowrap">{{ $electricianComplaint->control_number }}</td>
              <td class="d-none d-md-table-cell text-nowrap">{{ $electricianComplaint->date?->format('M d, Y') }}</td>
              <td>{{ $electricianComplaint->complainant_name }}</td>
              <td>
                @if ($electricianComplaint->electrician)
                  <a class="text-decoration-none" href="{{ route('electricianComplaintView', $electricianComplaint->electrician) }}">{{ $electricianComplaint->electrician->last_name }}, {{ $electricianComplaint->electrician->first_name }}</a>
                @else
                  N/A
                @endif
              </td>
              <td class="d-none d-lg-table-cell">{{ $electricianComplaint->natureLabel() }}</td>
              <td class="d-none d-md-table-cell"><span class="badge bg-{{ $misconduct['tone'] }} {{ $misconduct['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $misconduct['label'] }}</span></td>
              <td><span class="badge bg-{{ $complaintStatus['tone'] }} {{ $complaintStatus['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $complaintStatus['label'] }}</span></td>
              <td>
                <div class="list-actions">
                  @if ($electricianComplaint->file_path)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('electricianComplaintAttachment', $electricianComplaint) }}" target="_blank" title="View PDF"><i class="fas fa-file-pdf"></i></a>
                  @endif
                  @can('electrician-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('electricianComplaintEdit', $electricianComplaint) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('electrician-delete')
                    <form method="POST" action="{{ route('electricianComplaintDelete', $electricianComplaint) }}" data-delete-confirmation="Complaint" data-record-name="{{ $electricianComplaint->control_number }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="8" message="No complaints found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
