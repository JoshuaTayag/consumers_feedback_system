@extends('layouts.app')

@section('content')
<div class="container">
  <x-list.card title="Service Connect Order: Regular Connection" icon="fa-plug" :paginator="$serviceConnectOrders">
    <x-slot:filters>
      @php($isFiltered = request()->filled('sco_no') || request()->filled('name') || request()->filled('meter_no'))
      <form method="GET" action="{{ route('service-connect-order.index') }}" class="row g-2">
        <div class="col-12 col-md-4 col-lg-3">
          <input type="text" class="form-control" name="sco_no" placeholder="SCO No." aria-label="SCO No." value="{{ request('sco_no') }}">
        </div>
        <div class="col-12 col-md-4 col-lg-3">
          <input type="text" class="form-control" name="name" placeholder="First or last name" aria-label="Name" value="{{ request('name') }}">
        </div>
        <div class="col-12 col-md-4 col-lg-3">
          <input type="text" class="form-control" name="meter_no" placeholder="Meter No." aria-label="Meter No." value="{{ request('meter_no') }}">
        </div>
        <div class="col-12 col-lg-auto d-flex gap-2">
          <button type="submit" class="btn btn-outline-secondary"><i class="fas fa-search"></i> Search</button>
          @if ($isFiltered)
            <a href="{{ route('service-connect-order.index') }}" class="btn btn-outline-danger"><i class="fas fa-times"></i> Clear</a>
          @endif
        </div>
      </form>
    </x-slot:filters>

    <div class="table-responsive">
      <table class="table table-hover align-middle">
        <thead>
          <tr>
            <th>No</th>
            <th>SCO No.</th>
            <th>Name</th>
            <th class="d-none d-lg-table-cell">Spouse</th>
            <th class="d-none d-md-table-cell">Address</th>
            <th>Meter No.</th>
            <th class="d-none d-md-table-cell">Date Installed</th>
            <th class="d-none d-lg-table-cell">Process Date</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($serviceConnectOrders as $serviceConnectOrder)
            <tr>
              <td>{{ $serviceConnectOrders->firstItem() + $loop->index }}</td>
              <td class="fw-bold text-nowrap">{{ $serviceConnectOrder->SCONo }}</td>
              <td>{{ $serviceConnectOrder->fullName() }}</td>
              <td class="d-none d-lg-table-cell">{{ $serviceConnectOrder->Spouse }}</td>
              <td class="d-none d-md-table-cell">{{ $serviceConnectOrder->address() }}</td>
              <td class="text-nowrap">{{ $serviceConnectOrder->MeterNo }}</td>
              <td class="d-none d-md-table-cell text-nowrap">{{ $serviceConnectOrder->{'Date Installed'}?->format('M d, Y') }}</td>
              <td class="d-none d-lg-table-cell text-nowrap">{{ $serviceConnectOrder->ProcessDate?->format('M d, Y') }}</td>
            </tr>
          @empty
            <x-list.empty-row colspan="8" message="No service connect orders found." />
          @endforelse
        </tbody>
      </table>
    </div>
  </x-list.card>
</div>
@endsection
