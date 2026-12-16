@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Feeder Management" icon="fa-bolt" :paginator="$feeders">
    <x-slot:actions>
      <a class="btn btn-success btn-sm" href="{{ route('feeders.create') }}"><i class="fas fa-plus"></i> Create New Feeder</a>
    </x-slot:actions>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Area</th>
            <th>Feeder</th>
            <th>Coverage</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($feeders as $feeder)
            <tr>
              <td class="text-nowrap">{{ $feeder->area?->name }}</td>
              <td class="fw-bold">{{ $feeder->feeder_name }}</td>
              <td>{{ $feeder->coverage_name }}</td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-warning" href="{{ route('feeders.edit', $feeder) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  <form method="POST" action="{{ route('feeders.destroy', $feeder) }}" data-delete-confirmation="Feeder" data-record-name="{{ $feeder->feeder_name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="4" message="No feeders found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
