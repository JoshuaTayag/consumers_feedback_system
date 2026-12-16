@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="kWh Meter Damage Cause Types" icon="fa-exclamation-triangle" :paginator="$kwhMeterDamageCauseTypes">
    <x-slot:actions>
      <a class="btn btn-success btn-sm" href="{{ route('kwh-meter-damage-cause-types.create') }}"><i class="fas fa-plus"></i> Create New Record</a>
    </x-slot:actions>

    <x-slot:filters>
      <x-list.search :action="route('kwh-meter-damage-cause-types.index')" name="name" :value="request('name')"
                     placeholder="Damage cause name" :clear-url="route('kwh-meter-damage-cause-types.index')" :is-filtered="request()->filled('name')" />
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No</th>
            <th>Name</th>
            <th>Description</th>
            <th>Status</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($kwhMeterDamageCauseTypes as $kwhMeterDamageCauseType)
            <tr>
              <td>{{ $kwhMeterDamageCauseTypes->firstItem() + $loop->index }}</td>
              <td class="fw-bold">{{ $kwhMeterDamageCauseType->name }}</td>
              <td>{{ $kwhMeterDamageCauseType->description }}</td>
              <td>{{ $kwhMeterDamageCauseType->status }}</td>
              <td>
                <div class="list-actions">
                  <a class="btn btn-sm btn-outline-warning" href="{{ route('kwh-meter-damage-cause-types.edit', $kwhMeterDamageCauseType) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  <form method="POST" action="{{ route('kwh-meter-damage-cause-types.destroy', $kwhMeterDamageCauseType) }}" data-delete-confirmation="Kwh Meter Damage Cause Type" data-record-name="{{ $kwhMeterDamageCauseType->name }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                  </form>
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="5" message="No damage cause types found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
