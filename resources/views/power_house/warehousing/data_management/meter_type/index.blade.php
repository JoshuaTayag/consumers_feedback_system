@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Meter Types" icon="fa-tachometer-alt" :paginator="$meterTypes">
    @can('kwh-meter-type-create')
      <x-slot:actions>
        <a class="btn btn-success btn-sm" href="{{ route('meter-type.create') }}"><i class="fas fa-plus"></i> Create New Record</a>
      </x-slot:actions>
    @endcan

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Meter Brand</th>
            <th>Meter Code</th>
            <th>Meter Type</th>
            <th class="d-none d-md-table-cell">Meter Description</th>
            <th class="d-none d-lg-table-cell">Date Created</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($meterTypes as $meterType)
            <tr>
              <td><span class="badge bg-info">{{ $meterType->meter_brand }}</span></td>
              <td class="fw-bold">{{ $meterType->meter_code }}</td>
              <td>{{ $meterType->meter_type }}</td>
              <td class="d-none d-md-table-cell">{{ $meterType->meter_description }}</td>
              <td class="d-none d-lg-table-cell text-nowrap"><small class="text-muted">{{ $meterType->created_at?->format('M d, Y') }}</small></td>
              <td>
                <div class="list-actions">
                  @can('kwh-meter-type-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('meter-type.edit', $meterType) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('kwh-meter-type-delete')
                    <form method="POST" action="{{ route('meter-type.destroy', $meterType) }}" data-delete-confirmation="Meter Type" data-record-name="{{ $meterType->meter_brand }} {{ $meterType->meter_code }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="6" message="No meter types found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
