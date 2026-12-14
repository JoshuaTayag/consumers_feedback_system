@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Feeder Management</span>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success" href="{{ route('feeders.create') }}">Create New Feeder</a>
        </div>
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>Area</th>
            <th>Feeder</th>
            <th>Coverage</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($feeders as $feeder)
            <tr>
              <td class="text-nowrap">{{ $feeder->area?->name }}</td>
              <td>{{ $feeder->feeder_name }}</td>
              <td>{{ $feeder->coverage_name }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <a class="btn btn-primary" href="{{ route('feeders.edit', $feeder) }}">Edit</a>
                  <form method="POST" action="{{ route('feeders.destroy', $feeder) }}" data-delete-confirmation="Feeder" data-record-name="{{ $feeder->feeder_name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-muted">No feeders found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $feeders->links() }}</div>
    </div>
  </div>
</div>
@endsection
