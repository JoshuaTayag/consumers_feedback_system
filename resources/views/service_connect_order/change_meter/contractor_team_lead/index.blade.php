@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Contractor Team Leads</span>
        @can('change-meter-contractor-create')
          <a class="btn btn-success" href="{{ route('change-meter-lead-contractor.create') }}">Create New Record</a>
        @endcan
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No.</th>
            <th>Full Name</th>
            <th>Area</th>
            <th>Municipality</th>
            <th>Contractors</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($leadContractors as $leadContractor)
            <tr>
              <td>{{ $leadContractors->firstItem() + $loop->index }}</td>
              <td>{{ $leadContractor->contractor_team_leader_full_name }}</td>
              <td>{{ $leadContractor->area }}</td>
              <td>{{ $leadContractor->municipality }}</td>
              <td>{{ $leadContractor->contractors_count }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  @can('change-meter-contractor-edit')
                    <a class="btn btn-primary" href="{{ route('change-meter-lead-contractor.edit', $leadContractor) }}">Edit</a>
                  @endcan
                  @can('change-meter-contractor-delete')
                    <form method="POST" action="{{ route('change-meter-lead-contractor.destroy', $leadContractor) }}" data-delete-confirmation="Team Lead" data-record-name="{{ $leadContractor->contractor_team_leader_full_name }}">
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
              <td colspan="6" class="text-center text-muted">No team leads found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $leadContractors->links() }}</div>
    </div>
  </div>
</div>
@endsection
