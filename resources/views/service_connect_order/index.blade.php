@extends('layouts.app')

@section('content')
<div class="container">
  <div class="card">
    <div class="card-header">
      <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">
        <span class="fs-3">Service Connect Order: Regular Connection</span>
      </div>
    </div>
    <div class="card-body">
      <form method="GET" action="{{ route('service-connect-order.index') }}" class="mb-3">
        <div class="row g-2 align-items-end">
          <div class="col-12 col-md-4 col-lg-3">
            <label for="sco_no" class="form-label mb-1">SCO No.</label>
            <input type="text" class="form-control" id="sco_no" name="sco_no" placeholder="Enter SCO No." value="{{ request('sco_no') }}">
          </div>
          <div class="col-12 col-md-4 col-lg-3">
            <label for="name" class="form-label mb-1">Name</label>
            <input type="text" class="form-control" id="name" name="name" placeholder="Enter first or last name" value="{{ request('name') }}">
          </div>
          <div class="col-12 col-md-4 col-lg-3">
            <label for="meter_no" class="form-label mb-1">Meter No.</label>
            <input type="text" class="form-control" id="meter_no" name="meter_no" placeholder="Enter meter no." value="{{ request('meter_no') }}">
          </div>
          <div class="col-12 col-lg-auto d-flex gap-2">
            <button type="submit" class="btn btn-info">Filter</button>
            <a href="{{ route('service-connect-order.index') }}" class="btn btn-outline-secondary">Clear</a>
          </div>
        </div>
      </form>
      <div class="table-responsive">
        <table class="table table-bordered align-middle">
          <tr>
            <th>No</th>
            <th class="text-nowrap">SCO No.</th>
            <th>Name</th>
            <th>Spouse</th>
            <th>Address</th>
            <th class="text-nowrap">Meter No.</th>
            <th class="text-nowrap">Date Installed</th>
            <th class="text-nowrap">Process Date</th>
          </tr>
          @forelse ($serviceConnectOrders as $serviceConnectOrder)
            <tr>
              <td>{{ $serviceConnectOrders->firstItem() + $loop->index }}</td>
              <td class="text-nowrap">{{ $serviceConnectOrder->SCONo }}</td>
              <td>{{ $serviceConnectOrder->fullName() }}</td>
              <td>{{ $serviceConnectOrder->Spouse }}</td>
              <td>{{ $serviceConnectOrder->address() }}</td>
              <td class="text-nowrap">{{ $serviceConnectOrder->MeterNo }}</td>
              <td class="text-nowrap">{{ $serviceConnectOrder->{'Date Installed'}?->format('M d, Y') }}</td>
              <td class="text-nowrap">{{ $serviceConnectOrder->ProcessDate?->format('M d, Y') }}</td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-muted">No service connect orders found.</td>
            </tr>
          @endforelse
        </table>
      </div>
      <div id="pagination">{{ $serviceConnectOrders->links() }}</div>
    </div>
  </div>
</div>
@endsection
