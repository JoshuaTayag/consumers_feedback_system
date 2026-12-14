@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Kwh Meter Damage Cause Types Management</span>
        <div class="d-flex flex-wrap gap-2">
          <a class="btn btn-success" href="{{ route('kwh-meter-damage-cause-types.create') }}">Create New Record</a>
        </div>
      </div>
    </div>
    <div class="card-body">
      <form method="GET" action="{{ route('kwh-meter-damage-cause-types.index') }}" class="mb-3">
        <div class="row g-2 align-items-end">
          <div class="col-12 col-md-8 col-lg-5">
            <input
              type="text"
              class="form-control"
              id="name"
              name="name"
              placeholder="Enter name"
              value="{{ request('name') }}">
          </div>
          <div class="col-12 col-md-4 col-lg-auto d-flex gap-2">
            <button type="submit" class="btn btn-info">Filter</button>
            <a href="{{ route('kwh-meter-damage-cause-types.index') }}" class="btn btn-outline-secondary">Clear</a>
          </div>
        </div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No</th>
            <th>Name</th>
            <th>Description</th>
            <th>Status</th>
            <th class="text-nowrap">Action</th>
          </tr>
          @forelse ($kwhMeterDamageCauseTypes as $kwhMeterDamageCauseType)
            <tr>
              <td>{{ $kwhMeterDamageCauseTypes->firstItem() + $loop->index }}</td>
              <td>{{ $kwhMeterDamageCauseType->name }}</td>
              <td>{{ $kwhMeterDamageCauseType->description }}</td>
              <td>{{ $kwhMeterDamageCauseType->status }}</td>
              <td>
                <div class="d-flex flex-wrap gap-1">
                  <a class="btn btn-primary" href="{{ route('kwh-meter-damage-cause-types.edit', $kwhMeterDamageCauseType) }}">Edit</a>
                  <form method="POST" action="{{ route('kwh-meter-damage-cause-types.destroy', $kwhMeterDamageCauseType) }}" data-delete-confirmation="Kwh Meter Damage Cause Type" data-record-name="{{ $kwhMeterDamageCauseType->name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-danger">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-muted">No damage cause types found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $kwhMeterDamageCauseTypes->links() }}</div>
    </div>
  </div>
</div>
@endsection
