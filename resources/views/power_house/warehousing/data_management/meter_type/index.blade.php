@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card shadow-sm">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <h4 class="mb-0"><i class="fas fa-tachometer-alt"></i> Meter Types</h4>
        @can('kwh-meter-type-create')
          <a class="btn btn-primary" href="{{ route('meter-type.create') }}">Create New Record</a>
        @endcan
      </div>
    </div>
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle">
          <thead class="table-dark">
            <tr>
              <th>Meter Brand</th>
              <th>Meter Code</th>
              <th>Meter Type</th>
              <th>Meter Description</th>
              <th class="text-nowrap">Date Created</th>
              <th class="text-center"><i class="fas fa-cog"></i> Actions</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($meterTypes as $meterType)
              <tr>
                <td><span class="badge bg-info">{{ $meterType->meter_brand }}</span></td>
                <td>{{ $meterType->meter_code }}</td>
                <td>{{ $meterType->meter_type }}</td>
                <td>{{ $meterType->meter_description }}</td>
                <td class="text-nowrap"><small class="text-muted">{{ $meterType->created_at?->format('M d, Y') }}</small></td>
                <td>
                  <div class="d-flex flex-wrap justify-content-center gap-1">
                    @can('kwh-meter-type-edit')
                      <a class="btn btn-sm btn-outline-warning" href="{{ route('meter-type.edit', $meterType) }}" title="Edit Meter Type">
                        <i class="fas fa-edit"></i>
                      </a>
                    @endcan
                    @can('kwh-meter-type-delete')
                      <form method="POST" action="{{ route('meter-type.destroy', $meterType) }}" data-delete-confirmation="Meter Type" data-record-name="{{ $meterType->meter_brand }} {{ $meterType->meter_code }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Meter Type"><i class="fas fa-trash"></i></button>
                      </form>
                    @endcan
                  </div>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="6" class="text-center py-4 text-muted">
                  <i class="fas fa-inbox fa-3x mb-3"></i>
                  <p class="mb-0">No meter types found.</p>
                </td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
      <div class="d-flex justify-content-center">{{ $meterTypes->links() }}</div>
    </div>
  </div>
</div>
@endsection
