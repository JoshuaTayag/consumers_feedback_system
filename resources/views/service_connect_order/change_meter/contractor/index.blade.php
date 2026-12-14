@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Change Meter Contractors</span>
        @can('change-meter-contractor-create')
          <a class="btn btn-success" href="{{ route('change-meter-contractor.create') }}">Create New Record</a>
        @endcan
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No.</th>
            <th>Team Lead</th>
            <th>Name</th>
            <th>Address</th>
            <th class="text-nowrap">Mobile No.</th>
            <th>Account</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($contractors as $contractor)
            <tr>
              <td>{{ $contractors->firstItem() + $loop->index }}</td>
              <td>{{ $contractor->teamLeadContractor?->contractor_team_leader_full_name }}</td>
              <td>{{ $contractor->full_name }}</td>
              <td>{{ $contractor->address }}</td>
              <td class="text-nowrap">{{ $contractor->mobile_number }}</td>
              <td>{{ $contractor->email_account }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  @can('change-meter-contractor-edit')
                    <a class="btn btn-primary" href="{{ route('change-meter-contractor.edit', $contractor) }}">Edit</a>
                  @endcan
                  @can('change-meter-contractor-delete')
                    <form method="POST" action="{{ route('change-meter-contractor.destroy', $contractor) }}" data-delete-confirmation="Contractor" data-record-name="{{ $contractor->full_name }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-danger">Delete</button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted">No contractors found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $contractors->links() }}</div>
    </div>
  </div>
</div>
@endsection
