@extends('layouts.app')

@section('content')
@php($status = $meter->statusLabel())
<div class="container px-2 px-md-3">
  <div class="card shadow-sm mb-3">
    <div class="card-header bg-primary text-white">
      <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center">
        <div>
          <h4 class="mb-0"><i class="fas fa-tachometer-alt"></i> Meter Details</h4>
          <small><i class="fas fa-barcode me-1"></i>{{ $meter->serial_number }} &middot; {{ $meter->meterType->meter_brand ?? 'N/A' }}</small>
        </div>
        <div class="d-flex gap-2">
          <a href="{{ route('meters.index') }}" class="btn btn-light btn-sm"><i class="fas fa-arrow-left"></i> Back</a>
          @if ($meter->isAvailable())
            @can('kwh-meter-edit')
              <a href="{{ route('meters.index', ['edit' => $meter->id]) }}" class="btn btn-warning btn-sm"><i class="fas fa-edit"></i> Edit</a>
            @endcan
          @endif
        </div>
      </div>
    </div>
    <div class="card-body">
      <span class="badge fs-6 bg-{{ $status['tone'] }} {{ $status['tone'] === 'warning' ? 'text-dark' : '' }}">{{ $status['label'] }}</span>
    </div>
  </div>

  <div class="row g-3 mb-3">
    <div class="col-12 col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-header"><h5 class="mb-0 text-primary"><i class="fas fa-info-circle"></i> Meter</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-5">Brand</dt><dd class="col-7">{{ $meter->meterType->meter_brand ?? 'N/A' }}</dd>
            <dt class="col-5">Code</dt><dd class="col-7">{{ $meter->meterType->meter_code ?? 'N/A' }}</dd>
            <dt class="col-5">Description</dt><dd class="col-7">{{ $meter->meterType->meter_description ?? 'N/A' }}</dd>
            <dt class="col-5">Serial No.</dt><dd class="col-7"><code>{{ $meter->serial_number }}</code></dd>
            <dt class="col-5">ERC Seal</dt><dd class="col-7"><code>{{ $meter->erc_seal_number }}</code></dd>
            <dt class="col-5">LEYECO V Seal</dt><dd class="col-7 mb-0"><code>{{ $meter->leyeco_seal_number }}</code></dd>
          </dl>
        </div>
      </div>
    </div>

    <div class="col-12 col-lg-6">
      <div class="card shadow-sm h-100">
        <div class="card-header"><h5 class="mb-0 text-primary"><i class="fas fa-link"></i> Assignment</h5></div>
        <div class="card-body">
          <dl class="row mb-0">
            <dt class="col-5">Transaction</dt><dd class="col-7">{{ $meter->control_type ?: 'N/A' }}</dd>
            <dt class="col-5">Control No.</dt>
            <dd class="col-7">
              @if ($meter->changeMeterRequest && $meter->control_type === \App\Models\Meter::CONTROL_TYPE_CHANGE_METER)
                <a href="{{ route('viewCM', $meter->changeMeterRequest->id) }}">{{ $meter->control_no }}</a>
              @else
                {{ $meter->control_no ?: 'N/A' }}
              @endif
            </dd>
            <dt class="col-5">kWh Meter Request</dt>
            <dd class="col-7">
              @if ($meter->kwhMeterRequest)
                <a href="{{ route('kwh-meter-request.show', $meter->kwhMeterRequest->id) }}">{{ $meter->kwhMeterRequest->control_no }}</a>
              @else
                N/A
              @endif
            </dd>
            <dt class="col-5">Account No.</dt><dd class="col-7">{{ $meter->account_number ?: 'N/A' }}</dd>
            <dt class="col-5">Withdrawn By</dt><dd class="col-7">{{ $meter->withdrawnBy->name ?? 'N/A' }}</dd>
            <dt class="col-5">SERIV No.</dt><dd class="col-7">{{ $meter->seriv_number ?: 'N/A' }}</dd>
            <dt class="col-5">Added</dt><dd class="col-7">{{ $meter->created_at?->format('M d, Y h:i A') }}</dd>
            <dt class="col-5">Last Updated</dt><dd class="col-7 mb-0">{{ $meter->updated_at?->format('M d, Y h:i A') }}</dd>
          </dl>
        </div>
      </div>
    </div>
  </div>

  <div class="card shadow-sm mb-4">
    <div class="card-header"><h5 class="mb-0 text-primary"><i class="fas fa-history"></i> Change History</h5></div>
    <div class="card-body">
      @if ($audits->isEmpty())
        <p class="text-muted mb-0">No changes recorded.</p>
      @else
        <div class="table-responsive">
          <table class="table table-striped table-sm align-middle">
            <thead class="table-dark">
              <tr><th>Date</th><th>User</th><th>Event</th><th>Changes</th></tr>
            </thead>
            <tbody>
              @foreach ($audits as $audit)
                <tr>
                  <td class="text-nowrap"><small>{{ $audit->created_at?->format('M d, Y h:i A') }}</small></td>
                  <td><small>{{ $audit->user->name ?? 'System' }}</small></td>
                  <td><span class="badge {{ ['created' => 'bg-success', 'updated' => 'bg-warning text-dark', 'deleted' => 'bg-danger'][$audit->event] ?? 'bg-secondary' }}">{{ strtoupper($audit->event) }}</span></td>
                  <td>
                    <small>
                      @forelse ($audit->new_values ?? [] as $field => $value)
                        <strong>{{ $field }}:</strong> {{ is_scalar($value) ? $value : json_encode($value) }}<br>
                      @empty
                        No changes recorded
                      @endforelse
                    </small>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>
</div>
@endsection
