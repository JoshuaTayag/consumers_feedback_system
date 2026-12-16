@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Electrician Activities / Meetings" icon="fa-calendar-check" :paginator="$electricianActivities">
    @can('electrician-create')
      <x-slot:actions>
        <a class="btn btn-success btn-sm" href="{{ route('electricianActivityCreate') }}"><i class="fas fa-plus"></i> New Activity</a>
      </x-slot:actions>
    @endcan

    <x-slot:filters>
      <x-list.search :action="route('electricianActivityIndex')" :value="$searchText" placeholder="Activity, conducted by or venue"
                     :clear-url="route('electricianActivityIndex')" :is-filtered="$searchText !== ''" />
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>Activity</th>
            <th class="d-none d-md-table-cell">Conducted By</th>
            <th>Date</th>
            <th class="d-none d-lg-table-cell">Time</th>
            <th class="d-none d-md-table-cell">Venue</th>
            <th class="d-none d-lg-table-cell">Participants</th>
            <th class="text-center">Attendees</th>
            <th class="text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($electricianActivities as $electricianActivity)
            <tr>
              <td class="fw-bold">{{ $electricianActivity->activity_name }}</td>
              <td class="d-none d-md-table-cell">{{ $electricianActivity->facilited_by }}</td>
              <td class="text-nowrap">{{ $electricianActivity->dateRange() }}</td>
              <td class="d-none d-lg-table-cell text-nowrap">{{ $electricianActivity->timeRange() }}</td>
              <td class="d-none d-md-table-cell">{{ $electricianActivity->venue }}</td>
              <td class="d-none d-lg-table-cell">{{ $electricianActivity->targetParticipantsLabel() }}</td>
              <td class="text-center">{{ $electricianActivity->attendees_count }}</td>
              <td>
                <div class="list-actions">
                  @can('electrician-edit')
                    <a class="btn btn-sm btn-outline-warning" href="{{ route('electricianActivityEdit', $electricianActivity) }}" title="Edit"><i class="fas fa-edit"></i></a>
                  @endcan
                  @can('electrician-delete')
                    <form method="POST" action="{{ route('electricianActivityDelete', $electricianActivity) }}" data-delete-confirmation="Activity" data-record-name="{{ $electricianActivity->activity_name }}">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                    </form>
                  @endcan
                </div>
              </td>
            </tr>
          @empty
            <x-list.empty-row colspan="8" message="No activities found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
