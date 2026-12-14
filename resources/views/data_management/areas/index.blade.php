@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Area Management</span>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success" href="{{ route('areas.create') }}">Create New Area</a>
        </div>
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No</th>
            <th>Name</th>
            <th>Feeders</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($areas as $area)
            <tr>
              <td>{{ $areas->firstItem() + $loop->index }}</td>
              <td class="text-nowrap">{{ $area->name }}</td>
              <td>{{ $area->feeders->pluck('feeder_name')->implode(', ') }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <a class="btn btn-primary" href="{{ route('areas.edit', $area) }}">Edit</a>
                  <form method="POST" action="{{ route('areas.destroy', $area) }}" data-delete-confirmation="Area" data-record-name="{{ $area->name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="text-center text-muted">No areas found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $areas->links() }}</div>
    </div>
  </div>
</div>
@endsection
